<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSosAlert;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CustomServiceRequest;
use App\Models\PayoutTransaction;
use App\Models\RateCard;
use App\Models\Service;
use App\Models\ServiceSubscription;
use App\Models\SupportTicket;
use App\Models\SurgeSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCommandModulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin);
    }

    public function test_admin_can_manage_sos_and_support_tickets(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Electrical', 'slug' => 'electrical', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Wiring Fix',
            'slug' => 'wiring-fix',
            'price' => 299,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);
        $booking = Booking::create([
            'booking_number' => 'AJK-SOS1',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'service_amount' => 299,
            'total_amount' => 299,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'scheduled_at' => now(),
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
        ]);

        $sos = BookingSosAlert::create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'user_role' => 'customer',
            'alert_type' => 'emergency',
            'status' => 'active',
        ]);

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-1001',
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'category' => 'technician_delay',
            'subject' => 'Technician arrived late',
            'description' => 'Delayed by 40 mins',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $this->get(route('admin.support'))->assertStatus(200);

        $this->post(route('admin.support.sos.update', $sos), [
            'status' => 'resolved',
            'admin_notes' => 'Called customer and verified safe.',
        ])->assertRedirect();

        $this->assertSame('resolved', $sos->fresh()->status);
        $this->assertNotNull($sos->fresh()->resolved_at);

        $this->post(route('admin.support.tickets.update', $ticket), [
            'status' => 'resolved',
            'resolution_notes' => 'Issued ₹50 apology credit.',
        ])->assertRedirect();

        $this->assertSame('resolved', $ticket->fresh()->status);
    }

    public function test_admin_can_crud_coupons_and_rate_cards(): void
    {
        $this->get(route('admin.coupons'))->assertStatus(200);

        $this->post(route('admin.coupons.store'), [
            'code' => 'sakhi100',
            'title' => 'Flat 100 Off',
            'discount_type' => 'fixed',
            'discount_value' => 100,
            'min_order_value' => 299,
        ])->assertRedirect();

        $coupon = Coupon::where('code', 'SAKHI100')->firstOrFail();

        $this->put(route('admin.coupons.update', $coupon), [
            'code' => 'SAKHI150',
            'title' => 'Flat 150 Off',
            'discount_type' => 'fixed',
            'discount_value' => 150,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('SAKHI150', $coupon->fresh()->code);

        $this->post(route('admin.coupons.toggle', $coupon))->assertRedirect();
        $this->assertFalse($coupon->fresh()->is_active);

        $this->delete(route('admin.coupons.destroy', $coupon))->assertRedirect();
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);

        // Rate Cards
        $category = Category::create(['name' => 'AC Service', 'slug' => 'ac-service', 'is_active' => true]);
        $this->get(route('admin.rate_cards'))->assertStatus(200);

        $this->post(route('admin.rate_cards.store'), [
            'category_id' => $category->id,
            'item_name' => 'AC Capacitor',
            'type' => 'spare_part',
            'price' => 450,
            'unit' => 'piece',
        ])->assertRedirect();

        $rc = RateCard::where('item_name', 'AC Capacitor')->firstOrFail();

        $this->put(route('admin.rate_cards.update', $rc), [
            'category_id' => $category->id,
            'item_name' => 'AC Dual Capacitor',
            'type' => 'spare_part',
            'price' => 550,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('AC Dual Capacitor', $rc->fresh()->item_name);

        $this->delete(route('admin.rate_cards.destroy', $rc))->assertRedirect();
        $this->assertDatabaseMissing('rate_cards', ['id' => $rc->id]);
    }

    public function test_admin_can_approve_and_reject_payouts_with_wallet_refund(): void
    {
        $provider = User::factory()->create([
            'role' => 'provider',
            'wallet_balance' => 100.00,
        ]);

        $payout1 = PayoutTransaction::create([
            'provider_id' => $provider->id,
            'payout_number' => 'PAY-001',
            'payout_method' => 'upi',
            'gross_amount' => 500,
            'platform_fee' => 0,
            'tds_amount' => 5,
            'net_amount' => 495,
            'upi_id' => 'partner@upi',
            'status' => 'pending',
        ]);

        $payout2 = PayoutTransaction::create([
            'provider_id' => $provider->id,
            'payout_number' => 'PAY-002',
            'payout_method' => 'upi',
            'gross_amount' => 200,
            'platform_fee' => 0,
            'tds_amount' => 2,
            'net_amount' => 198,
            'upi_id' => 'partner@upi',
            'status' => 'pending',
        ]);

        $this->get(route('admin.payouts'))->assertStatus(200);

        $this->post(route('admin.payouts.approve', $payout1), [
            'gateway_payout_id' => 'UTR999888',
        ])->assertRedirect();
        $this->assertSame('processed', $payout1->fresh()->status);
        $this->assertSame('UTR999888', $payout1->fresh()->gateway_payout_id);

        $this->post(route('admin.payouts.reject', $payout2), [
            'failure_reason' => 'Invalid VPA',
        ])->assertRedirect();
        $this->assertSame('failed', $payout2->fresh()->status);
        $this->assertEquals(300.00, (float) $provider->fresh()->wallet_balance);
    }

    public function test_admin_can_manage_recurring_subscriptions(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $provider = User::factory()->create(['role' => 'provider', 'is_active' => true]);
        $category = Category::create(['name' => 'Cleaning', 'slug' => 'cleaning', 'is_active' => true, 'supports_subscription' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Home Cleaning',
            'slug' => 'home-cleaning',
            'price' => 500,
            'duration_minutes' => 60,
            'is_active' => true,
            'supports_subscription' => true,
        ]);

        $sub = ServiceSubscription::create([
            'subscription_number' => 'SUB-ADM01',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'frequency' => 'weekly',
            'time_slot' => '10:00 - 12:00',
            'starts_at' => now(),
            'next_visit_date' => now()->addWeek(),
            'price_per_visit' => 450,
            'discount_percentage' => 10,
            'total_visits_planned' => 4,
            'total_visits_completed' => 0,
            'total_amount' => 1800,
            'address' => 'Test',
            'status' => 'active',
        ]);

        $this->get(route('admin.subscriptions'))->assertStatus(200);

        $this->post(route('admin.subscriptions.assign', $sub), [
            'provider_id' => $provider->id,
        ])->assertRedirect();
        $this->assertSame($provider->id, $sub->fresh()->provider_id);

        $this->post(route('admin.subscriptions.status', $sub), ['status' => 'paused'])->assertRedirect();
        $this->assertSame('paused', $sub->fresh()->status);

        $this->post(route('admin.subscriptions.status', $sub), ['status' => 'active'])->assertRedirect();
        $this->assertSame('active', $sub->fresh()->status);
    }

    public function test_admin_can_onboard_partner_and_approve_custom_service_requests(): void
    {
        $category = Category::create(['name' => 'Appliance', 'slug' => 'appliance', 'is_active' => true]);

        // 1. Admin Onboard Partner
        $this->post(route('admin.providers.store'), [
            'name' => 'Karan Mehta',
            'phone' => '9876511122',
            'email' => 'karan@example.com',
            'primary_category_id' => $category->id,
            'city' => 'Ahmedabad',
            'experience_years' => 4,
            'hourly_rate' => 400,
            'upi_id' => 'karan@upi',
            'auto_approve' => '1',
        ])->assertRedirect();

        $partner = User::where('phone', '9876511122')->firstOrFail();
        $this->assertSame('provider', $partner->role);
        $this->assertTrue((bool) $partner->is_approved);

        // 2. Partner submits custom service request via API
        $this->actingAs($partner, 'sanctum')
            ->postJson('/api/v1/provider/service-requests', [
                'category_id' => $category->id,
                'service_name' => 'Chimney Motor Overhaul',
                'suggested_price' => 799,
                'duration_minutes' => 90,
                'description' => 'Full chimney motor cleaning and capacitor check',
            ])
            ->assertStatus(201);

        $this->actingAs($partner, 'sanctum')
            ->getJson('/api/v1/provider/service-requests')
            ->assertStatus(200)
            ->assertJsonCount(1, 'requests');

        // 3. Admin approves and publishes custom service request
        $this->actingAs($this->admin);
        $this->get(route('admin.service_requests'))->assertStatus(200);
        $this->get(route('admin.tickets'))->assertStatus(200);

        $customReq = CustomServiceRequest::firstOrFail();
        $this->post(route('admin.service_requests.approve', $customReq))->assertRedirect();

        $customReq->refresh();
        $this->assertSame('approved', $customReq->status);
        $this->assertNotNull($customReq->approved_service_id);
        $this->assertDatabaseHas('services', ['id' => $customReq->approved_service_id, 'name' => 'Chimney Motor Overhaul']);
        $this->assertDatabaseHas('provider_services', ['provider_id' => $partner->id, 'service_id' => $customReq->approved_service_id]);
    }

    public function test_admin_can_manage_surge_training_reviews_broadcasts_wallet_and_booking_override(): void
    {
        // 1. Surge Pricing CRUD
        $this->get(route('admin.surge'))->assertStatus(200);
        $this->post(route('admin.surge.store'), [
            'surge_label' => 'Evening Peak',
            'multiplier' => 1.35,
            'reason' => 'High demand',
            'is_active' => '1',
        ])->assertRedirect();

        $surge = SurgeSetting::firstOrFail();
        $this->post(route('admin.surge.toggle', $surge))->assertRedirect();
        $this->assertFalse($surge->fresh()->is_active);
        $this->delete(route('admin.surge.destroy', $surge))->assertRedirect();

        // 2. Partner Academy LMS
        $this->get(route('admin.training'))->assertStatus(200);
        $this->post(route('admin.training.store'), [
            'title' => 'Electrical Safety 101',
            'video_url' => 'https://example.com/video.mp4',
            'duration_minutes' => 15,
            'passing_score' => 80,
            'is_mandatory' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('partner_training_modules', ['title' => 'Electrical Safety 101']);

        // 3. Reviews & Referrals
        $this->get(route('admin.reviews'))->assertStatus(200);

        // 4. Broadcasts & Manual Wallet Adjustment
        $customer = User::factory()->create(['role' => 'customer', 'wallet_balance' => 100]);
        $this->get(route('admin.broadcasts'))->assertStatus(200);

        $this->post(route('admin.broadcasts.send'), [
            'audience' => 'customer',
            'title' => 'Diwali Offer',
            'message' => 'Get 20% off cleaning!',
        ])->assertRedirect();
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'title' => 'Diwali Offer']);

        $this->post(route('admin.wallet.adjust'), [
            'user_id' => $customer->id,
            'direction' => 'credit',
            'amount' => 150,
            'reason' => 'Goodwill credit',
        ])->assertRedirect();
        $this->assertEquals(250.0, (float) $customer->fresh()->wallet_balance);

        // 5. Booking Force Status
        $category = Category::create(['name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Tap Fix',
            'slug' => 'tap-fix',
            'price' => 199,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);
        $booking = Booking::create([
            'booking_number' => 'AJK-FORCE1',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'service_amount' => 199,
            'total_amount' => 199,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'scheduled_at' => now(),
            'address' => 'Test',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
        ]);

        $this->post(route('admin.bookings.force_status', $booking), [
            'status' => 'completed',
            'notes' => 'Marked completed by support admin',
        ])->assertRedirect();
        $this->assertSame('completed', $booking->fresh()->status);
    }

    public function test_100_percent_coupon_checkout_skips_razorpay_and_marks_paid(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Cleaning', 'slug' => 'cleaning', 'is_active' => true]);
        $service = Service::create([
            'category_id' => $category->id,
            'name' => 'Bathroom Clean',
            'slug' => 'bathroom-clean',
            'price' => 399,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'FREE100',
            'title' => '100% Free Launch Coupon',
            'discount_type' => 'percentage',
            'discount_value' => 100,
            'min_order_value' => 0,
            'is_active' => true,
        ]);

        $res = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/bookings', [
                'service_id' => $service->id,
                'scheduled_date' => now()->addDay()->toDateString(),
                'scheduled_time' => '10:00',
                'address' => 'Test Address',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'payment_mode' => 'online',
                'coupon_code' => 'FREE100',
            ]);

        $res->assertStatus(201)
            ->assertJsonPath('requires_payment', false)
            ->assertJsonPath('booking.payment_status', 'paid');

        $this->assertEquals(0.0, (float) $res->json('booking.total_amount'));
    }
}
