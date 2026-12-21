<?php

use App\Http\Controllers\Api\V1\AdminFleetController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\HomeController;
use App\Http\Controllers\Api\V1\PartnerTrainingController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProviderController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\UserController;
use App\Models\SurgeSetting;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sakhi Sevak Mobile & SPA REST API Routes (V1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public / Discovery Endpoints
    Route::get('/home', [HomeController::class, 'discovery']);
    Route::get('/categories', [HomeController::class, 'categories']);
    Route::get('/memberships', [HomeController::class, 'memberships']);
    Route::get('/services', [ServiceController::class, 'index']);
    Route::get('/services/slots', [ServiceController::class, 'slots']);
    Route::get('/rate-cards', [ServiceController::class, 'rateCards']);
    Route::get('/services/{id}', [ServiceController::class, 'show']);
    Route::get('/services/{id}/subscription-quote', [SubscriptionController::class, 'quote']);
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);
    Route::get('/surge/current', fn () => response()->json(['surge' => SurgeSetting::current()]));

    // Public Authentication
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/register-partner', [AuthController::class, 'registerPartner']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp']);
    Route::post('/auth/otp/resend', [AuthController::class, 'resendOtp']);
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);

    // Authenticated Endpoints (Sanctum Bearer Token)
    Route::middleware('auth:sanctum')->group(function () {

        // User / Profile & Partner Status
        Route::get('/auth/user', [AuthController::class, 'user']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/partner/status', [AuthController::class, 'partnerStatus']);
        Route::get('/partner/kyc-documents', [AuthController::class, 'getKycDocuments']);
        Route::post('/partner/kyc/upload', [AuthController::class, 'uploadKycDocument']);

        // Bookings
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
        Route::get('/bookings/{id}/tracking', [BookingController::class, 'tracking']);
        Route::get('/bookings/{id}/invoice', [BookingController::class, 'invoice']);
        Route::post('/bookings/{id}/call', [BookingController::class, 'initiateCall']);
        Route::post('/bookings/{id}/call-end', [BookingController::class, 'endCall']);
        Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
        Route::post('/bookings/{id}/reschedule', [BookingController::class, 'reschedule']);
        Route::post('/bookings/{id}/sos', [BookingController::class, 'triggerSos']);
        Route::post('/bookings/{id}/review', [BookingController::class, 'review']);
        Route::post('/bookings/{id}/claim-warranty', [BookingController::class, 'claimWarranty']);
        Route::get('/bookings/{id}/addons', [BookingController::class, 'getAddons']);
        Route::post('/bookings/{id}/addons/{addonId}/respond', [BookingController::class, 'respondAddon']);

        // Real-Time In-App Chat
        Route::get('/bookings/{id}/messages', [BookingController::class, 'getMessages']);
        Route::post('/bookings/{id}/messages', [BookingController::class, 'sendMessage']);
        Route::post('/bookings/{id}/messages/read', [BookingController::class, 'markMessagesRead']);

        // Recurring Service Subscriptions
        Route::get('/subscriptions', [SubscriptionController::class, 'index']);
        Route::post('/subscriptions', [SubscriptionController::class, 'store']);
        Route::get('/subscriptions/{id}', [SubscriptionController::class, 'show']);
        Route::post('/subscriptions/{id}/pause', [SubscriptionController::class, 'pause']);
        Route::post('/subscriptions/{id}/resume', [SubscriptionController::class, 'resume']);
        Route::post('/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel']);

        // Payments
        Route::post('/payments/create-order', [PaymentController::class, 'createOrder']);
        Route::post('/payments/verify', [PaymentController::class, 'verify']);

        // Wallet & Notifications
        Route::get('/wallet', [UserController::class, 'wallet']);
        Route::get('/user/referral', [UserController::class, 'referral']);
        Route::get('/notifications', [UserController::class, 'notifications']);
        Route::post('/notifications/mark-all-read', [UserController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{id}/read', [UserController::class, 'markNotificationRead']);

        // Support Tickets & Automated Dispute Resolution
        Route::get('/support/tickets', [SupportTicketController::class, 'index']);
        Route::post('/support/tickets', [SupportTicketController::class, 'store']);
        Route::get('/support/tickets/{id}', [SupportTicketController::class, 'show']);

        // Provider Portal (Protected: Requires Verified & Approved Partner)
        Route::prefix('provider')->middleware('partner.approved')->group(function () {
            Route::get('/dashboard', [ProviderController::class, 'dashboard']);
            Route::get('/scorecard', [ProviderController::class, 'scorecard']);
            Route::post('/toggle-shift', [ProviderController::class, 'toggleShift']);
            Route::post('/location', [ProviderController::class, 'updateLocation']);
            Route::post('/payout-account', [ProviderController::class, 'updatePayoutAccount']);
            Route::get('/payouts', [ProviderController::class, 'payouts']);
            Route::post('/withdraw', [ProviderController::class, 'withdraw']);

            // Partner Training LMS & Academy
            Route::get('/training/modules', [PartnerTrainingController::class, 'modules']);
            Route::post('/training/modules/{id}/complete-video', [PartnerTrainingController::class, 'completeVideo']);
            Route::post('/training/modules/{id}/submit-quiz', [PartnerTrainingController::class, 'submitQuiz']);

            // Partner Subscription Plans & Commission Discounts
            Route::get('/subscription-plans', [ProviderController::class, 'subscriptionPlans']);
            Route::get('/my-subscription', [ProviderController::class, 'mySubscription']);
            Route::post('/subscribe', [ProviderController::class, 'subscribe']);
            Route::post('/subscription/cancel', [ProviderController::class, 'cancelSubscription']);
            Route::get('/offers', [ProviderController::class, 'offers']);
            Route::post('/offers/{id}/accept', [ProviderController::class, 'acceptOffer']);
            Route::post('/offers/{id}/reject', [ProviderController::class, 'rejectOffer']);
            Route::get('/jobs', [ProviderController::class, 'jobs']);
            Route::post('/jobs/{id}/update-status', [ProviderController::class, 'updateJobStatus']);
            Route::post('/jobs/{id}/addons', [ProviderController::class, 'requestAddon']);
            Route::post('/jobs/{id}/telematics', [ProviderController::class, 'recordJobTelematics']);
            Route::post('/jobs/{id}/before-photos', [ProviderController::class, 'uploadBeforePhotos']);
            Route::post('/jobs/{id}/after-photos', [ProviderController::class, 'uploadAfterPhotos']);
            Route::get('/services', [ProviderController::class, 'services']);
            Route::post('/services', [ProviderController::class, 'storeService']);
            Route::post('/services/{id}/toggle', [ProviderController::class, 'toggleService']);
            Route::post('/services/{id}/update-price', [ProviderController::class, 'updatePrice']);
            Route::delete('/services/{id}', [ProviderController::class, 'removeService']);
            Route::get('/service-requests', [ProviderController::class, 'serviceRequests']);
            Route::post('/service-requests', [ProviderController::class, 'storeServiceRequest']);
            Route::post('/simulate-offer', [ProviderController::class, 'simulateOffer']);
        });

        // Admin Live Fleet & Dynamic Surge Pricing APIs
        Route::prefix('admin')->group(function () {
            Route::get('/fleet/live-map', [AdminFleetController::class, 'liveFleetMap']);
            Route::post('/surge/update', [AdminFleetController::class, 'updateSurge']);
        });
    });
});
