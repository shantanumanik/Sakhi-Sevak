<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RealTimeMobilityAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_provider_can_toggle_online_offline_shift(): void
    {
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();

        // Turn online
        $resOnline = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/v1/provider/toggle-shift', [
                'is_online' => true,
            ]);

        $resOnline->assertStatus(200)
            ->assertJson([
                'is_online' => true,
            ]);

        $this->assertTrue((bool) $provider->fresh()->is_online);
        $this->assertNotNull($provider->fresh()->last_active_at);

        // Turn offline
        $resOffline = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/v1/provider/toggle-shift', [
                'is_online' => false,
            ]);

        $resOffline->assertStatus(200)
            ->assertJson([
                'is_online' => false,
            ]);

        $this->assertFalse((bool) $provider->fresh()->is_online);
    }

    public function test_provider_location_update_broadcasts_coordinates_and_syncs_active_booking(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-MOB-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'on_the_way',
            'scheduled_at' => now(),
            'address' => 'Navrangpura, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380009',
            'latitude' => 23.0300,
            'longitude' => 72.5200,
            'service_amount' => 500.00,
            'tax_amount' => 90.00,
            'total_amount' => 590.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '4829',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/v1/provider/location', [
                'latitude' => 23.0200,
                'longitude' => 72.5100,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'current_lat' => 23.02,
                'current_lng' => 72.51,
                'active_booking_id' => $booking->id,
            ]);

        $this->assertEquals(23.02, (float) $provider->fresh()->current_lat);
        $this->assertEquals(72.51, (float) $provider->fresh()->current_lng);

        $booking->refresh();
        $this->assertEquals(23.02, (float) $booking->technician_lat);
        $this->assertEquals(72.51, (float) $booking->technician_lng);
        $this->assertGreaterThan(0, (float) $booking->distance_km);
        $this->assertGreaterThan(0, $booking->eta_minutes);
    }

    public function test_provider_can_stream_job_telematics(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-TEL-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'on_the_way',
            'scheduled_at' => now(),
            'address' => 'Vastrapur Lake, Ahmedabad',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'latitude' => 23.0350,
            'longitude' => 72.5280,
            'service_amount' => 450.00,
            'tax_amount' => 81.00,
            'total_amount' => 531.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '3391',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/telematics", [
                'latitude' => 23.0280,
                'longitude' => 72.5190,
                'speed' => 28.5,
                'heading' => 45,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'booking_id' => $booking->id,
                'technician_lat' => 23.028,
                'technician_lng' => 72.519,
                'distance_travelled_km' => 0.0,
            ]);

        $this->assertEquals(23.028, (float) $booking->fresh()->technician_lat);
        $this->assertEquals(72.519, (float) $booking->fresh()->technician_lng);

        // Stream second telematics point 1.2 km away
        $secondResponse = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/telematics", [
                'latitude' => 23.0380,
                'longitude' => 72.5250,
                'speed' => 32.0,
                'heading' => 50,
            ]);

        $secondResponse->assertStatus(200);
        $this->assertGreaterThan(0, (float) $secondResponse->json('distance_travelled_km'));
        $this->assertGreaterThan(0, (float) $booking->fresh()->distance_travelled_km);
    }

    public function test_customer_can_retrieve_live_tracking_telemetry(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-TRACK-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'on_the_way',
            'scheduled_at' => now(),
            'address' => 'Titanium City Centre, Satellite',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'latitude' => 23.0125,
            'longitude' => 72.5240,
            'technician_lat' => 23.0250,
            'technician_lng' => 72.5350,
            'distance_km' => 2.45,
            'eta_minutes' => 8,
            'service_amount' => 600.00,
            'tax_amount' => 108.00,
            'total_amount' => 708.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '9142',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson("/api/v1/bookings/{$booking->id}/tracking");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'booking',
                'technician' => [
                    'id',
                    'name',
                    'phone',
                    'avatar',
                    'is_online',
                    'current_lat',
                    'current_lng',
                ],
                'telematics' => [
                    'technician_lat',
                    'technician_lng',
                    'customer_lat',
                    'customer_lng',
                    'distance_km',
                    'distance_travelled_km',
                    'route_coordinates',
                    'eta_minutes',
                    'status',
                    'navigation_url',
                ],
            ]);

        $this->assertStringContainsString('google.com/maps/dir/', $response->json('telematics.navigation_url'));
        $this->assertEquals(2.45, (float) $response->json('telematics.distance_km'));
        $this->assertEquals(8, (int) $response->json('telematics.eta_minutes'));
    }

    public function test_loud_fcm_dispatch_notification_contains_alarm_sound_and_high_priority(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('kyc_status', 'approved')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'BK-FCM-'.uniqid(),
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addHours(2),
            'address' => 'Sindhu Bhavan Road, Bodakdev',
            'city' => 'Ahmedabad',
            'pincode' => '380054',
            'service_amount' => 800.00,
            'tax_amount' => 144.00,
            'total_amount' => 944.00,
            'payment_status' => 'pending',
            'payment_mode' => 'cash',
            'start_otp' => '6521',
        ]);

        app(NotificationService::class)->notifyOfferSent($booking, $provider, 15);

        $notification = Notification::where('user_id', $provider->id)
            ->where('type', 'booking_offer')
            ->latest('id')
            ->first();

        $this->assertNotNull($notification);
        $this->assertNotNull($notification->metadata);
        $metadata = (array) $notification->metadata;
        $this->assertEquals('booking_dispatch_urgent', $metadata['channel_id']);
        $this->assertEquals('loud_dispatch_alarm.mp3', $metadata['sound']);
        $this->assertEquals('high', $metadata['priority']);
    }
}
