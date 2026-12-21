<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\ReferralReward;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarrantyCouponsAndReferralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_list_active_coupons_and_validate_promo_code(): void
    {
        $response = $this->getJson('/api/v1/coupons');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'coupons' => [
                    '*' => [
                        'id',
                        'code',
                        'title',
                        'discount_type',
                        'discount_value',
                        'min_order_value',
                    ],
                ],
            ]);

        // Validate valid coupon
        $valResponse = $this->postJson('/api/v1/coupons/validate', [
            'code' => 'WELCOME50',
            'cart_subtotal' => 600,
        ]);

        $valResponse->assertStatus(200)
            ->assertJson([
                'discount_amount' => 50,
                'total_after_discount' => 550,
            ]);

        // Validate coupon below minimum order
        $failResponse = $this->postJson('/api/v1/coupons/validate', [
            'code' => 'WELCOME50',
            'cart_subtotal' => 100,
        ]);

        $failResponse->assertStatus(422);
    }

    public function test_booking_with_valid_coupon_reduces_total_amount_and_increments_usage(): void
    {
        $customer = User::where('role', 'customer')->first();
        $service = Service::where('is_active', true)->first();
        $service->update(['price' => 500.00, 'discount_price' => null]);
        $coupon = Coupon::where('code', 'WELCOME50')->first();
        $initialUsage = $coupon->used_count;

        $tomorrow = now()->addDay()->format('Y-m-d');

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/bookings', [
                'service_id' => $service->id,
                'scheduled_date' => $tomorrow,
                'time_slot' => '10:00 - 12:00',
                'address' => 'Flat 201, Green Acre Apartment',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'payment_mode' => 'cash',
                'coupon_code' => 'WELCOME50',
            ]);

        $response->assertStatus(201);
        $booking = Booking::findOrFail($response->json('booking.id'));

        $this->assertEquals('WELCOME50', $booking->coupon_code);
        $this->assertEquals($coupon->id, $booking->coupon_id);

        $membershipDiscount = $customer->hasActiveMembership()
            ? round((500.00 * (float) $customer->membershipPlan->discount_percentage) / 100, 2)
            : 0.00;
        $expectedTotalDiscount = $membershipDiscount + 50.00;

        $this->assertEquals($expectedTotalDiscount, (float) $booking->discount_amount);
        $this->assertEquals(round(500.00 - $expectedTotalDiscount, 2), (float) $booking->total_amount);

        $coupon->refresh();
        $this->assertEquals($initialUsage + 1, $coupon->used_count);
    }

    public function test_booking_completion_activates_30_day_warranty(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-TEST-WARR',
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => '123 Test Road',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 500.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 500.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '4829',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/update-status", [
                'status' => 'completed',
            ]);

        $response->assertStatus(200);
        $booking->refresh();

        $this->assertEquals('completed', $booking->status);
        $this->assertEquals('active', $booking->warranty_status);
        $this->assertNotNull($booking->warranty_expires_at);
        $this->assertTrue($booking->isWarrantyActive());
        $this->assertGreaterThanOrEqual(29, $booking->warrantyDaysRemaining());
    }

    public function test_customer_can_claim_warranty_and_generate_zero_cost_revisit_booking(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-CLAIM-01',
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(5),
            'completed_at' => now()->subDays(5),
            'warranty_expires_at' => now()->addDays(25),
            'warranty_status' => 'active',
            'address' => '123 Warranty St',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 600.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 600.00,
            'payment_mode' => 'cash',
            'payment_status' => 'paid',
            'start_otp' => '1111',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/claim-warranty", [
                'revisit_reason' => 'Water leakage persists under kitchen sink after tap repair',
            ]);

        $response->assertStatus(201);
        $booking->refresh();

        $this->assertEquals('claimed', $booking->warranty_status);

        $revisitId = $response->json('revisit_booking.id');
        $revisit = Booking::findOrFail($revisitId);

        $this->assertTrue($revisit->is_revisit);
        $this->assertEquals($booking->id, $revisit->parent_booking_id);
        $this->assertEquals(0.00, (float) $revisit->total_amount);
        $this->assertEquals($provider->id, $revisit->provider_id);
        $this->assertEquals('Water leakage persists under kitchen sink after tap repair', $revisit->revisit_reason);

        // Subsequent warranty claim must fail
        $secondClaim = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/claim-warranty", [
                'revisit_reason' => 'Another issue',
            ]);

        $secondClaim->assertStatus(422);
    }

    public function test_first_completed_booking_by_referee_credits_referral_rewards_to_both_wallets(): void
    {
        $referrer = User::where('role', 'customer')->first();
        $referrerCode = $referrer->ensureReferralCode();
        $initialReferrerBalance = (float) $referrer->wallet_balance;

        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $service = Service::where('is_active', true)->first();

        // Register new customer using referral code
        $regResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Aarav Referee',
            'email' => 'aarav.referee@example.com',
            'phone' => '9898012345',
            'role' => 'customer',
            'address' => 'Flat 501, Star Residency',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => 'secret123',
            'referral_code' => $referrerCode,
        ]);

        $regResponse->assertStatus(201);
        $referee = User::where('email', 'aarav.referee@example.com')->first();
        $this->assertEquals($referrer->id, $referee->referred_by);

        $reward = ReferralReward::where('referee_id', $referee->id)->first();
        $this->assertNotNull($reward);
        $this->assertEquals('pending', $reward->status);

        // Create booking for referee and mark completed
        $booking = Booking::create([
            'booking_number' => 'AJK-REF-BOOK',
            'customer_id' => $referee->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Flat 501, Star Residency',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 500.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 500.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '4829',
        ]);

        $completeResponse = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/update-status", [
                'status' => 'completed',
            ]);

        $completeResponse->assertStatus(200);

        // Verify wallet balances increased by ₹100 each
        $referrer->refresh();
        $referee->refresh();
        $reward->refresh();

        $this->assertEquals('credited', $reward->status);
        $this->assertEquals($initialReferrerBalance + 100.00, (float) $referrer->wallet_balance);
        $this->assertEquals(100.00, (float) $referee->wallet_balance);

        // Second completed booking must not trigger duplicate reward
        $secondBooking = Booking::create([
            'booking_number' => 'AJK-REF-BOOK-2',
            'customer_id' => $referee->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Flat 501, Star Residency',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 400.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 400.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '4829',
        ]);

        $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$secondBooking->id}/update-status", [
                'status' => 'completed',
            ]);

        $referrer->refresh();
        $referee->refresh();
        $this->assertEquals($initialReferrerBalance + 100.00, (float) $referrer->wallet_balance);
        $this->assertEquals(100.00, (float) $referee->wallet_balance);
    }

    public function test_user_referral_endpoint_returns_stats_and_share_url(): void
    {
        $customer = User::where('role', 'customer')->first();

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/user/referral');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'referral_code',
                'share_url',
                'reward_per_referral',
                'total_earned',
                'pending_earnings',
                'successful_referrals_count',
                'total_referrals_count',
                'rewards',
            ]);
    }
}
