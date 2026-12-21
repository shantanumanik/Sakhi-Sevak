<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingOffer;
use App\Models\BookingStatusLog;
use App\Models\Category;
use App\Models\KycDocument;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\ProviderService;
use App\Models\RateCard;
use App\Models\ReferralReward;
use App\Models\Service;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Notification\NotificationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProviderController extends Controller
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function pendingApproval()
    {
        $user = Auth::user();

        if ($user && $user->isPartnerApproved()) {
            return redirect()->route('provider.dashboard');
        }

        return view('provider.pending_approval', compact('user'));
    }

    public function dashboard()
    {
        $user = Auth::user();

        $pendingOffersCount = BookingOffer::where('provider_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->count();

        $activeJobs = Booking::with(['service.category', 'customer'])
            ->where('provider_id', $user->id)
            ->whereIn('status', ['accepted', 'on_the_way', 'in_progress'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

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

        return view('provider.dashboard', compact('user', 'pendingOffersCount', 'activeJobs', 'completedJobsCount', 'totalEarnings', 'rating', 'servicesCount'));
    }

    public function offers()
    {
        $user = Auth::user();

        $offers = BookingOffer::with(['booking.service.category', 'booking.customer'])
            ->where('provider_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->orderBy('sent_at', 'desc')
            ->paginate(10);

        return view('provider.offers', compact('offers'));
    }

    public function acceptOffer(BookingOffer $offer)
    {
        $user = Auth::user();

        if ($offer->provider_id !== $user->id) {
            abort(403, 'Unauthorized access to offer.');
        }

        if ($offer->status !== 'pending' || $offer->expires_at->isPast()) {
            return back()->with('error', 'This offer has expired or already been responded to.');
        }

        $booking = $offer->booking;
        if (! in_array($booking->status, ['pending', 'offer_sent'])) {
            return back()->with('error', 'This job has already been assigned or cancelled.');
        }

        DB::beginTransaction();
        try {
            $offer->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            // Reject any other offers for this booking
            BookingOffer::where('booking_id', $booking->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'responded_at' => now(),
                ]);

            $booking->update([
                'status' => 'accepted',
                'provider_id' => $user->id,
            ]);

            BookingStatusLog::create([
                'booking_id' => $booking->id,
                'from_status' => 'offer_sent',
                'to_status' => 'accepted',
                'changed_by' => $user->id,
                'notes' => "Offer accepted by technician {$user->name}",
            ]);

            $this->notificationService->notifyOfferAccepted($booking);

            DB::commit();

            return redirect()->route('provider.jobs.show', $booking->id)
                ->with('success', 'Offer accepted! You are now assigned to this job.');

        } catch (Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to accept offer: '.$e->getMessage());
        }
    }

    public function rejectOffer(BookingOffer $offer)
    {
        $user = Auth::user();

        if ($offer->provider_id !== $user->id) {
            abort(403, 'Unauthorized access to offer.');
        }

        $offer->update([
            'status' => 'rejected',
            'responded_at' => now(),
        ]);

        return back()->with('info', 'Offer declined.');
    }

    public function jobs(Request $request)
    {
        $tab = $request->query('tab', 'active');
        $user = Auth::user();

        $query = Booking::with(['service.category', 'customer', 'review'])
            ->where('provider_id', $user->id)
            ->orderBy('scheduled_at', 'desc');

        if ($tab === 'active') {
            $query->whereIn('status', ['accepted', 'on_the_way', 'in_progress']);
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'all') {
            // all
        }

        $jobs = $query->paginate(10);

        return view('provider.jobs', compact('jobs', 'tab'));
    }

    public function jobDetails(Booking $booking)
    {
        $this->authorizeJobAccess($booking);

        $booking->load(['service.category', 'items.service', 'addons.requester', 'addons.actioner', 'customer', 'statusLogs.user', 'review']);

        return view('provider.job_details', compact('booking'));
    }

    public function updateJobStatus(Request $request, Booking $booking)
    {
        $this->authorizeJobAccess($booking);

        $action = $request->input('action');
        $user = Auth::user();

        DB::beginTransaction();
        try {
            if ($action === 'on_the_way') {
                if ($booking->status !== 'accepted') {
                    return back()->with('error', 'Invalid transition. Job must be accepted first.');
                }

                $booking->update(['status' => 'on_the_way']);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => 'accepted',
                    'to_status' => 'on_the_way',
                    'changed_by' => $user->id,
                    'notes' => 'Technician started traveling to customer location',
                ]);

                $this->notificationService->notifyProviderOnTheWay($booking);

                DB::commit();

                return back()->with('success', 'Status updated: You are on the way! Customer notified with OTP.');
            }

            if ($action === 'start_service') {
                if (! in_array($booking->status, ['accepted', 'on_the_way'])) {
                    return back()->with('error', 'Service cannot be started from current status.');
                }

                $otp = trim((string) $request->input('otp'));
                if (empty($otp) || $otp !== (string) $booking->start_otp) {
                    return back()->with('error', 'Invalid 4-digit start OTP! Please ask the customer for the correct OTP shown in their app.');
                }

                $oldStatus = $booking->status;
                $booking->update([
                    'status' => 'in_progress',
                    'started_at' => now(),
                    'otp_verified_at' => now(),
                ]);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $oldStatus,
                    'to_status' => 'in_progress',
                    'changed_by' => $user->id,
                    'notes' => 'OTP verified. Service work commenced.',
                ]);

                $this->notificationService->notifyServiceStarted($booking);

                DB::commit();

                return back()->with('success', 'OTP verified successfully! Service is now in progress.');
            }

            if ($action === 'complete_service') {
                if ($booking->status !== 'in_progress') {
                    return back()->with('error', 'Only in-progress jobs can be marked completed.');
                }

                $updateData = [
                    'status' => 'completed',
                    'completed_at' => now(),
                    'payment_status' => 'paid',
                ];

                if (! $booking->is_revisit) {
                    $updateData['warranty_expires_at'] = now()->addDays(30);
                    $updateData['warranty_status'] = 'active';
                }

                $booking->update($updateData);

                $this->processReferralRewardOnCompletion($booking);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => 'in_progress',
                    'to_status' => 'completed',
                    'changed_by' => $user->id,
                    'notes' => 'Service marked completed by technician',
                ]);

                // If payment was cash, record payment transaction
                if ($booking->payment_mode === 'cash' && ! $booking->isPaid()) {
                    Payment::create([
                        'transaction_id' => 'CSH_'.strtoupper(substr(uniqid(), -8)),
                        'user_id' => $booking->customer_id,
                        'booking_id' => $booking->id,
                        'type' => 'booking_payment',
                        'method' => 'cash',
                        'amount' => $booking->total_amount,
                        'net_amount' => $booking->total_amount,
                        'status' => 'successful',
                        'metadata' => ['collected_by_provider_id' => $user->id],
                    ]);
                }

                // Provider Payout Calculation: 85% of total amount
                $commissionRate = 0.15; // 15% platform commission
                $payoutAmount = round($booking->total_amount * (1 - $commissionRate), 2);

                $user->increment('wallet_balance', $payoutAmount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $payoutAmount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Payout for completed booking #{$booking->booking_number} (Service: {$booking->service->name})",
                    'reference_type' => 'booking_payout',
                    'reference_id' => (string) $booking->id,
                ]);

                Payment::create([
                    'transaction_id' => 'PYT_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'type' => 'provider_payout',
                    'method' => 'wallet',
                    'amount' => $payoutAmount,
                    'net_amount' => $payoutAmount,
                    'status' => 'successful',
                    'metadata' => ['gross_amount' => $booking->total_amount, 'commission' => round($booking->total_amount * $commissionRate, 2)],
                ]);

                $this->notificationService->notifyServiceCompleted($booking);

                DB::commit();

                return back()->with('success', "Job completed successfully! Payout of Rs. {$payoutAmount} credited to your wallet.");
            }

            return back()->with('error', 'Unknown action specified.');

        } catch (Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to update job: '.$e->getMessage());
        }
    }

    public function requestAddon(Request $request, Booking $booking)
    {
        $this->authorizeJobAccess($booking);

        if ($booking->status !== 'in_progress') {
            return back()->with('error', 'Additional items can only be requested while the job is in progress.');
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
            'requested_by' => Auth::id(),
            'notes' => $notes,
        ]);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => 'in_progress',
            'to_status' => 'in_progress',
            'changed_by' => Auth::id(),
            'notes' => "Technician requested extra item: {$addon->title} (Rs.{$addon->amount})",
        ]);

        $this->notificationService->notifyAddonRequested($booking, $addon->title, (float) $addon->amount);

        return back()->with('success', "Add-on '{$addon->title}' requested. Customer notified for approval.");
    }

    public function uploadPhotos(Request $request, Booking $booking)
    {
        $this->authorizeJobAccess($booking);

        $request->validate([
            'type' => ['required', 'in:before,after'],
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'max:5120'],
        ]);

        $type = $request->input('type');
        $column = $type === 'before' ? 'before_photos' : 'after_photos';
        $current = $booking->{$column} ?? [];

        foreach ($request->file('photos') as $file) {
            $path = $file->store("job_photos/{$type}", 'public');
            $current[] = '/storage/'.$path;
        }

        $booking->update([$column => array_values(array_unique($current))]);

        return back()->with('success', ucfirst($type).'-work photos uploaded successfully.');
    }

    public function kyc()
    {
        $user = Auth::user();
        $documents = KycDocument::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();

        return view('provider.kyc', compact('user', 'documents'));
    }

    public function storeKyc(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'document_type' => ['required', 'in:aadhaar,pan,driving_license,trade_certificate'],
            'document_number' => ['nullable', 'string', 'max:50'],
            'file' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'], // max 5MB
        ]);

        $file = $request->file('file');
        $randomFileName = Str::uuid().'.'.$file->getClientOriginalExtension();

        // Ensure public/uploads directory exists
        $uploadPath = public_path('uploads/kyc');
        if (! file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $file->move($uploadPath, $randomFileName);

        KycDocument::create([
            'user_id' => $user->id,
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'file_path' => 'uploads/kyc/'.$randomFileName,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'pending',
        ]);

        $user->update(['kyc_status' => 'pending']);

        return back()->with('success', 'Document uploaded successfully! Our admin team will review and approve your KYC.');
    }

    public function earnings()
    {
        $user = Auth::user();
        $transactions = WalletTransaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('provider.earnings', compact('user', 'transactions'));
    }

    public function notifications()
    {
        $user = Auth::user();
        $notifications = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        Notification::where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('provider.notifications', compact('notifications'));
    }

    public function services(Request $request)
    {
        $user = Auth::user();
        $tab = $request->query('tab', 'my_services');
        $selectedCategory = $request->query('category', 'all');

        if (! Schema::hasTable('provider_services')) {
            try {
                Artisan::call('migrate', ['--force' => true]);
            } catch (\Throwable $e) {
                // Ignore migration error
            }
        }

        if (! Schema::hasTable('provider_services')) {
            $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
            $stats = [
                'total_listed' => 0,
                'active_count' => 0,
                'inactive_count' => 0,
                'total_platform_services' => Service::where('is_active', true)->count(),
            ];

            return view('provider.services', [
                'user' => $user,
                'listedServices' => collect(),
                'listedServiceIds' => [],
                'categories' => $categories,
                'tab' => $tab,
                'selectedCategory' => $selectedCategory,
                'stats' => $stats,
            ]);
        }

        // Auto-seed provider services from provider skills if first time visiting
        if (ProviderService::where('provider_id', $user->id)->count() === 0 && ! empty($user->skills)) {
            $matchingCategories = Category::whereIn('slug', (array) $user->skills)->pluck('id');
            $defaultServices = Service::whereIn('category_id', $matchingCategories)->where('is_active', true)->get();
            foreach ($defaultServices as $service) {
                ProviderService::firstOrCreate([
                    'provider_id' => $user->id,
                    'service_id' => $service->id,
                ], [
                    'custom_price' => $service->effectivePrice(),
                    'is_active' => true,
                    'experience_years' => 3,
                ]);
            }
        }

        $providerServicesQuery = ProviderService::with(['service.category'])
            ->where('provider_id', $user->id);

        if ($selectedCategory !== 'all') {
            $providerServicesQuery->whereHas('service.category', function ($q) use ($selectedCategory) {
                $q->where('slug', $selectedCategory);
            });
        }

        $allProviderServices = $providerServicesQuery->get();

        if ($tab === 'active') {
            $listedServices = $allProviderServices->where('is_active', true);
        } elseif ($tab === 'inactive') {
            $listedServices = $allProviderServices->where('is_active', false);
        } else {
            $listedServices = $allProviderServices;
        }

        $listedServiceIds = ProviderService::where('provider_id', $user->id)->pluck('service_id')->toArray();

        $categories = Category::with(['allServices' => function ($q) {
            $q->where('is_active', true);
        }])->where('is_active', true)->orderBy('sort_order')->get();

        // Calculate stats
        $stats = [
            'total_listed' => ProviderService::where('provider_id', $user->id)->count(),
            'active_count' => ProviderService::where('provider_id', $user->id)->where('is_active', true)->count(),
            'inactive_count' => ProviderService::where('provider_id', $user->id)->where('is_active', false)->count(),
            'total_platform_services' => Service::where('is_active', true)->count(),
        ];

        return view('provider.services', compact(
            'user',
            'listedServices',
            'listedServiceIds',
            'categories',
            'tab',
            'selectedCategory',
            'stats'
        ));
    }

    public function storeService(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'custom_price' => ['nullable', 'numeric', 'min:0'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::with('category')->findOrFail($data['service_id']);

        ProviderService::updateOrCreate(
            ['provider_id' => $user->id, 'service_id' => $service->id],
            [
                'custom_price' => $data['custom_price'] ?? $service->effectivePrice(),
                'experience_years' => $data['experience_years'] ?? 3,
                'notes' => $data['notes'] ?? null,
                'is_active' => true,
            ]
        );

        // Keep provider skills in sync with offered services' categories
        if ($service->category?->slug) {
            $skills = (array) ($user->skills ?? []);
            if (! in_array($service->category->slug, $skills)) {
                $skills[] = $service->category->slug;
                $user->update(['skills' => array_values(array_unique($skills))]);
            }
        }

        return back()->with('success', "Service '{$service->name}' added to your active service listing!");
    }

    public function toggleServiceStatus(Service $service)
    {
        $user = Auth::user();

        $ps = ProviderService::where('provider_id', $user->id)
            ->where('service_id', $service->id)
            ->firstOrFail();

        $ps->update(['is_active' => ! $ps->is_active]);

        $statusText = $ps->is_active ? 'activated and is now visible to customers' : 'paused/deactivated';

        return back()->with('success', "Service '{$service->name}' is now {$statusText}!");
    }

    public function updateServicePrice(Request $request, Service $service)
    {
        $user = Auth::user();

        $data = $request->validate([
            'custom_price' => ['required', 'numeric', 'min:0'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $ps = ProviderService::where('provider_id', $user->id)
            ->where('service_id', $service->id)
            ->firstOrFail();

        $ps->update($data);

        return back()->with('success', "Pricing for '{$service->name}' updated to ₹".number_format($data['custom_price'], 2));
    }

    public function removeService(Service $service)
    {
        $user = Auth::user();

        ProviderService::where('provider_id', $user->id)
            ->where('service_id', $service->id)
            ->delete();

        return back()->with('success', "Service '{$service->name}' removed from your offerings.");
    }

    public function updateSkills(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'skills' => ['nullable', 'array'],
            'skills.*' => ['string'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user->update([
            'skills' => $data['skills'] ?? [],
            'hourly_rate' => $data['hourly_rate'] ?? $user->hourly_rate,
        ]);

        return back()->with('success', 'Your service categories and hourly rate have been updated!');
    }

    public function toggleShift(Request $request)
    {
        $user = Auth::user();
        $newStatus = $request->has('is_online')
            ? (bool) $request->input('is_online')
            : ! $user->is_online;

        $user->update([
            'is_online' => $newStatus,
            'last_active_at' => now(),
        ]);

        $statusText = $newStatus ? 'Online (Accepting Jobs)' : 'Offline (Off Duty)';

        return back()->with('success', "Your status is now {$statusText}!");
    }

    public function updateLocation(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $user->update([
            'current_lat' => $data['latitude'],
            'current_lng' => $data['longitude'],
            'last_active_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    protected function authorizeJobAccess(Booking $booking): void
    {
        if ($booking->provider_id !== Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized access to job.');
        }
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
                "Rs.{$referrerAmount} has been credited to your Sakhi wallet as {$customer->name} completed their first service!",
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
                "Rs.{$refereeAmount} has been credited to your Sakhi wallet for your first completed service!",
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
}
