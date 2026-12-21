<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\PartnerTrainingModule;
use App\Models\Service;
use App\Models\SurgeSetting;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingChatScorecardTrainingAndSurgeTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $provider;

    protected Category $category;

    protected Service $service;

    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'wallet_balance' => 2000.00,
        ]);

        $this->provider = User::factory()->create([
            'role' => 'provider',
            'is_active' => true,
            'kyc_status' => 'approved',
            'is_approved' => true,
            'is_online' => true,
            'wallet_balance' => 100.00,
        ]);

        $this->category = Category::create([
            'name' => 'Cleaning',
            'slug' => 'cleaning',
            'icon' => 'sparkles',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $this->category->id,
            'name' => 'Full Home Deep Clean',
            'slug' => 'full-home-deep-clean',
            'price' => 500.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $this->booking = Booking::create([
            'booking_number' => 'AJK-CHAT-01',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => '101 Lotus Residency, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'latitude' => 23.0225,
            'longitude' => 72.5714,
            'service_amount' => 500.00,
            'total_amount' => 500.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '5678',
        ]);
    }

    public function test_customer_and_provider_can_exchange_chat_messages(): void
    {
        // 1. Customer sends message
        Sanctum::actingAs($this->customer);
        $res1 = $this->postJson("/api/v1/bookings/{$this->booking->id}/messages", [
            'message' => 'Hello, please ring the bell twice.',
        ]);
        $res1->assertStatus(201)
            ->assertJsonPath('chat_message.message', 'Hello, please ring the bell twice.')
            ->assertJsonPath('chat_message.sender_role', 'customer');

        // 2. Provider sends quick action message
        Sanctum::actingAs($this->provider);
        $res2 = $this->postJson("/api/v1/bookings/{$this->booking->id}/messages", [
            'quick_action' => 'reached_gate',
        ]);
        $res2->assertStatus(201)
            ->assertJsonPath('chat_message.sender_role', 'provider');

        // 3. Provider fetches messages (which auto-marks customer messages read)
        $res3 = $this->getJson("/api/v1/bookings/{$this->booking->id}/messages");
        $res3->assertStatus(200)
            ->assertJsonCount(2, 'messages');

        // 4. Unauthorized third party cannot view messages
        $stranger = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($stranger);
        $this->getJson("/api/v1/bookings/{$this->booking->id}/messages")
            ->assertStatus(403);
    }

    public function test_technician_tipping_on_review_credits_wallet(): void
    {
        $this->booking->update(['status' => 'completed']);

        Sanctum::actingAs($this->customer);
        $response = $this->postJson("/api/v1/bookings/{$this->booking->id}/review", [
            'rating' => 5,
            'comment' => 'Exceptional service and extremely punctual!',
            'tip_amount' => 50.00,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('tip_amount', 50);

        // Verify provider wallet balance increased by 50
        $this->provider->refresh();
        $this->assertEquals(150.00, (float) $this->provider->wallet_balance);

        // Verify wallet transaction record
        $tx = WalletTransaction::where('user_id', $this->provider->id)
            ->where('reference_type', 'customer_tip')
            ->first();
        $this->assertNotNull($tx);
        $this->assertEquals(50.00, (float) $tx->amount);
    }

    public function test_provider_scorecard_metrics_and_tier_calculation(): void
    {
        Sanctum::actingAs($this->provider);

        $response = $this->getJson('/api/v1/provider/scorecard');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'scorecard' => [
                    'rating',
                    'reviews_count',
                    'completed_jobs',
                    'acceptance_rate',
                    'completion_rate',
                    'punctuality_rate',
                    'tier',
                    'tier_name',
                    'tier_badge',
                    'perks',
                    'next_tier_requirement',
                ],
            ]);
    }

    public function test_partner_training_modules_and_quiz_submission(): void
    {
        $module = PartnerTrainingModule::create([
            'title' => 'Electrical Safety Basics',
            'slug' => 'electrical-safety-basics',
            'video_url' => 'https://www.youtube.com/embed/test',
            'duration_minutes' => 5,
            'passing_score' => 50,
            'is_mandatory' => true,
            'quiz_questions' => [
                [
                    'question' => 'What is the first step before checking wires?',
                    'options' => ['Turn off MCB', 'Touch with bare hands'],
                    'correct_index' => 0,
                    'explanation' => 'Always turn off the main switch.',
                ],
            ],
        ]);

        Sanctum::actingAs($this->provider);

        // 1. List modules
        $res1 = $this->getJson('/api/v1/provider/training/modules');
        $res1->assertStatus(200)
            ->assertJsonPath('summary.total_modules', 1);

        // 2. Mark video complete
        $res2 = $this->postJson("/api/v1/provider/training/modules/{$module->id}/complete-video");
        $res2->assertStatus(200);

        // 3. Submit quiz with correct answer
        $res3 = $this->postJson("/api/v1/provider/training/modules/{$module->id}/submit-quiz", [
            'answers' => [0 => 0],
        ]);
        $res3->assertStatus(200)
            ->assertJsonPath('passed', true)
            ->assertJsonPath('score', 100);

        $this->provider->refresh();
        $this->assertTrue((bool) $this->provider->training_completed);
    }

    public function test_surge_pricing_applied_to_new_booking_when_active(): void
    {
        // Activate 1.30x surge
        SurgeSetting::create([
            'is_active' => true,
            'multiplier' => 1.30,
            'reason' => 'peak_evening_surge',
            'surge_label' => '⚡ Peak Hours Surge',
        ]);

        Sanctum::actingAs($this->customer);
        $response = $this->postJson('/api/v1/bookings', [
            'service_id' => $this->service->id,
            'scheduled_date' => now()->addDay()->toDateString(),
            'scheduled_time' => '11:00',
            'address' => '404 Galaxy Apartments',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'payment_mode' => 'cash',
        ]);

        $response->assertStatus(201);

        $booking = Booking::where('booking_number', $response->json('booking.booking_number'))->first();
        $this->assertNotNull($booking);

        // 500 * (1.30 - 1.0) = 150 surge
        // Total = 500 + 150 = 650
        $this->assertEquals(150.00, (float) $booking->surge_amount);
        $this->assertEquals(1.30, (float) $booking->surge_multiplier);
        $this->assertEquals(650.00, (float) $booking->total_amount);
    }

    public function test_admin_can_access_live_fleet_map_and_toggle_surge(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Sanctum::actingAs($admin);

        // 1. Live fleet map
        $res1 = $this->getJson('/api/v1/admin/fleet/live-map');
        $res1->assertStatus(200)
            ->assertJsonStructure([
                'partners_total',
                'partners_online',
                'active_jobs_count',
                'partners',
                'active_jobs',
            ]);

        // 2. Toggle surge
        $res2 = $this->postJson('/api/v1/admin/surge/update', [
            'is_active' => true,
            'multiplier' => 1.25,
            'reason' => 'heavy_rain',
            'surge_label' => '🌧️ Monsoon High Demand Surge',
        ]);
        $res2->assertStatus(200)
            ->assertJsonPath('surge.is_active', true)
            ->assertJsonPath('surge.multiplier', 1.25);
    }
}
