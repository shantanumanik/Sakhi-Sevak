<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\KycDocument;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerA;

    protected User $customerB;

    protected User $providerA;

    protected User $providerB;

    protected Service $service;

    protected Booking $bookingA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerA = User::create([
            'name' => 'Customer A',
            'email' => 'customera@test.com',
            'phone' => '9000000001',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->customerB = User::create([
            'name' => 'Customer B',
            'email' => 'customerb@test.com',
            'phone' => '9000000002',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->providerA = User::create([
            'name' => 'Provider A',
            'email' => 'providera@test.com',
            'phone' => '9000000003',
            'role' => 'provider',
            'is_active' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $this->providerB = User::create([
            'name' => 'Provider B',
            'email' => 'providerb@test.com',
            'phone' => '9000000004',
            'role' => 'provider',
            'is_active' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $category = Category::create([
            'name' => 'General Repair',
            'slug' => 'general-repair',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'General Fix',
            'slug' => 'general-fix',
            'price' => 150.00,
            'duration_minutes' => 30,
        ]);

        $this->bookingA = Booking::create([
            'booking_number' => 'AJK-SEC-1',
            'customer_id' => $this->customerA->id,
            'provider_id' => $this->providerA->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addDays(1),
            'address' => 'Customer A Address',
            'service_amount' => 150.00,
            'total_amount' => 150.00,
            'payment_mode' => 'cash',
        ]);
    }

    public function test_customer_b_cannot_view_or_cancel_customer_a_booking(): void
    {
        // View attempt -> 403
        $responseView = $this->actingAs($this->customerB)->get(route('customer.bookings.show', $this->bookingA->id));
        $responseView->assertStatus(403);

        // Cancel attempt -> 403
        $responseCancel = $this->actingAs($this->customerB)->post(route('customer.bookings.cancel', $this->bookingA->id), [
            'reason' => 'Malicious cancel attempt',
        ]);
        $responseCancel->assertStatus(403);
    }

    public function test_provider_b_cannot_access_or_update_provider_a_job(): void
    {
        // View attempt -> 403
        $responseView = $this->actingAs($this->providerB)->get(route('provider.jobs.show', $this->bookingA->id));
        $responseView->assertStatus(403);

        // Status update attempt -> 403
        $responseUpdate = $this->actingAs($this->providerB)->post(route('provider.jobs.update_status', $this->bookingA->id), [
            'action' => 'on_the_way',
        ]);
        $responseUpdate->assertStatus(403);
    }

    public function test_role_middleware_blocks_unauthorized_portal_access(): void
    {
        // Customer attempting to access admin portal -> 403
        $response = $this->actingAs($this->customerA)->get(route('admin.dashboard'));
        $response->assertStatus(403);

        // Customer attempting to access provider portal -> 403
        $responseProv = $this->actingAs($this->customerA)->get(route('provider.dashboard'));
        $responseProv->assertStatus(403);
    }

    public function test_kyc_upload_rejects_executable_scripts(): void
    {
        $maliciousFile = UploadedFile::fake()->createWithContent('exploit.php', '<?php phpinfo(); ?>');

        $response = $this->actingAs($this->providerA)->post(route('provider.kyc.upload'), [
            'document_type' => 'aadhaar',
            'file' => $maliciousFile,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_cron_endpoint_token_authentication(): void
    {
        // 1. Missing Token -> 403
        $responseNoToken = $this->get(route('cron.run'));
        $responseNoToken->assertStatus(403);

        // 2. Invalid Token -> 403
        $responseBadToken = $this->get(route('cron.run', ['token' => 'invalid_secret_token']));
        $responseBadToken->assertStatus(403);

        // 3. Valid Token -> 200
        $validToken = env('CRON_TOKEN', 'aajivika_cron_token_2026');
        $responseValid = $this->get(route('cron.run', ['token' => $validToken]));
        $responseValid->assertStatus(200);
        $responseValid->assertJson(['success' => true]);
    }

    public function test_booking_tracking_and_confirmation_blocks_unauthorized_idor_access(): void
    {
        // 1. Unauthenticated guest -> redirected to login
        $guestResp = $this->get(route('bookings.tracking', ['booking' => $this->bookingA->id]));
        $guestResp->assertRedirect(route('login'));

        // 2. Customer B attempting to track Customer A's booking -> 403 Forbidden
        $unauthResp = $this->actingAs($this->customerB)->get(route('bookings.tracking', ['booking' => $this->bookingA->id]));
        $unauthResp->assertStatus(403);

        // 3. Customer A (owner) can view their own booking
        $authResp = $this->actingAs($this->customerA)->get(route('bookings.tracking', ['booking' => $this->bookingA->id]));
        $authResp->assertStatus(200);
    }

    public function test_start_otp_is_hidden_from_array_and_json_serialization(): void
    {
        $this->bookingA->update(['start_otp' => '5432']);
        $array = $this->bookingA->toArray();
        $this->assertArrayNotHasKey('start_otp', $array);

        $json = json_encode($this->bookingA);
        $this->assertStringNotContainsString('5432', $json);
    }

    public function test_kyc_document_number_is_encrypted_at_rest(): void
    {
        $doc = KycDocument::create([
            'user_id' => $this->providerA->id,
            'document_type' => 'aadhaar',
            'document_number' => '9876-5432-1098',
            'file_path' => 'uploads/kyc/test.png',
            'file_name' => 'test.png',
        ]);

        // Model decrypts attribute seamlessly
        $this->assertEquals('9876-5432-1098', $doc->document_number);

        // Raw database query shows encrypted ciphertext, not plaintext
        $raw = DB::table('kyc_documents')->where('id', $doc->id)->value('document_number');
        $this->assertNotEquals('9876-5432-1098', $raw);
        $this->assertStringStartsWith('eyJ', $raw); // Laravel encrypted payload header
    }
}
