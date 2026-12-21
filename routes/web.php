<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProviderController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sakhi Sevak Blue-Collar Service Platform
|--------------------------------------------------------------------------
*/

// Public Guest & Urban Company-Style Browsing Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/splash', [HomeController::class, 'splash'])->name('splash');
Route::get('/onboarding', [HomeController::class, 'onboarding'])->name('onboarding');
Route::get('/settings', [HomeController::class, 'settings'])->name('settings');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/help-support', [HomeController::class, 'helpSupport'])->name('help.support');
Route::get('/services', [HomeController::class, 'services'])->name('services');
Route::get('/services/{service}', [HomeController::class, 'serviceDetails'])->name('services.show');
Route::get('/memberships', [HomeController::class, 'memberships'])->name('memberships');

// Booking Experience Routes (Accessible for guests and authenticated customers)
Route::get('/customer/book/{service}', [CustomerController::class, 'createBooking'])->name('customer.book');
Route::get('/book/{service}', [CustomerController::class, 'createBooking']);
Route::post('/customer/book', [CustomerController::class, 'storeBooking'])->name('customer.book.store')->middleware('throttle:10,1');
Route::get('/book/demo/{service?}', [CustomerController::class, 'demoBooking'])->name('book.demo');
Route::get('/payments/demo', [PaymentController::class, 'demoCheckout'])->name('payments.demo');
Route::get('/profile/demo', [AuthController::class, 'demoProfile'])->name('profile.demo');
Route::get('/bookings/{booking}/confirmed', [CustomerController::class, 'bookingConfirmed'])->name('bookings.confirmed');
Route::get('/bookings/{booking}/tracking', [CustomerController::class, 'bookingTracking'])->name('bookings.tracking');
Route::get('/bookings/{booking}/review', [CustomerController::class, 'bookingReview'])->name('bookings.review_page');
Route::post('/bookings/demo/review', [CustomerController::class, 'demoReview'])->name('bookings.demo_review');

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/partner/register', [AuthController::class, 'showPartnerRegister'])->name('partner.register');
    Route::post('/partner/register', [AuthController::class, 'registerPartner'])->name('partner.register.store')->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Development & Testing Role Switcher (Disabled in Production)
if (! app()->isProduction()) {
    Route::get('/switch-user/{role}', function ($role) {
        $email = match ($role) {
            'customer' => 'customer@sakhisevak.com',
            'provider' => 'provider@sakhisevak.com',
            'admin' => 'admin@sakhisevak.com',
            default => null,
        };
        if ($email && $user = User::where('email', $email)->first()) {
            Auth::login($user);

            return match ($role) {
                'customer' => redirect()->route('home'),
                'provider' => redirect()->route('provider.dashboard'),
                'admin' => redirect()->route('admin.dashboard'),
                default => redirect('/'),
            };
        }

        return redirect('/');
    })->name('switch.user');
}

// Webhook for Razorpay (Excluded from CSRF in bootstrap/app.php)
Route::post('/payments/razorpay/webhook', [PaymentController::class, 'handleWebhook'])->name('payments.webhook');

// External Cron Endpoint (Token-protected)
Route::get('/cron/run', [CronController::class, 'run'])->name('cron.run');

// Authenticated General Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::get('/profile/edit', [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/addresses', [AuthController::class, 'addresses'])->name('profile.addresses');
    Route::post('/profile/addresses', [AuthController::class, 'updateAddresses'])->name('profile.addresses.update');

    // Payment Gateway Interaction (Razorpay Http)
    Route::prefix('payments')->name('payments.')->middleware('throttle:20,1')->group(function () {
        Route::get('/checkout/{type}/{id}', [PaymentController::class, 'checkout'])->name('checkout');
        Route::post('/verify', [PaymentController::class, 'verifyPayment'])->name('verify');
        Route::get('/failed/{id}', [PaymentController::class, 'failure'])->name('failed');
        Route::get('/retry/{id}', [PaymentController::class, 'retry'])->name('retry');
    });
});

// Customer Portal Routes
Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerController::class, 'dashboard'])->name('dashboard');
    Route::get('/services', [CustomerController::class, 'services'])->name('services');
    Route::get('/services/{service}', [CustomerController::class, 'serviceDetails'])->name('services.show');
    Route::get('/bookings', [CustomerController::class, 'myBookings'])->name('bookings');
    Route::get('/bookings/{booking}', [CustomerController::class, 'bookingDetails'])->name('bookings.show');
    Route::post('/bookings/{booking}/cancel', [CustomerController::class, 'cancelBooking'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/review', [CustomerController::class, 'storeReview'])->name('bookings.review');
    Route::post('/bookings/{booking}/addons/{addon}/respond', [CustomerController::class, 'respondAddon'])->name('bookings.addons.respond');
    Route::get('/memberships', [CustomerController::class, 'memberships'])->name('memberships');
    Route::get('/wallet', [CustomerController::class, 'wallet'])->name('wallet');
    Route::get('/notifications', [CustomerController::class, 'notifications'])->name('notifications');
});

// Provider / Technician Portal Routes
Route::middleware(['auth', 'role:provider'])->prefix('provider')->name('provider.')->group(function () {
    Route::get('/pending', [ProviderController::class, 'pendingApproval'])->name('pending');

    Route::middleware('partner.approved')->group(function () {
        Route::get('/dashboard', [ProviderController::class, 'dashboard'])->name('dashboard');
        Route::post('/toggle-shift', [ProviderController::class, 'toggleShift'])->name('toggle_shift');
        Route::post('/location', [ProviderController::class, 'updateLocation'])->name('update_location');
        Route::get('/offers', [ProviderController::class, 'offers'])->name('offers');
        Route::post('/offers/{offer}/accept', [ProviderController::class, 'acceptOffer'])->name('offers.accept');
        Route::post('/offers/{offer}/reject', [ProviderController::class, 'rejectOffer'])->name('offers.reject');
        Route::get('/jobs', [ProviderController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/{booking}', [ProviderController::class, 'jobDetails'])->name('jobs.show');
        Route::post('/jobs/{booking}/update-status', [ProviderController::class, 'updateJobStatus'])->name('jobs.update_status')->middleware('throttle:10,1');
        Route::post('/jobs/{booking}/addons', [ProviderController::class, 'requestAddon'])->name('jobs.addons.request')->middleware('throttle:10,1');
        Route::post('/jobs/{booking}/upload-photos', [ProviderController::class, 'uploadPhotos'])->name('jobs.upload_photos')->middleware('throttle:10,1');
        Route::get('/services', [ProviderController::class, 'services'])->name('services');
        Route::post('/services', [ProviderController::class, 'storeService'])->name('services.store');
        Route::post('/services/{service}/toggle', [ProviderController::class, 'toggleServiceStatus'])->name('services.toggle');
        Route::post('/services/{service}/update-price', [ProviderController::class, 'updateServicePrice'])->name('services.update_price');
        Route::delete('/services/{service}', [ProviderController::class, 'removeService'])->name('services.destroy');
        Route::post('/services/skills', [ProviderController::class, 'updateSkills'])->name('services.skills');
        Route::get('/kyc', [ProviderController::class, 'kyc'])->name('kyc');
        Route::post('/kyc/upload', [ProviderController::class, 'storeKyc'])->name('kyc.upload')->middleware('throttle:10,1');
        Route::get('/earnings', [ProviderController::class, 'earnings'])->name('earnings');
        Route::get('/notifications', [ProviderController::class, 'notifications'])->name('notifications');
    });
});

// Admin Portal Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings');
    Route::get('/bookings/{booking}', [AdminController::class, 'bookingDetails'])->name('bookings.show');
    Route::post('/bookings/{booking}/assign', [AdminController::class, 'assignProvider'])->name('bookings.assign');
    Route::post('/bookings/{booking}/force-status', [AdminController::class, 'bookingForceStatus'])->name('bookings.force_status');
    Route::get('/providers', [AdminController::class, 'providers'])->name('providers');
    Route::post('/providers', [AdminController::class, 'providerStore'])->name('providers.store');
    Route::post('/providers/{user}/kyc', [AdminController::class, 'updateKycStatus'])->name('providers.kyc');
    Route::get('/service-requests', [AdminController::class, 'serviceRequests'])->name('service_requests');
    Route::post('/service-requests/{customRequest}/approve', [AdminController::class, 'serviceRequestApprove'])->name('service_requests.approve');
    Route::post('/service-requests/{customRequest}/reject', [AdminController::class, 'serviceRequestReject'])->name('service_requests.reject');
    Route::get('/kyc/document/{document}', [AdminController::class, 'viewKycDocument'])->name('kyc.document');
    Route::get('/customers', [AdminController::class, 'customers'])->name('customers');
    Route::post('/customers', [AdminController::class, 'customerStore'])->name('customers.store');
    Route::put('/customers/{customer}', [AdminController::class, 'customerUpdate'])->name('customers.update');
    Route::post('/customers/{customer}/toggle', [AdminController::class, 'customerToggle'])->name('customers.toggle');
    Route::delete('/customers/{customer}', [AdminController::class, 'customerDestroy'])->name('customers.destroy');

    Route::get('/categories', [AdminController::class, 'categories'])->name('categories');
    Route::post('/categories', [AdminController::class, 'categoryStore'])->name('categories.store');
    Route::put('/categories/{category}', [AdminController::class, 'categoryUpdate'])->name('categories.update');
    Route::post('/categories/{category}/toggle', [AdminController::class, 'categoryToggle'])->name('categories.toggle');
    Route::post('/categories/{category}/toggle-subscription', [AdminController::class, 'categoryToggleSubscription'])->name('categories.toggle_subscription');
    Route::delete('/categories/{category}', [AdminController::class, 'categoryDestroy'])->name('categories.destroy');

    Route::get('/services', [AdminController::class, 'services'])->name('services');
    Route::post('/services', [AdminController::class, 'serviceStore'])->name('services.store');
    Route::put('/services/{service}', [AdminController::class, 'serviceUpdate'])->name('services.update');
    Route::post('/services/{service}/toggle', [AdminController::class, 'serviceToggle'])->name('services.toggle');
    Route::post('/services/{service}/toggle-subscription', [AdminController::class, 'serviceToggleSubscription'])->name('services.toggle_subscription');
    Route::delete('/services/{service}', [AdminController::class, 'serviceDestroy'])->name('services.destroy');

    Route::get('/memberships', [AdminController::class, 'memberships'])->name('memberships');
    Route::post('/memberships', [AdminController::class, 'membershipStore'])->name('memberships.store');
    Route::put('/memberships/{membership}', [AdminController::class, 'membershipUpdate'])->name('memberships.update');
    Route::post('/memberships/{membership}/toggle', [AdminController::class, 'membershipToggle'])->name('memberships.toggle');
    Route::delete('/memberships/{membership}', [AdminController::class, 'membershipDestroy'])->name('memberships.destroy');

    Route::get('/partner-plans', [AdminController::class, 'partnerPlans'])->name('partner_plans');
    Route::post('/partner-plans', [AdminController::class, 'partnerPlanStore'])->name('partner_plans.store');
    Route::put('/partner-plans/{plan}', [AdminController::class, 'partnerPlanUpdate'])->name('partner_plans.update');
    Route::post('/partner-plans/{plan}/toggle', [AdminController::class, 'partnerPlanToggle'])->name('partner_plans.toggle');
    Route::delete('/partner-plans/{plan}', [AdminController::class, 'partnerPlanDestroy'])->name('partner_plans.destroy');
    Route::get('/payments', [AdminController::class, 'paymentsLedger'])->name('payments');
    Route::post('/payments/{payment}/refund', [AdminController::class, 'processRefund'])->name('payments.refund');
    Route::get('/cron-logs', [AdminController::class, 'cronLogs'])->name('cron.logs');

    // Top Priority Command Center Modules
    Route::get('/support', [AdminController::class, 'supportDesk'])->name('support');
    Route::get('/tickets', [AdminController::class, 'supportDesk'])->name('tickets');
    Route::post('/support/sos/{alert}', [AdminController::class, 'sosUpdate'])->name('support.sos.update');
    Route::post('/support/tickets/{ticket}', [AdminController::class, 'ticketUpdate'])->name('support.tickets.update');

    Route::get('/coupons', [AdminController::class, 'coupons'])->name('coupons');
    Route::post('/coupons', [AdminController::class, 'couponStore'])->name('coupons.store');
    Route::put('/coupons/{coupon}', [AdminController::class, 'couponUpdate'])->name('coupons.update');
    Route::post('/coupons/{coupon}/toggle', [AdminController::class, 'couponToggle'])->name('coupons.toggle');
    Route::delete('/coupons/{coupon}', [AdminController::class, 'couponDestroy'])->name('coupons.destroy');

    Route::get('/rate-cards', [AdminController::class, 'rateCards'])->name('rate_cards');
    Route::post('/rate-cards', [AdminController::class, 'rateCardStore'])->name('rate_cards.store');
    Route::put('/rate-cards/{rateCard}', [AdminController::class, 'rateCardUpdate'])->name('rate_cards.update');
    Route::post('/rate-cards/{rateCard}/toggle', [AdminController::class, 'rateCardToggle'])->name('rate_cards.toggle');
    Route::delete('/rate-cards/{rateCard}', [AdminController::class, 'rateCardDestroy'])->name('rate_cards.destroy');

    Route::get('/payouts', [AdminController::class, 'payouts'])->name('payouts');
    Route::post('/payouts/{payout}/approve', [AdminController::class, 'payoutApprove'])->name('payouts.approve');
    Route::post('/payouts/{payout}/reject', [AdminController::class, 'payoutReject'])->name('payouts.reject');

    Route::get('/subscriptions', [AdminController::class, 'subscriptions'])->name('subscriptions');
    Route::post('/subscriptions/{subscription}/status', [AdminController::class, 'subscriptionUpdateStatus'])->name('subscriptions.status');
    Route::post('/subscriptions/{subscription}/assign', [AdminController::class, 'subscriptionAssignProvider'])->name('subscriptions.assign');

    // Surge Pricing, Partner Academy LMS, Reviews & Referrals, Broadcasts & Wallet Adjustments
    Route::get('/surge', [AdminController::class, 'surgeSettings'])->name('surge');
    Route::post('/surge', [AdminController::class, 'surgeStore'])->name('surge.store');
    Route::put('/surge/{surge}', [AdminController::class, 'surgeUpdate'])->name('surge.update');
    Route::post('/surge/{surge}/toggle', [AdminController::class, 'surgeToggle'])->name('surge.toggle');
    Route::delete('/surge/{surge}', [AdminController::class, 'surgeDestroy'])->name('surge.destroy');

    Route::get('/training', [AdminController::class, 'trainingModules'])->name('training');
    Route::post('/training', [AdminController::class, 'trainingStore'])->name('training.store');
    Route::put('/training/{module}', [AdminController::class, 'trainingUpdate'])->name('training.update');
    Route::delete('/training/{module}', [AdminController::class, 'trainingDestroy'])->name('training.destroy');

    Route::get('/reviews', [AdminController::class, 'reviewsAndReferrals'])->name('reviews');
    Route::delete('/reviews/{review}', [AdminController::class, 'reviewDestroy'])->name('reviews.destroy');
    Route::post('/referrals/{reward}/status', [AdminController::class, 'referralUpdateStatus'])->name('referrals.status');

    Route::get('/broadcasts', [AdminController::class, 'broadcastsAndWallet'])->name('broadcasts');
    Route::post('/broadcasts', [AdminController::class, 'broadcastSend'])->name('broadcasts.send');
    Route::post('/wallet-adjust', [AdminController::class, 'walletAdjust'])->name('wallet.adjust');
});
