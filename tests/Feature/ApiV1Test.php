<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_api_discovery_returns_categories_and_services(): void
    {
        $response = $this->getJson('/api/v1/home');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'categories',
                'popular_services',
                'membership_plans',
                'reviews',
                'stats',
            ]);
    }

    public function test_api_services_catalog_supports_search_and_filter(): void
    {
        $response = $this->getJson('/api/v1/services?search=repair');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'current_page',
                'total',
            ]);
    }

    public function test_api_user_registration_and_login_flow(): void
    {
        // 1. Register new customer
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'API Test User',
            'email' => 'apitest@example.com',
            'phone' => '+91 9988776655',
            'role' => 'customer',
            'address' => '101 Tech Park',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => 'secret123',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonStructure(['message', 'token', 'user']);

        $token = $registerResponse->json('token');

        // 2. Fetch authenticated profile
        $userResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/user');

        $userResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'apitest@example.com');

        // 3. Logout
        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200);

        // 4. Login
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'apitest@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['message', 'token', 'user']);
    }

    public function test_api_customer_can_create_and_view_booking(): void
    {
        $customer = User::where('role', 'customer')->first();
        $token = $customer->createToken('test-token')->plainTextToken;
        $service = Service::where('is_active', true)->first();

        // Create booking
        $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/bookings', [
                'service_id' => $service->id,
                'scheduled_date' => now()->addDays(2)->format('Y-m-d'),
                'scheduled_time' => '11:00:00',
                'address' => 'Flat 502, Orchid Heights',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'payment_mode' => 'cash',
                'notes' => 'Please bring spare parts',
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('requires_payment', false)
            ->assertJsonStructure(['message', 'booking']);

        $bookingId = $createResponse->json('booking.id');

        // View single booking
        $showResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/bookings/{$bookingId}");

        $showResponse->assertStatus(200)
            ->assertJsonPath('booking.id', $bookingId);

        // List my bookings with tab
        $listResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/bookings?tab=active');

        $listResponse->assertStatus(200)
            ->assertJsonStructure(['counts', 'tab', 'bookings']);
    }

    public function test_api_provider_can_access_dashboard_and_services(): void
    {
        $provider = User::where('role', 'provider')->first();
        $token = $provider->createToken('test-token')->plainTextToken;

        // Provider Dashboard
        $dashResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/provider/dashboard');

        $dashResponse->assertStatus(200)
            ->assertJsonStructure([
                'pending_offers_count',
                'active_jobs',
                'completed_jobs_count',
                'total_earnings',
                'rating',
            ]);

        // Provider Services
        $servicesResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/provider/services');

        $servicesResponse->assertStatus(200)
            ->assertJsonStructure([
                'listed_services',
                'categories',
                'stats',
            ]);
    }

    public function test_api_notifications_mark_all_read(): void
    {
        $user = User::where('role', 'customer')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        Notification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Test Notification 1',
            'message' => 'Message 1',
        ]);
        Notification::create([
            'user_id' => $user->id,
            'type' => 'system',
            'title' => 'Test Notification 2',
            'message' => 'Message 2',
        ]);

        $this->assertEquals(2, Notification::where('user_id', $user->id)->whereNull('read_at')->count());

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/notifications/mark-all-read');

        $response->assertStatus(200)
            ->assertJsonPath('message', 'All notifications marked as read');

        $this->assertEquals(0, Notification::where('user_id', $user->id)->whereNull('read_at')->count());
    }

    public function test_api_partner_kyc_documents_retrieval_and_upload(): void
    {
        $provider = User::where('role', 'provider')->first();
        $token = $provider->createToken('test-partner-token')->plainTextToken;

        // 1. Get KYC documents
        $getRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/partner/kyc-documents');

        $getRes->assertStatus(200)
            ->assertJsonStructure(['kyc_status', 'is_approved', 'documents']);

        // 2. Upload replacement KYC document
        Storage::fake('public');
        $file = UploadedFile::fake()->image('aadhaar_card.jpg', 600, 400);

        $uploadRes = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/partner/kyc/upload', [
                'document_type' => 'aadhaar',
                'document_number' => '1234-5678-9012',
                'file' => $file,
            ]);

        $uploadRes->assertStatus(200)
            ->assertJsonPath('kyc_status', 'pending')
            ->assertJsonStructure(['message', 'document', 'kyc_status']);

        $this->assertDatabaseHas('kyc_documents', [
            'user_id' => $provider->id,
            'document_type' => 'aadhaar',
            'status' => 'pending',
        ]);
    }
}
