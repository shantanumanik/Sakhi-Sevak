<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingAddon;
use App\Models\Category;
use App\Models\RateCard;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScopeExpansionAndJobPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_rate_cards_catalog_can_be_retrieved_and_filtered(): void
    {
        $response = $this->getJson('/api/v1/rate-cards');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'rate_cards' => [
                    '*' => [
                        'id',
                        'item_name',
                        'item_code',
                        'type',
                        'price',
                        'unit',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('rate_cards'));

        // Filter by category
        $category = Category::first();
        if ($category) {
            $filtered = $this->getJson("/api/v1/rate-cards?category={$category->slug}");
            $filtered->assertStatus(200);
            foreach ($filtered->json('rate_cards') as $item) {
                $this->assertEquals($category->id, $item['category_id']);
            }
        }
    }

    public function test_provider_can_request_scope_expansion_addon(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();
        $rateCard = RateCard::first();

        $booking = Booking::create([
            'booking_number' => 'BK-TEST-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Bodakdev, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'service_amount' => 500,
            'tax_amount' => 90,
            'total_amount' => 590,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '4829',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/addons", [
                'rate_card_id' => $rateCard->id,
                'quantity' => 2,
                'description' => 'Replaced 2 burnt capacitors discovered during inspection',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'addon' => [
                    'id',
                    'booking_id',
                    'title',
                    'type',
                    'amount',
                    'status',
                ],
            ]);

        $expectedAmount = round((float) $rateCard->price * 2, 2);

        $this->assertDatabaseHas('booking_addons', [
            'booking_id' => $booking->id,
            'rate_card_id' => $rateCard->id,
            'amount' => $expectedAmount,
            'status' => 'pending_approval',
        ]);
    }

    public function test_customer_can_approve_scope_expansion_addon_and_total_amount_increases(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-APPR-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Satellite, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'service_amount' => 500.00,
            'tax_amount' => 90.00,
            'total_amount' => 590.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '4829',
        ]);

        $addon = BookingAddon::create([
            'booking_id' => $booking->id,
            'requested_by' => $provider->id,
            'title' => 'Brass Ball Valve 1/2 inch',
            'type' => 'spare_part',
            'amount' => 350.00,
            'status' => 'pending_approval',
            'notes' => 'Heavy duty brass valve to replace cracked original',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/addons/{$addon->id}/respond", [
                'action' => 'approve',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'new_total_amount' => 940.00,
            ]);

        $this->assertEquals('approved', $addon->fresh()->status);
        $this->assertEquals(940.00, (float) $booking->fresh()->total_amount);
        $this->assertEquals(850.00, (float) $booking->fresh()->service_amount);
    }

    public function test_customer_can_reject_scope_expansion_addon(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-REJ-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Vastrapur, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'service_amount' => 500.00,
            'tax_amount' => 90.00,
            'total_amount' => 590.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '4829',
        ]);

        $addon = BookingAddon::create([
            'booking_id' => $booking->id,
            'requested_by' => $provider->id,
            'title' => 'Premium Wire Harness',
            'type' => 'spare_part',
            'amount' => 450.00,
            'status' => 'pending_approval',
            'notes' => 'Optional wiring upgrade',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/addons/{$addon->id}/respond", [
                'action' => 'reject',
                'rejection_reason' => 'Declined, not required right now',
            ]);

        $response->assertStatus(200);

        $this->assertEquals('rejected', $addon->fresh()->status);
        $this->assertEquals('Declined, not required right now', $addon->fresh()->rejection_reason);
        $this->assertEquals(590.00, (float) $booking->fresh()->total_amount);
    }

    public function test_provider_can_upload_before_and_after_photos(): void
    {
        Storage::fake('public');

        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-PHOTO-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Prahlad Nagar, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'service_amount' => 600.00,
            'tax_amount' => 108.00,
            'total_amount' => 708.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '5182',
        ]);

        $beforeFile1 = UploadedFile::fake()->image('pre_work_1.jpg');
        $beforeFile2 = UploadedFile::fake()->image('pre_work_2.jpg');

        $beforeRes = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/before-photos", [
                'photos' => [$beforeFile1, $beforeFile2],
            ]);

        $beforeRes->assertStatus(200);
        $booking->refresh();
        $this->assertIsArray($booking->before_photos);
        $this->assertCount(2, $booking->before_photos);

        $afterFile = UploadedFile::fake()->image('post_work_finished.jpg');

        $afterRes = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/after-photos", [
                'photos' => [$afterFile],
            ]);

        $afterRes->assertStatus(200);
        $booking->refresh();
        $this->assertIsArray($booking->after_photos);
        $this->assertCount(1, $booking->after_photos);
    }

    public function test_doorstep_job_status_update_enforces_start_otp(): void
    {
        config(['app.debug' => false]);

        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-OTP-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'on_the_way',
            'scheduled_at' => now(),
            'address' => 'Navrangpura, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380009',
            'service_amount' => 400.00,
            'tax_amount' => 72.00,
            'total_amount' => 472.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '8419',
        ]);

        // Wrong OTP should be rejected
        $wrongOtpRes = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/update-status", [
                'status' => 'in_progress',
                'otp' => '1111',
            ]);

        $wrongOtpRes->assertStatus(422)
            ->assertJson([
                'message' => 'Invalid Start OTP. Please ask the customer for the 4-digit OTP shown on their screen.',
            ]);

        // Correct OTP should be accepted
        $correctOtpRes = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/update-status", [
                'status' => 'in_progress',
                'otp' => '8419',
            ]);

        $correctOtpRes->assertStatus(200);
        $this->assertEquals('in_progress', $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->otp_verified_at);
    }
}
