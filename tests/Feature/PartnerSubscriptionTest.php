<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\PartnerSubscriptionPlan;
use App\Models\Service;
use App\Models\User;
use App\Services\Payout\PayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected User $provider;

    protected User $customer;

    protected User $admin;

    protected Category $category;

    protected Service $service;

    protected PartnerSubscriptionPlan $goldPlan;

    protected PartnerSubscriptionPlan $platinumPlan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'AC & Appliance Repair',
            'slug' => 'ac-appliance-repair',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $this->category->id,
            'name' => 'Split AC Deep Cleaning',
            'slug' => 'split-ac-deep-cleaning',
            'price' => 1000.00,
            'duration_minutes' => 90,
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'phone' => '9898000001',
        ]);

        $this->provider = User::factory()->create([
            'role' => 'provider',
            'phone' => '9898000002',
            'is_active' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
            'wallet_balance' => 3000.00,
            'upi_id' => 'technician@okhdfcbank',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
            'phone' => '9898000003',
        ]);

        $this->goldPlan = PartnerSubscriptionPlan::create([
            'name' => 'Gold Pro Partner',
            'slug' => 'gold-pro-partner',
            'badge' => 'GOLD PRO',
            'description' => '5% Super-low commission tier',
            'price' => 1999.00,
            'duration_days' => 30,
            'commission_percentage' => 5.00,
            'priority_multiplier' => 1.50,
            'lead_priority' => true,
            'perks' => ['5% Platform Commission', '1.5x Lead Priority'],
            'is_active' => true,
        ]);

        $this->platinumPlan = PartnerSubscriptionPlan::create([
            'name' => 'Platinum Zero-Commission',
            'slug' => 'platinum-zero-commission',
            'badge' => 'PLATINUM ELITE',
            'description' => '0% Zero commission elite tier',
            'price' => 3999.00,
            'duration_days' => 30,
            'commission_percentage' => 0.00,
            'priority_multiplier' => 2.00,
            'lead_priority' => true,
            'perks' => ['0% Zero Commission', '2.0x 1st Priority Lead Dispatch'],
            'is_active' => true,
        ]);
    }

    public function test_provider_can_list_active_partner_subscription_plans(): void
    {
        $response = $this->actingAs($this->provider, 'sanctum')
            ->getJson('/api/v1/provider/subscription-plans');

        $response->assertStatus(200)
            ->assertJsonStructure(['plans'])
            ->assertJsonFragment(['name' => 'Gold Pro Partner'])
            ->assertJsonFragment(['name' => 'Platinum Zero-Commission']);
    }

    public function test_provider_can_view_default_unsubscribed_status(): void
    {
        $response = $this->actingAs($this->provider, 'sanctum')
            ->getJson('/api/v1/provider/my-subscription');

        $response->assertStatus(200)
            ->assertJsonPath('subscription.has_active_subscription', false)
            ->assertJsonPath('subscription.commission_percentage', 15)
            ->assertJsonPath('subscription.plan_name', 'Standard Partner (Free)');
    }

    public function test_provider_can_subscribe_to_plan_using_wallet_balance(): void
    {
        $response = $this->actingAs($this->provider, 'sanctum')
            ->postJson('/api/v1/provider/subscribe', [
                'plan_id' => $this->goldPlan->id,
                'payment_method' => 'wallet',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Successfully subscribed to Gold Pro Partner!')
            ->assertJsonPath('details.has_active_subscription', true)
            ->assertJsonPath('details.commission_percentage', 5)
            ->assertJsonPath('details.badge', 'GOLD PRO');

        // Check wallet debited from 3000 to 1001
        $this->provider->refresh();
        $this->assertEquals(1001.00, (float) $this->provider->wallet_balance);
        $this->assertTrue($this->provider->hasActivePartnerSubscription());
        $this->assertEquals(0.05, $this->provider->getEffectiveCommissionRate());
        $this->assertEquals(1.50, $this->provider->getDispatchPriorityMultiplier());
    }

    public function test_provider_cannot_subscribe_with_insufficient_wallet_balance(): void
    {
        $this->provider->update(['wallet_balance' => 500.00]);

        $response = $this->actingAs($this->provider, 'sanctum')
            ->postJson('/api/v1/provider/subscribe', [
                'plan_id' => $this->goldPlan->id,
                'payment_method' => 'wallet',
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Insufficient wallet balance (₹500.00). Please top up your wallet or pay online via UPI.']);

        $this->assertFalse($this->provider->fresh()->hasActivePartnerSubscription());
    }

    public function test_active_partner_subscription_reduces_platform_commission_in_payout_service(): void
    {
        // 1. Subscribe provider to Gold (5% commission)
        $this->actingAs($this->provider, 'sanctum')
            ->postJson('/api/v1/provider/subscribe', [
                'plan_id' => $this->goldPlan->id,
                'payment_method' => 'wallet',
            ]);

        // 2. Create a booking for ₹1,000
        $booking = Booking::create([
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'booking_number' => 'AJK-TEST-GOLD-01',
            'status' => 'completed',
            'scheduled_at' => now(),
            'address' => 'Vastrapur, Ahmedabad',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 1000.00,
            'discount_amount' => 0.00,
            'total_amount' => 1000.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        // 3. Process Payout
        $payoutService = app(PayoutService::class);
        $payout = $payoutService->processBookingPayout($booking);

        $this->assertNotNull($payout);
        $this->assertEquals(1000.00, (float) $payout->gross_amount);
        // Commission should be 5% (₹50), not default 15% (₹150)!
        $this->assertEquals(50.00, (float) $payout->platform_fee);
        // 1% Section 194-O TDS = ₹10
        $this->assertEquals(10.00, (float) $payout->tds_amount);
        // Net payout: 1000 - 50 - 10 = ₹940
        $this->assertEquals(940.00, (float) $payout->net_amount);
        $this->assertEquals(5.0, $payout->metadata['commission_pct']);
        $this->assertEquals('Gold Pro Partner', $payout->metadata['partner_plan']);
    }

    public function test_platinum_zero_commission_subscription_deducts_zero_platform_fee(): void
    {
        // 1. Give provider enough balance and subscribe to Platinum (0% commission)
        $this->provider->update(['wallet_balance' => 5000.00]);
        $this->actingAs($this->provider, 'sanctum')
            ->postJson('/api/v1/provider/subscribe', [
                'plan_id' => $this->platinumPlan->id,
                'payment_method' => 'wallet',
            ]);

        // 2. Create a booking for ₹2,000
        $booking = Booking::create([
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'booking_number' => 'AJK-TEST-PLAT-01',
            'status' => 'completed',
            'scheduled_at' => now(),
            'address' => 'Satellite, Ahmedabad',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 2000.00,
            'discount_amount' => 0.00,
            'total_amount' => 2000.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        // 3. Process Payout
        $payoutService = app(PayoutService::class);
        $payout = $payoutService->processBookingPayout($booking);

        $this->assertNotNull($payout);
        $this->assertEquals(2000.00, (float) $payout->gross_amount);
        // Platform fee must be ZERO!
        $this->assertEquals(0.00, (float) $payout->platform_fee);
        // 1% Section 194-O TDS = ₹20
        $this->assertEquals(20.00, (float) $payout->tds_amount);
        // Net payout: 2000 - 0 - 20 = ₹1980
        $this->assertEquals(1980.00, (float) $payout->net_amount);
        $this->assertEquals(0.0, $payout->metadata['commission_pct']);
        $this->assertEquals('Platinum Zero-Commission', $payout->metadata['partner_plan']);
    }

    public function test_admin_can_view_and_create_partner_subscription_plans(): void
    {
        // 1. Admin accesses web dashboard
        $response = $this->actingAs($this->admin)->get(route('admin.partner_plans'));
        $response->assertStatus(200)
            ->assertSee('Partner Subscription Plans')
            ->assertSee('Gold Pro Partner');

        // 2. Admin creates a new tier
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.partner_plans.store'), [
            'name' => 'Diamond Elite Super Partner',
            'badge' => 'DIAMOND',
            'price' => 4999.00,
            'duration_days' => 60,
            'commission_percentage' => 2.50,
            'priority_multiplier' => 2.50,
            'lead_priority' => 1,
            'perks' => "2.5% Commission\nFree Uniforms\nVIP Lead Dispatch",
            'description' => 'Two-month package for master technicians',
        ]);

        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('partner_subscription_plans', [
            'name' => 'Diamond Elite Super Partner',
            'commission_percentage' => 2.50,
            'duration_days' => 60,
        ]);
    }
}
