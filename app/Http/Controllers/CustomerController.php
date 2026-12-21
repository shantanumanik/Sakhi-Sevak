<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\BookingOffer;
use App\Models\BookingStatusLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\MembershipPlan;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Booking\BookingDispatchService;
use App\Services\Notification\NotificationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService,
        protected BookingDispatchService $bookingDispatchService
    ) {}

    public function dashboard()
    {
        $user = Auth::user();

        $activeBookings = Booking::with(['service.category', 'provider'])
            ->where('customer_id', $user->id)
            ->whereIn('status', ['pending', 'offer_sent', 'accepted', 'on_the_way', 'in_progress'])
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $completedCount = Booking::where('customer_id', $user->id)->where('status', 'completed')->count();
        $totalSpent = Payment::where('user_id', $user->id)->where('status', 'successful')->sum('amount');
        $popularServices = Service::with('category')->where('is_active', true)->where('is_popular', true)->take(4)->get();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->take(6)->get();

        return view('customer.dashboard', compact('user', 'activeBookings', 'completedCount', 'totalSpent', 'popularServices', 'categories'));
    }

    public function services(Request $request)
    {
        $categorySlug = $request->query('category');
        $search = trim((string) $request->query('search', ''));

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        $servicesQuery = Service::with('category')->where('is_active', true);

        if ($categorySlug) {
            $servicesQuery->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search) {
            $servicesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        $services = $servicesQuery->paginate(9)->withQueryString();

        // If category filter + search yielded 0 results, expand to global search
        if (! empty($categorySlug) && ! empty($search) && $services->isEmpty()) {
            $globalQuery = Service::with('category')
                ->where('is_active', true)
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                });

            $globalServices = $globalQuery->paginate(9)->withQueryString();
            if ($globalServices->isNotEmpty()) {
                $services = $globalServices;
                $categorySlug = null;
            }
        }

        return view('customer.services', compact('categories', 'services', 'categorySlug', 'search'));
    }

    public function serviceDetails(Service $service)
    {
        $service->load('category');
        $user = Auth::user();
        $membershipDiscount = 0;
        if ($user && $user->hasActiveMembership()) {
            $membershipDiscount = $user->membershipPlan->discount_percentage ?? 10;
        }

        $relatedServices = Service::where('category_id', $service->category_id)
            ->where('id', '!=', $service->id)
            ->where('is_active', true)
            ->take(3)
            ->get();

        return view('customer.service_details', compact('service', 'membershipDiscount', 'relatedServices'));
    }

    public function createBooking(Service $service)
    {
        $user = Auth::user();
        $discountPercentage = 0;
        if ($user && $user->hasActiveMembership()) {
            $discountPercentage = (float) $user->membershipPlan->discount_percentage;
        }

        $servicePrice = $service->effectivePrice();
        $discountAmount = round(($servicePrice * $discountPercentage) / 100, 2);
        $totalAmount = round($servicePrice - $discountAmount, 2);
        $bookingDraft = session('booking_draft', []);

        return view('customer.book_service', compact('service', 'user', 'discountPercentage', 'discountAmount', 'totalAmount', 'bookingDraft'));
    }

    public function demoBooking($service = null)
    {
        $serviceModel = is_numeric($service) ? Service::find($service) : null;
        if (! $serviceModel) {
            $serviceModel = Service::where('name', 'Home Cleaning')->first() ?? Service::where('name', 'like', '%Cleaning%')->first() ?? Service::first();
            if ($serviceModel) {
                $serviceModel->name = 'Home Cleaning';
                $serviceModel->base_price = 499;
            }
        }
        $user = Auth::user() ?? User::where('role', 'customer')->first();
        if (! $user) {
            $user = new User([
                'name' => 'Ankit Modi',
                'phone' => '+91 93205 49621',
                'email' => 'ankit@gmail.com',
                'address' => 'A-302, Shree Residency, Vijay Nagar, Ahmedabad - 380015',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'wallet_balance' => 1500,
            ]);
        }
        $totalAmount = 499;
        $bookingDraft = session('booking_draft', []);

        return view('customer.book_service', [
            'service' => $serviceModel,
            'user' => $user,
            'discountPercentage' => 0,
            'discountAmount' => 0,
            'totalAmount' => $totalAmount,
            'bookingDraft' => $bookingDraft,
        ]);
    }

    public function storeBooking(Request $request)
    {
        if (! Auth::check()) {
            session()->put('booking_draft', $request->all());
            session()->put('redirect_to_payment_after_login', true);

            $serviceId = $request->input('service_id');
            $returnUrl = $serviceId ? route('customer.book', $serviceId) : url()->previous();
            session()->put('url.intended', $returnUrl);

            return redirect()->route('login')->with('info', 'Please sign in or create an account to proceed to payment.');
        }

        $user = Auth::user();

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
            return back()->withErrors(['service_id' => 'Please select a service or item to book.'])->withInput();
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
            if ($appliedCoupon) {
                $reason = null;
                if ($appliedCoupon->isValidFor($totalServiceAmount, $reason)) {
                    $couponDiscount = $appliedCoupon->calculateDiscount($totalServiceAmount);
                    $discountAmount = round($discountAmount + $couponDiscount, 2);
                }
            }
        }

        $totalAmount = max(0, round($totalServiceAmount - $discountAmount, 2));

        // If paying via wallet, verify sufficient balance
        if ($data['payment_mode'] === 'wallet' && $user->wallet_balance < $totalAmount) {
            return back()->withErrors(['payment_mode' => "Insufficient wallet balance (Rs. {$user->wallet_balance}). Top up your wallet or choose Razorpay/Cash."])->withInput();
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
                'tax_amount' => 0.00,
                'total_amount' => $totalAmount,
                'payment_mode' => $data['payment_mode'],
                'payment_status' => $data['payment_mode'] === 'wallet' ? 'paid' : 'pending',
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

            if ($data['payment_mode'] === 'wallet') {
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
                    'metadata' => ['service' => $primaryService->name],
                ]);
            }

            // Dispatch offers immediately for cash or wallet; online payments dispatch upon verification
            if ($data['payment_mode'] !== 'online') {
                $this->bookingDispatchService->dispatchOffers($booking);
            }

            DB::commit();

            if ($data['payment_mode'] === 'online') {
                return redirect()->route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]);
            }

            return redirect()->route('customer.bookings.show', $booking->id)
                ->with('success', 'Booking placed successfully! We are assigning the best technician for your job.');

        } catch (Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to create booking: '.$e->getMessage()])->withInput();
        }
    }

    public function createBookingFromDraft(User $user, array $data): ?Booking
    {
        $serviceId = $data['service_id'] ?? null;
        if (! $serviceId) {
            return null;
        }

        $service = Service::find($serviceId);
        if (! $service) {
            return null;
        }

        $scheduledDate = $data['scheduled_date'] ?? now()->addDay()->format('Y-m-d');
        $scheduledTime = $data['scheduled_time'] ?? '10:00:00';
        $scheduledAt = Carbon::parse($scheduledDate.' '.$scheduledTime);

        $address = ! empty($data['address']) ? $data['address'] : ($user->address ?? 'Ahmedabad');
        $city = ! empty($data['city']) ? $data['city'] : ($user->city ?? 'Ahmedabad');
        $state = ! empty($data['state']) ? $data['state'] : ($user->state ?? 'Gujarat');
        $pincode = ! empty($data['pincode']) ? $data['pincode'] : ($user->pincode ?? '380015');
        $paymentMode = $data['payment_mode'] ?? 'online';

        $servicePrice = $service->effectivePrice();
        $discountAmount = 0.00;
        if ($user->hasActiveMembership()) {
            $discountAmount = round(($servicePrice * (float) $user->membershipPlan->discount_percentage) / 100, 2);
        }
        $totalAmount = round($servicePrice - $discountAmount, 2);

        $startOtp = (string) mt_rand(1000, 9999);
        $bookingNumber = 'AJK-'.strtoupper(substr(uniqid(), -6));

        DB::beginTransaction();
        try {
            $booking = Booking::create([
                'booking_number' => $bookingNumber,
                'customer_id' => $user->id,
                'service_id' => $service->id,
                'status' => 'pending',
                'scheduled_at' => $scheduledAt,
                'address' => $address,
                'city' => $city,
                'state' => $state,
                'pincode' => $pincode,
                'notes' => $data['notes'] ?? null,
                'service_amount' => $servicePrice,
                'discount_amount' => $discountAmount,
                'tax_amount' => 0.00,
                'total_amount' => $totalAmount,
                'payment_mode' => $paymentMode,
                'payment_status' => 'pending',
                'start_otp' => $startOtp,
            ]);

            $booking->items()->create([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'unit_price' => $servicePrice,
                'quantity' => 1,
                'total_price' => $servicePrice,
            ]);

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'changed_by' => $user->id,
                    'notes' => "Booking created with payment mode: {$paymentMode}",
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Could not create booking status log: '.$logEx->getMessage());
            }

            DB::commit();

            return $booking;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createBookingFromDraft failed: '.$e->getMessage());

            return null;
        }
    }

    public function myBookings(Request $request)
    {
        $tab = $request->query('tab', 'all');
        $user = Auth::user();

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
            $tab = 'active';
            $query->whereIn('status', ['pending', 'offer_sent', 'accepted', 'on_the_way', 'in_progress']);
        } elseif ($tab === 'completed' || $tab === 'past') {
            $tab = 'completed';
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->whereIn('status', ['cancelled', 'refunded']);
        } else {
            $tab = 'all';
        }

        $bookings = $query->paginate(10)->withQueryString();

        return view('customer.my_bookings', compact('bookings', 'tab', 'counts'));
    }

    public function bookingDetails(Booking $booking)
    {
        $this->authorizeBookingAccess($booking);

        $booking->load(['service.category', 'items.service', 'addons.requester', 'provider', 'statusLogs.user', 'payments', 'review']);

        return view('customer.booking_details', compact('booking'));
    }

    public function cancelBooking(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($booking);

        if (! $booking->canBeCancelled()) {
            return back()->with('error', 'This booking cannot be cancelled in its current state.');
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

            $booking->items()->create([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'unit_price' => $servicePrice,
                'quantity' => 1,
                'total_price' => $servicePrice,
            ]);

            try {
                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $oldStatus,
                    'to_status' => 'cancelled',
                    'changed_by' => Auth::id(),
                    'notes' => $reason,
                ]);
            } catch (\Throwable $logEx) {
                Log::warning('Could not log booking cancellation: '.$logEx->getMessage());
            }

            // Cancel any pending offers
            BookingOffer::where('booking_id', $booking->id)->where('status', 'pending')->update([
                'status' => 'rejected',
                'responded_at' => now(),
            ]);

            // Process refund if paid
            if ($booking->isPaid()) {
                $user = Auth::user();
                // Refund to customer wallet for instant credit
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

                Payment::create([
                    'transaction_id' => 'RFND_'.strtoupper(substr(uniqid(), -8)),
                    'user_id' => $user->id,
                    'booking_id' => $booking->id,
                    'type' => 'refund',
                    'method' => 'wallet',
                    'amount' => $booking->total_amount,
                    'net_amount' => $booking->total_amount,
                    'status' => 'successful',
                    'metadata' => ['reason' => $reason],
                ]);

                $booking->update(['payment_status' => 'refunded']);
                $this->notificationService->notifyBookingRefunded($booking, (float) $booking->total_amount);
            }

            $this->notificationService->notifyBookingCancelled($booking, $reason);

            DB::commit();

            return redirect()->route('customer.bookings.show', $booking->id)
                ->with('success', 'Booking cancelled successfully. '.($booking->payment_status === 'refunded' ? 'Refund credited to your wallet.' : ''));

        } catch (Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to cancel booking: '.$e->getMessage());
        }
    }

    public function storeReview(Request $request, Booking $booking)
    {
        $this->authorizeBookingAccess($booking);

        if ($booking->status !== 'completed') {
            return back()->with('error', 'You can only review completed services.');
        }

        if ($booking->review()->exists()) {
            return back()->with('error', 'You have already reviewed this service.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'booking_id' => $booking->id,
            'customer_id' => Auth::id(),
            'provider_id' => $booking->provider_id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('success', 'Thank you for your rating & feedback!');
    }

    public function respondAddon(Request $request, Booking $booking, BookingAddon $addon)
    {
        $this->authorizeBookingAccess($booking);

        if ($addon->booking_id !== $booking->id) {
            abort(404);
        }

        if (! $addon->isPending()) {
            return back()->with('error', "This add-on request has already been {$addon->status}.");
        }

        $action = $request->input('action');
        if (! in_array($action, ['approve', 'reject'])) {
            return back()->with('error', 'Invalid action.');
        }

        DB::beginTransaction();
        try {
            if ($action === 'approve') {
                $addon->update([
                    'status' => 'approved',
                    'actioned_by' => Auth::id(),
                    'actioned_at' => now(),
                ]);

                $booking->increment('total_amount', (float) $addon->amount);
                $booking->increment('service_amount', (float) $addon->amount);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $booking->status,
                    'changed_by' => Auth::id(),
                    'notes' => "Customer approved extra scope: {$addon->title} (+Rs.{$addon->amount})",
                ]);

                $this->notificationService->notifyAddonResponded($booking, $addon->title, 'approved');

                DB::commit();

                return back()->with('success', "Extra charge '{$addon->title}' (Rs.{$addon->amount}) approved. Booking total updated.");
            } else {
                $addon->update([
                    'status' => 'rejected',
                    'actioned_by' => Auth::id(),
                    'actioned_at' => now(),
                    'rejection_reason' => $request->input('rejection_reason', 'Declined by customer'),
                ]);

                BookingStatusLog::create([
                    'booking_id' => $booking->id,
                    'from_status' => $booking->status,
                    'to_status' => $booking->status,
                    'changed_by' => Auth::id(),
                    'notes' => "Customer declined extra scope: {$addon->title}",
                ]);

                $this->notificationService->notifyAddonResponded($booking, $addon->title, 'rejected');

                DB::commit();

                return back()->with('info', "Extra charge '{$addon->title}' declined.");
            }
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to process addon: '.$e->getMessage());
        }
    }

    public function memberships()
    {
        $plans = MembershipPlan::where('is_active', true)->get();
        $user = Auth::user();

        return view('customer.memberships', compact('plans', 'user'));
    }

    public function wallet()
    {
        $user = Auth::user();
        $transactions = WalletTransaction::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('customer.wallet', compact('user', 'transactions'));
    }

    public function notifications()
    {
        $user = Auth::user();
        $notifications = Notification::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Mark unread as read
        Notification::where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('customer.notifications', compact('notifications'));
    }

    protected function authorizeBookingAccess(Booking $booking): void
    {
        if ($booking->customer_id !== Auth::id() && ! Auth::user()->isAdmin()) {
            abort(403, 'Unauthorized access to booking.');
        }
    }

    protected function dispatchOffersToProviders(Booking $booking): void
    {
        $this->bookingDispatchService->dispatchOffers($booking);
    }

    /**
     * Booking Confirmation Screen (Mockup Screen 7)
     */
    public function bookingConfirmed($booking = null)
    {
        $bookingModel = null;
        if (is_numeric($booking)) {
            $bookingModel = Booking::with(['service.category', 'customer', 'provider'])->findOrFail($booking);
            if (! Auth::check()) {
                return redirect()->route('login')->with('info', 'Please sign in to view your booking confirmation.');
            }
            if ($bookingModel->customer_id !== Auth::id() && ! Auth::user()->isAdmin() && $bookingModel->provider_id !== Auth::id()) {
                abort(403, 'Unauthorized access to booking confirmation.');
            }
        }

        return view('customer.booking_confirmed', [
            'booking' => $bookingModel,
            'bookingNumber' => $bookingModel?->booking_number ?? '#SS123456',
            'serviceName' => $bookingModel?->service?->name ?? 'Home Cleaning',
            'serviceImage' => asset('images/app/srv_home_clean.png'),
            'duration' => '2 hrs',
            'amount' => $bookingModel?->total_amount ?? 499,
            'dateTime' => $bookingModel ? $bookingModel->scheduled_at->format('d M Y, h:i A') : now()->addDay()->format('d M Y').', 10:00 AM',
            'address' => $bookingModel?->address ?? 'A-302, Shree Residency, Vijay Nagar, Ahmedabad - 380015',
        ]);
    }

    /**
     * Live Tracking Screen (Mockup Screen 8)
     */
    public function bookingTracking($booking = null)
    {
        $bookingModel = null;
        if (is_numeric($booking)) {
            $bookingModel = Booking::with(['service.category', 'provider', 'customer'])->findOrFail($booking);
            if (! Auth::check()) {
                return redirect()->route('login')->with('info', 'Please sign in to view live tracking.');
            }
            if ($bookingModel->customer_id !== Auth::id() && ! Auth::user()->isAdmin() && $bookingModel->provider_id !== Auth::id()) {
                abort(403, 'Unauthorized access to live tracking.');
            }
        }

        return view('customer.booking_tracking', [
            'booking' => $bookingModel,
            'bookingNumber' => $bookingModel?->booking_number ?? '#SS123456',
            'technicianName' => $bookingModel?->provider?->name ?? 'Rakesh Kumar',
            'technicianRole' => 'Cleaning Professional',
            'technicianRating' => 4.8,
            'technicianReviews' => 245,
            'technicianAvatar' => asset('images/app/rakesh_avatar.png'),
            'serviceName' => $bookingModel?->service?->name ?? 'Home Cleaning',
            'duration' => '2 hrs',
            'amount' => $bookingModel?->total_amount ?? 499,
            'startTime' => '09:55 AM',
            'eta' => '5 min',
        ]);
    }

    /**
     * Rate Your Experience Screen (Mockup Screen 9)
     */
    public function bookingReview($booking = null)
    {
        $bookingModel = null;
        if (is_numeric($booking)) {
            $bookingModel = Booking::with(['service.category', 'provider', 'customer'])->findOrFail($booking);
            if (! Auth::check()) {
                return redirect()->route('login')->with('info', 'Please sign in to rate your experience.');
            }
            if ($bookingModel->customer_id !== Auth::id() && ! Auth::user()->isAdmin() && $bookingModel->provider_id !== Auth::id()) {
                abort(403, 'Unauthorized access to booking review.');
            }
        }

        return view('customer.booking_review', [
            'booking' => $bookingModel,
            'bookingNumber' => $bookingModel?->booking_number ?? '#SS123456',
            'technicianName' => $bookingModel?->provider?->name ?? 'Rakesh Kumar',
            'technicianAvatar' => asset('images/app/rakesh_avatar.png'),
            'serviceName' => $bookingModel?->service?->name ?? 'Home Cleaning',
            'dateTime' => $bookingModel ? $bookingModel->scheduled_at->format('d M Y, h:i A') : now()->addDay()->format('d M Y').', 10:00 AM',
        ]);
    }

    /**
     * Demo / Guest Review submission
     */
    public function demoReview(Request $request)
    {
        return redirect()->route('home')->with('success', 'Thank you for your rating & feedback! Your experience helps us maintain top quality services.');
    }
}
