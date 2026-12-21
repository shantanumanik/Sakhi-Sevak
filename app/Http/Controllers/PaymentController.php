<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Booking\BookingDispatchService;
use App\Services\Notification\NotificationService;
use App\Services\Payment\RazorpayPaymentService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
     * Show Razorpay standard checkout screen
     */
    public function checkout(Request $request, string $type, $id)
    {
        $user = Auth::user();
        $amount = 0.00;
        $title = '';
        $description = '';
        $referenceModel = null;

        if ($type === 'booking') {
            $booking = Booking::with('service')->where('id', $id)->firstOrFail();
            if ($booking->customer_id !== $user->id && ! $user->isAdmin()) {
                abort(403, 'Unauthorized access to booking payment.');
            }
            if ($booking->isPaid()) {
                return redirect()->route('customer.bookings.show', $booking->id)->with('info', 'This booking is already paid.');
            }
            $amount = (float) $booking->total_amount;
            $title = "Booking #{$booking->booking_number}";
            $description = "Payment for {$booking->service->name}";
            $referenceModel = $booking;

        } elseif ($type === 'membership') {
            $plan = MembershipPlan::findOrFail($id);
            $amount = (float) $plan->price;
            $title = "Membership: {$plan->name}";
            $description = "Subscription for {$plan->duration_days} days with {$plan->discount_percentage}% discount";
            $referenceModel = $plan;

        } elseif ($type === 'wallet') {
            $amount = (float) $request->query('amount', 500);
            if ($amount <= 0) {
                return redirect()->route('customer.wallet')->with('error', 'Invalid top-up amount.');
            }
            $title = 'Sakhi Sevak Wallet Top-up';
            $description = "Top-up balance for {$user->name}";
            $referenceModel = null;

        } else {
            abort(404, 'Invalid payment type.');
        }

        try {
            $receipt = 'RCPT_'.strtoupper($type).'_'.time();
            $order = $this->paymentService->createOrder($amount, $receipt, [
                'type' => $type,
                'reference_id' => (string) $id,
                'user_id' => (string) $user->id,
            ]);

            return view('payments.checkout', [
                'type' => $type,
                'id' => $id,
                'user' => $user,
                'amount' => $amount,
                'title' => $title,
                'description' => $description,
                'orderId' => $order['id'],
                'keyId' => $this->paymentService->isPlaceholderKey() ? null : $this->paymentService->getKeyId(),
                'referenceModel' => $referenceModel,
            ]);

        } catch (Exception $e) {
            Log::error('Payment checkout error: '.$e->getMessage());

            return redirect()->route('payments.failed', ['id' => $id, 'type' => $type])
                ->with('error', 'Could not initialize payment gateway: '.$e->getMessage());
        }
    }

    /**
     * Public Demo Checkout Screen (Matching Screen 6)
     */
    public function demoCheckout()
    {
        $user = Auth::user() ?? User::where('role', 'customer')->first();
        if (! $user) {
            $user = new User([
                'name' => 'Ankit Modi',
                'phone' => '+91 93205 49621',
                'email' => 'ankit@gmail.com',
            ]);
        }

        return view('payments.checkout', [
            'type' => 'booking',
            'id' => 1,
            'user' => $user,
            'amount' => 499,
            'title' => 'Home Cleaning',
            'description' => 'Home Cleaning &bull; 2 hrs',
            'orderId' => 'order_demo_123',
            'keyId' => null,
            'referenceModel' => null,
        ]);
    }

    /**
     * Server-side signature verification & ledger recording
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
            'type' => ['required', 'in:booking,membership,wallet'],
            'reference_id' => ['required'],
        ]);

        $paymentId = $request->razorpay_payment_id;
        $orderId = $request->razorpay_order_id;
        $signature = $request->razorpay_signature;
        $type = $request->type;
        $refId = $request->reference_id;
        $user = Auth::user();

        // 1. Verify HMAC SHA256 Signature
        $isValid = $this->paymentService->verifySignature($orderId, $paymentId, $signature);

        if (! $isValid) {
            Log::warning("Razorpay Signature Verification Failed: Order {$orderId}, Payment {$paymentId}");

            return redirect()->route('payments.failed', ['id' => $refId, 'type' => $type])
                ->with('error', 'Payment security verification failed. Invalid gateway signature.');
        }

        DB::beginTransaction();
        try {
            if ($type === 'booking') {
                $booking = Booking::with('service')->findOrFail($refId);
                $booking->update([
                    'payment_status' => 'paid',
                ]);

                // Create ledger entry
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

                // Dispatch offers to available technicians now that booking is confirmed
                $this->bookingDispatchService->dispatchOffers($booking);

                DB::commit();

                return view('payments.success', [
                    'title' => 'Payment Successful!',
                    'message' => "Your payment of Rs. {$booking->total_amount} for booking #{$booking->booking_number} was confirmed.",
                    'redirectUrl' => route('bookings.confirmed', ['booking' => $booking->id]),
                    'redirectText' => 'View Booking Confirmation & Track',
                    'transactionId' => $paymentRecord->transaction_id,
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

                return view('payments.success', [
                    'title' => 'Membership Activated!',
                    'message' => "Congratulations! Your {$plan->name} membership is now active until ".$user->membership_expires_at->format('d M Y').'.',
                    'redirectUrl' => route('customer.memberships'),
                    'redirectText' => 'View Memberships',
                    'transactionId' => $paymentRecord->transaction_id,
                ]);

            } elseif ($type === 'wallet') {
                $amount = (float) $request->input('amount', 500);

                // Ground wallet top-up amount in verified gateway details in production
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

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => 'Online Wallet Top-up via Razorpay',
                    'reference_type' => 'razorpay_topup',
                    'reference_id' => $paymentId,
                ]);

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
                    'metadata' => ['payment_id' => $paymentId],
                ]);

                DB::commit();

                return view('payments.success', [
                    'title' => 'Wallet Top-up Successful!',
                    'message' => "Rs. {$amount} has been successfully added to your Sakhi Sevak wallet. Current Balance: Rs. {$user->wallet_balance}.",
                    'redirectUrl' => route('customer.wallet'),
                    'redirectText' => 'Go to Wallet',
                    'transactionId' => $paymentRecord->transaction_id,
                ]);
            }

            DB::commit();

            return redirect()->route('customer.dashboard');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Payment processing error: '.$e->getMessage());

            return redirect()->route('payments.failed', ['id' => $refId, 'type' => $type])
                ->with('error', 'Error processing payment: '.$e->getMessage());
        }
    }

    /**
     * Webhook receiver with signature verification & idempotency
     */
    public function handleWebhook(Request $request)
    {
        $signature = (string) $request->header('X-Razorpay-Signature');
        $rawPayload = $request->getContent();

        // 1. Verify Webhook Signature
        if (! $this->paymentService->verifyWebhookSignature($rawPayload, $signature)) {
            Log::warning('Invalid Razorpay Webhook Signature.');

            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $data = $request->json()->all();
        $event = $data['event'] ?? '';
        $payload = $data['payload'] ?? [];

        Log::info("Razorpay Webhook Received: Event [{$event}]");

        // 2. Handle Payment Captured (Idempotent)
        if ($event === 'payment.captured') {
            $paymentEntity = $payload['payment']['entity'] ?? [];
            $paymentId = $paymentEntity['id'] ?? null;
            $orderId = $paymentEntity['order_id'] ?? null;
            $amountInPaise = $paymentEntity['amount'] ?? 0;
            $amount = $amountInPaise / 100;
            $notes = $paymentEntity['notes'] ?? [];

            if ($paymentId) {
                // Idempotency: Check if transaction already exists
                $existingPayment = Payment::where('gateway_payment_id', $paymentId)
                    ->orWhere('gateway_order_id', $orderId)
                    ->first();

                if ($existingPayment) {
                    Log::info("Webhook idempotency: Payment {$paymentId} already processed.");

                    return response()->json(['status' => 'already_processed', 'txn' => $existingPayment->transaction_id]);
                }

                // If not processed yet (e.g. user closed browser before redirect)
                $type = $notes['type'] ?? 'booking';
                $refId = $notes['reference_id'] ?? null;
                $userId = $notes['user_id'] ?? null;

                if ($type === 'booking' && $refId) {
                    $booking = Booking::find($refId);
                    if ($booking) {
                        $booking->update(['payment_status' => 'paid']);

                        Payment::create([
                            'transaction_id' => 'RZP_WH_'.strtoupper(substr(uniqid(), -8)),
                            'user_id' => $booking->customer_id,
                            'booking_id' => $booking->id,
                            'type' => 'booking_payment',
                            'method' => 'razorpay',
                            'gateway_order_id' => $orderId,
                            'gateway_payment_id' => $paymentId,
                            'amount' => $amount,
                            'net_amount' => $amount,
                            'status' => 'successful',
                            'metadata' => ['webhook' => true, 'event' => $event],
                        ]);

                        $this->bookingDispatchService->dispatchOffers($booking);
                    }
                }
            }
        }

        // 3. Handle Refund Processed (Idempotent)
        if ($event === 'refund.processed') {
            $refundEntity = $payload['refund']['entity'] ?? [];
            $refundId = $refundEntity['id'] ?? null;
            $paymentId = $refundEntity['payment_id'] ?? null;
            $amount = ($refundEntity['amount'] ?? 0) / 100;

            if ($refundId) {
                $existingRefund = Payment::where('gateway_payment_id', $refundId)->first();
                if (! $existingRefund && $paymentId) {
                    $originalPayment = Payment::where('gateway_payment_id', $paymentId)->first();
                    if ($originalPayment) {
                        $originalPayment->update(['status' => 'refunded']);

                        Payment::create([
                            'transaction_id' => 'RFND_WH_'.strtoupper(substr(uniqid(), -8)),
                            'user_id' => $originalPayment->user_id,
                            'booking_id' => $originalPayment->booking_id,
                            'type' => 'refund',
                            'method' => 'razorpay',
                            'gateway_payment_id' => $refundId,
                            'amount' => $amount,
                            'net_amount' => $amount,
                            'status' => 'successful',
                            'metadata' => ['webhook' => true, 'original_payment_id' => $originalPayment->id],
                        ]);
                    }
                }
            }
        }

        return response()->json(['status' => 'success', 'event' => $event]);
    }

    /**
     * Payment failure screen
     */
    public function failure(Request $request, $id)
    {
        $type = $request->query('type', 'booking');
        $errorMessage = $request->session()->get('error') ?? 'The transaction could not be completed. Your card/account was not debited.';

        return view('payments.failed', [
            'id' => $id,
            'type' => $type,
            'errorMessage' => $errorMessage,
        ]);
    }

    /**
     * Retry payment action
     */
    public function retry(Request $request, $id)
    {
        $type = $request->query('type', 'booking');

        return redirect()->route('payments.checkout', ['type' => $type, 'id' => $id]);
    }
}
