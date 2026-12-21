<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingSosAlert;
use App\Models\BookingStatusLog;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CronLog;
use App\Models\CustomServiceRequest;
use App\Models\KycDocument;
use App\Models\MembershipPlan;
use App\Models\Notification;
use App\Models\PartnerModuleProgress;
use App\Models\PartnerSubscription;
use App\Models\PartnerSubscriptionPlan;
use App\Models\PartnerTrainingModule;
use App\Models\Payment;
use App\Models\PayoutTransaction;
use App\Models\ProviderService;
use App\Models\RateCard;
use App\Models\ReferralReward;
use App\Models\Review;
use App\Models\Service;
use App\Models\ServiceSubscription;
use App\Models\SupportTicket;
use App\Models\SurgeSetting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Notification\NotificationService;
use App\Services\Payment\RazorpayPaymentService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    protected RazorpayPaymentService $paymentService;

    protected NotificationService $notificationService;

    public function __construct(RazorpayPaymentService $paymentService, NotificationService $notificationService)
    {
        $this->paymentService = $paymentService;
        $this->notificationService = $notificationService;
    }

    public function dashboard()
    {
        $totalBookings = Booking::count();
        $completedBookings = Booking::where('status', 'completed')->count();
        $activeBookings = Booking::whereIn('status', ['accepted', 'in_progress', 'on_the_way'])->count();
        $pendingBookings = Booking::where('status', 'pending')->count();
        $todayBookings = Booking::whereDate('created_at', today())->count();

        $totalRevenue = Payment::whereIn('type', ['booking_payment', 'membership_purchase', 'partner_subscription_purchase'])->where('status', 'successful')->sum('amount');
        $partnerSubscriptionRevenue = Schema::hasTable('partner_subscriptions')
            ? PartnerSubscription::where('status', 'active')->sum('price_paid')
            : 0;
        $activeSubscribedPartners = Schema::hasColumn('users', 'partner_subscription_plan_id')
            ? User::where('role', 'provider')
                ->whereNotNull('partner_subscription_plan_id')
                ->where('partner_subscription_expires_at', '>', now())
                ->count()
            : 0;
        $netMargin = round($totalRevenue * 0.15, 2);

        $totalProviders = User::where('role', 'provider')->count();
        $pendingKycCount = User::where('role', 'provider')->where('kyc_status', 'pending')->count();
        $totalCustomers = User::where('role', 'customer')->count();

        $pendingKycProviders = User::where('role', 'provider')
            ->where('kyc_status', 'pending')
            ->with(['kycDocuments', 'primaryCategory'])
            ->take(5)
            ->get();

        $recentBookings = Booking::with(['customer', 'provider', 'service.category'])->orderBy('created_at', 'desc')->take(6)->get();
        $recentPayments = Payment::with(['user', 'booking'])->orderBy('created_at', 'desc')->take(6)->get();

        return view('admin.dashboard', compact(
            'totalBookings',
            'completedBookings',
            'activeBookings',
            'pendingBookings',
            'todayBookings',
            'totalRevenue',
            'partnerSubscriptionRevenue',
            'activeSubscribedPartners',
            'netMargin',
            'totalProviders',
            'pendingKycCount',
            'totalCustomers',
            'pendingKycProviders',
            'recentBookings',
            'recentPayments'
        ));
    }

    public function bookings(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Booking::with(['customer', 'provider', 'service.category', 'payment'])->orderBy('created_at', 'desc');

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('service', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->paginate(15);
        $providers = User::where('role', 'provider')->where('is_active', true)->where('kyc_status', 'approved')->get();

        return view('admin.bookings', compact('bookings', 'status', 'search', 'providers'));
    }

    public function bookingDetails(Booking $booking)
    {
        $relations = ['customer', 'provider', 'service.category', 'items.service', 'statusLogs.user', 'payments', 'review', 'addons.requester', 'addons.actioner'];
        if (Schema::hasTable('booking_messages')) {
            $relations[] = 'messages.sender';
        }
        $booking->load($relations);
        $providers = User::where('role', 'provider')->where('is_active', true)->where('kyc_status', 'approved')->get();

        return view('admin.booking_details', compact('booking', 'providers'));
    }

    public function bookingForceStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,accepted,on_the_way,in_progress,completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $fromStatus = $booking->status;
        $updates = ['status' => $data['status']];

        if ($data['status'] === 'completed' && ! $booking->completed_at) {
            $updates['completed_at'] = now();
        } elseif ($data['status'] === 'cancelled' && ! $booking->cancelled_at) {
            $updates['cancelled_at'] = now();
            $updates['cancellation_reason'] = $data['notes'] ?: 'Cancelled by Administrator';
        }

        $booking->update($updates);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => $fromStatus,
            'to_status' => $data['status'],
            'changed_by' => Auth::id(),
            'notes' => $data['notes'] ?: "Status force-updated from {$fromStatus} to {$data['status']} by Admin",
        ]);

        return back()->with('success', "Booking #{$booking->booking_number} status updated to {$data['status']}.");
    }

    public function assignProvider(Request $request, Booking $booking)
    {
        $request->validate([
            'provider_id' => ['required', 'exists:users,id'],
        ]);

        $provider = User::where('id', $request->provider_id)->where('role', 'provider')->firstOrFail();

        $booking->update([
            'provider_id' => $provider->id,
            'status' => 'accepted',
        ]);

        BookingStatusLog::create([
            'booking_id' => $booking->id,
            'from_status' => $booking->status,
            'to_status' => 'accepted',
            'changed_by' => Auth::id(),
            'notes' => "Manually assigned technician {$provider->name} by Administrator",
        ]);

        $this->notificationService->notifyOfferAccepted($booking);

        return back()->with('success', "Technician {$provider->name} assigned to booking #{$booking->booking_number}.");
    }

    public function providers(Request $request)
    {
        $kycStatus = $request->query('kyc_status');
        $search = $request->query('search');

        $query = User::with(['kycDocuments', 'primaryCategory'])->where('role', 'provider')->orderBy('created_at', 'desc');

        if ($kycStatus) {
            $query->where('kyc_status', $kycStatus);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $providers = $query->paginate(15);
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('admin.providers', compact('providers', 'kycStatus', 'search', 'categories'));
    }

    public function providerStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'primary_category_id' => ['nullable', 'exists:categories,id'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:50'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'upi_id' => ['nullable', 'string', 'max:120'],
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $autoApprove = $request->boolean('auto_approve');

        User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'city' => $data['city'] ?? 'Ahmedabad',
            'pincode' => $data['pincode'] ?? '380015',
            'primary_category_id' => $data['primary_category_id'] ?? null,
            'experience_years' => $data['experience_years'] ?? 2,
            'hourly_rate' => $data['hourly_rate'] ?? 350,
            'upi_id' => $data['upi_id'] ?? null,
            'password' => 'partner123',
            'role' => 'provider',
            'is_active' => true,
            'is_approved' => $autoApprove,
            'kyc_status' => $autoApprove ? 'approved' : 'pending',
            'kyc_verified_at' => $autoApprove ? now() : null,
        ]);

        return back()->with('success', "Service Partner '{$data['name']}' onboarded successfully.");
    }

    public function serviceRequests(Request $request)
    {
        $status = $request->query('status');

        $requestsQuery = Schema::hasTable('custom_service_requests')
            ? CustomServiceRequest::with(['provider', 'category', 'approvedService'])->latest()
            : null;

        if ($requestsQuery && $status) {
            $requestsQuery->where('status', $status);
        }

        $requests = $requestsQuery ? $requestsQuery->paginate(20) : collect();

        return view('admin.custom_service_requests', compact('requests', 'status'));
    }

    public function serviceRequestApprove(Request $request, CustomServiceRequest $customRequest)
    {
        if ($customRequest->status === 'approved') {
            return back()->with('error', 'This custom service request is already approved.');
        }

        DB::transaction(function () use ($customRequest, $request): void {
            $service = Service::create([
                'category_id' => $customRequest->category_id,
                'name' => $customRequest->service_name,
                'slug' => Str::slug($customRequest->service_name).'-'.rand(100, 999),
                'description' => $customRequest->description,
                'price' => $customRequest->suggested_price,
                'duration_minutes' => $customRequest->duration_minutes ?? 60,
                'is_active' => true,
                'is_popular' => false,
                'supports_subscription' => (bool) ($customRequest->category?->supports_subscription ?? false),
            ]);

            ProviderService::updateOrCreate(
                [
                    'provider_id' => $customRequest->provider_id,
                    'service_id' => $service->id,
                ],
                [
                    'custom_price' => $customRequest->suggested_price,
                    'experience_years' => $customRequest->provider?->experience_years ?? 2,
                    'is_active' => true,
                ]
            );

            $customRequest->update([
                'status' => 'approved',
                'approved_service_id' => $service->id,
                'admin_notes' => $request->input('admin_notes') ?: 'Approved and published to catalog.',
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', "Custom service '{$customRequest->service_name}' approved, published, and linked to partner.");
    }

    public function serviceRequestReject(Request $request, CustomServiceRequest $customRequest)
    {
        $customRequest->update([
            'status' => 'rejected',
            'admin_notes' => $request->input('admin_notes') ?: 'Rejected by Admin',
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Custom service request '{$customRequest->service_name}' rejected.");
    }

    public function updateKycStatus(Request $request, User $user)
    {
        if ($user->role !== 'provider') {
            abort(400, 'Invalid user type.');
        }

        $action = $request->input('action'); // approve, reject
        $reason = $request->input('rejection_reason');

        if ($action === 'approve') {
            $user->update([
                'kyc_status' => 'approved',
                'is_approved' => true,
                'is_active' => true,
                'kyc_rejection_reason' => null,
            ]);

            KycDocument::where('user_id', $user->id)->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $this->notificationService->notify($user, 'kyc_approved', 'KYC Verification Approved!', 'Congratulations! Your technician profile has been verified and approved. You will now receive booking offers.', [
                'action_url' => '/provider/offers',
                'icon' => 'badge-check',
            ]);

            return back()->with('success', "Technician {$user->name}'s partner application and KYC have been approved.");
        }

        if ($action === 'reject') {
            $user->update([
                'kyc_status' => 'rejected',
                'is_approved' => false,
                'is_active' => false,
                'kyc_rejection_reason' => $reason ?? 'Documents did not meet criteria',
            ]);

            KycDocument::where('user_id', $user->id)->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            $this->notificationService->notify($user, 'kyc_rejected', 'KYC Verification Update', "Your KYC verification was rejected. Reason: {$reason}. Please re-upload clear valid documents.", [
                'action_url' => '/provider/kyc',
                'icon' => 'x-circle',
            ]);

            return back()->with('success', "Technician {$user->name}'s KYC has been rejected.");
        }

        return back()->with('error', 'Invalid action specified.');
    }

    public function viewKycDocument(KycDocument $document)
    {
        $filePath = public_path($document->file_path);
        if (! file_exists($filePath)) {
            $filePath = storage_path('app/private/'.$document->file_path);
        }
        if (! file_exists($filePath)) {
            abort(404, 'KYC Document file not found.');
        }

        return response()->file($filePath);
    }

    public function customers(Request $request)
    {
        $search = $request->query('search');

        $query = User::with(['membershipPlan', 'customerBookings'])->where('role', 'customer')->orderBy('created_at', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->paginate(15);

        return view('admin.customers', compact('customers', 'search'));
    }

    public function customerStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'city' => $data['city'] ?? 'Ahmedabad',
            'pincode' => $data['pincode'] ?? '380015',
            'wallet_balance' => $data['wallet_balance'] ?? 0,
            'password' => $data['password'] ?? 'password123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        return back()->with('success', 'Customer created successfully.');
    }

    public function customerUpdate(Request $request, User $customer)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone,'.$customer->id],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$customer->id],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:20'],
            'wallet_balance' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $customer->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'city' => $data['city'] ?? $customer->city,
            'pincode' => $data['pincode'] ?? $customer->pincode,
            'wallet_balance' => $data['wallet_balance'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Customer '{$customer->name}' updated successfully.");
    }

    public function customerToggle(User $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);
        $state = $customer->is_active ? 'activated' : 'suspended';

        return back()->with('success', "Customer '{$customer->name}' {$state} successfully.");
    }

    public function customerDestroy(User $customer)
    {
        if ($customer->customerBookings()->exists()) {
            return back()->with('error', "Cannot delete '{$customer->name}' because they have existing bookings. Suspend the account instead.");
        }

        $name = $customer->name;
        $customer->delete();

        return back()->with('success', "Customer '{$name}' deleted successfully.");
    }

    public function categories()
    {
        $categories = Category::withCount('allServices')->orderBy('sort_order')->get();

        return view('admin.categories', compact('categories'));
    }

    public function categoryStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
            'supports_subscription' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = true;
        $data['supports_subscription'] = $request->boolean('supports_subscription');

        Category::create($data);

        return back()->with('success', 'Category created successfully.');
    }

    public function categoryToggleSubscription(Category $category)
    {
        $newState = ! (bool) $category->supports_subscription;

        $category->update([
            'supports_subscription' => $newState,
        ]);

        $category->allServices()->update([
            'supports_subscription' => $newState,
        ]);

        $label = $newState ? 'enabled' : 'disabled';

        return back()->with('success', "Subscription bookings {$label} for {$category->name}.");
    }

    public function categoryUpdate(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'supports_subscription' => ['nullable', 'boolean'],
        ]);

        $supportsSubscription = $request->boolean('supports_subscription');

        $category->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'supports_subscription' => $supportsSubscription,
        ]);

        $category->allServices()->update(['supports_subscription' => $supportsSubscription]);

        return back()->with('success', "Category '{$category->name}' updated successfully.");
    }

    public function categoryToggle(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);
        $state = $category->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Category '{$category->name}' {$state} successfully.");
    }

    public function categoryDestroy(Category $category)
    {
        if ($category->allServices()->exists()) {
            return back()->with('error', "Cannot delete '{$category->name}' because it still has services. Reassign or delete those services first.");
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category '{$name}' deleted successfully.");
    }

    public function services()
    {
        $services = Service::with('category')->orderBy('category_id')->paginate(15);
        $categories = Category::where('is_active', true)->get();

        return view('admin.services', compact('services', 'categories'));
    }

    public function serviceStore(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:15'],
            'is_popular' => ['nullable', 'boolean'],
            'supports_subscription' => ['nullable', 'boolean'],
        ]);

        $category = Category::find($data['category_id']);
        $data['slug'] = Str::slug($data['name']).'-'.rand(100, 999);
        $data['is_active'] = true;
        $data['is_popular'] = $request->boolean('is_popular');
        $data['supports_subscription'] = $request->has('supports_subscription')
            ? $request->boolean('supports_subscription')
            : (bool) ($category?->supports_subscription ?? false);

        Service::create($data);

        return back()->with('success', 'Service created successfully.');
    }

    public function serviceUpdate(Request $request, Service $service)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:15'],
            'is_popular' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'supports_subscription' => ['nullable', 'boolean'],
        ]);

        $service->update([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'discount_price' => $data['discount_price'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'is_popular' => $request->boolean('is_popular'),
            'is_active' => $request->boolean('is_active'),
            'supports_subscription' => $request->boolean('supports_subscription'),
        ]);

        return back()->with('success', "Service '{$service->name}' updated successfully.");
    }

    public function serviceToggle(Service $service)
    {
        $service->update(['is_active' => ! $service->is_active]);
        $state = $service->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Service '{$service->name}' {$state} successfully.");
    }

    public function serviceToggleSubscription(Service $service)
    {
        $newState = ! (bool) $service->supports_subscription;
        $service->update(['supports_subscription' => $newState]);
        $label = $newState ? 'Subscription + One-Time' : 'One-Time Only';

        return back()->with('success', "Booking model for '{$service->name}' set to {$label}.");
    }

    public function serviceDestroy(Service $service)
    {
        if ($service->bookings()->exists()) {
            return back()->with('error', "Cannot delete '{$service->name}' because it has existing bookings. Deactivate it instead.");
        }

        $name = $service->name;
        $service->delete();

        return back()->with('success', "Service '{$name}' deleted successfully.");
    }

    public function memberships()
    {
        $plans = MembershipPlan::withCount('subscribers')->get();

        return view('admin.memberships', compact('plans'));
    }

    public function membershipStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'discount_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = true;

        MembershipPlan::create($data);

        return back()->with('success', 'Membership plan created successfully.');
    }

    public function membershipUpdate(Request $request, MembershipPlan $membership)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'discount_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $membership->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'badge' => $data['badge'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_days' => $data['duration_days'],
            'discount_percentage' => $data['discount_percentage'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Membership plan '{$membership->name}' updated successfully.");
    }

    public function membershipToggle(MembershipPlan $membership)
    {
        $membership->update(['is_active' => ! $membership->is_active]);
        $state = $membership->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Membership plan '{$membership->name}' {$state} successfully.");
    }

    public function membershipDestroy(MembershipPlan $membership)
    {
        if ($membership->subscribers()->exists()) {
            return back()->with('error', "Cannot delete '{$membership->name}' because customers are subscribed to it. Deactivate it instead.");
        }

        $name = $membership->name;
        $membership->delete();

        return back()->with('success', "Membership plan '{$name}' deleted successfully.");
    }

    public function partnerPlans()
    {
        if (! Schema::hasTable('partner_subscription_plans') || ! Schema::hasTable('partner_subscriptions')) {
            return view('admin.partner_plans', [
                'plans' => collect(),
                'totalRevenue' => 0.0,
                'activeSubscribersCount' => 0,
                'recentSubscriptions' => collect(),
            ]);
        }

        $plans = PartnerSubscriptionPlan::withCount('activeSubscribers')->get();

        $totalRevenue = (float) PartnerSubscription::where('status', 'active')->sum('price_paid');
        $activeSubscribersCount = Schema::hasColumn('users', 'partner_subscription_plan_id')
            ? User::where('role', 'provider')
                ->whereNotNull('partner_subscription_plan_id')
                ->where('partner_subscription_expires_at', '>', now())
                ->count()
            : 0;

        $recentSubscriptions = PartnerSubscription::with(['provider', 'plan'])
            ->latest()
            ->take(10)
            ->get();

        return view('admin.partner_plans', compact('plans', 'totalRevenue', 'activeSubscribersCount', 'recentSubscriptions'));
    }

    public function partnerPlanStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'priority_multiplier' => ['required', 'numeric', 'min:1.0', 'max:5.0'],
            'lead_priority' => ['nullable', 'boolean'],
            'perks' => ['nullable', 'string'],
        ]);

        $perksArray = [];
        if (! empty($data['perks'])) {
            $perksArray = array_values(array_filter(array_map('trim', explode("\n", $data['perks']))));
        }

        $data['slug'] = Str::slug($data['name']);
        $data['lead_priority'] = $request->boolean('lead_priority');
        $data['perks'] = $perksArray;
        $data['is_active'] = true;

        PartnerSubscriptionPlan::create($data);

        return back()->with('success', 'Partner subscription plan created successfully.');
    }

    public function partnerPlanToggle(PartnerSubscriptionPlan $plan)
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        $statusText = $plan->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Plan '{$plan->name}' {$statusText} successfully.");
    }

    public function partnerPlanUpdate(Request $request, PartnerSubscriptionPlan $plan)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'badge' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'priority_multiplier' => ['required', 'numeric', 'min:1.0', 'max:5.0'],
            'lead_priority' => ['nullable', 'boolean'],
            'perks' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $perksArray = [];
        if (! empty($data['perks'])) {
            $perksArray = array_values(array_filter(array_map('trim', explode("\n", $data['perks']))));
        }

        $plan->update([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'badge' => $data['badge'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_days' => $data['duration_days'],
            'commission_percentage' => $data['commission_percentage'],
            'priority_multiplier' => $data['priority_multiplier'],
            'lead_priority' => $request->boolean('lead_priority'),
            'perks' => $perksArray,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Partner plan '{$plan->name}' updated successfully.");
    }

    public function partnerPlanDestroy(PartnerSubscriptionPlan $plan)
    {
        if (Schema::hasTable('partner_subscriptions') && $plan->subscriptions()->exists()) {
            return back()->with('error', "Cannot delete '{$plan->name}' because partners have subscribed to it. Deactivate it instead.");
        }

        $name = $plan->name;
        $plan->delete();

        return back()->with('success', "Partner plan '{$name}' deleted successfully.");
    }

    public function paymentsLedger(Request $request)
    {
        $method = $request->query('method');
        $type = $request->query('type');
        $status = $request->query('status');

        $query = Payment::with(['user', 'booking.service'])->orderBy('created_at', 'desc');

        if ($method) {
            $query->where('method', $method);
        }

        if ($type) {
            $query->where('type', $type);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $payments = $query->paginate(20);

        // Financial ledger aggregations
        $grossInflow = (float) Payment::where('status', 'successful')
            ->whereNotIn('type', ['refund', 'provider_payout'])
            ->sum('amount');
        $totalRefunded = (float) Payment::where(function ($q) {
            $q->where('type', 'refund')->orWhere('status', 'refunded');
        })->sum('amount');
        $netSettled = max(0, $grossInflow - $totalRefunded);
        $platformMargin = $netSettled * 0.15;

        return view('admin.payments_ledger', compact(
            'payments',
            'method',
            'type',
            'status',
            'grossInflow',
            'totalRefunded',
            'netSettled',
            'platformMargin'
        ));
    }

    public function processRefund(Request $request, Payment $payment)
    {
        if ($payment->status === 'refunded') {
            return back()->with('error', 'This payment has already been refunded.');
        }

        $refundDestination = $request->input('refund_destination', 'gateway'); // gateway or wallet

        DB::beginTransaction();
        try {
            $amount = (float) $payment->amount;

            if ($payment->method === 'razorpay' && $payment->gateway_payment_id && $refundDestination === 'gateway') {
                $gatewayRefund = $this->paymentService->refundPayment($payment->gateway_payment_id, $amount, [
                    'admin_id' => (string) Auth::id(),
                    'original_txn' => $payment->transaction_id,
                ]);

                $payment->update([
                    'status' => 'refunded',
                    'metadata' => array_merge($payment->metadata ?? [], ['gateway_refund_id' => $gatewayRefund['id'] ?? null]),
                ]);
            } else {
                // Refund to user's wallet
                $user = $payment->user;
                $user->increment('wallet_balance', $amount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'type' => 'credit',
                    'balance_after' => $user->wallet_balance,
                    'description' => "Admin Refund for Txn #{$payment->transaction_id}",
                    'reference_type' => 'admin_refund',
                    'reference_id' => (string) $payment->id,
                ]);

                $payment->update(['status' => 'refunded']);
            }

            // Create ledger entry for the refund
            Payment::create([
                'transaction_id' => 'RFND_'.strtoupper(substr(uniqid(), -8)),
                'user_id' => $payment->user_id,
                'booking_id' => $payment->booking_id,
                'type' => 'refund',
                'method' => $refundDestination === 'gateway' && $payment->method === 'razorpay' ? 'razorpay' : 'wallet',
                'gateway_payment_id' => $payment->gateway_payment_id,
                'amount' => $amount,
                'net_amount' => $amount,
                'status' => 'successful',
                'metadata' => ['original_payment_id' => $payment->id],
            ]);

            if ($payment->booking) {
                $payment->booking->update(['payment_status' => 'refunded', 'status' => 'refunded']);
                $this->notificationService->notifyBookingRefunded($payment->booking, $amount);
            }

            DB::commit();

            return back()->with('success', "Refund of Rs. {$amount} processed successfully via ".($refundDestination === 'gateway' ? 'Razorpay Gateway' : 'User Wallet').'.');

        } catch (Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to process refund: '.$e->getMessage());
        }
    }

    public function cronLogs()
    {
        $logs = CronLog::orderBy('executed_at', 'desc')->paginate(20);
        $lastRun = CronLog::orderBy('executed_at', 'desc')->first();
        $totalRuns = CronLog::count();
        $successfulRuns = CronLog::where('status', 'success')->count();

        return view('admin.cron_logs', compact('logs', 'lastRun', 'totalRuns', 'successfulRuns'));
    }

    public function supportDesk(Request $request)
    {
        $status = $request->query('status');

        $sosAlerts = Schema::hasTable('booking_sos_alerts')
            ? BookingSosAlert::with(['booking.service', 'user'])->latest()->take(25)->get()
            : collect();

        $ticketsQuery = Schema::hasTable('support_tickets')
            ? SupportTicket::with(['user', 'booking.service'])->latest()
            : null;

        if ($ticketsQuery && $status) {
            $ticketsQuery->where('status', $status);
        }

        $tickets = $ticketsQuery ? $ticketsQuery->paginate(15) : collect();

        $openSosCount = Schema::hasTable('booking_sos_alerts')
            ? BookingSosAlert::whereIn('status', ['active', 'acknowledged'])->count()
            : 0;
        $openTicketsCount = Schema::hasTable('support_tickets')
            ? SupportTicket::whereIn('status', ['open', 'in_progress'])->count()
            : 0;

        return view('admin.support_desk', compact('sosAlerts', 'tickets', 'status', 'openSosCount', 'openTicketsCount'));
    }

    public function sosUpdate(Request $request, BookingSosAlert $alert)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,acknowledged,resolved,false_alarm'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $alert->update([
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? $alert->admin_notes,
            'resolved_at' => in_array($data['status'], ['resolved', 'false_alarm'], true) ? now() : null,
        ]);

        return back()->with('success', "SOS Alert #{$alert->id} updated to ".strtoupper($data['status']).'.');
    }

    public function ticketUpdate(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'resolution_notes' => $data['resolution_notes'] ?? $ticket->resolution_notes,
            'resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        return back()->with('success', "Ticket #{$ticket->ticket_number} updated to ".str_replace('_', ' ', $data['status']).'.');
    }

    public function coupons()
    {
        $coupons = Schema::hasTable('coupons')
            ? Coupon::orderBy('created_at', 'desc')->get()
            : collect();

        return view('admin.coupons', compact('coupons'));
    }

    public function couponStore(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_order_value' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['min_order_value'] = $data['min_order_value'] ?? 0;
        $data['is_active'] = true;

        Coupon::create($data);

        return back()->with('success', "Promo coupon '{$data['code']}' created successfully.");
    }

    public function couponUpdate(Request $request, Coupon $coupon)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code,'.$coupon->id],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_order_value' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $coupon->update([
            'code' => strtoupper(trim($data['code'])),
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_value' => $data['min_order_value'] ?? 0,
            'max_discount' => $data['max_discount'] ?? null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Coupon '{$coupon->code}' updated successfully.");
    }

    public function couponToggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        $state = $coupon->is_active ? 'activated' : 'disabled';

        return back()->with('success', "Coupon '{$coupon->code}' {$state}.");
    }

    public function couponDestroy(Coupon $coupon)
    {
        $code = $coupon->code;
        $coupon->delete();

        return back()->with('success', "Coupon '{$code}' deleted.");
    }

    public function rateCards(Request $request)
    {
        $categoryId = $request->query('category_id');
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        $rateCardsQuery = Schema::hasTable('rate_cards')
            ? RateCard::with('category')->orderBy('category_id')->orderBy('item_name')
            : null;

        if ($rateCardsQuery && $categoryId) {
            $rateCardsQuery->where('category_id', $categoryId);
        }

        $rateCards = $rateCardsQuery ? $rateCardsQuery->paginate(20) : collect();

        return view('admin.rate_cards', compact('rateCards', 'categories', 'categoryId'));
    }

    public function rateCardStore(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:spare_part,extra_labour,consumable,inspection_fee'],
            'price' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
        ]);

        $data['item_code'] = 'RC_'.strtoupper(Str::random(6));
        $data['is_active'] = true;

        RateCard::create($data);

        return back()->with('success', "Rate card item '{$data['item_name']}' added.");
    }

    public function rateCardUpdate(Request $request, RateCard $rateCard)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'item_name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:spare_part,extra_labour,consumable,inspection_fee'],
            'price' => ['required', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $rateCard->update([
            'category_id' => $data['category_id'],
            'item_name' => $data['item_name'],
            'type' => $data['type'],
            'price' => $data['price'],
            'unit' => $data['unit'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Rate card item '{$rateCard->item_name}' updated.");
    }

    public function rateCardToggle(RateCard $rateCard)
    {
        $rateCard->update(['is_active' => ! $rateCard->is_active]);

        return back()->with('success', "Rate card item '{$rateCard->item_name}' status updated.");
    }

    public function rateCardDestroy(RateCard $rateCard)
    {
        $name = $rateCard->item_name;
        $rateCard->delete();

        return back()->with('success', "Rate card item '{$name}' deleted.");
    }

    public function payouts(Request $request)
    {
        $status = $request->query('status');

        $payoutsQuery = Schema::hasTable('payout_transactions')
            ? PayoutTransaction::with(['provider', 'booking'])->latest()
            : null;

        if ($payoutsQuery && $status) {
            $payoutsQuery->where('status', $status);
        }

        $payouts = $payoutsQuery ? $payoutsQuery->paginate(20) : collect();

        $pendingAmount = Schema::hasTable('payout_transactions')
            ? (float) PayoutTransaction::whereIn('status', ['pending', 'processing'])->sum('net_amount')
            : 0.0;
        $processedAmount = Schema::hasTable('payout_transactions')
            ? (float) PayoutTransaction::where('status', 'processed')->sum('net_amount')
            : 0.0;
        $totalTds = Schema::hasTable('payout_transactions')
            ? (float) PayoutTransaction::where('status', 'processed')->sum('tds_amount')
            : 0.0;

        return view('admin.payouts', compact('payouts', 'status', 'pendingAmount', 'processedAmount', 'totalTds'));
    }

    public function payoutApprove(Request $request, PayoutTransaction $payout)
    {
        if ($payout->status === 'processed') {
            return back()->with('error', 'This payout is already marked as processed.');
        }

        $data = $request->validate([
            'gateway_payout_id' => ['nullable', 'string', 'max:120'],
        ]);

        $payout->update([
            'status' => 'processed',
            'gateway_payout_id' => $data['gateway_payout_id'] ?: ('UTR_'.strtoupper(Str::random(10))),
            'processed_at' => now(),
            'failure_reason' => null,
        ]);

        return back()->with('success', "Payout #{$payout->payout_number} marked as PAID (₹{$payout->net_amount}).");
    }

    public function payoutReject(Request $request, PayoutTransaction $payout)
    {
        if ($payout->status === 'processed') {
            return back()->with('error', 'Processed payouts cannot be rejected.');
        }

        $data = $request->validate([
            'failure_reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($payout, $data): void {
            $wasNotFailed = $payout->status !== 'failed';

            $payout->update([
                'status' => 'failed',
                'failure_reason' => $data['failure_reason'] ?: 'Rejected by Admin',
            ]);

            if ($wasNotFailed && $payout->provider) {
                $refundAmount = (float) $payout->gross_amount > 0 ? (float) $payout->gross_amount : (float) $payout->net_amount;
                $payout->provider->increment('wallet_balance', $refundAmount);

                WalletTransaction::create([
                    'user_id' => $payout->provider_id,
                    'amount' => $refundAmount,
                    'type' => 'credit',
                    'balance_after' => $payout->provider->wallet_balance,
                    'description' => "Payout #{$payout->payout_number} Rejected & Refunded",
                    'reference_type' => 'payout_reversal',
                    'reference_id' => (string) $payout->id,
                ]);
            }
        });

        return back()->with('success', "Payout #{$payout->payout_number} rejected and balance refunded to partner wallet.");
    }

    public function subscriptions(Request $request)
    {
        $status = $request->query('status');

        $subsQuery = Schema::hasTable('service_subscriptions')
            ? ServiceSubscription::with(['customer', 'provider', 'service.category'])->latest()
            : null;

        if ($subsQuery && $status) {
            $subsQuery->where('status', $status);
        }

        $subscriptions = $subsQuery ? $subsQuery->paginate(20) : collect();
        $providers = User::where('role', 'provider')->where('is_active', true)->orderBy('name')->get();

        $activeCount = Schema::hasTable('service_subscriptions')
            ? ServiceSubscription::where('status', 'active')->count()
            : 0;
        $pausedCount = Schema::hasTable('service_subscriptions')
            ? ServiceSubscription::where('status', 'paused')->count()
            : 0;
        $monthlyValue = Schema::hasTable('service_subscriptions')
            ? (float) ServiceSubscription::where('status', 'active')->sum('total_amount')
            : 0.0;

        return view('admin.subscriptions', compact('subscriptions', 'providers', 'status', 'activeCount', 'pausedCount', 'monthlyValue'));
    }

    public function subscriptionUpdateStatus(Request $request, ServiceSubscription $subscription)
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,paused,cancelled'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'paused') {
            $updates['paused_at'] = now();
        } elseif ($data['status'] === 'cancelled') {
            $updates['cancelled_at'] = now();
            $updates['cancellation_reason'] = $data['cancellation_reason'] ?: 'Cancelled by Admin';
        } elseif ($data['status'] === 'active') {
            $updates['paused_at'] = null;
        }

        $subscription->update($updates);

        return back()->with('success', "Subscription #{$subscription->subscription_number} updated to {$data['status']}.");
    }

    public function subscriptionAssignProvider(Request $request, ServiceSubscription $subscription)
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:users,id'],
        ]);

        $subscription->update(['provider_id' => $data['provider_id']]);

        return back()->with('success', "Technician assigned to Subscription #{$subscription->subscription_number}.");
    }

    public function surgeSettings()
    {
        $surges = Schema::hasTable('surge_settings')
            ? SurgeSetting::latest()->get()
            : collect();

        return view('admin.surge', compact('surges'));
    }

    public function surgeStore(Request $request)
    {
        $data = $request->validate([
            'surge_label' => ['required', 'string', 'max:120'],
            'multiplier' => ['required', 'numeric', 'min:1.0', 'max:5.0'],
            'reason' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'string', 'max:20'],
            'end_time' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        SurgeSetting::create([
            'surge_label' => $data['surge_label'],
            'multiplier' => $data['multiplier'],
            'reason' => $data['reason'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Surge rule '{$data['surge_label']}' created.");
    }

    public function surgeUpdate(Request $request, SurgeSetting $surge)
    {
        $data = $request->validate([
            'surge_label' => ['required', 'string', 'max:120'],
            'multiplier' => ['required', 'numeric', 'min:1.0', 'max:5.0'],
            'reason' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'string', 'max:20'],
            'end_time' => ['nullable', 'string', 'max:20'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $surge->update([
            'surge_label' => $data['surge_label'],
            'multiplier' => $data['multiplier'],
            'reason' => $data['reason'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Surge rule '{$surge->surge_label}' updated.");
    }

    public function surgeToggle(SurgeSetting $surge)
    {
        $surge->update(['is_active' => ! $surge->is_active]);

        return back()->with('success', "Surge rule '{$surge->surge_label}' toggled.");
    }

    public function surgeDestroy(SurgeSetting $surge)
    {
        $label = $surge->surge_label;
        $surge->delete();

        return back()->with('success', "Surge rule '{$label}' deleted.");
    }

    public function trainingModules()
    {
        $modules = Schema::hasTable('partner_training_modules')
            ? PartnerTrainingModule::with('category')->withCount('progress')->orderBy('order')->get()
            : collect();
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();
        $recentProgress = Schema::hasTable('partner_module_progress')
            ? PartnerModuleProgress::with(['provider', 'module'])->latest()->take(15)->get()
            : collect();

        return view('admin.training', compact('modules', 'categories', 'recentProgress'));
    }

    public function trainingStore(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'video_url' => ['required', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        PartnerTrainingModule::create([
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'slug' => Str::slug($data['title']).'-'.rand(100, 999),
            'description' => $data['description'] ?? null,
            'video_url' => $data['video_url'],
            'duration_minutes' => $data['duration_minutes'],
            'passing_score' => $data['passing_score'],
            'order' => $data['order'] ?? 0,
            'is_mandatory' => $request->boolean('is_mandatory'),
            'quiz_questions' => [],
        ]);

        return back()->with('success', "Training module '{$data['title']}' created.");
    }

    public function trainingUpdate(Request $request, PartnerTrainingModule $module)
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'video_url' => ['required', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'order' => ['nullable', 'integer', 'min:0'],
            'is_mandatory' => ['nullable', 'boolean'],
        ]);

        $module->update([
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'video_url' => $data['video_url'],
            'duration_minutes' => $data['duration_minutes'],
            'passing_score' => $data['passing_score'],
            'order' => $data['order'] ?? 0,
            'is_mandatory' => $request->boolean('is_mandatory'),
        ]);

        return back()->with('success', "Training module '{$module->title}' updated.");
    }

    public function trainingDestroy(PartnerTrainingModule $module)
    {
        $title = $module->title;
        $module->delete();

        return back()->with('success', "Training module '{$title}' deleted.");
    }

    public function reviewsAndReferrals()
    {
        $reviews = Schema::hasTable('reviews')
            ? Review::with(['customer', 'provider', 'booking.service'])->latest()->paginate(15)
            : collect();

        $referrals = Schema::hasTable('referral_rewards')
            ? ReferralReward::with(['referrer', 'referee', 'booking'])->latest()->take(25)->get()
            : collect();

        $avgRating = Schema::hasTable('reviews') ? round((float) Review::avg('rating'), 2) : 0.0;
        $totalTips = Schema::hasTable('reviews') ? (float) Review::sum('tip_amount') : 0.0;

        return view('admin.reviews', compact('reviews', 'referrals', 'avgRating', 'totalTips'));
    }

    public function reviewDestroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Review removed from public catalog.');
    }

    public function referralUpdateStatus(Request $request, ReferralReward $reward)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,credited,cancelled'],
        ]);

        $reward->update([
            'status' => $data['status'],
            'credited_at' => $data['status'] === 'credited' ? now() : $reward->credited_at,
        ]);

        return back()->with('success', "Referral reward #{$reward->id} updated to {$data['status']}.");
    }

    public function broadcastsAndWallet()
    {
        $users = User::whereIn('role', ['customer', 'provider'])->orderBy('name')->get(['id', 'name', 'phone', 'role', 'wallet_balance']);
        $recentWalletTxns = Schema::hasTable('wallet_transactions')
            ? WalletTransaction::with('user')->whereIn('reference_type', ['admin_credit', 'admin_debit', 'admin_adjustment'])->latest()->take(20)->get()
            : collect();
        $recentBroadcasts = Schema::hasTable('notifications')
            ? Notification::where('type', 'admin_broadcast')->latest()->take(15)->get()
            : collect();

        return view('admin.broadcasts', compact('users', 'recentWalletTxns', 'recentBroadcasts'));
    }

    public function broadcastSend(Request $request)
    {
        $data = $request->validate([
            'audience' => ['required', 'in:all,customer,provider,specific'],
            'user_id' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1000'],
            'action_url' => ['nullable', 'string', 'max:255'],
        ]);

        $query = User::query()->where('is_active', true);
        if ($data['audience'] === 'customer') {
            $query->where('role', 'customer');
        } elseif ($data['audience'] === 'provider') {
            $query->where('role', 'provider');
        } elseif ($data['audience'] === 'specific' && ! empty($data['user_id'])) {
            $query->where('id', $data['user_id']);
        } else {
            $query->whereIn('role', ['customer', 'provider']);
        }

        $recipients = $query->pluck('id');
        foreach ($recipients as $uid) {
            Notification::create([
                'user_id' => $uid,
                'type' => 'admin_broadcast',
                'title' => $data['title'],
                'message' => $data['message'],
                'action_url' => $data['action_url'] ?? '/',
                'icon' => 'megaphone',
            ]);
        }

        return back()->with('success', "Broadcast sent to {$recipients->count()} user(s).");
    }

    public function walletAdjust(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'direction' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $targetUser = User::findOrFail($data['user_id']);
        $amount = (float) $data['amount'];

        if ($data['direction'] === 'debit' && (float) $targetUser->wallet_balance < $amount) {
            return back()->with('error', "Insufficient wallet balance for {$targetUser->name} (Current: ₹{$targetUser->wallet_balance}).");
        }

        DB::transaction(function () use ($targetUser, $data, $amount): void {
            if ($data['direction'] === 'credit') {
                $targetUser->increment('wallet_balance', $amount);
            } else {
                $targetUser->decrement('wallet_balance', $amount);
            }

            WalletTransaction::create([
                'user_id' => $targetUser->id,
                'amount' => $amount,
                'type' => $data['direction'],
                'balance_after' => $targetUser->fresh()->wallet_balance,
                'description' => "Admin {$data['direction']}: {$data['reason']}",
                'reference_type' => $data['direction'] === 'credit' ? 'admin_credit' : 'admin_debit',
                'reference_id' => (string) Auth::id(),
            ]);
        });

        return back()->with('success', "Wallet {$data['direction']} of ₹{$amount} applied to {$targetUser->name}.");
    }
}
