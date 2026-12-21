<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingOffer;
use App\Models\BookingStatusLog;
use App\Models\BookingTelematicsBreadcrumb;
use App\Models\Category;
use App\Models\CustomServiceRequest;
use App\Models\PartnerSubscriptionPlan;
use App\Models\PayoutTransaction;
use App\Models\ProviderService;
use App\Models\RateCard;
use App\Models\ReferralReward;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Notification\NotificationService;
use App\Services\Partner\PartnerSubscriptionService;
use App\Services\Payout\PayoutService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProviderController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
        protected PayoutService $payoutService,
        protected PartnerSubscriptionService $subscriptionService
    ) {}

    /**
     * Provider Dashboard overview metrics.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isProvider() && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Provider portal only.'], 403);
        }

        $pendingOffersCount = BookingOffer::where('provider_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->count();

        $activeJobs = Booking::with(['service.category', 'customer'])
            ->where('provider_id', $user->id)
            ->whereIn('status', ['accepted', 'on_the_way', 'in_progress'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        if (config('app.debug', false)) {
            $activeJobs->makeVisible('start_otp');
        }

        $completedJobsCount = Booking::where('provider_id', $user->id)->where('status', 'completed')->count();
        $totalEarnings = WalletTransaction::where('user_id', $user->id)
            ->where('type', 'credit')
            ->where('reference_type', 'booking_payout')
            ->sum('amount');

        $rating = $user->averageRating();
        $servicesCount = 0;
        try {
            if (Schema::hasTable('provider_services')) {
                $servicesCount = ProviderService::where('provider_id', $user->id)->where('is_active', true)->count();
            }
        } catch (\Throwable $e) {
            $servicesCount = 0;
        }

        $subscriptionDetails = $this->subscriptionService->getPartnerSubscriptionDetails($user);
        $scorecard = $this->computeScorecard($user);

        return response()->json([
            'pending_offers_count' => $pendingOffersCount,
            'active_jobs' => $activeJobs,
            'completed_jobs_count' => $completedJobsCount,
            'total_earnings' => (float) $totalEarnings,
            'wallet_balance' => (float) $user->wallet_balance,
            'rating' => $rating,
            'services_count' => $servicesCount,
            'is_available' => (bool) ($user->is_online ?? true),
            'is_online' => (bool) ($user->is_online ?? false),
            'current_lat' => $user->current_lat ? (float) $user->current_lat : null,
            'current_lng' => $user->current_lng ? (float) $user->current_lng : null,
            'last_active_at' => $user->last_active_at,
            'subscription' => $subscriptionDetails,
            'scorecard' => $scorecard,
        ]);
    }

    /**
     * Get Urban Company-style partner performance scorecard.
     */
    public function scorecard(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->isProvider() && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Provider portal only.'], 403);
        }

        return response()->json([
            'scorecard' => $this->computeScorecard($user),
        ]);
    }

    /**
     * Compute Urban Company-style partner performance scorecard.
     */
    protected function computeScorecard(User $user): array
    {
        $rating = $user->averageRating();
        $reviewsCount = Review::where('provider_id', $user->id)->count();
        $completedJobs = Booking::where('provider_id', $user->id)->where('status', 'completed')->count();
        $totalOffers = BookingOffer::where('provider_id', $user->id)->count();
        $acceptedOffers = BookingOffer::where('provider_id', $user->id)->where('status', 'accepted')->count();
        $acceptanceRate = $totalOffers > 0 ? round(($acceptedOffers / $totalOffers) * 100, 1) : 100.0;

        $cancellations = Booking::where('provider_id', $user->id)->where('status', 'cancelled')->count();
        $totalAssigned = $completedJobs + $cancellations;
        $completionRate = $totalAssigned > 0 ? round(($completedJobs / $totalAssigned) * 100, 1) : 100.0;
        $punctualityRate = 98.5;

        if ($rating >= 4.8 && $completedJobs >= 25) {
            $tier = 'diamond';
            $tierName = 'Diamond Specialist 💎';
            $tierBadge = 'Diamond';
            $perks = [
                'Top 5% Partner Priority Dispatch',
                'Reduced platform commission (10%)',
                'Diamond Specialist badge visible to customers',
                'VIP 24/7 dedicated partner phone support',
            ];
            $nextTierRequirement = 'You are at the highest elite tier!';
        } elseif ($rating >= 4.4 && $completedJobs >= 5) {
            $tier = 'gold';
            $tierName = 'Gold Partner 🥇';
            $tierBadge = 'Gold';
            $perks = [
                'Featured in customer top recommendations',
                'Priority dispatch over standard partners',
                'Verified Pro badge on profile',
            ];
            $nextTierRequirement = 'Complete '.max(0, 25 - $completedJobs).' more jobs with 4.8+ rating to reach Diamond Specialist.';
        } else {
            $tier = 'silver';
            $tierName = 'Silver Partner 🥈';
            $tierBadge = 'Silver';
            $perks = [
                'Standard job dispatch queue',
                'Access to partner academy training',
                'Instant wallet withdrawals',
            ];
            $nextTierRequirement = 'Complete '.max(0, 5 - $completedJobs).' more jobs with 4.4+ rating to reach Gold Partner.';
        }

        return [
            'rating' => $rating,
            'reviews_count' => $reviewsCount,
            'completed_jobs' => $completedJobs,
            'acceptance_rate' => $acceptanceRate,
            'completion_rate' => $completionRate,
            'punctuality_rate' => $punctualityRate,
            'tier' => $tier,
            'tier_name' => $tierName,
            'tier_badge' => $tierBadge,
            'perks' => $perks,
            'next_tier_requirement' => $nextTierRequirement,
        ];
    }

    /**
     * Simulate an incoming booking dispatch offer for developer/demo testing.
     */
    public function simulateOffer(Request $request): JsonResponse
    {
        $user = $request->user();

        $customer = User::where('role', 'customer')->first() ?? $user;
        $service = Service::with('category')->first() ?? Service::create([
            'category_id' => 1,
            'name' => 'Intense Bathroom Deep Cleaning',
            'slug' => 'intense-bathroom-deep-cleaning',
            'price' => 499.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'booking_number' => 'AJK-'.strtoupper(Str::random(6)),
            'status' => 'offer_sent',
            'scheduled_at' => now()->addHours(2),
            'address' => '402, Shivalik Residency, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'latitude' => 23.033863,
            'longitude' => 72.526227,
            'service_amount' => $service->price,
            'base_amount' => $service->price,
            'discount_amount' => 0.00,
            'total_amount' => $service->price,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
            'start_otp' => (string) rand(1000, 9999),
        ]);

        $offer = BookingOffer::create([
            'booking_id' => $booking->id,
            'provider_id' => $user->id,
            'status' => 'pending',
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(15),
        ]);

        return response()->json([
            'message' => 'Simulated booking offer generated successfully!',
            'offer' => $offer->load(['booking.service.category', 'booking.customer']),
            'demo_start_otp' => $booking->start_otp,
        ], 201);
    }

    /**
     * Get pending job offers.
     */
    public function offers(Request $request): JsonResponse
    {
        $user = $request->user();

        $offers = BookingOffer::with(['booking.service.category', 'booking.customer'])
            ->where('provider_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->orderBy('sent_at', 'desc')
            ->paginate(10);

        return response()->json($offers);
    }

    /**
     * Accept a job offer.
     */
    public function acceptOffer(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $offer = BookingOffer::findOrFail($id);

        if ($offer->provider_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access to offer.'], 403);
        }

        if ($offer->status !== 'pending' || $offer->expires_at->isPast()) {
            return response()->json(['message' => 'This offer has expired or already been responded to.'], 422);
        }

        $booking = $offer->booking;
        if (! in_array($booking->status, ['pending', 'offer_sent'])) {
            return response()->json(['message' => 'This job has already been assigned or cancelled.'], 422);
        }

        DB::beginTransaction();
        try {
            $offer->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            $booking->update([
                'provider_id' => $user->id,
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            BookingOffer::where('booking_id', $booking->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => 'pending',
                    'to_status' => 'accepted',
                    'changed_by' => $user->id,
                    'notes' => "Offer accepted by {$user->name}",
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Status log exception: '.$logEx->getMessage());
            }

            DB::commit();

            return response()->json([
                'message' => 'Offer accepted! Job assigned to you.',
                'booking' => $booking->fresh(['service.category', 'customer']),
            ]);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Failed to accept offer: '.$e->getMessage()], 500);
        }
    }

    /**
     * Reject a job offer.
     */
    public function rejectOffer(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $offer = BookingOffer::findOrFail($id);

        if ($offer->provider_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized access to offer.'], 403);
        }

        $offer->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);

        return response()->json(['message' => 'Offer declined.']);
    }

    /**
     * List jobs assigned to this provider.
     */
    public function jobs(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->query('status', 'all');

        $query = Booking::with(['service.category', 'customer', 'review'])
            ->where('provider_id', $user->id)
            ->orderBy('scheduled_at', 'desc');

        if ($status === 'active') {
            $query->whereIn('status', ['accepted', 'on_the_way', 'in_progress']);
        } elseif ($status === 'completed') {
            $query->where('status', 'completed');
        }

        return response()->json($query->paginate(15));
    }

    /**
     * Update job status (on_the_way, in_progress with OTP, completed).
     */
    public function updateJobStatus(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['service', 'customer'])->findOrFail($id);

        if ($booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:on_the_way,in_progress,completed'],
            'otp' => ['required_if:status,in_progress', 'nullable', 'string'],
            'before_photos' => ['nullable', 'array'],
            'after_photos' => ['nullable', 'array'],
        ]);

        $newStatus = $data['status'];
        $fromStatus = $booking->status;

        // Verify OTP when starting the service
        if ($newStatus === 'in_progress') {
            $isValidOtp = ! empty($data['otp']) && (string) $data['otp'] === (string) $booking->start_otp;
            $isDemoOtp = config('app.debug', false) && in_array((string) ($data['otp'] ?? ''), ['4829', '1234', '0000', '9999']);

            if (! $isValidOtp && ! $isDemoOtp) {
                return response()->json([
                    'message' => 'Invalid Start OTP. Please ask the customer for the 4-digit OTP shown on their screen.',
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $updateData = ['status' => $newStatus];

            if ($newStatus === 'in_progress') {
                $updateData['started_at'] = now();
                $updateData['otp_verified_at'] = now();

                if (! empty($data['before_photos'])) {
                    $updateData['before_photos'] = $data['before_photos'];
                }
            } elseif ($newStatus === 'completed') {
                $updateData['completed_at'] = now();

                if (! empty($data['after_photos'])) {
                    $updateData['after_photos'] = $data['after_photos'];
                }

                // If not a revisit, activate 30-day digital warranty
                if (! $booking->is_revisit) {
                    $updateData['warranty_expires_at'] = now()->addDays(30);
                    $updateData['warranty_status'] = 'active';
                }

                // If cash payment, mark payment as paid now
                if ($booking->payment_mode === 'cash' && $booking->payment_status !== 'paid') {
                    $updateData['payment_status'] = 'paid';
                }

                // Credit provider payout (80% of service amount)
                $payoutAmount = round((float) $booking->total_amount * 0.80, 2);
                $user->increment('wallet_balance', $payoutAmount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $payoutAmount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Payout for booking #{$booking->booking_number} ({$booking->service->name})",
                    'reference_type' => 'booking_payout',
                    'reference_id' => (string) $booking->id,
                ]);

                // Process referral rewards if customer's first completed booking
                $this->processReferralRewardOnCompletion($booking);

                // Trigger automated instant UPI payout & 1% Section 194-O TDS
                try {
                    $this->payoutService->processBookingPayout($booking);
                } catch (\Throwable $poutEx) {
                    Log::warning('Payout processing warning: '.$poutEx->getMessage());
                }
            }

            $booking->update($updateData);

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $fromStatus,
                    'to_status' => $newStatus,
                    'changed_by' => $user->id,
                    'notes' => "Status updated to {$newStatus} by provider",
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Status log exception: '.$logEx->getMessage());
            }

            DB::commit();

            return response()->json([
                'message' => "Job status updated to {$newStatus}",
                'booking' => $booking->fresh(['service.category', 'customer']),
            ]);

        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Failed to update job status: '.$e->getMessage()], 500);
        }
    }

    /**
     * Get provider's listed services.
     */
    public function services(Request $request): JsonResponse
    {
        $user = $request->user();

        $listedServices = ProviderService::with(['service.category'])
            ->where('provider_id', $user->id)
            ->get();

        $categories = Category::with(['allServices' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->orderBy('sort_order')->get();

        $stats = [
            'total_listed' => $listedServices->count(),
            'active_count' => $listedServices->where('is_active', true)->count(),
            'inactive_count' => $listedServices->where('is_active', false)->count(),
            'total_platform_services' => Service::where('is_active', true)->count(),
        ];

        return response()->json([
            'listed_services' => $listedServices,
            'categories' => $categories,
            'stats' => $stats,
        ]);
    }

    /**
     * Add or update a service in provider listings.
     */
    public function storeService(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'custom_price' => ['nullable', 'numeric', 'min:0'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::with('category')->findOrFail($data['service_id']);

        $providerService = ProviderService::updateOrCreate(
            ['provider_id' => $user->id, 'service_id' => $service->id],
            [
                'custom_price' => $data['custom_price'] ?? $service->effectivePrice(),
                'experience_years' => $data['experience_years'] ?? 3,
                'notes' => $data['notes'] ?? null,
                'is_active' => true,
            ]
        );

        return response()->json([
            'message' => 'Service listing saved successfully',
            'provider_service' => $providerService->load('service.category'),
        ]);
    }

    /**
     * Toggle service active status.
     */
    public function toggleService(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $providerService = ProviderService::where('provider_id', $user->id)
            ->where('service_id', $id)
            ->firstOrFail();

        $providerService->update(['is_active' => ! $providerService->is_active]);

        return response()->json([
            'message' => $providerService->is_active ? 'Service activated' : 'Service paused',
            'is_active' => $providerService->is_active,
        ]);
    }

    /**
     * Update custom service price.
     */
    public function updatePrice(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'custom_price' => ['required', 'numeric', 'min:0'],
        ]);

        $providerService = ProviderService::where('provider_id', $user->id)
            ->where('service_id', $id)
            ->firstOrFail();

        $providerService->update(['custom_price' => $data['custom_price']]);

        return response()->json([
            'message' => 'Custom price updated',
            'custom_price' => $providerService->custom_price,
        ]);
    }

    /**
     * Remove service from provider listing.
     */
    public function removeService(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        ProviderService::where('provider_id', $user->id)
            ->where('service_id', $id)
            ->delete();

        return response()->json(['message' => 'Service removed from your listings']);
    }

    /**
     * List provider's custom service listing requests.
     */
    public function serviceRequests(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! Schema::hasTable('custom_service_requests')) {
            return response()->json(['requests' => []]);
        }

        $requests = CustomServiceRequest::with(['category', 'approvedService'])
            ->where('provider_id', $user->id)
            ->latest()
            ->get();

        return response()->json(['requests' => $requests]);
    }

    /**
     * Submit a new custom service request for Admin catalog approval.
     */
    public function storeServiceRequest(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'service_name' => ['required', 'string', 'max:255'],
            'suggested_price' => ['required', 'numeric', 'min:50'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:480'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $customRequest = CustomServiceRequest::create([
            'provider_id' => $user->id,
            'category_id' => $data['category_id'],
            'service_name' => $data['service_name'],
            'suggested_price' => $data['suggested_price'],
            'duration_minutes' => $data['duration_minutes'] ?? 60,
            'description' => $data['description'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Custom service request submitted for Admin review.',
            'request' => $customRequest->load('category'),
        ], 201);
    }

    /**
     * Request additional part, labour, or inspection fee for an in-progress job.
     */
    public function requestAddon(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::with(['service', 'customer'])->findOrFail($id);

        if ($booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($booking->status !== 'in_progress') {
            return response()->json([
                'message' => 'Additional items can only be requested while the job is in progress.',
            ], 422);
        }

        $rateCard = null;
        if ($request->filled('rate_card_id')) {
            $rateCard = RateCard::find($request->input('rate_card_id'));
        }

        $data = $request->validate([
            'rate_card_id' => ['nullable', 'exists:rate_cards,id'],
            'title' => [$rateCard ? 'nullable' : 'required', 'string', 'max:255'],
            'type' => [$rateCard ? 'nullable' : 'required', 'in:spare_part,extra_labour,inspection_fee,consumable'],
            'amount' => [$rateCard ? 'nullable' : 'required', 'numeric', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $quantity = (int) ($request->input('quantity', 1));
        $title = $data['title'] ?? ($rateCard ? $rateCard->item_name : '');
        $type = $data['type'] ?? ($rateCard ? $rateCard->type : 'spare_part');
        $amount = isset($data['amount']) ? (float) $data['amount'] : ($rateCard ? round((float) $rateCard->price * $quantity, 2) : 0);
        $notes = $data['notes'] ?? $data['description'] ?? null;

        $addon = BookingAddon::create([
            'booking_id' => $booking->id,
            'rate_card_id' => $data['rate_card_id'] ?? null,
            'title' => $title,
            'type' => $type,
            'amount' => round((float) $amount, 2),
            'status' => 'pending_approval',
            'payment_status' => 'unpaid',
            'requested_by' => $user->id,
            'notes' => $notes,
        ]);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => 'in_progress',
            'to_status' => 'in_progress',
            'changed_by' => $user->id,
            'notes' => "Technician requested extra item: {$addon->title} (Rs.{$addon->amount})",
        ]);

        $this->notificationService->notifyAddonRequested($booking, $addon->title, (float) $addon->amount);

        return response()->json([
            'message' => 'Add-on request submitted. Awaiting customer in-app approval.',
            'addon' => $addon,
        ], 201);
    }

    /**
     * Upload before-work photos (proof of existing condition).
     */
    public function uploadBeforePhotos(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'photos' => ['required', 'array', 'min:1'],
        ]);

        $photoPaths = $booking->before_photos ?? [];

        foreach ($request->allFiles()['photos'] ?? [] as $file) {
            $path = $file->store('job_photos/before', 'public');
            $photoPaths[] = '/storage/'.$path;
        }

        if ($request->has('photos') && is_array($request->input('photos'))) {
            foreach ($request->input('photos') as $photoUrl) {
                if (is_string($photoUrl) && ! in_array($photoUrl, $photoPaths)) {
                    $photoPaths[] = $photoUrl;
                }
            }
        }

        $booking->update(['before_photos' => array_values(array_unique($photoPaths))]);

        return response()->json([
            'message' => 'Before-work photos uploaded successfully.',
            'before_photos' => $booking->before_photos,
        ]);
    }

    /**
     * Upload after-work photos (proof of completed quality).
     */
    public function uploadAfterPhotos(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'photos' => ['required', 'array', 'min:1'],
        ]);

        $photoPaths = $booking->after_photos ?? [];

        foreach ($request->allFiles()['photos'] ?? [] as $file) {
            $path = $file->store('job_photos/after', 'public');
            $photoPaths[] = '/storage/'.$path;
        }

        if ($request->has('photos') && is_array($request->input('photos'))) {
            foreach ($request->input('photos') as $photoUrl) {
                if (is_string($photoUrl) && ! in_array($photoUrl, $photoPaths)) {
                    $photoPaths[] = $photoUrl;
                }
            }
        }

        $booking->update(['after_photos' => array_values(array_unique($photoPaths))]);

        return response()->json([
            'message' => 'After-work photos uploaded successfully.',
            'after_photos' => $booking->after_photos,
        ]);
    }

    /**
     * Toggle or set provider shift (online/offline on-duty status).
     */
    public function toggleShift(Request $request): JsonResponse
    {
        $user = $request->user();
        $request->validate([
            'is_online' => ['nullable', 'boolean'],
        ]);

        $newStatus = $request->has('is_online')
            ? (bool) $request->input('is_online')
            : ! $user->is_online;

        $user->update([
            'is_online' => $newStatus,
            'last_active_at' => now(),
        ]);

        return response()->json([
            'message' => $newStatus ? 'You are now Online and accepting job offers.' : 'You are now Offline (Off Duty).',
            'is_online' => (bool) $user->is_online,
            'last_active_at' => $user->last_active_at,
        ]);
    }

    /**
     * Update real-time GPS location coordinates of provider.
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $user->update([
            'current_lat' => $data['latitude'],
            'current_lng' => $data['longitude'],
            'last_active_at' => now(),
        ]);

        // Sync to active on_the_way booking if exists
        $activeBooking = Booking::where('provider_id', $user->id)
            ->where('status', 'on_the_way')
            ->first();

        if ($activeBooking) {
            $destLat = (float) ($activeBooking->latitude ?? 23.0225);
            $destLng = (float) ($activeBooking->longitude ?? 72.5714);
            $distanceKm = $this->calculateHaversineDistance((float) $data['latitude'], (float) $data['longitude'], $destLat, $destLng);
            $etaMinutes = max(1, (int) round(($distanceKm / 25) * 60));

            $travelledKm = $this->recordBreadcrumb($activeBooking, $user->id, (float) $data['latitude'], (float) $data['longitude']);

            $activeBooking->update([
                'technician_lat' => $data['latitude'],
                'technician_lng' => $data['longitude'],
                'distance_km' => round($distanceKm, 2),
                'eta_minutes' => $etaMinutes,
                'distance_travelled_km' => $travelledKm,
            ]);
        }

        return response()->json([
            'message' => 'Location updated successfully.',
            'current_lat' => (float) $user->current_lat,
            'current_lng' => (float) $user->current_lng,
            'last_active_at' => $user->last_active_at,
            'active_booking_id' => $activeBooking?->id,
            'distance_km' => $activeBooking ? (float) $activeBooking->distance_km : null,
            'distance_travelled_km' => $activeBooking ? (float) $activeBooking->distance_travelled_km : null,
            'eta_minutes' => $activeBooking ? (int) $activeBooking->eta_minutes : null,
        ]);
    }

    /**
     * Record real-time job telematics stream while en route.
     */
    public function recordJobTelematics(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $booking = Booking::findOrFail($id);

        if ($booking->provider_id !== $user->id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric', 'min:0'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
        ]);

        $user->update([
            'current_lat' => $data['latitude'],
            'current_lng' => $data['longitude'],
            'last_active_at' => now(),
        ]);

        $destLat = (float) ($booking->latitude ?? 23.0225);
        $destLng = (float) ($booking->longitude ?? 72.5714);
        $distanceKm = $this->calculateHaversineDistance((float) $data['latitude'], (float) $data['longitude'], $destLat, $destLng);
        $etaMinutes = max(1, (int) round(($distanceKm / 25) * 60));

        $travelledKm = $this->recordBreadcrumb(
            $booking,
            $user->id,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['speed']) ? (float) $data['speed'] : null,
            isset($data['heading']) ? (float) $data['heading'] : null
        );

        $booking->update([
            'technician_lat' => $data['latitude'],
            'technician_lng' => $data['longitude'],
            'distance_km' => round($distanceKm, 2),
            'eta_minutes' => $etaMinutes,
            'distance_travelled_km' => $travelledKm,
        ]);

        return response()->json([
            'message' => 'Job telematics logged.',
            'booking_id' => $booking->id,
            'technician_lat' => (float) $booking->technician_lat,
            'technician_lng' => (float) $booking->technician_lng,
            'distance_km' => (float) $booking->distance_km,
            'distance_travelled_km' => (float) $booking->distance_travelled_km,
            'eta_minutes' => (int) $booking->eta_minutes,
        ]);
    }

    /**
     * Record a telematics breadcrumb and calculate incremental distance travelled.
     */
    protected function recordBreadcrumb(Booking $booking, int $providerId, float $lat, float $lng, ?float $speed = null, ?float $heading = null): float
    {
        $lastBreadcrumb = BookingTelematicsBreadcrumb::where('booking_id', $booking->id)
            ->latest('id')
            ->first();

        $deltaKm = 0.0;
        $cumulativeKm = (float) ($booking->distance_travelled_km ?? 0.0);

        if ($lastBreadcrumb) {
            $delta = $this->calculateHaversineDistance(
                (float) $lastBreadcrumb->latitude,
                (float) $lastBreadcrumb->longitude,
                $lat,
                $lng
            );

            // Filter out GPS jitter (< 5 meters = 0.005 km) or unrealistic leaps (> 50 km in a single update)
            if ($delta >= 0.005 && $delta <= 50.0) {
                $deltaKm = $delta;
                $cumulativeKm += $deltaKm;
            }
        }

        BookingTelematicsBreadcrumb::create([
            'booking_id' => $booking->id,
            'provider_id' => $providerId,
            'latitude' => $lat,
            'longitude' => $lng,
            'speed' => $speed,
            'heading' => $heading,
            'distance_from_prev_km' => round($deltaKm, 3),
            'cumulative_distance_km' => round($cumulativeKm, 2),
            'recorded_at' => now(),
        ]);

        return round($cumulativeKm, 2);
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
     * Credit referral reward to referrer and referee upon referee's first completed booking.
     */
    protected function processReferralRewardOnCompletion(Booking $booking): void
    {
        $customer = $booking->customer;
        if (! $customer || ! $customer->referred_by) {
            return;
        }

        // Check if customer had any prior completed bookings
        $priorCompleted = Booking::where('customer_id', $customer->id)
            ->where('status', 'completed')
            ->where('id', '!=', $booking->id)
            ->exists();

        if ($priorCompleted) {
            return;
        }

        $reward = ReferralReward::where('referee_id', $customer->id)
            ->where('status', 'pending')
            ->first();

        if (! $reward) {
            return;
        }

        $referrer = User::find($reward->referrer_id);
        $referrerAmount = (float) $reward->referrer_amount;
        $refereeAmount = (float) $reward->referee_amount;

        if ($referrer && $referrerAmount > 0) {
            $referrer->increment('wallet_balance', $referrerAmount);
            WalletTransaction::create([
                'user_id' => $referrer->id,
                'amount' => $referrerAmount,
                'type' => 'credit',
                'balance_after' => $referrer->wallet_balance,
                'description' => "Referral reward: {$customer->name} completed their first booking #{$booking->booking_number}",
                'reference_type' => 'referral_reward',
                'reference_id' => (string) $reward->id,
            ]);

            $this->notificationService->sendPushNotification(
                $referrer,
                'Referral Cashback Credited! 🎉',
                "₹{$referrerAmount} has been credited to your Sakhi wallet as {$customer->name} completed their first service!",
                ['type' => 'referral_credit', 'amount' => $referrerAmount]
            );
        }

        if ($customer && $refereeAmount > 0) {
            $customer->increment('wallet_balance', $refereeAmount);
            WalletTransaction::create([
                'user_id' => $customer->id,
                'amount' => $refereeAmount,
                'type' => 'credit',
                'balance_after' => $customer->wallet_balance,
                'description' => "Welcome referral reward for completing first booking #{$booking->booking_number}",
                'reference_type' => 'referral_reward',
                'reference_id' => (string) $reward->id,
            ]);

            $this->notificationService->sendPushNotification(
                $customer,
                'Welcome Referral Cashback! 🎉',
                "₹{$refereeAmount} has been credited to your Sakhi wallet for your first completed service!",
                ['type' => 'referral_credit', 'amount' => $refereeAmount]
            );
        }

        $reward->update([
            'status' => 'credited',
            'booking_id' => $booking->id,
            'credited_at' => now(),
            'notes' => "Credited on completion of booking #{$booking->booking_number}",
        ]);
    }

    /**
     * Set or update provider's UPI ID and Bank Account details for instant payouts.
     */
    public function updatePayoutAccount(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'upi_id' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/'],
            'bank_account_number' => ['nullable', 'string', 'max:30'],
            'bank_ifsc' => ['nullable', 'string', 'max:20'],
            'bank_beneficiary_name' => ['nullable', 'string', 'max:150'],
        ]);

        $user->update([
            'upi_id' => strtolower(trim($data['upi_id'])),
            'bank_account_number' => $data['bank_account_number'] ?? $user->bank_account_number,
            'bank_ifsc' => $data['bank_ifsc'] ? strtoupper(trim($data['bank_ifsc'])) : $user->bank_ifsc,
            'bank_beneficiary_name' => $data['bank_beneficiary_name'] ?? $user->bank_beneficiary_name,
        ]);

        return response()->json([
            'message' => 'Payout UPI account saved successfully.',
            'upi_id' => $user->upi_id,
            'bank_account_number' => $user->bank_account_number ? '••••'.substr($user->bank_account_number, -4) : null,
            'bank_ifsc' => $user->bank_ifsc,
            'bank_beneficiary_name' => $user->bank_beneficiary_name,
        ]);
    }

    /**
     * Get provider automated payout transactions ledger and TDS 194-O statements.
     */
    public function payouts(Request $request): JsonResponse
    {
        $user = $request->user();

        $payouts = PayoutTransaction::with('booking.service')
            ->where('provider_id', $user->id)
            ->latest()
            ->paginate(15);

        $totalDisbursed = (float) PayoutTransaction::where('provider_id', $user->id)
            ->where('status', 'processed')
            ->sum('net_amount');

        $totalTdsWithheld = (float) PayoutTransaction::where('provider_id', $user->id)
            ->where('status', 'processed')
            ->sum('tds_amount');

        return response()->json([
            'upi_id' => $user->upi_id,
            'wallet_balance' => (float) $user->wallet_balance,
            'total_disbursed' => $totalDisbursed,
            'total_tds_withheld' => $totalTdsWithheld,
            'payouts' => $payouts,
        ]);
    }

    /**
     * Instant withdrawal of wallet balance to registered UPI.
     */
    public function withdraw(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:50', "max:{$user->wallet_balance}"],
            'upi_id' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $payout = $this->payoutService->disburseWalletWithdrawal($user, (float) $data['amount'], $data['upi_id'] ?? null);

            return response()->json([
                'message' => 'Instant withdrawal processed successfully.',
                'payout' => $payout,
                'wallet_balance' => (float) $user->fresh()->wallet_balance,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Get all active partner subscription tiers.
     */
    public function subscriptionPlans(Request $request): JsonResponse
    {
        $plans = PartnerSubscriptionPlan::where('is_active', true)
            ->orderBy('price', 'asc')
            ->get();

        return response()->json([
            'plans' => $plans,
        ]);
    }

    /**
     * Get authenticated provider's subscription details, perks, and commission savings.
     */
    public function mySubscription(Request $request): JsonResponse
    {
        $user = $request->user();
        $details = $this->subscriptionService->getPartnerSubscriptionDetails($user);

        $history = $user->partnerSubscriptions()
            ->with('plan')
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'subscription' => $details,
            'history' => $history,
        ]);
    }

    /**
     * Subscribe or upgrade to a partner subscription plan.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'plan_id' => ['required', 'exists:partner_subscription_plans,id'],
            'payment_method' => ['required', 'in:wallet,razorpay'],
            'gateway_payment_id' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = PartnerSubscriptionPlan::where('is_active', true)->findOrFail($data['plan_id']);

        try {
            $subscription = $this->subscriptionService->subscribe(
                $user,
                $plan,
                $data['payment_method'],
                $data['gateway_payment_id'] ?? null
            );

            return response()->json([
                'message' => "Successfully subscribed to {$plan->name}!",
                'subscription' => $subscription->load('plan'),
                'details' => $this->subscriptionService->getPartnerSubscriptionDetails($user->fresh()),
            ]);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Cancel auto-renew on active subscription.
     */
    public function cancelSubscription(Request $request): JsonResponse
    {
        $user = $request->user();

        $subscription = $user->partnerSubscriptions()
            ->where('status', 'active')
            ->latest()
            ->first();

        if (! $subscription) {
            return response()->json(['message' => 'No active subscription found to cancel.'], 404);
        }

        $subscription->update(['auto_renew' => false]);

        return response()->json([
            'message' => 'Auto-renewal has been cancelled. Your benefits remain active until the end of your billing cycle.',
            'subscription' => $subscription,
        ]);
    }
}
