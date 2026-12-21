<?php

namespace App\Services\Partner;

use App\Models\PartnerSubscription;
use App\Models\PartnerSubscriptionPlan;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Notification\NotificationService;
use Exception;
use Illuminate\Support\Facades\DB;

class PartnerSubscriptionService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Subscribe or upgrade a provider to a partner subscription plan.
     */
    public function subscribe(
        User $provider,
        PartnerSubscriptionPlan $plan,
        string $paymentMethod = 'wallet',
        ?string $gatewayPaymentId = null
    ): PartnerSubscription {
        if (! $provider->isProvider()) {
            throw new Exception('Only registered service partners can purchase partner subscription plans.');
        }

        $planPrice = (float) $plan->price;

        return DB::transaction(function () use ($provider, $plan, $planPrice, $paymentMethod, $gatewayPaymentId) {
            $paymentId = null;

            if ($planPrice > 0) {
                if ($paymentMethod === 'wallet') {
                    if ((float) $provider->wallet_balance < $planPrice) {
                        throw new Exception("Insufficient wallet balance (₹{$provider->wallet_balance}). Please top up your wallet or pay online via UPI.");
                    }

                    // Deduct from wallet
                    $newBalance = round((float) $provider->wallet_balance - $planPrice, 2);
                    $provider->decrement('wallet_balance', $planPrice);

                    WalletTransaction::create([
                        'user_id' => $provider->id,
                        'type' => 'debit',
                        'amount' => $planPrice,
                        'balance_after' => $newBalance,
                        'description' => "Partner Subscription: {$plan->name} ({$plan->duration_days} Days)",
                        'reference_type' => 'partner_subscription',
                        'reference_id' => (string) $plan->id,
                        'metadata' => [
                            'plan_id' => $plan->id,
                            'plan_name' => $plan->name,
                            'commission_rate' => $plan->commission_percentage,
                        ],
                    ]);
                } elseif ($paymentMethod === 'razorpay') {
                    $payment = Payment::create([
                        'transaction_id' => 'TXN-'.strtoupper(bin2hex(random_bytes(6))),
                        'user_id' => $provider->id,
                        'type' => 'partner_subscription_purchase',
                        'method' => 'razorpay',
                        'gateway_payment_id' => $gatewayPaymentId,
                        'amount' => $planPrice,
                        'fee' => 0.00,
                        'tax' => 0.00,
                        'net_amount' => $planPrice,
                        'status' => 'successful',
                        'metadata' => [
                            'plan_id' => $plan->id,
                            'plan_name' => $plan->name,
                        ],
                    ]);
                    $paymentId = $payment->id;
                }
            }

            // Calculate start and expiry dates (stack if currently active)
            $startsAt = now();
            if ($provider->hasActivePartnerSubscription() && $provider->partner_subscription_expires_at?->isFuture()) {
                $expiresAt = $provider->partner_subscription_expires_at->copy()->addDays($plan->duration_days);
            } else {
                $expiresAt = now()->addDays($plan->duration_days);
            }

            // Expire any existing active subscriptions
            PartnerSubscription::where('provider_id', $provider->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $subscription = PartnerSubscription::create([
                'provider_id' => $provider->id,
                'partner_subscription_plan_id' => $plan->id,
                'subscription_number' => PartnerSubscription::generateSubscriptionNumber(),
                'price_paid' => $planPrice,
                'commission_percentage' => $plan->commission_percentage,
                'priority_multiplier' => $plan->priority_multiplier,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'status' => 'active',
                'payment_method' => $paymentMethod,
                'payment_id' => $paymentId,
                'auto_renew' => true,
                'metadata' => [
                    'plan_name' => $plan->name,
                    'badge' => $plan->badge,
                    'perks' => $plan->perks,
                ],
            ]);

            $provider->update([
                'partner_subscription_plan_id' => $plan->id,
                'partner_subscription_expires_at' => $expiresAt,
            ]);

            // Notify partner
            $this->notificationService->sendPushNotification(
                $provider,
                "🎉 Upgraded to {$plan->name}!",
                "Your partner commission is now reduced to {$plan->commission_percentage}%. You now receive higher priority job dispatch offers.",
                [
                    'type' => 'partner_subscription',
                    'plan_id' => $plan->id,
                    'expires_at' => $expiresAt->toIso8601String(),
                ]
            );

            return $subscription;
        });
    }

    /**
     * Get statistics and details for a partner's subscription.
     */
    public function getPartnerSubscriptionDetails(User $provider): array
    {
        $activePlan = $provider->activePartnerPlan();
        $hasActive = $provider->hasActivePartnerSubscription();

        // Calculate total commission saved compared to standard 15%
        $totalSaved = 0.0;
        if ($hasActive && $provider->partnerSubscriptions()->exists()) {
            $payouts = $provider->payoutTransactions()
                ->where('status', 'processed')
                ->where('created_at', '>=', $provider->partnerSubscriptions()->min('starts_at') ?? now()->subYear())
                ->get();

            foreach ($payouts as $payout) {
                $gross = (float) $payout->gross_amount;
                $standardCommission = $gross * 0.15;
                $actualFee = (float) $payout->platform_fee;
                $saved = max(0, $standardCommission - $actualFee);
                $totalSaved += $saved;
            }
        }

        $activeSubscription = $provider->partnerSubscriptions()
            ->with('plan')
            ->where('status', 'active')
            ->latest()
            ->first();

        return [
            'has_active_subscription' => $hasActive,
            'plan_name' => $activePlan?->name ?? 'Standard Partner (Free)',
            'badge' => $activePlan?->badge ?? 'STANDARD',
            'commission_percentage' => $hasActive ? (float) $activePlan->commission_percentage : 15.0,
            'priority_multiplier' => $hasActive ? (float) $activePlan->priority_multiplier : 1.0,
            'lead_priority' => $hasActive ? (bool) $activePlan->lead_priority : false,
            'perks' => $activePlan?->perks ?? ['Standard 15% Platform Commission', 'Standard Job Dispatch'],
            'starts_at' => $activeSubscription?->starts_at?->toIso8601String(),
            'expires_at' => $provider->partner_subscription_expires_at?->toIso8601String(),
            'days_remaining' => $activeSubscription?->daysRemaining() ?? 0,
            'auto_renew' => (bool) ($activeSubscription?->auto_renew ?? false),
            'subscription_number' => $activeSubscription?->subscription_number,
            'total_commission_saved' => round($totalSaved, 2),
            'wallet_balance' => (float) $provider->wallet_balance,
        ];
    }
}
