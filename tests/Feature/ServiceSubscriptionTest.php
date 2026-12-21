<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\ServiceSubscription;
use App\Models\User;
use App\Services\Cron\CronService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Service $service;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'Cleaning Services',
            'slug' => 'cleaning',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $this->category->id,
            'name' => 'House Deep Cleaning',
            'slug' => 'house-deep-cleaning',
            'price' => 500.00,
            'discount_price' => 400.00,
            'duration_minutes' => 60,
            'is_active' => true,
            'supports_subscription' => true,
            'subscription_frequencies' => ['weekly', 'biweekly', 'monthly', 'custom'],
            'weekly_discount_percentage' => 10.00,
            'biweekly_discount_percentage' => 5.00,
            'monthly_discount_percentage' => 15.00,
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'wallet_balance' => 2000.00,
        ]);
    }

    public function test_customer_can_fetch_subscription_quote(): void
    {
        $response = $this->getJson("/api/v1/services/{$this->service->id}/subscription-quote?frequency=weekly");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'service',
                'frequency',
                'quote' => [
                    'base_price_per_visit',
                    'discount_percentage',
                    'price_per_visit',
                    'visits_count',
                    'total_amount',
                    'total_savings',
                ],
                'available_frequencies',
            ]);

        $this->assertEquals(10, $response->json('quote.discount_percentage'));
        $this->assertEquals(360, $response->json('quote.price_per_visit')); // 400 - 10% = 360
        $this->assertEquals(1440, $response->json('quote.total_amount')); // 360 * 4 = 1440
    }

    public function test_customer_can_create_recurring_subscription_with_wallet(): void
    {
        Sanctum::actingAs($this->customer);

        $payload = [
            'service_id' => $this->service->id,
            'frequency' => 'weekly',
            'time_slot' => '10:00 - 12:00',
            'starts_at' => now()->addDays(2)->toDateString(),
            'address' => '402, Green Avenue',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'payment_mode' => 'wallet',
            'visits_count' => 4,
        ];

        $response = $this->postJson('/api/v1/subscriptions', $payload);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'subscription' => ['id', 'subscription_number', 'frequency', 'total_amount'],
                'first_visit_booking' => ['id', 'booking_number', 'service_subscription_id', 'visit_sequence'],
            ]);

        $subId = $response->json('subscription.id');
        $this->assertDatabaseHas('service_subscriptions', [
            'id' => $subId,
            'customer_id' => $this->customer->id,
            'frequency' => 'weekly',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // Customer wallet deducted (2000 - 1440 = 560)
        $this->assertEquals(560.00, $this->customer->fresh()->wallet_balance);

        // First visit booking created
        $booking = Booking::where('service_subscription_id', $subId)->first();
        $this->assertNotNull($booking);
        $this->assertEquals(1, $booking->visit_sequence);
        $this->assertEquals('paid', $booking->payment_status);
    }

    public function test_customer_can_pause_resume_and_cancel_subscription(): void
    {
        Sanctum::actingAs($this->customer);

        $subscription = ServiceSubscription::create([
            'subscription_number' => 'SUB-TEST01',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'frequency' => 'monthly',
            'time_slot' => '10:00 - 12:00',
            'starts_at' => now()->toDateString(),
            'next_visit_date' => now()->addMonth()->toDateString(),
            'price_per_visit' => 340.00,
            'discount_percentage' => 15.00,
            'total_visits_planned' => 3,
            'total_visits_completed' => 0,
            'total_amount' => 1020.00,
            'address' => 'Flat 101, Test Road',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'status' => 'active',
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        // Pause
        $pauseRes = $this->postJson("/api/v1/subscriptions/{$subscription->id}/pause");
        $pauseRes->assertStatus(200);
        $this->assertEquals('paused', $subscription->fresh()->status);

        // Resume
        $resumeRes = $this->postJson("/api/v1/subscriptions/{$subscription->id}/resume");
        $resumeRes->assertStatus(200);
        $this->assertEquals('active', $subscription->fresh()->status);

        // Cancel
        $cancelRes = $this->postJson("/api/v1/subscriptions/{$subscription->id}/cancel", [
            'reason' => 'Moving to another city',
        ]);
        $cancelRes->assertStatus(200);
        $this->assertEquals('cancelled', $subscription->fresh()->status);
    }

    public function test_cron_generates_upcoming_subscription_visit(): void
    {
        $subscription = ServiceSubscription::create([
            'subscription_number' => 'SUB-CRON01',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'frequency' => 'weekly',
            'time_slot' => '10:00 - 12:00',
            'starts_at' => now()->subWeek()->toDateString(),
            'next_visit_date' => now()->addDay()->toDateString(), // tomorrow
            'price_per_visit' => 360.00,
            'discount_percentage' => 10.00,
            'total_visits_planned' => 4,
            'total_visits_completed' => 1,
            'total_amount' => 1440.00,
            'address' => 'Flat 101, Test Road',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'status' => 'active',
            'payment_mode' => 'wallet',
            'payment_status' => 'paid',
        ]);

        $cronService = app(CronService::class);
        $result = $cronService->handleRecurringSubscriptions();

        $this->assertEquals(1, $result['count']);

        // Check that child booking was generated
        $booking = Booking::where('service_subscription_id', $subscription->id)->first();
        $this->assertNotNull($booking);
        $this->assertEquals(2, $booking->visit_sequence);
    }

    public function test_admin_can_create_and_toggle_category_subscription_support(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        // 1. Create a subscription-enabled category
        $createRes = $this->post(route('admin.categories.store'), [
            'name' => 'Pest Control',
            'icon' => 'bug',
            'sort_order' => 5,
            'supports_subscription' => '1',
        ]);
        $createRes->assertRedirect();

        $pestCategory = Category::where('slug', 'pest-control')->first();
        $this->assertNotNull($pestCategory);
        $this->assertTrue($pestCategory->supports_subscription);

        // 2. Toggle existing category subscription OFF -> updates category & its services
        $toggleOffRes = $this->post(route('admin.categories.toggle_subscription', $this->category));
        $toggleOffRes->assertRedirect();
        $this->assertTrue($this->category->fresh()->supports_subscription);

        $toggleBackOff = $this->post(route('admin.categories.toggle_subscription', $this->category));
        $toggleBackOff->assertRedirect();
        $this->assertFalse($this->category->fresh()->supports_subscription);
        $this->assertFalse($this->service->fresh()->supports_subscription);
    }
}
