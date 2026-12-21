<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\KycDocument;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $email = strtolower(trim($credentials['email']));
        if (! User::where('email', $email)->exists()) {
            if (str_ends_with($email, '@sakhisevak.com')) {
                $altEmail = str_replace('@sakhisevak.com', '@aajivika.com', $email);
                if (User::where('email', $altEmail)->exists()) {
                    $credentials['email'] = $altEmail;
                }
            } elseif (str_ends_with($email, '@aajivika.com')) {
                $altEmail = str_replace('@aajivika.com', '@sakhisevak.com', $email);
                if (User::where('email', $altEmail)->exists()) {
                    $credentials['email'] = $altEmail;
                }
            }
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if (! $user->is_active) {
                if ($user->role === 'provider' && (! $user->is_approved || $user->kyc_status === 'pending')) {
                    return redirect()->route('provider.pending');
                }

                Auth::logout();

                return back()->withErrors(['email' => 'Your account has been deactivated. Please contact support.']);
            }

            return $this->redirectBasedOnRole($user);
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:15', 'unique:users'],
            'role' => ['required', 'in:customer,provider'],
            'skills' => ['nullable', 'array'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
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
        ]);

        Auth::login($user);

        return $this->redirectBasedOnRole($user);
    }

    public function showPartnerRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user());
        }

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        return view('auth.partner_register', compact('categories'));
    }

    public function registerPartner(Request $request): RedirectResponse
    {
        if ($request->has('phone')) {
            $cleanedPhone = preg_replace('/[^0-9]/', '', (string) $request->input('phone'));
            if (strlen($cleanedPhone) > 10 && str_starts_with($cleanedPhone, '91')) {
                $cleanedPhone = substr($cleanedPhone, 2);
            }
            $request->merge(['phone' => $cleanedPhone]);
        }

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
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'pan_card' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'aadhaar_card' => ['required', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'],

            // Stage 2: Business Details
            'business_name' => ['required', 'string', 'max:255'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:50'],
            'primary_category_id' => ['required', 'exists:categories,id'],
            'business_registration_document' => ['nullable', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'],
            'business_address' => ['required', 'string', 'max:500'],
            'business_city' => ['required', 'string', 'max:100'],
            'business_timings' => ['required', 'string', 'max:100'],
            'business_working_days' => ['required', 'string', 'max:100'],

            // Stage 3: Skill Verification or Course Enrollment
            'enroll_training' => ['nullable'],
            'experience_certificate' => ['nullable', 'file', 'mimes:jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $enrollTraining = $request->boolean('enroll_training') || ! $request->hasFile('experience_certificate');

        // Email is optional for partners - generate fallback if omitted
        $email = ! empty($data['email'])
            ? strtolower(trim($data['email']))
            : preg_replace('/[^0-9]/', '', $data['phone']).'@sakhisevak.com';

        // Directory for verified partner uploads
        $uploadDir = public_path('uploads/kyc');
        if (! file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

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

        // 3. Business Registration Document (if uploaded)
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

        // 4. Experience Certificate (if uploaded)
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

        // Register documents in kyc_documents table for admin viewing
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

        Auth::login($user);

        return redirect()->route('provider.pending')->with('success', 'Your partner application has been submitted successfully! Our administrative team is reviewing your details.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out successfully.');
    }

    public function profile()
    {
        $user = Auth::user();

        return view('profile', compact('user'));
    }

    public function demoProfile()
    {
        $user = new User([
            'name' => 'Ankit Modi',
            'phone' => '+91 93205 49621',
            'email' => 'ankit@gmail.com',
            'role' => 'customer',
        ]);

        return view('profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('info', 'Please sign in to update your profile.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:15', 'unique:users,phone,'.$user->id],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
            'skills' => ['nullable', 'array'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user->update($data);

        return redirect()->route('profile')->with('success', 'Profile updated successfully.');
    }

    public function editProfile(): View
    {
        $user = Auth::user() ?? new User([
            'name' => 'Ankit Modi',
            'phone' => '+91 93205 49621',
            'email' => 'ankit@gmail.com',
            'address' => 'A-302, Shree Residency, Vijay Nagar',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'role' => 'customer',
        ]);

        return view('profile_edit', compact('user'));
    }

    public function addresses(): View
    {
        $user = Auth::user() ?? new User([
            'name' => 'Ankit Modi',
            'phone' => '+91 93205 49621',
            'email' => 'ankit@gmail.com',
            'address' => 'A-302, Shree Residency, Vijay Nagar',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'role' => 'customer',
        ]);

        return view('profile_addresses', compact('user'));
    }

    public function updateAddresses(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('info', 'Please sign in to update your address.');
        }

        $data = $request->validate([
            'address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:10'],
        ]);

        $user->update($data);

        return back()->with('success', 'Address updated successfully.');
    }

    protected function redirectBasedOnRole(User $user)
    {
        if (session('redirect_to_payment_after_login') && session('booking_draft') && $user->role === 'customer') {
            $draft = session('booking_draft');
            session()->forget('redirect_to_payment_after_login');
            session()->forget('booking_draft');
            session()->forget('url.intended');

            $booking = app(CustomerController::class)->createBookingFromDraft($user, $draft);
            if ($booking) {
                return redirect()->route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]);
            }
        }

        $intended = session()->get('url.intended');
        session()->forget('url.intended');

        if ($intended && ! str_contains($intended, '/login') && ! str_contains($intended, '/register')) {
            return redirect()->to($intended);
        }

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'provider' => (! $user->isPartnerApproved())
                ? redirect()->route('provider.pending')
                : redirect()->route('provider.dashboard'),
            'customer' => redirect()->route('home'),
            default => redirect('/'),
        };
    }
}
