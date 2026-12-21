<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSubscription;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    /**
     * List authenticated customer's recurring service subscriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ServiceSubscription::with(['service.category', 'provider:id,name,phone,avatar'])
            ->where('customer_id', $user->id);

        $tab = $request->query('status', 'all');
        if ($tab === 'active') {
            $query->whereIn('status', ['active', 'paused']);
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $subscriptions = $query->latest()->get();

        $counts = [
            'all' => ServiceSubscription::where('customer_id', $user->id)->count(),
            'active' => ServiceSubscription::where('customer_id', $user->id)->whereIn('status', ['active', 'paused'])->count(),
            'completed' => ServiceSubscription::where('customer_id', $user->id)->where('status', 'completed')->count(),
            'cancelled' => ServiceSubscription::where('customer_id', $user->id)->where('status', 'cancelled')->count(),
        ];

        return response()->json([
            'counts' => $counts,
            'tab' => $tab,
            'subscriptions' => $subscriptions,
        ]);
    }

    /**
     * Get instant pricing quote for recurring service frequencies.
     */
    public function quote(Request $request, int $serviceId): JsonResponse
    {
        $service = Service::with('category')->findOrFail($serviceId);

        $frequency = $request->query('frequency', 'weekly');
        $visits = (int) $request->query('visits', match ($frequency) {
            'weekly' => 4,
            'biweekly' => 2,
            'monthly' => 1,
            'custom' => 4,
            default => 4,
        });

        $quote = $service->calculateSubscriptionPrice($frequency, $visits);

        return response()->json([
            'service' => $service,
            'frequency' => $frequency,
            'quote' => $quote,
            'available_frequencies' => [
                [
                    'key' => 'weekly',
                    'label' => 'Weekly Service',
                    'description' => '4 visits per month (1 visit every week)',
                    'discount_percentage' => $service->getSubscriptionDiscount('weekly'),
                    'popular' => true,
                ],
                [
                    'key' => 'biweekly',
                    'label' => 'Bi-Weekly Service',
                    'description' => '2 visits per month (every 2 weeks)',
                    'discount_percentage' => $service->getSubscriptionDiscount('biweekly'),
                    'popular' => false,
                ],
                [
                    'key' => 'monthly',
                    'label' => 'Monthly Deep Service',
                    'description' => '1 comprehensive visit each month',
                    'discount_percentage' => $service->getSubscriptionDiscount('monthly'),
                    'popular' => false,
                ],
                [
                    'key' => 'custom',
                    'label' => 'Custom Days Schedule',
                    'description' => 'Select specific days of the week (e.g. Mon, Wed, Fri)',
                    'discount_percentage' => $service->getSubscriptionDiscount('custom'),
                    'popular' => false,
                ],
            ],
        ]);
    }

    /**
     * Create a recurring service subscription and schedule the first visit.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'frequency' => ['required', 'in:weekly,biweekly,monthly,custom'],
            'custom_days' => ['nullable', 'array'],
            'custom_days.*' => ['string'],
            'starts_at' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', 'string'],
            'address' => ['required', 'string', 'max:500'],
            'house_flat_no' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'address_label' => ['nullable', 'string', 'in:home,work,other'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'payment_mode' => ['required', 'in:cash,wallet,online'],
            'total_visits_planned' => ['nullable', 'integer', 'min:1', 'max:52'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $service = Service::findOrFail($data['service_id']);

        $frequency = $data['frequency'];
        $defaultVisits = match ($frequency) {
            'weekly' => 4,
            'biweekly' => 2,
            'monthly' => 1,
            'custom' => ! empty($data['custom_days']) ? count($data['custom_days']) * 4 : 4,
            default => 4,
        };

        $visitsPlanned = $data['total_visits_planned'] ?? $defaultVisits;
        $quote = $service->calculateSubscriptionPrice($frequency, $visitsPlanned);

        // Wallet payment verification
        if ($data['payment_mode'] === 'wallet') {
            if ($user->wallet_balance < $quote['total_amount']) {
                return response()->json([
                    'message' => 'Insufficient wallet balance for subscription. Required: ₹'.$quote['total_amount'].', Available: ₹'.$user->wallet_balance,
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $startDate = Carbon::parse($data['starts_at'])->setTime(10, 0, 0);

            $subscription = ServiceSubscription::create([
                'subscription_number' => 'SUB-'.strtoupper(Str::random(8)),
                'customer_id' => $user->id,
                'provider_id' => null, // pooled or assigned on dispatch
                'service_id' => $service->id,
                'frequency' => $frequency,
                'custom_days' => $data['custom_days'] ?? null,
                'time_slot' => $data['time_slot'],
                'address' => $data['address'],
                'house_flat_no' => $data['house_flat_no'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'address_label' => $data['address_label'] ?? 'home',
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'starts_at' => $startDate,
                'ends_at' => $startDate->copy()->addMonths(match ($frequency) {
                    'monthly' => $visitsPlanned,
                    default => ceil($visitsPlanned / 4),
                }),
                'next_visit_date' => $startDate,
                'price_per_visit' => $quote['price_per_visit'],
                'discount_percentage' => $quote['discount_percentage'],
                'total_visits_planned' => $visitsPlanned,
                'total_visits_completed' => 0,
                'total_amount' => $quote['total_amount'],
                'status' => 'active',
                'payment_mode' => $data['payment_mode'],
                'payment_status' => $data['payment_mode'] === 'wallet' ? 'paid' : 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            // Deduct wallet if applicable
            if ($data['payment_mode'] === 'wallet') {
                $user->decrement('wallet_balance', $quote['total_amount']);
                WalletTransaction::create([
                    'user_id' => $user->id,
                    'type' => 'debit',
                    'amount' => $quote['total_amount'],
                    'balance_after' => $user->fresh()->wallet_balance,
                    'description' => "Recurring Subscription #{$subscription->subscription_number} for {$service->name}",
                    'reference_type' => 'subscription',
                    'reference_id' => $subscription->id,
                ]);
            }

            // Immediately schedule the 1st visit
            $firstBooking = $subscription->generateNextBookingVisit();

            DB::commit();

            return response()->json([
                'message' => 'Subscription created successfully and 1st visit scheduled!',
                'subscription' => $subscription->load(['service', 'bookings']),
                'first_booking' => $firstBooking,
                'first_visit_booking' => $firstBooking,
            ], 201);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Could not create recurring subscription: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Show single recurring subscription details with visits schedule.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $subscription = ServiceSubscription::with([
            'service.category',
            'provider:id,name,phone,avatar',
            'bookings' => fn ($q) => $q->with('provider:id,name,phone')->latest('scheduled_at'),
        ])->where('customer_id', $user->id)->findOrFail($id);

        return response()->json([
            'subscription' => $subscription,
            'upcoming_visits_count' => max(0, $subscription->total_visits_planned - $subscription->total_visits_completed),
            'progress_percentage' => $subscription->total_visits_planned > 0
                ? round(($subscription->total_visits_completed / $subscription->total_visits_planned) * 100)
                : 0,
        ]);
    }

    /**
     * Pause an active recurring subscription.
     */
    public function pause(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $subscription = ServiceSubscription::where('customer_id', $user->id)->findOrFail($id);

        if (! $subscription->pause()) {
            return response()->json([
                'message' => 'Only active subscriptions can be paused.',
            ], 422);
        }

        // Cancel any pending unaccepted bookings for this subscription
        Booking::where('service_subscription_id', $subscription->id)
            ->whereIn('status', ['pending', 'offer_sent'])
            ->update([
                'status' => 'cancelled',
                'cancellation_reason' => 'Subscription paused by customer',
                'cancelled_at' => now(),
            ]);

        return response()->json([
            'message' => 'Subscription paused successfully. Recurring visits temporarily halted.',
            'subscription' => $subscription->fresh(),
        ]);
    }

    /**
     * Resume a paused subscription.
     */
    public function resume(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $subscription = ServiceSubscription::where('customer_id', $user->id)->findOrFail($id);

        if (! $subscription->resume()) {
            return response()->json([
                'message' => 'Only paused subscriptions can be resumed.',
            ], 422);
        }

        return response()->json([
            'message' => 'Subscription resumed successfully! Next recurring visit scheduled.',
            'subscription' => $subscription->fresh(),
        ]);
    }

    /**
     * Cancel an active or paused subscription.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $subscription = ServiceSubscription::where('customer_id', $user->id)->findOrFail($id);

        if (! $subscription->cancel($data['reason'] ?? 'Cancelled by customer')) {
            return response()->json([
                'message' => 'This subscription cannot be cancelled.',
            ], 422);
        }

        // Cancel uncompleted pending child bookings
        Booking::where('service_subscription_id', $subscription->id)
            ->whereIn('status', ['pending', 'offer_sent', 'accepted'])
            ->update([
                'status' => 'cancelled',
                'cancellation_reason' => 'Subscription cancelled by customer: '.($data['reason'] ?? 'No reason provided'),
                'cancelled_at' => now(),
            ]);

        return response()->json([
            'message' => 'Subscription cancelled successfully.',
            'subscription' => $subscription->fresh(),
        ]);
    }
}
