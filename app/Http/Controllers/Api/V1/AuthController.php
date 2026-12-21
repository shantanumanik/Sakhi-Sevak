<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\KycDocument;
use App\Models\ReferralReward;
use App\Models\User;
use App\Services\Messaging\Msg91Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new customer or provider account.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:15', 'unique:users,phone'],
            'role' => ['required', 'in:customer,provider'],
            'skills' => ['nullable', 'array'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'password' => ['required', 'string', 'min:6'],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        $referrer = null;
        if (! empty($data['referral_code'])) {
            $referrer = User::where('referral_code', strtoupper(trim($data['referral_code'])))->first();
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'],
            'role' => $data['role'],
            'skills' => $data['role'] === 'provider' ? ($data['skills'] ?? ['general']) : null,
            'hourly_rate' => $data['role'] === 'provider' ? ($data['hourly_rate'] ?? 300) : 0,
            'kyc_status' => $data['role'] === 'provider' ? 'pending' : 'approved',
            'address' => $data['address'],
            'city' => $data['city'],
            'state' => $data['state'],
            'pincode' => $data['pincode'],
            'password' => Hash::make($data['password']),
            'wallet_balance' => 0.00,
            'is_active' => true,
            'referral_code' => User::generateUniqueReferralCode($data['name']),
            'referred_by' => $referrer?->id,
        ]);

        if ($referrer) {
            ReferralReward::create([
                'referrer_id' => $referrer->id,
                'referee_id' => $user->id,
                'referrer_amount' => 100.00,
                'referee_amount' => 100.00,
                'status' => 'pending',
                'notes' => "Pending first completed service by {$user->name}",
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'token' => $token,
            'user' => $user->load('membershipPlan'),
        ], 201);
    }

    /**
     * Authenticate user credentials and return bearer token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user) {
            if (str_ends_with($email, '@sakhisevak.com')) {
                $altEmail = str_replace('@sakhisevak.com', '@aajivika.com', $email);
                $user = User::where('email', $altEmail)->first();
            } elseif (str_ends_with($email, '@aajivika.com')) {
                $altEmail = str_replace('@aajivika.com', '@sakhisevak.com', $email);
                $user = User::where('email', $altEmail)->first();
            }
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        if (! $user->is_active) {
            if ($user->role === 'provider' && (! $user->is_approved || $user->kyc_status === 'pending')) {
                $token = $user->createToken('partner-auth-token')->plainTextToken;

                return response()->json([
                    'message' => 'Partner account pending admin approval.',
                    'token' => $token,
                    'user' => $user->load(['membershipPlan', 'primaryCategory']),
                    'is_approved' => false,
                    'approval_status' => $user->kyc_status ?? 'pending',
                    'enrolled_in_training' => (bool) $user->enrolled_in_training,
                    'training_course_name' => $user->training_course_name,
                ]);
            }

            return response()->json([
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user->load(['membershipPlan', 'primaryCategory']),
            'is_approved' => (bool) $user->is_approved,
            'approval_status' => $user->kyc_status,
        ]);
    }

    /**
     * Send Phone OTP via MSG91 for passwordless login or signup.
     */
    public function sendOtp(Request $request, Msg91Service $msg91): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:16'],
        ]);

        $result = $msg91->sendOtp($data['phone']);

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'message' => $result['message'] ?? 'Could not send OTP.',
            ], 502);
        }

        return response()->json([
            'message' => ($result['simulated'] ?? false)
                ? 'OTP simulated in sandbox mode (use 1234).'
                : 'OTP sent successfully.',
            'mobile' => $result['mobile'],
            'simulated' => (bool) ($result['simulated'] ?? false),
            'request_id' => $result['request_id'] ?? null,
        ]);
    }

    /**
     * Resend Phone OTP via MSG91 (text or voice).
     */
    public function resendOtp(Request $request, Msg91Service $msg91): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:16'],
            'retry_type' => ['nullable', 'in:text,voice'],
        ]);

        $result = $msg91->resendOtp($data['phone'], $data['retry_type'] ?? 'text');

        if (! ($result['success'] ?? false)) {
            return response()->json([
                'message' => $result['message'] ?? 'Could not resend OTP.',
            ], 502);
        }

        return response()->json([
            'message' => $result['message'] ?? 'OTP resent successfully.',
            'simulated' => (bool) ($result['simulated'] ?? false),
        ]);
    }

    /**
     * Verify Phone OTP via MSG91 and issue Sanctum token (logs in or registers user).
     */
    public function verifyOtp(Request $request, Msg91Service $msg91): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'min:10', 'max:16'],
            'otp' => ['required', 'string', 'min:4', 'max:9'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'role' => ['nullable', 'in:customer,provider'],
            'referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        $verification = $msg91->verifyOtp($data['phone'], $data['otp']);

        if (! ($verification['success'] ?? false)) {
            return response()->json([
                'message' => $verification['message'] ?? 'Invalid or expired OTP.',
            ], 422);
        }

        $normalized = $msg91->normalizeMobile($data['phone']);
        $tenDigit = strlen($normalized) > 10 ? substr($normalized, -10) : $normalized;

        $user = User::whereIn('phone', array_unique([
            trim($data['phone']),
            $normalized,
            '+'.$normalized,
            $tenDigit,
        ]))->first();

        $isNewUser = false;

        if (! $user) {
            $isNewUser = true;
            $role = $data['role'] ?? 'customer';
            $name = ! empty($data['name']) ? trim($data['name']) : 'Sakhi User '.substr($tenDigit, -4);
            $email = ! empty($data['email'])
                ? strtolower(trim($data['email']))
                : "{$normalized}@phone.sakhisevak.com";

            if (User::where('email', $email)->exists()) {
                $email = "{$normalized}.".Str::lower(Str::random(4)).'@phone.sakhisevak.com';
            }

            $referrer = null;
            if (! empty($data['referral_code'])) {
                $referrer = User::where('referral_code', strtoupper(trim($data['referral_code'])))->first();
            }

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $tenDigit,
                'role' => $role,
                'skills' => $role === 'provider' ? ['general'] : null,
                'hourly_rate' => $role === 'provider' ? 300 : 0,
                'kyc_status' => $role === 'provider' ? 'pending' : 'approved',
                'is_approved' => $role === 'customer',
                'password' => Hash::make(Str::random(24)),
                'wallet_balance' => 0.00,
                'is_active' => true,
                'referral_code' => User::generateUniqueReferralCode($name),
                'referred_by' => $referrer?->id,
            ]);

            if ($referrer) {
                ReferralReward::create([
                    'referrer_id' => $referrer->id,
                    'referee_id' => $user->id,
                    'referrer_amount' => 100.00,
                    'referee_amount' => 100.00,
                    'status' => 'pending',
                    'notes' => "Pending first completed service by {$user->name}",
                ]);
            }
        }

        if (! $user->is_active) {
            if ($user->role === 'provider' && (! $user->is_approved || $user->kyc_status === 'pending')) {
                $token = $user->createToken('partner-auth-token')->plainTextToken;

                return response()->json([
                    'message' => 'Partner account pending admin approval.',
                    'token' => $token,
                    'user' => $user->load(['membershipPlan', 'primaryCategory']),
                    'is_new_user' => $isNewUser,
                    'is_approved' => false,
                    'approval_status' => $user->kyc_status ?? 'pending',
                ]);
            }

            return response()->json([
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => $isNewUser ? 'Account created & signed in successfully' : 'OTP login successful',
            'token' => $token,
            'user' => $user->load(['membershipPlan', 'primaryCategory']),
            'is_new_user' => $isNewUser,
            'is_approved' => (bool) $user->is_approved,
            'approval_status' => $user->kyc_status,
        ], $isNewUser ? 201 : 200);
    }

    /**
     * 3-Stage Partner Registration Endpoint.
     */
    public function registerPartner(Request $request): JsonResponse
    {
        if ($request->has('phone')) {
            $cleanedPhone = preg_replace('/[^0-9]/', '', (string) $request->input('phone'));
            if (strlen($cleanedPhone) > 10 && str_starts_with($cleanedPhone, '91')) {
                $cleanedPhone = substr($cleanedPhone, 2);
            }
            $request->merge(['phone' => $cleanedPhone]);
        }

        $messages = [
            'name.required' => 'Please provide your full legal name.',
            'phone.required' => 'Mobile number is required for partner onboarding.',
            'phone.unique' => 'This mobile number is already registered. Please log in or use a different number.',
            'email.unique' => 'This email address is already registered. Please log in or use a different email.',
            'date_of_birth.required' => 'Please enter your date of birth.',
            'date_of_birth.before' => 'You must be at least 18 years of age to register as a service partner.',
            'address.required' => 'Residential address is required for KYC verification.',
            'city.required' => 'City is required.',
            'state.required' => 'State is required.',
            'pincode.required' => 'Pincode is required.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 6 characters.',
            'pan_card.required' => 'PAN Card document is required for KYC compliance.',
            'pan_card.mimes' => 'PAN Card must be a JPG, PNG, WebP or PDF file.',
            'pan_card.max' => 'PAN Card file must not exceed 10 MB.',
            'aadhaar_card.required' => 'Aadhaar Card document is required for KYC compliance.',
            'aadhaar_card.mimes' => 'Aadhaar Card must be a JPG, PNG, WebP or PDF file.',
            'aadhaar_card.max' => 'Aadhaar Card file must not exceed 10 MB.',
            'business_name.required' => 'Business or trade name is required.',
            'experience_years.required' => 'Please specify years of professional experience.',
            'primary_category_id.required' => 'Please select your primary trade category.',
            'primary_category_id.exists' => 'Selected trade category is not recognized.',
            'business_address.required' => 'Business address or workshop location is required.',
            'business_city.required' => 'Business city is required.',
            'business_timings.required' => 'Operating hours/timings are required.',
            'business_working_days.required' => 'Working days are required.',
            'experience_certificate.mimes' => 'Experience certificate must be a JPG, PNG, WebP or PDF file.',
            'experience_certificate.max' => 'Experience certificate must not exceed 10 MB.',
            'business_registration_document.mimes' => 'Business document must be a JPG, PNG, WebP or PDF file.',
            'business_registration_document.max' => 'Business document must not exceed 10 MB.',
        ];

        $data = $request->validate([
            // Stage 1: Basic & Identity KYC
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:15', 'unique:users,phone'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'password' => ['required', 'string', 'min:6'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'pan_card' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:10240'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'aadhaar_card' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:10240'],

            // Stage 2: Business Details
            'business_name' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'primary_category_id' => ['required', 'exists:categories,id'],
            'business_registration_document' => ['nullable', 'file', 'mimes:jpeg,png,webp,pdf', 'max:10240'],
            'business_address' => ['required', 'string', 'max:500'],
            'business_city' => ['required', 'string', 'max:100'],
            'business_timings' => ['required', 'string', 'max:100'],
            'business_working_days' => ['required', 'string', 'max:100'],

            // Stage 3: Skill Verification or Course Enrollment
            'enroll_training' => ['nullable'],
            'experience_certificate' => ['nullable', 'file', 'mimes:jpeg,png,webp,pdf', 'max:10240'],
        ], $messages);

        $enrollTraining = $request->boolean('enroll_training') || ! $request->hasFile('experience_certificate');

        $email = ! empty($data['email'])
            ? strtolower(trim($data['email']))
            : preg_replace('/[^0-9]/', '', $data['phone']).'@sakhisevak.com';

        $uploadDir = public_path('uploads/kyc');
        if (! file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        try {
            DB::beginTransaction();

            // 1. PAN Card
            $panFile = $request->file('pan_card');
            $panFileName = 'pan_'.Str::uuid().'.'.$panFile->getClientOriginalExtension();
            $panOriginalName = $panFile->getClientOriginalName();
            $panMimeType = $panFile->getClientMimeType();
            $panSize = $panFile->getSize();
            $panFile->move($uploadDir, $panFileName);
            $panPath = 'uploads/kyc/'.$panFileName;

            // 2. Aadhaar Card
            $aadhaarFile = $request->file('aadhaar_card');
            $aadhaarFileName = 'aadhaar_'.Str::uuid().'.'.$aadhaarFile->getClientOriginalExtension();
            $aadhaarOriginalName = $aadhaarFile->getClientOriginalName();
            $aadhaarMimeType = $aadhaarFile->getClientMimeType();
            $aadhaarSize = $aadhaarFile->getSize();
            $aadhaarFile->move($uploadDir, $aadhaarFileName);
            $aadhaarPath = 'uploads/kyc/'.$aadhaarFileName;

            // 3. Business Registration Document
            $bizDocPath = null;
            $bizOriginalName = null;
            $bizMimeType = null;
            $bizSize = 0;
            if ($request->hasFile('business_registration_document')) {
                $bizFile = $request->file('business_registration_document');
                $bizFileName = 'bizreg_'.Str::uuid().'.'.$bizFile->getClientOriginalExtension();
                $bizOriginalName = $bizFile->getClientOriginalName();
                $bizMimeType = $bizFile->getClientMimeType();
                $bizSize = $bizFile->getSize();
                $bizFile->move($uploadDir, $bizFileName);
                $bizDocPath = 'uploads/kyc/'.$bizFileName;
            }

            // 4. Experience Certificate
            $expCertPath = null;
            $expOriginalName = null;
            $expMimeType = null;
            $expSize = 0;
            if ($request->hasFile('experience_certificate')) {
                $expFile = $request->file('experience_certificate');
                $expFileName = 'expcert_'.Str::uuid().'.'.$expFile->getClientOriginalExtension();
                $expOriginalName = $expFile->getClientOriginalName();
                $expMimeType = $expFile->getClientMimeType();
                $expSize = $expFile->getSize();
                $expFile->move($uploadDir, $expFileName);
                $expCertPath = 'uploads/kyc/'.$expFileName;
                $enrollTraining = false;
            }

            $category = Category::find($data['primary_category_id']);
            $trainingCourseName = null;
            if ($enrollTraining) {
                $trainingCourseName = 'Sakhi Sevak Certified Professional Training in '.($category ? $category->name : 'Technical Services');
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'],
                'role' => 'provider',
                'is_active' => false,
                'is_approved' => false,
                'kyc_status' => 'pending',
                'partner_onboarding_step' => 3,
                'date_of_birth' => $data['date_of_birth'],
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'password' => Hash::make($data['password']),
                'wallet_balance' => 0.00,
                'hourly_rate' => 350.00,
                'skills' => [$category ? $category->slug : 'general'],

                // Stage 1
                'pan_number' => $data['pan_number'] ?? null,
                'aadhaar_number' => $data['aadhaar_number'] ?? null,
                'pan_card_path' => $panPath,
                'aadhaar_card_path' => $aadhaarPath,

                // Stage 2
                'business_name' => $data['business_name'],
                'experience_years' => $data['experience_years'],
                'primary_category_id' => $data['primary_category_id'],
                'business_registration_document' => $bizDocPath,
                'business_address' => $data['business_address'],
                'business_city' => $data['business_city'],
                'business_timings' => $data['business_timings'],
                'business_working_days' => $data['business_working_days'],

                // Stage 3
                'experience_certificate_path' => $expCertPath,
                'enrolled_in_training' => $enrollTraining,
                'training_course_name' => $trainingCourseName,
            ]);

            KycDocument::create([
                'user_id' => $user->id,
                'document_type' => 'pan',
                'document_number' => $data['pan_number'] ?? null,
                'file_path' => $panPath,
                'file_name' => $panOriginalName,
                'mime_type' => $panMimeType,
                'file_size' => $panSize,
                'status' => 'pending',
            ]);

            KycDocument::create([
                'user_id' => $user->id,
                'document_type' => 'aadhaar',
                'document_number' => $data['aadhaar_number'] ?? null,
                'file_path' => $aadhaarPath,
                'file_name' => $aadhaarOriginalName,
                'mime_type' => $aadhaarMimeType,
                'file_size' => $aadhaarSize,
                'status' => 'pending',
            ]);

            if ($bizDocPath) {
                KycDocument::create([
                    'user_id' => $user->id,
                    'document_type' => 'trade_certificate',
                    'document_number' => 'Business Registration',
                    'file_path' => $bizDocPath,
                    'file_name' => $bizOriginalName,
                    'mime_type' => $bizMimeType,
                    'file_size' => $bizSize,
                    'status' => 'pending',
                ]);
            }

            if ($expCertPath) {
                KycDocument::create([
                    'user_id' => $user->id,
                    'document_type' => 'trade_certificate',
                    'document_number' => 'Experience Certificate',
                    'file_path' => $expCertPath,
                    'file_name' => $expOriginalName,
                    'mime_type' => $expMimeType,
                    'file_size' => $expSize,
                    'status' => 'pending',
                ]);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Partner onboarding registration failed', [
                'error' => $e->getMessage(),
                'phone' => $data['phone'] ?? null,
            ]);

            return response()->json([
                'message' => 'Partner registration failed due to a server error. Please try again or contact support.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

        $token = $user->createToken('partner-auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Partner application submitted successfully. Your account is pending admin approval.',
            'token' => $token,
            'user' => $user->load(['primaryCategory', 'membershipPlan']),
            'is_approved' => false,
            'approval_status' => 'pending',
            'enrolled_in_training' => (bool) $user->enrolled_in_training,
            'training_course_name' => $user->training_course_name,
        ], 201);
    }

    /**
     * Get live status of partner application and approval.
     */
    public function partnerStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'is_approved' => (bool) $user->is_approved,
            'approval_status' => $user->kyc_status ?? 'pending',
            'is_active' => (bool) $user->is_active,
            'enrolled_in_training' => (bool) $user->enrolled_in_training,
            'training_course_name' => $user->training_course_name,
            'rejection_reason' => $user->kyc_rejection_reason,
            'partner_onboarding_step' => $user->partner_onboarding_step,
            'user' => $user->load(['primaryCategory', 'kycDocuments']),
        ]);
    }

    /**
     * Invalidate current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * Get the authenticated user's profile.
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user()->load('membershipPlan');

        return response()->json([
            'user' => $user,
        ]);
    }

    /**
     * Update user profile information.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['sometimes', 'required', 'string', 'max:15', 'unique:users,phone,'.$user->id],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'city' => ['sometimes', 'required', 'string', 'max:100'],
            'state' => ['sometimes', 'required', 'string', 'max:100'],
            'pincode' => ['sometimes', 'required', 'string', 'max:10'],
            'skills' => ['nullable', 'array'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->fresh()->load('membershipPlan'),
        ]);
    }

    /**
     * Get the authenticated provider's KYC documents and statuses.
     */
    public function getKycDocuments(Request $request): JsonResponse
    {
        $user = $request->user();
        $documents = KycDocument::where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'kyc_status' => $user->kyc_status,
            'is_approved' => (bool) $user->is_approved,
            'rejection_reason' => $user->kyc_rejection_reason,
            'documents' => $documents,
        ]);
    }

    /**
     * Upload / Re-upload a KYC document.
     */
    public function uploadKycDocument(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'document_type' => ['required', 'in:aadhaar,pan,driving_license,trade_certificate,business_registration'],
            'document_number' => ['nullable', 'string', 'max:50'],
            'file' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'], // max 5MB
        ]);

        $file = $request->file('file');
        $randomFileName = Str::uuid().'.'.$file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $fileSize = $file->getSize();

        $uploadPath = public_path('uploads/kyc');
        if (! file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $file->move($uploadPath, $randomFileName);

        $doc = KycDocument::create([
            'user_id' => $user->id,
            'document_type' => $request->document_type,
            'document_number' => $request->document_number,
            'file_path' => 'uploads/kyc/'.$randomFileName,
            'file_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'status' => 'pending',
        ]);

        // Reset user status to pending for admin review
        $user->update([
            'kyc_status' => 'pending',
            'kyc_rejection_reason' => null,
        ]);

        return response()->json([
            'message' => 'KYC document uploaded successfully and submitted for review.',
            'document' => $doc,
            'kyc_status' => 'pending',
        ]);
    }
}
