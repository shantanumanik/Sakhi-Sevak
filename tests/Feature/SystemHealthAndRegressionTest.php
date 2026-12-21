<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SystemHealthAndRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected User $provider;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Cleaning',
            'slug' => 'cleaning',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Home Cleaning',
            'slug' => 'home-cleaning',
            'price' => 499.00,
            'duration_minutes' => 120,
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@sakhisevak.com',
            'phone' => '9999900000',
            'role' => 'admin',
            'is_active' => true,
            'kyc_status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Amit Sharma',
            'email' => 'customer@aajivika.com',
            'phone' => '9876543210',
            'role' => 'customer',
            'address' => 'B-402, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $this->provider = User::create([
            'name' => 'Rajesh Verma',
            'email' => 'provider@aajivika.com',
            'phone' => '9876543211',
            'role' => 'provider',
            'skills' => ['cleaning'],
            'is_active' => true,
            'kyc_status' => 'approved',
            'password' => Hash::make('password'),
        ]);
    }

    public function test_admin_bookings_route_returns_200_and_loads_payment_relation(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-TEST101',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'completed',
            'scheduled_at' => now()->addDay(),
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.bookings'));
        $response->assertStatus(200);
        $response->assertSee('AJK-TEST101');
        $this->assertNull($booking->payment);
    }

    public function test_customer_booking_form_renders_dynamic_current_month(): void
    {
        $response = $this->actingAs($this->customer)->get(route('customer.book', $this->service->id));
        $response->assertStatus(200);
        $response->assertSee(now()->format('F Y'));
        $response->assertDontSee('value="2026-10-14"');
    }

    public function test_customer_can_successfully_create_booking_without_validation_failure(): void
    {
        $response = $this->actingAs($this->customer)->post(route('customer.book.store'), [
            'service_id' => $this->service->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d'),
            'scheduled_time' => '10:00:00',
            'address' => 'B-402, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'payment_mode' => 'online',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertStatus(302);

        $booking = Booking::where('customer_id', $this->customer->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertEquals('pending', $booking->status);
        $this->assertEquals(0, BookingOffer::where('booking_id', $booking->id)->count());

        $response->assertRedirect(route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]));
    }

    public function test_verifying_payment_dispatches_offers_to_technicians(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-TEST102',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDay(),
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'online',
            'payment_status' => 'pending',
        ]);

        $response = $this->actingAs($this->customer)->post(route('payments.verify'), [
            'razorpay_order_id' => 'order_test_999',
            'razorpay_payment_id' => 'pay_test_999',
            'razorpay_signature' => 'mock_sig_valid999',
            'type' => 'booking',
            'reference_id' => $booking->id,
        ]);

        $response->assertStatus(200);
        $booking->refresh();
        $this->assertEquals('paid', $booking->payment_status);
        $this->assertEquals('offer_sent', $booking->status);
        $this->assertGreaterThan(0, BookingOffer::where('booking_id', $booking->id)->count());
    }

    public function test_demo_review_submission_redirects_with_success(): void
    {
        $response = $this->post(route('bookings.demo_review'), [
            'rating' => 5,
            'comment' => 'Great experience!',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');
    }

    public function test_login_supports_both_primary_and_legacy_admin_emails(): void
    {
        $res1 = $this->post(route('login'), [
            'email' => 'admin@sakhisevak.com',
            'password' => 'password',
        ]);
        $res1->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->admin);

        auth()->logout();

        $res2 = $this->post(route('login'), [
            'email' => 'admin@aajivika.com',
            'password' => 'password',
        ]);
        $res2->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->admin);
    }
}
