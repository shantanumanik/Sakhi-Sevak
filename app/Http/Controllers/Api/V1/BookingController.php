<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingMessage;
use App\Models\BookingOffer;
use App\Models\BookingSosAlert;
use App\Models\BookingStatusLog;
use App\Models\CallSession;
use App\Models\Coupon;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\SurgeSetting;
use App\Models\WalletTransaction;
use App\Services\Booking\BookingDispatchService;
use App\Services\Invoice\InvoiceService;
use App\Services\Notification\NotificationService;
use App\Services\Privacy\CallPrivacyService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
        protected BookingDispatchService $bookingDispatchService,
        protected InvoiceService $invoiceService,
        protected CallPrivacyService $callPrivacyService
    ) {}

    /**
     * List current user's bookings with counts and tabs.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tab = $request->query('tab', 'all');

        $counts = [
            'all' => Booking::where('customer_id', $user->id)->count(),
            'active' => Booking::where('customer_id', $user->id)->whereIn('status', ['pending', 'offer_sent', 'accepted', 'on_the_way', 'in_progress'])->count(),
            'completed' => Booking::where('customer_id', $user->id)->where('status', 'completed')->count(),
            'cancelled' => Booking::where('customer_id', $user->id)->whereIn('status', ['cancelled', 'refunded'])->count(),
        ];

        $query = Booking::with(['service.category', 'items.service', 'provider', 'review'])
            ->where('customer_id', $user->id)
            ->orderBy('created_at', 'desc');

        if ($tab === 'active' || $tab === 'upcoming') {
            $query->whereIn('status', ['pending', 'offer_sent', 'accepted', 'on_the_way', 'in_progress']);
        } elseif ($tab === 'completed' || $tab === 'past') {
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->whereIn('status', ['cancelled', 'refunded']);
        }

        $perPage = (int) $request->query('per_page', 10);
        $bookings = $query->paginate($perPage);

        return response()->json([
            'counts' => $counts,
            'tab' => $tab,
            'bookings' => $bookings,
        ]);
    }

    /**
     * Store a new booking.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'service_id' => ['nullable', 'exists:services,id'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.service_id' => ['required_with:items', 'exists:services,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'items.*.variant_name' => ['nullable', 'string', 'max:100'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['nullable', 'string'],
            'time_slot' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:500'],
            'house_flat_no' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:100'],
            'address_label' => ['nullable', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_mode' => ['required', 'in:cash,wallet,online'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
        ]);

        if (empty($data['service_id']) && empty($data['items'])) {
            return response()->json([
                'message' => 'Either service_id or items array must be provided.',
            ], 422);
        }

        $preparedItems = [];
        $totalServiceAmount = 0.00;
        $primaryService = null;

        if (! empty($data['items'])) {
            foreach ($data['items'] as $itemData) {
                $svc = Service::findOrFail($itemData['service_id']);
                if (! $primaryService) {
                    $primaryService = $svc;
                }
                $qty = isset($itemData['quantity']) ? max(1, (int) $itemData['quantity']) : 1;
                $unitPrice = $svc->effectivePrice();
                $lineTotal = round($unitPrice * $qty, 2);
                $totalServiceAmount += $lineTotal;

                $preparedItems[] = [
                    'service_id' => $svc->id,
                    'service_name' => $svc->name,
                    'variant_name' => $itemData['variant_name'] ?? null,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'total_price' => $lineTotal,
                ];
            }
        } else {
            $primaryService = Service::findOrFail($data['service_id']);
            $unitPrice = $primaryService->effectivePrice();
            $totalServiceAmount = $unitPrice;
            $preparedItems[] = [
                'service_id' => $primaryService->id,
                'service_name' => $primaryService->name,
                'variant_name' => null,
                'unit_price' => $unitPrice,
                'quantity' => 1,
                'total_price' => $unitPrice,
            ];
        }

        $timeString = $data['scheduled_time'] ?? (explode(' - ', $data['time_slot'] ?? '10:00 - 12:00')[0] ?? '10:00');
        $scheduledAt = Carbon::parse($data['scheduled_date'].' '.$timeString);

        $discountAmount = 0.00;
        if ($user->hasActiveMembership()) {
            $discountAmount = round(($totalServiceAmount * (float) $user->membershipPlan->discount_percentage) / 100, 2);
        }

        $appliedCoupon = null;
        if (! empty($data['coupon_code'])) {
            $code = strtoupper(trim($data['coupon_code']));
            $appliedCoupon = Coupon::where('code', $code)->first();
            if (! $appliedCoupon) {
                return response()->json(['message' => 'Invalid promo code.'], 422);
            }
            $reason = null;
            if (! $appliedCoupon->isValidFor($totalServiceAmount, $reason)) {
                return response()->json(['message' => $reason ?? 'Promo code cannot be applied to this order.'], 422);
            }
            $couponDiscount = $appliedCoupon->calculateDiscount($totalServiceAmount);
            $discountAmount = round($discountAmount + $couponDiscount, 2);
        }

        $surgeMultiplier = 1.00;
        $surgeAmount = 0.00;
        $activeSurge = SurgeSetting::current();
        if ($activeSurge && (float) $activeSurge->multiplier > 1.0) {
            $surgeMultiplier = (float) $activeSurge->multiplier;
            $surgeAmount = round($totalServiceAmount * ($surgeMultiplier - 1.0), 2);
        }

        $totalAmount = max(0, round($totalServiceAmount + $surgeAmount - $discountAmount, 2));

        if ($data['payment_mode'] === 'wallet' && $user->wallet_balance < $totalAmount) {
            return response()->json([
                'message' => "Insufficient wallet balance (Rs. {$user->wallet_balance}). Top up your wallet or choose Razorpay/Cash.",
            ], 422);
        }

        $startOtp = (string) mt_rand(1000, 9999);
        $bookingNumber = 'AJK-'.strtoupper(substr(uniqid(), -6));

        DB::beginTransaction();
        try {
            $booking = Booking::create([
                'booking_number' => $bookingNumber,
                'customer_id' => $user->id,
                'service_id' => $primaryService->id,
                'status' => 'pending',
                'scheduled_at' => $scheduledAt,
                'time_slot' => $data['time_slot'] ?? null,
                'address' => $data['address'],
                'house_flat_no' => $data['house_flat_no'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'address_label' => $data['address_label'] ?? null,
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'notes' => $data['notes'] ?? null,
                'service_amount' => $totalServiceAmount,
                'discount_amount' => $discountAmount,
                'surge_amount' => $surgeAmount,
                'surge_multiplier' => $surgeMultiplier,
                'tax_amount' => 0.00,
                'total_amount' => $totalAmount,
                'payment_mode' => $data['payment_mode'],
                'payment_status' => ($data['payment_mode'] === 'wallet' || $totalAmount <= 0) ? 'paid' : 'pending',
                'start_otp' => $startOtp,
                'coupon_id' => $appliedCoupon?->id,
                'coupon_code' => $appliedCoupon?->code,
            ]);

            if ($appliedCoupon) {
                $appliedCoupon->incrementUsage();
            }

            foreach ($preparedItems as $item) {
                $booking->items()->create($item);
            }

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'changed_by' => $user->id,
                    'notes' => "Booking created with payment mode: {$data['payment_mode']}",
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Could not create booking status log: '.$logEx->getMessage());
            }

            if ($data['payment_mode'] === 'wallet' && $totalAmount > 0) {
                $user->decrement('wallet_balance', $totalAmount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $totalAmount,
                    'type' => 'debit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Payment for booking #{$booking->booking_number} ({$primaryService->name})",
                    'reference_type' => 'booking',
                    'reference_id' => (string) $booking->id,
                ]);

                Payment::create([
                    'transaction_id' => 'WLT_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'type' => 'booking_payment',
                    'method' => 'wallet',
                    'amount' => $totalAmount,
                    'net_amount' => $totalAmount,
                    'status' => 'successful',
                    'metadata' => ['service' => $primaryService->name, 'items_count' => count($preparedItems)],
                ]);
            }

            // Dispatch offers immediately for cash, wallet, or 100% coupon (₹0); online payments > ₹0 dispatch upon verification
            $requiresPayment = $data['payment_mode'] === 'online' && $totalAmount > 0;
            if (! $requiresPayment) {
                $this->bookingDispatchService->dispatchOffers($booking);
            }

            DB::commit();

            return response()->json([
                'message' => 'Booking created successfully',
                'booking' => $booking->load(['service.category', 'items.service', 'provider']),
                'requires_payment' => $requiresPayment,
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('API Booking creation failed: '.$e->getMessage());

            return response()->json([
                'message' => 'Failed to create booking: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get booking details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['service.category', 'items.service', 'addons.requester', 'addons.actioner', 'provider', 'statusLogs.user', 'payments', 'review'])
            ->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized access to booking'], 403);
        }

        if ($booking->customer_id === $user->id || config('app.debug', false)) {
            $booking->makeVisible('start_otp');
        }

        if ($booking->provider) {
            $booking->provider->masked_phone = $booking->provider->maskedPhone();
        }
        if ($booking->customer) {
            $booking->customer->masked_phone = $booking->customer->maskedPhone();
        }

        return response()->json([
            'booking' => $booking,
        ]);
    }

    /**
     * Cancel an existing booking.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->customer_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (! $booking->canBeCancelled()) {
            return response()->json([
                'message' => 'This booking cannot be cancelled in its current state.',
            ], 422);
        }

        $reason = $request->input('reason', 'Cancelled by customer');

        DB::beginTransaction();
        try {
            $oldStatus = $booking->status;
            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $oldStatus,
                    'to_status' => 'cancelled',
                    'changed_by' => $user->id,
                    'notes' => $reason,
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Could not log booking cancellation: '.$logEx->getMessage());
            }

            BookingOffer::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            // Refund if paid
            if ($booking->isPaid()) {
                $user->increment('wallet_balance', $booking->total_amount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $booking->total_amount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Refund for cancelled booking #{$booking->booking_number}",
                    'reference_type' => 'refund',
                    'reference_id' => (string) $booking->id,
                ]);

                $booking->update(['payment_status' => 'refunded']);
            }

            DB::commit();

            return response()->json([
                'message' => 'Booking cancelled successfully',
                'booking' => $booking->fresh(['service', 'provider']),
            ]);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to cancel booking: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Self-serve reschedule of an active booking by customer.
     */
    public function reschedule(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['service', 'provider'])->findOrFail($id);

        if ($booking->customer_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (! $booking->canBeRescheduled()) {
            return response()->json([
                'message' => 'This booking cannot be rescheduled in its current state (already in progress or completed).',
            ], 422);
        }

        $data = $request->validate([
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['nullable', 'string'],
            'time_slot' => ['nullable', 'string', 'max:50'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $timeString = $data['scheduled_time'] ?? (explode(' - ', $data['time_slot'] ?? '10:00 - 12:00')[0] ?? '10:00');
        $newScheduledAt = Carbon::parse($data['scheduled_date'].' '.$timeString);
        $oldScheduledAt = $booking->scheduled_at ? $booking->scheduled_at->format('d M, h:i A') : 'N/A';

        DB::beginTransaction();
        try {
            $booking->update([
                'scheduled_at' => $newScheduledAt,
                'time_slot' => $data['time_slot'] ?? $booking->time_slot ?? '10:00 - 12:00',
                'rescheduled_at' => now(),
                'reschedule_count' => (int) $booking->reschedule_count + 1,
                'reschedule_reason' => $data['reason'] ?? 'Customer self-serve reschedule',
            ]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'from_status' => $booking->status,
                'to_status' => $booking->status,
                'changed_by' => $user->id,
                'notes' => "Booking rescheduled from {$oldScheduledAt} to {$newScheduledAt->format('d M, h:i A')}. Reason: ".($data['reason'] ?? 'Customer self-serve reschedule'),
            ]);

            if ($booking->provider) {
                $this->notificationService->sendPushNotification(
                    $booking->provider,
                    'Job Rescheduled 🗓️',
                    "Customer rescheduled booking #{$booking->booking_number} to {$newScheduledAt->format('d M, h:i A')}.",
                    ['booking_id' => $booking->id, 'type' => 'booking_rescheduled']
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Booking rescheduled successfully to '.$newScheduledAt->format('D, d M Y h:i A'),
                'booking' => $booking->fresh(['service', 'provider']),
            ]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Failed to reschedule: '.$e->getMessage()], 500);
        }
    }

    /**
     * Trigger in-service SOS emergency safety alert.
     */
    public function triggerSos(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['customer', 'provider'])->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'alert_type' => ['nullable', 'in:emergency,suspicious_activity,medical,harassment'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $userRole = $user->id === $booking->customer_id ? 'customer' : ($user->id === $booking->provider_id ? 'provider' : 'admin');

        $sos = BookingSosAlert::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'user_role' => $userRole,
            'latitude' => $data['latitude'] ?? $booking->latitude,
            'longitude' => $data['longitude'] ?? $booking->longitude,
            'alert_type' => $data['alert_type'] ?? 'emergency',
            'status' => 'triggered',
            'admin_notes' => $data['notes'] ?? 'In-app SOS Shield triggered by '.$user->name,
        ]);

        // Send high-priority alert notification
        $recipient = $userRole === 'customer' ? $booking->provider : $booking->customer;
        if ($recipient) {
            $this->notificationService->sendPushNotification(
                $recipient,
                '🚨 Safety Alert Notice',
                "A safety alert was triggered for booking #{$booking->booking_number}. Stand by for safety verification.",
                ['booking_id' => $booking->id, 'type' => 'sos_alert', 'sos_id' => $sos->id]
            );
        }

        Log::critical("🚨 EMERGENCY SOS TRIGGERED: Booking #{$booking->booking_number} by User #{$user->id} ({$user->name}). Lat: {$sos->latitude}, Lng: {$sos->longitude}");

        return response()->json([
            'message' => 'Emergency SOS alert recorded. Safety desk and emergency dispatch notified.',
            'sos_alert' => $sos,
            'emergency_contacts' => [
                'police' => '112',
                'ambulance' => '108',
                'women_helpline' => '1091',
                'safety_desk' => '1800-SAKHI-SAFE',
            ],
        ], 201);
    }

    /**
     * Submit a customer review for a completed booking.
     */
    public function review(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['message' => 'Reviews can only be submitted for completed bookings.'], 422);
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            return response()->json(['message' => 'You have already reviewed this booking.'], 422);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'tip_amount' => ['nullable', 'numeric', 'min:0', 'max:5000'],
        ]);

        $tipAmount = isset($data['tip_amount']) ? (float) $data['tip_amount'] : 0.00;

        DB::beginTransaction();
        try {
            $review = Review::create([
                'booking_id' => $booking->id,
                'customer_id' => $user->id,
                'provider_id' => $booking->provider_id,
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
                'tip_amount' => $tipAmount,
            ]);

            if ($tipAmount > 0 && $booking->provider) {
                $booking->update([
                    'tip_amount' => $tipAmount,
                    'tip_payment_status' => 'paid',
                ]);

                $booking->provider->increment('wallet_balance', $tipAmount);
                $newBalance = (float) $booking->provider->fresh()->wallet_balance;

                WalletTransaction::create([
                    'user_id' => $booking->provider_id,
                    'amount' => $tipAmount,
                    'balance_after' => $newBalance,
                    'type' => 'credit',
                    'reference_type' => 'customer_tip',
                    'reference_id' => $booking->id,
                    'description' => "Customer tip for Booking #{$booking->booking_number}",
                ]);

                $this->notificationService->sendPushNotification(
                    $booking->provider,
                    'You received a Tip! 🎉',
                    "Customer added a tip of ₹{$tipAmount} for booking #{$booking->booking_number}!",
                    ['booking_id' => $booking->id, 'type' => 'tip_received', 'tip_amount' => $tipAmount]
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Review submitted successfully',
                'review' => $review,
                'tip_amount' => $tipAmount,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Review submission error: '.$e->getMessage());

            return response()->json(['message' => 'Failed to submit review: '.$e->getMessage()], 500);
        }
    }

    /**
     * Get real-time chat messages for a booking.
     */
    public function getMessages(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['customer', 'provider'])->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized access to booking chat.'], 403);
        }

        // Auto-mark incoming unread messages as read
        BookingMessage::where('booking_id', $booking->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        $messages = BookingMessage::where('booking_id', $booking->id)
            ->with(['sender:id,name,role,avatar,phone'])
            ->orderBy('created_at', 'asc')
            ->get();

        $unreadCount = BookingMessage::where('booking_id', $booking->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'status' => $booking->status,
            'current_user_id' => $user->id,
            'customer' => [
                'id' => $booking->customer?->id,
                'name' => $booking->customer?->name,
                'avatar' => $booking->customer?->avatar,
            ],
            'provider' => [
                'id' => $booking->provider?->id,
                'name' => $booking->provider?->name,
                'avatar' => $booking->provider?->avatar,
            ],
            'unread_count' => $unreadCount,
            'messages' => $messages,
        ]);
    }

    /**
     * Send a real-time message or quick action chip in booking chat.
     */
    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['customer', 'provider'])->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized access to booking chat.'], 403);
        }

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:1000'],
            'quick_action' => ['nullable', 'string', 'max:50'],
        ]);

        $messageText = trim($data['message'] ?? '');
        $quickAction = trim($data['quick_action'] ?? '');

        if ($messageText === '' && $quickAction === '') {
            return response()->json(['message' => 'Please provide a message or select a quick action.'], 422);
        }

        if ($messageText === '' && $quickAction !== '') {
            $quickLabels = [
                'at_home' => '🏠 I am at home',
                'ring_bell' => '🔔 Please ring the bell twice',
                'call_at_gate' => '📞 Please call when you reach the gate',
                'take_lift' => '🛗 Take the lift to flat',
                'wait_5_mins' => '⏳ Please wait 5 minutes, almost ready',
                'reached_gate' => '🚪 I have reached the gate / security',
                'arriving_soon' => '🛵 On my way, arriving in 5 minutes',
                'confirm_flat' => '🏢 Please confirm building and flat number',
                'waiting_outside' => '👋 Waiting outside door',
            ];
            $messageText = $quickLabels[$quickAction] ?? str_replace('_', ' ', ucfirst($quickAction));
        }

        $senderRole = $user->id === $booking->customer_id
            ? 'customer'
            : ($user->id === $booking->provider_id ? 'provider' : 'admin');

        $message = BookingMessage::create([
            'booking_id' => $booking->id,
            'sender_id' => $user->id,
            'sender_role' => $senderRole,
            'message' => $messageText,
            'quick_action' => $quickAction ?: null,
            'is_read' => false,
        ]);

        // Send push notification to recipient
        $recipient = $senderRole === 'customer' ? $booking->provider : $booking->customer;
        if ($recipient) {
            $this->notificationService->sendPushNotification(
                $recipient,
                "New message from {$user->name}",
                $messageText,
                ['booking_id' => $booking->id, 'type' => 'chat_message', 'message_id' => $message->id]
            );
        }

        return response()->json([
            'message' => 'Message sent successfully',
            'chat_message' => $message->load('sender:id,name,role,avatar,phone'),
        ], 201);
    }

    /**
     * Mark all unread messages as read for a booking.
     */
    public function markMessagesRead(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        BookingMessage::where('booking_id', $booking->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json(['message' => 'Messages marked as read']);
    }

    /**
     * Get all addons for a booking.
     */
    public function getAddons(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $addons = BookingAddon::where('booking_id', $booking->id)
            ->with(['requester', 'actioner'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'booking_id' => $booking->id,
            'total_amount' => $booking->total_amount,
            'addons' => $addons,
        ]);
    }

    /**
     * Customer responds (Approve/Reject) to an extra scope/part request.
     */
    public function respondAddon(Request $request, int $id, int $addonId): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->customer_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only the customer can approve or reject extra charges.'], 403);
        }

        $addon = BookingAddon::where('booking_id', $booking->id)->where('id', $addonId)->firstOrFail();

        if (! $addon->isPending()) {
            return response()->json([
                'message' => "This add-on request has already been {$addon->status}.",
            ], 422);
        }

        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::beginTransaction();
        try {
            if ($data['action'] === 'approve') {
                $addon->update([
                    'status' => 'approved',
                    'actioned_by' => $user->id,
                    'actioned_at' => now(),
                ]);

                // Update booking total amount
                $booking->increment('total_amount', (float) $addon->amount);
                $booking->increment('service_amount', (float) $addon->amount);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $booking->status,
                    'changed_by' => $user->id,
                    'notes' => "Customer approved extra scope: {$addon->title} (+Rs.{$addon->amount})",
                ]);

                $this->notificationService->notifyAddonResponded($booking, $addon->title, 'approved');

                DB::commit();

                return response()->json([
                    'message' => "Add-on '{$addon->title}' approved. Booking total updated.",
                    'addon' => $addon->fresh(['requester', 'actioner']),
                    'new_total_amount' => $booking->fresh()->total_amount,
                ]);
            } else {
                $addon->update([
                    'status' => 'rejected',
                    'actioned_by' => $user->id,
                    'actioned_at' => now(),
                    'rejection_reason' => $data['rejection_reason'] ?? 'Declined by customer',
                ]);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $booking->status,
                    'changed_by' => $user->id,
                    'notes' => "Customer declined extra scope: {$addon->title}",
                ]);

                $this->notificationService->notifyAddonResponded($booking, $addon->title, 'rejected');

                DB::commit();

                return response()->json([
                    'message' => "Add-on '{$addon->title}' declined.",
                    'addon' => $addon->fresh(['requester', 'actioner']),
                    'new_total_amount' => $booking->total_amount,
                ]);
            }
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Failed to process addon response: '.$e->getMessage()], 500);
        }
    }

    /**
     * Get live tracking telemetry for a booking (technician location, ETA, distance, navigation).
     */
    public function tracking(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['service.category', 'provider', 'customer', 'statusLogs.user'])
            ->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized access to booking tracking'], 403);
        }

        if ($booking->customer_id === $user->id || config('app.debug', false)) {
            $booking->makeVisible('start_otp');
        }

        $provider = $booking->provider;
        $technicianLat = $booking->technician_lat ?? $provider?->current_lat ?? 23.0305;
        $technicianLng = $booking->technician_lng ?? $provider?->current_lng ?? 72.5178;

        $customerLat = $booking->latitude ?? 23.0225;
        $customerLng = $booking->longitude ?? 72.5714;

        $distanceKm = $booking->distance_km;
        $etaMinutes = $booking->eta_minutes;

        if (($distanceKm === null || $etaMinutes === null) && $technicianLat && $technicianLng) {
            $distanceKm = round($this->calculateHaversineDistance((float) $technicianLat, (float) $technicianLng, (float) $customerLat, (float) $customerLng), 2);
            $etaMinutes = max(1, (int) round(($distanceKm / 25) * 60));
        }

        $destQuery = ($booking->latitude && $booking->longitude)
            ? "{$booking->latitude},{$booking->longitude}"
            : urlencode("{$booking->address}, {$booking->city}");

        $navigationUrl = "https://www.google.com/maps/dir/?api=1&destination={$destQuery}";

        return response()->json([
            'booking' => $booking,
            'technician' => $provider ? [
                'id' => $provider->id,
                'name' => $provider->name,
                'phone' => $provider->phone,
                'avatar' => $provider->avatar,
                'is_online' => (bool) $provider->is_online,
                'current_lat' => (float) $technicianLat,
                'current_lng' => (float) $technicianLng,
                'last_active_at' => $provider->last_active_at,
            ] : null,
            'telematics' => [
                'technician_lat' => (float) $technicianLat,
                'technician_lng' => (float) $technicianLng,
                'customer_lat' => (float) $customerLat,
                'customer_lng' => (float) $customerLng,
                'distance_km' => (float) $distanceKm,
                'distance_travelled_km' => (float) ($booking->distance_travelled_km ?? 0.0),
                'route_coordinates' => $booking->breadcrumbs()->latest('id')->take(60)->get()->reverse()->map(fn ($b) => [(float) $b->latitude, (float) $b->longitude])->values(),
                'eta_minutes' => (int) $etaMinutes,
                'status' => $booking->status,
                'navigation_url' => $navigationUrl,
            ],
        ]);
    }

    protected function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Claim 30-day free rework warranty on a completed booking.
     */
    public function claimWarranty(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with('service')->findOrFail($id);

        if ($booking->customer_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access to this booking.'], 403);
        }

        if (! $booking->isWarrantyActive()) {
            return response()->json([
                'message' => 'Warranty is expired, not applicable, or has already been claimed for this booking.',
            ], 422);
        }

        $data = $request->validate([
            'revisit_reason' => ['required', 'string', 'min:5', 'max:500'],
            'scheduled_date' => ['nullable', 'date', 'after_or_equal:today'],
            'time_slot' => ['nullable', 'string', 'max:50'],
        ]);

        DB::beginTransaction();
        try {
            $booking->update([
                'warranty_status' => 'claimed',
            ]);

            $scheduledAt = ! empty($data['scheduled_date'])
                ? Carbon::parse($data['scheduled_date'].' 10:00:00')
                : now()->addDay()->setTime(10, 0);

            $startOtp = (string) mt_rand(1000, 9999);
            $revisitNumber = 'REV-'.strtoupper(substr(uniqid(), -6));

            $revisitBooking = Booking::create([
                'booking_number' => $revisitNumber,
                'customer_id' => $user->id,
                'provider_id' => $booking->provider_id,
                'service_id' => $booking->service_id,
                'parent_booking_id' => $booking->id,
                'is_revisit' => true,
                'revisit_reason' => $data['revisit_reason'],
                'status' => $booking->provider_id ? 'accepted' : 'pending',
                'scheduled_at' => $scheduledAt,
                'time_slot' => $data['time_slot'] ?? $booking->time_slot ?? '10:00 - 12:00',
                'address' => $booking->address,
                'house_flat_no' => $booking->house_flat_no,
                'landmark' => $booking->landmark,
                'address_label' => $booking->address_label,
                'city' => $booking->city,
                'state' => $booking->state,
                'pincode' => $booking->pincode,
                'latitude' => $booking->latitude,
                'longitude' => $booking->longitude,
                'notes' => 'Free 30-Day Warranty Revisit: '.$data['revisit_reason'],
                'service_amount' => 0.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'total_amount' => 0.00,
                'payment_mode' => 'cash',
                'payment_status' => 'paid',
                'start_otp' => $startOtp,
                'warranty_status' => 'not_applicable',
            ]);

            BookingStatusLog::create([
                'booking_id' => $revisitBooking->id,
                'from_status' => null,
                'to_status' => $revisitBooking->status,
                'changed_by' => $user->id,
                'notes' => "Warranty revisit booking booked against #{$booking->booking_number}. Reason: {$data['revisit_reason']}",
            ]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'from_status' => $booking->status,
                'to_status' => $booking->status,
                'changed_by' => $user->id,
                'notes' => "30-Day Free Warranty claimed. Revisit booking #{$revisitBooking->booking_number} created.",
            ]);

            if ($booking->provider) {
                $this->notificationService->sendPushNotification(
                    $booking->provider,
                    'Free Warranty Revisit Scheduled',
                    "Customer requested a warranty revisit for booking #{$booking->booking_number}. Check job details.",
                    ['booking_id' => $revisitBooking->id, 'type' => 'warranty_revisit']
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Free 30-day warranty revisit booking created successfully.',
                'booking' => $booking->fresh(),
                'revisit_booking' => $revisitBooking->load(['service', 'provider']),
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Warranty claim error: '.$e->getMessage());

            return response()->json(['message' => 'Failed to process warranty claim: '.$e->getMessage()], 500);
        }
    }

    /**
     * Get official B2C GST Tax Invoice data for a booking.
     */
    public function invoice(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['items', 'service', 'customer', 'provider'])->findOrFail($id);

        if ($booking->customer_id !== $user->id && $booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized access to invoice.'], 403);
        }

        $invoice = $this->invoiceService->getInvoiceData($booking);

        return response()->json([
            'invoice' => $invoice,
        ]);
    }

    /**
     * Initiate a privacy-preserving call session with virtual number masking.
     */
    public function initiateCall(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['customer', 'provider'])->findOrFail($id);

        try {
            $session = $this->callPrivacyService->initiateCallSession($booking, $user);
            $receiver = $user->id === $booking->customer_id ? $booking->provider : $booking->customer;

            return response()->json([
                'message' => 'Secure call session established.',
                'call_session_id' => $session->id,
                'channel_name' => $session->channel_name,
                'call_token' => $session->call_token,
                'virtual_bridge_number' => $session->virtual_bridge_number,
                'recipient' => [
                    'name' => $receiver->name,
                    'masked_phone' => $receiver->maskedPhone(),
                    'role' => $receiver->role,
                ],
                'dial_intent_url' => "tel:{$session->virtual_bridge_number}",
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Terminate an active call session.
     */
    public function endCall(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'call_session_id' => ['required', 'exists:call_sessions,id'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
        ]);

        $session = CallSession::findOrFail($data['call_session_id']);
        $this->callPrivacyService->endCallSession($session, (int) ($data['duration_seconds'] ?? 0));

        return response()->json([
            'message' => 'Call session ended.',
            'duration_seconds' => $session->duration_seconds,
        ]);
    }
}
