<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\WalletTransaction;
use App\Services\Booking\BookingDispatchService;
use App\Services\Notification\NotificationService;
use App\Services\Payment\RazorpayPaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        protected RazorpayPaymentService $paymentService,
        protected NotificationService $notificationService,
        protected BookingDispatchService $bookingDispatchService
    ) {}

    /**
     * Create a Razorpay order for checkout.
     */
    public function createOrder(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'type' => ['required', 'in:booking,membership,wallet'],
            'reference_id' => ['required_if:type,booking,membership'],
            'amount' => ['nullable', 'numeric', 'min:1'],
        ]);

        $type = $data['type'];
        $refId = $data['reference_id'] ?? null;
        $amount = 0.00;
        $title = '';
        $description = '';

        if ($type === 'booking') {
            $booking = Booking::with('service')->where('id', $refId)->firstOrFail();

            if ($booking->customer_id !== $user->id && ! $user->isAdmin()) {
                return response()->json(['message' => 'Unauthorized access to booking payment.'], 403);
            }

            if ($booking->isPaid()) {
                return response()->json(['message' => 'This booking is already paid.'], 422);
            }

            $amount = (float) $booking->total_amount;
            $title = "Booking #{$booking->booking_number}";
            $description = "Payment for {$booking->service->name}";

        } elseif ($type === 'membership') {
            $plan = MembershipPlan::findOrFail($refId);
            $amount = (float) $plan->price;
            $title = "Membership: {$plan->name}";
            $description = "Subscription for {$plan->duration_days} days";

        } elseif ($type === 'wallet') {
            $amount = (float) ($data['amount'] ?? 500);
            if ($amount <= 0) {
                return response()->json(['message' => 'Invalid top-up amount.'], 422);
            }
            $title = 'Sakhi Sevak Wallet Top-up';
            $description = "Wallet balance recharge for {$user->name}";
        }

        try {
            $receipt = 'RCPT_'.strtoupper($type).'_'.time();
            $order = $this->paymentService->createOrder($amount, $receipt, [
                'type' => $type,
                'reference_id' => (string) $refId,
                'user_id' => (string) $user->id,
            ]);

            return response()->json([
                'order_id' => $order['id'],
                'amount' => $amount,
                'currency' => 'INR',
                'key_id' => $this->paymentService->isPlaceholderKey() ? 'rzp_test_placeholder' : $this->paymentService->getKeyId(),
                'title' => $title,
                'description' => $description,
                'type' => $type,
                'reference_id' => $refId,
            ]);

        } catch (Exception $e) {
            Log::error('API Payment createOrder error: '.$e->getMessage());

            return response()->json([
                'message' => 'Could not initialize payment gateway: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify payment signature and complete transaction.
     */
    public function verify(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
            'type' => ['required', 'in:booking,membership,wallet'],
            'reference_id' => ['nullable'],
            'amount' => ['nullable', 'numeric'],
        ]);

        $orderId = $data['razorpay_order_id'];
        $paymentId = $data['razorpay_payment_id'];
        $signature = $data['razorpay_signature'];
        $type = $data['type'];
        $refId = $data['reference_id'] ?? null;

        $isValid = $this->paymentService->verifySignature($orderId, $paymentId, $signature);

        if (! $isValid) {
            Log::warning("API Razorpay Signature Verification Failed: Order {$orderId}, Payment {$paymentId}");

            return response()->json([
                'message' => 'Payment security verification failed. Invalid gateway signature.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            if ($type === 'booking') {
                $booking = Booking::with('service')->findOrFail($refId);
                $booking->update([
                    'payment_status' => 'paid',
                ]);

                $paymentRecord = Payment::create([
                    'transaction_id' => 'RZP_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'type' => 'booking_payment',
                    'method' => 'razorpay',
                    'gateway_order_id' => $orderId,
                    'gateway_payment_id' => $paymentId,
                    'gateway_signature' => $signature,
                    'amount' => $booking->total_amount,
                    'net_amount' => $booking->total_amount,
                    'status' => 'successful',
                    'metadata' => [
                        'order_id' => $orderId,
                        'payment_id' => $paymentId,
                        'service' => $booking->service->name,
                    ],
                ]);

                $this->bookingDispatchService->dispatchOffers($booking);
                DB::commit();

                return response()->json([
                    'message' => 'Payment verified and booking confirmed successfully',
                    'transaction_id' => $paymentRecord->transaction_id,
                    'booking' => $booking->fresh(['service', 'provider']),
                ]);

            } elseif ($type === 'membership') {
                $plan = MembershipPlan::findOrFail($refId);

                $user->update([
                    'membership_plan_id' => $plan->id,
                    'membership_expires_at' => now()->addDays($plan->duration_days),
                ]);

                $paymentRecord = Payment::create([
                    'transaction_id' => 'RZP_MEM_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'membership_plan_id' => $plan->id,
                    'type' => 'membership_purchase',
                    'method' => 'razorpay',
                    'gateway_order_id' => $orderId,
                    'gateway_payment_id' => $paymentId,
                    'gateway_signature' => $signature,
                    'amount' => $plan->price,
                    'net_amount' => $plan->price,
                    'status' => 'successful',
                    'metadata' => [
                        'plan_name' => $plan->name,
                        'duration_days' => $plan->duration_days,
                    ],
                ]);

                DB::commit();

                return response()->json([
                    'message' => 'Membership activated successfully',
                    'transaction_id' => $paymentRecord->transaction_id,
                    'user' => $user->fresh('membershipPlan'),
                ]);

            } elseif ($type === 'wallet') {
                $amount = (float) ($data['amount'] ?? 500);

                if (! $this->paymentService->isPlaceholderKey()) {
                    try {
                        $gwPayment = $this->paymentService->fetchPayment($paymentId);
                        if (! empty($gwPayment['amount'])) {
                            $amount = round((float) $gwPayment['amount'] / 100, 2);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Could not fetch gateway payment details for wallet top-up: '.$e->getMessage());
                    }
                }

                if ($amount <= 0) {
                    throw new Exception('Invalid top-up transaction amount.');
                }

                $user->increment('wallet_balance', $amount);

                $paymentRecord = Payment::create([
                    'transaction_id' => 'RZP_WLT_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'type' => 'wallet_topup',
                    'method' => 'razorpay',
                    'gateway_order_id' => $orderId,
                    'gateway_payment_id' => $paymentId,
                    'gateway_signature' => $signature,
                    'amount' => $amount,
                    'net_amount' => $amount,
                    'status' => 'successful',
                    'metadata' => ['order_id' => $orderId, 'payment_id' => $paymentId],
                ]);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Wallet top-up via Razorpay ({$orderId})",
                    'reference_type' => 'payment',
                    'reference_id' => (string) $paymentRecord->id,
                ]);

                DB::commit();

                return response()->json([
                    'message' => 'Wallet topped up successfully',
                    'transaction_id' => $paymentRecord->transaction_id,
                    'wallet_balance' => $user->fresh()->wallet_balance,
                ]);
            }

            throw new Exception('Unsupported payment type.');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('API Payment verification exception: '.$e->getMessage());

            return response()->json([
                'message' => 'Payment verification failed: '.$e->getMessage(),
            ], 500);
        }
    }
}
