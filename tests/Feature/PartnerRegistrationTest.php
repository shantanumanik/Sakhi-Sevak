<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\KycDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PartnerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Electrical & Appliance Repair',
            'slug' => 'electrical',
            'icon' => 'bolt',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_guest_can_view_3_stage_partner_registration_form(): void
    {
        $response = $this->get(route('partner.register'));

        $response->assertStatus(200);
        $response->assertSee('Join Sakhi Sevak as a Service Partner');
        $response->assertSee('Basic & KYC', false);
        $response->assertSee('Business Details');
        $response->assertSee('Skill & Training', false);
        $response->assertSee('Electrical &amp; Appliance Repair', false);
    }

    public function test_partner_registration_validates_mandatory_fields(): void
    {
        $response = $this->post(route('partner.register.store'), []);

        $response->assertSessionHasErrors([
            'name',
            'phone',
            'date_of_birth',
            'address',
            'city',
            'state',
            'pincode',
            'password',
            'pan_card',
            'aadhaar_card',
            'business_name',
            'experience_years',
            'primary_category_id',
            'business_address',
            'business_city',
            'business_timings',
            'business_working_days',
        ]);
    }

    public function test_partner_registration_with_experience_certificate_leaves_user_blocked_pending_approval(): void
    {
        $panCard = UploadedFile::fake()->image('pancard.jpg');
        $aadhaarCard = UploadedFile::fake()->image('aadhaar.jpg');
        $expCert = UploadedFile::fake()->create('experience_certificate.pdf', 500, 'application/pdf');

        $payload = [
            // Stage 1: Basic & Identity KYC
            'name' => 'Kishore Parmar',
            'phone' => '9876543299',
            'date_of_birth' => '1992-05-15',
            'email' => 'kishore.parmar@example.com',
            'address' => 'Flat 202, Shivalik Residency, Satellite',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'pan_number' => 'ABCDE1234F',
            'pan_card' => $panCard,
            'aadhaar_number' => '998877665544',
            'aadhaar_card' => $aadhaarCard,

            // Stage 2: Business Details
            'business_name' => 'Parmar Electrical & Maintenance',
            'experience_years' => 6,
            'primary_category_id' => $this->category->id,
            'business_address' => 'Shop 12, Galaxy Commercial, Satellite',
            'business_city' => 'Ahmedabad',
            'business_timings' => '09:00 AM - 07:00 PM',
            'business_working_days' => 'Monday to Saturday',

            // Stage 3: Experience Certificate
            'experience_certificate' => $expCert,
            'enroll_training' => 0,
        ];

        $response = $this->post(route('partner.register.store'), $payload);

        $response->assertRedirect(route('provider.pending'));

        $this->assertDatabaseHas('users', [
            'name' => 'Kishore Parmar',
            'phone' => '9876543299',
            'role' => 'provider',
            'is_approved' => false,
            'is_active' => false,
            'kyc_status' => 'pending',
            'partner_onboarding_step' => 3,
            'enrolled_in_training' => false,
        ]);

        $user = User::where('phone', '9876543299')->first();
        $this->assertNotNull($user);
        $this->assertFalse($user->isPartnerApproved());

        // Verifying access is blocked to operational provider features
        $this->actingAs($user);
        $dashResponse = $this->get(route('provider.dashboard'));
        $dashResponse->assertRedirect(route('provider.pending'));

        $jobsResponse = $this->get(route('provider.jobs'));
        $jobsResponse->assertRedirect(route('provider.pending'));

        // Pending approval status view displays cleanly
        $pendingView = $this->get(route('provider.pending'));
        $pendingView->assertStatus(200);
        $pendingView->assertSee('Application Under Verification');
        $pendingView->assertSee('System Access Restricted During Verification');
    }

    public function test_partner_registration_without_certificate_enrolls_in_training_course_and_remains_blocked(): void
    {
        $panCard = UploadedFile::fake()->image('pan.jpg');
        $aadhaarCard = UploadedFile::fake()->image('aadhaar.jpg');

        $payload = [
            'name' => 'Dharmesh Solanki',
            'phone' => '9876543298',
            'date_of_birth' => '1995-08-20',
            // Omit email to verify auto-generation
            'address' => '18, Gokul Society, Memnagar',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380052',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'pan_card' => $panCard,
            'aadhaar_card' => $aadhaarCard,

            'business_name' => 'Solanki Quick Service',
            'experience_years' => 2,
            'primary_category_id' => $this->category->id,
            'business_address' => 'Shop 4, Nilkanth Arcade, Memnagar',
            'business_city' => 'Ahmedabad',
            'business_timings' => '10:00 AM - 08:00 PM',
            'business_working_days' => 'Mon - Sun',

            'enroll_training' => 1,
        ];

        $response = $this->post(route('partner.register.store'), $payload);

        $response->assertRedirect(route('provider.pending'));

        $this->assertDatabaseHas('users', [
            'phone' => '9876543298',
            'email' => '9876543298@sakhisevak.com',
            'role' => 'provider',
            'is_approved' => false,
            'is_active' => false,
            'kyc_status' => 'pending',
            'enrolled_in_training' => true,
        ]);

        $user = User::where('phone', '9876543298')->first();
        $this->assertStringContainsString('Sakhi Sevak Certified Professional Training', $user->training_course_name);

        // Verification page confirms enrollment
        $this->actingAs($user);
        $pendingView = $this->get(route('provider.pending'));
        $pendingView->assertStatus(200);
        $pendingView->assertSee('Enrolled in:');
        $pendingView->assertSee($user->training_course_name);
    }

    public function test_admin_approval_grants_access_to_previously_blocked_partner(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.com',
            'phone' => '9000000099',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $partner = User::create([
            'name' => 'Mahesh Chavda',
            'email' => 'mahesh@test.com',
            'phone' => '9876543297',
            'role' => 'provider',
            'is_approved' => false,
            'is_active' => false,
            'kyc_status' => 'pending',
            'password' => bcrypt('password'),
        ]);

        // Partner is blocked before approval
        $this->actingAs($partner);
        $this->get(route('provider.dashboard'))->assertRedirect(route('provider.pending'));

        // Admin approves partner via Admin Portal
        $this->actingAs($admin);
        $approveResponse = $this->post(route('admin.providers.kyc', $partner->id), [
            'action' => 'approve',
        ]);
        $approveResponse->assertSessionHas('success');

        $partner->refresh();
        $this->assertTrue($partner->is_approved);
        $this->assertTrue($partner->is_active);
        $this->assertEquals('approved', $partner->kyc_status);
        $this->assertTrue($partner->isPartnerApproved());

        // Partner now has full access to provider portal
        $this->actingAs($partner);
        $dashResponse = $this->get(route('provider.dashboard'));
        $dashResponse->assertStatus(200);
    }

    public function test_api_v1_partner_registration_and_status_inspection(): void
    {
        $panCard = UploadedFile::fake()->image('pancard.jpg');
        $aadhaarCard = UploadedFile::fake()->image('aadhaar.jpg');

        $response = $this->postJson('/api/v1/auth/register-partner', [
            'name' => 'API Partner',
            'phone' => '9876543296',
            'date_of_birth' => '1990-01-01',
            'email' => 'api.partner@example.com',
            'address' => 'API Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => 'secret123',
            'pan_card' => $panCard,
            'aadhaar_card' => $aadhaarCard,
            'business_name' => 'API Solutions',
            'experience_years' => 4,
            'primary_category_id' => $this->category->id,
            'business_address' => 'API Workshop',
            'business_city' => 'Ahmedabad',
            'business_timings' => '09:00 AM - 06:00 PM',
            'business_working_days' => 'Mon-Sat',
            'enroll_training' => 1,
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'is_approved' => false,
            'approval_status' => 'pending',
            'enrolled_in_training' => true,
        ]);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        // Operational provider API endpoint is blocked (403)
        $dashApi = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/provider/dashboard');
        $dashApi->assertStatus(403);
        $dashApi->assertJson([
            'is_approved' => false,
            'approval_status' => 'pending',
        ]);

        // Partner status inspection endpoint returns status
        $statusApi = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/partner/status');
        $statusApi->assertStatus(200);
        $statusApi->assertJson([
            'is_approved' => false,
            'approval_status' => 'pending',
            'enrolled_in_training' => true,
        ]);
    }

    public function test_api_v1_partner_registration_validates_duplicate_phone_with_friendly_message(): void
    {
        // First user
        User::create([
            'name' => 'Existing Provider',
            'email' => 'existing@example.com',
            'phone' => '9876543210',
            'role' => 'provider',
            'password' => 'secret123',
        ]);

        $panCard = UploadedFile::fake()->image('pancard.jpg');
        $aadhaarCard = UploadedFile::fake()->image('aadhaar.jpg');

        // Attempt registering with same phone (even with +91 prefix)
        $response = $this->postJson('/api/v1/auth/register-partner', [
            'name' => 'Duplicate Partner',
            'phone' => '+91 9876543210',
            'date_of_birth' => '1992-06-15',
            'email' => 'new.unique@example.com',
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => 'secret123',
            'pan_card' => $panCard,
            'aadhaar_card' => $aadhaarCard,
            'business_name' => 'Test Biz',
            'experience_years' => 3,
            'primary_category_id' => $this->category->id,
            'business_address' => 'Test Address',
            'business_city' => 'Ahmedabad',
            'business_timings' => '09:00 AM - 07:00 PM',
            'business_working_days' => 'Monday to Saturday',
            'enroll_training' => 1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone']);
        $this->assertEquals(
            'This mobile number is already registered. Please log in or use a different number.',
            $response->json('errors.phone.0')
        );
    }

    public function test_api_v1_partner_registration_creates_kyc_documents_and_stores_files(): void
    {
        $panCard = UploadedFile::fake()->image('pan_test.jpg', 600, 400)->size(350);
        $aadhaarCard = UploadedFile::fake()->image('aadhaar_test.jpg', 600, 400)->size(400);

        $response = $this->postJson('/api/v1/auth/register-partner', [
            'name' => 'Vikram Rathore',
            'phone' => '9811223344',
            'date_of_birth' => '1988-11-20',
            'email' => 'vikram.rathore@example.com',
            'address' => 'B-302, Galaxy Heights, S.G. Highway',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380054',
            'password' => 'partnerpass123',
            'pan_number' => 'ABCDE9876F',
            'pan_card' => $panCard,
            'aadhaar_number' => '123456789012',
            'aadhaar_card' => $aadhaarCard,
            'business_name' => 'Rathore Electro Services',
            'experience_years' => 5,
            'primary_category_id' => $this->category->id,
            'business_address' => 'Shop 8, Galaxy Complex',
            'business_city' => 'Ahmedabad',
            'business_timings' => '09:00 AM - 08:00 PM',
            'business_working_days' => 'Monday to Saturday',
            'enroll_training' => 1,
        ]);

        $response->assertStatus(201);
        $userId = $response->json('user.id');
        $token = $response->json('token');

        // Check user in database
        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'name' => 'Vikram Rathore',
            'phone' => '9811223344',
            'role' => 'provider',
            'is_approved' => false,
            'is_active' => false,
            'kyc_status' => 'pending',
            'partner_onboarding_step' => 3,
            'enrolled_in_training' => true,
        ]);

        // Check kyc documents in database (model decrypts encrypted document_number cast)
        $panDoc = KycDocument::where('user_id', $userId)->where('document_type', 'pan')->first();
        $this->assertNotNull($panDoc);
        $this->assertEquals('ABCDE9876F', $panDoc->document_number);
        $this->assertEquals('pending', $panDoc->status);

        $aadhaarDoc = KycDocument::where('user_id', $userId)->where('document_type', 'aadhaar')->first();
        $this->assertNotNull($aadhaarDoc);
        $this->assertEquals('123456789012', $aadhaarDoc->document_number);
        $this->assertEquals('pending', $aadhaarDoc->status);

        // Inspect KYC documents via API
        $docsResponse = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/partner/kyc-documents');
        $docsResponse->assertStatus(200);
        $this->assertCount(2, $docsResponse->json('documents'));
    }
}
