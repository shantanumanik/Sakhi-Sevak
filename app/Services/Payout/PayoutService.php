<?php

namespace App\Services\Payout;

use App\Models\Booking;
use App\Models\PayoutTransaction;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Notification\NotificationService;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayoutService
{
    protected float $platformCommissionRate = 0.15; // 15%

    protected float $tdsSection194ORate = 0.01;     // 1% Section 194-O TDS

    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Automatically disburse partner earnings to their registered UPI ID upon job completion.
     */
    public function processBookingPayout(Booking $booking): ?PayoutTransaction
    {
        $provider = $booking->provider;
        if (! $provider) {
            return null;
        }

        // Avoid double payout for the same booking
        $existing = PayoutTransaction::where('booking_id', $booking->id)
            ->whereIn('status', ['processed', 'processing'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $gross = (float) $booking->total_amount;
        if ($gross <= 0) {
            return null;
        }

        $commissionRate = $provider->getEffectiveCommissionRate();
        $commission = round($gross * $commissionRate, 2);
        $tds = round($gross * $this->tdsSection194ORate, 2);
        $net = round($gross - $commission - $tds, 2);

        $upiId = $provider->upi_id ?? ($provider->phone ? "{$provider->phone}@upi" : null);
        $method = $upiId ? 'upi' : 'wallet';

        $payout = PayoutTransaction::create([
            'provider_id' => $provider->id,
            'booking_id' => $booking->id,
            'payout_number' => PayoutTransaction::generatePayoutNumber(),
            'payout_method' => $method,
            'gross_amount' => $gross,
            'platform_fee' => $commission,
            'tds_amount' => $tds,
            'net_amount' => $net,
            'currency' => 'INR',
            'upi_id' => $upiId,
            'bank_account' => $provider->bank_account_number,
            'status' => 'processing',
            'metadata' => [
                'booking_number' => $booking->booking_number,
                'service_name' => $booking->service?->name,
                'commission_pct' => round($commissionRate * 100, 2),
                'partner_plan' => $provider->activePartnerPlan()?->name ?? 'Standard (Free)',
                'tds_section' => '194-O',
                'tds_pct' => 1,
            ],
        ]);

        // Dispatch instant UPI transfer via RazorpayX or simulate in local/testing
        try {
            $gatewayId = $this->disburseViaRazorpayX($payout, $provider, $net, $upiId);
            $payout->update([
                'status' => 'processed',
                'gateway_payout_id' => $gatewayId,
                'processed_at' => now(),
            ]);

            // Credit wallet ledger record
            WalletTransaction::create([
                'user_id' => $provider->id,
                'amount' => $net,
                'type' => 'credit',
                'balance_after' => $provider->wallet_balance + $net,
                'description' => "Automated UPI payout for job #{$booking->booking_number} (Net: ₹{$net}, TDS 194-O: ₹{$tds})",
                'reference_type' => 'payout_transaction',
                'reference_id' => (string) $payout->id,
            ]);

            $this->notificationService->sendPushNotification(
                $provider,
                'Instant Payout Disbursed! 💸',
                "₹{$net} has been disbursed to your UPI ID ({$upiId}) for booking #{$booking->booking_number}.",
                ['type' => 'payout_credited', 'payout_id' => $payout->id, 'amount' => $net]
            );
        } catch (\Throwable $e) {
            Log::error("Payout failed for booking #{$booking->id}: ".$e->getMessage());
            $payout->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
        }

        return $payout;
    }

    /**
     * Disburse an instant wallet balance withdrawal to partner's UPI
     */
    public function disburseWalletWithdrawal(User $provider, float $amount, ?string $upiId = null): PayoutTransaction
    {
        $targetUpi = $upiId ?: $provider->upi_id;
        if (! $targetUpi) {
            throw new Exception('A valid UPI ID (VPA) is required for payout.');
        }

        if ($provider->wallet_balance < $amount) {
            throw new Exception("Insufficient wallet balance (₹{$provider->wallet_balance}) for withdrawal.");
        }

        // Deduct from wallet first
        $provider->decrement('wallet_balance', $amount);

        $payout = PayoutTransaction::create([
            'provider_id' => $provider->id,
            'payout_number' => PayoutTransaction::generatePayoutNumber(),
            'payout_method' => 'upi',
            'gross_amount' => $amount,
            'platform_fee' => 0.00,
            'tds_amount' => 0.00,
            'net_amount' => $amount,
            'currency' => 'INR',
            'upi_id' => $targetUpi,
            'status' => 'processing',
            'metadata' => ['type' => 'wallet_withdrawal'],
        ]);

        WalletTransaction::create([
            'user_id' => $provider->id,
            'amount' => $amount,
            'type' => 'debit',
            'balance_after' => $provider->wallet_balance,
            'description' => "Instant wallet withdrawal to UPI ({$targetUpi})",
            'reference_type' => 'wallet_withdrawal',
            'reference_id' => (string) $payout->id,
        ]);

        try {
            $gatewayId = $this->disburseViaRazorpayX($payout, $provider, $amount, $targetUpi);
            $payout->update([
                'status' => 'processed',
                'gateway_payout_id' => $gatewayId,
                'processed_at' => now(),
            ]);

            $this->notificationService->sendPushNotification(
                $provider,
                'Withdrawal Successful! 💸',
                "₹{$amount} has been transferred to your UPI account ({$targetUpi}).",
                ['type' => 'payout_credited', 'payout_id' => $payout->id, 'amount' => $amount]
            );
        } catch (\Throwable $e) {
            // Refund wallet if transfer failed
            $provider->increment('wallet_balance', $amount);
            $payout->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $payout;
    }

    /**
     * Communicate with RazorpayX or mock seamlessly
     */
    protected function disburseViaRazorpayX(PayoutTransaction $payout, User $provider, float $amount, ?string $vpa): string
    {
        $keyId = (string) config('services.razorpay.key_id');
        $keySecret = (string) config('services.razorpay.key_secret');
        $accountNumber = (string) config('services.razorpay.x_account_number');

        $isMock = app()->environment('testing', 'local') || empty($keyId) || str_contains($keyId, 'test_key');

        if ($isMock) {
            return 'pout_mock_'.bin2hex(random_bytes(6));
        }

        $response = Http::withBasicAuth($keyId, $keySecret)
            ->timeout(15)
            ->post('https://api.razorpay.com/v1/payouts', [
                'account_number' => $accountNumber,
                'amount' => (int) round($amount * 100),
                'currency' => 'INR',
                'mode' => 'UPI',
                'purpose' => 'payout',
                'fund_account' => [
                    'account_type' => 'vpa',
                    'vpa' => [
                        'address' => $vpa,
                    ],
                    'contact' => [
                        'name' => $provider->name,
                        'email' => $provider->email,
                        'contact' => $provider->phone,
                        'type' => 'vendor',
                    ],
                ],
                'queue_if_low_balance' => true,
                'reference_id' => $payout->payout_number,
                'narration' => 'Sakhi Sevak Partner Payout',
            ]);

        if ($response->successful()) {
            return $response->json('id') ?? 'pout_'.uniqid();
        }

        throw new Exception($response->json('error.description') ?? 'RazorpayX payout API rejected transaction.');
    }
}
