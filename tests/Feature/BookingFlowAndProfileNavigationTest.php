<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowAndProfileNavigationTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Cleaning',
            'slug' => 'cleaning',
            'icon' => 'sparkles',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Full Home Deep Cleaning',
            'slug' => 'home-cleaning',
            'description' => 'Complete home sanitization and deep cleaning.',
            'price' => 499.00,
            'duration_minutes' => 120,
            'is_active' => true,
        ]);
    }

    public function test_guest_clicking_continue_on_booking_redirects_to_login_and_preserves_intended_url_and_draft(): void
    {
        $bookingData = [
            'service_id' => $this->service->id,
            'scheduled_date' => now()->addDay()->format('Y-m-d'),
            'scheduled_time' => '14:00:00',
            'payment_mode' => 'online',
            'address' => 'Flat 401, Galaxy Heights, Bodakdev',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380054',
        ];

        $response = $this->post(route('customer.book.store'), $bookingData);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info');
        $response->assertSessionHas('booking_draft');
        $response->assertSessionHas('redirect_to_payment_after_login', true);
        $this->assertEquals(route('customer.book', $this->service->id), session('url.intended'));

        // Follow redirect to login and verify info banner
        $loginPage = $this->get(route('login'));
        $loginPage->assertStatus(200);
        $loginPage->assertSee('Please sign in or create an account to proceed to payment.');
    }

    public function test_login_after_booking_continue_redirects_straight_to_payment_page(): void
    {
        $customer = User::create([
            'name' => 'Rohan Varma',
            'email' => 'rohan@example.com',
            'phone' => '9898012345',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $draftData = [
            'service_id' => $this->service->id,
            'scheduled_date' => now()->addDays(2)->format('Y-m-d'),
            'scheduled_time' => '11:00:00',
            'payment_mode' => 'online',
            'address' => 'Villa 12, Palm Meadows, SG Highway',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380060',
        ];

        // Simulate session state when guest clicked continue on booking page
        session([
            'url.intended' => route('customer.book', $this->service->id),
            'booking_draft' => $draftData,
            'redirect_to_payment_after_login' => true,
        ]);

        $loginResponse = $this->post(route('login'), [
            'email' => 'rohan@example.com',
            'password' => 'secret123',
        ]);

        // Asserts booking was created in database for Rohan
        $booking = Booking::where('customer_id', $customer->id)
            ->where('service_id', $this->service->id)
            ->first();
        $this->assertNotNull($booking);

        // Asserts redirection directly to the payment checkout page!
        $loginResponse->assertRedirect(route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]));
    }

    public function test_authenticated_customer_can_create_booking_successfully_without_sql_error(): void
    {
        $customer = User::create([
            'name' => 'Sunita Patel',
            'email' => 'sunita@example.com',
            'phone' => '9898054321',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->actingAs($customer)->post(route('customer.book.store'), [
            'service_id' => $this->service->id,
            'scheduled_date' => now()->addDays(1)->format('Y-m-d'),
            'scheduled_time' => '10:00:00',
            'payment_mode' => 'online',
            'address' => 'B-104, Shivalik Villa, Satellite',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
        ]);

        $this->assertDatabaseHas('bookings', [
            'customer_id' => $customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'payment_mode' => 'online',
        ]);

        $response->assertSessionHasNoErrors();
    }

    public function test_profile_page_menu_links_render_and_navigate_properly(): void
    {
        $customer = User::create([
            'name' => 'Kiran Mehta',
            'email' => 'kiran@example.com',
            'phone' => '9898099999',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $profileResponse = $this->actingAs($customer)->get(route('profile'));
        $profileResponse->assertStatus(200);

        // Check each link exists on the profile screen
        $profileResponse->assertSee(route('profile.edit'));
        $profileResponse->assertSee(route('profile.addresses'));
        $profileResponse->assertSee(route('customer.bookings'));
        $profileResponse->assertSee(route('customer.wallet'));
        $profileResponse->assertSee(route('help.support'));
        $profileResponse->assertSee(route('about'));
        $profileResponse->assertSee(route('logout'));

        // Verify each dedicated destination loads successfully
        $this->actingAs($customer)->get(route('profile.edit'))->assertStatus(200)->assertSee('Edit Profile');
        $this->actingAs($customer)->get(route('profile.addresses'))->assertStatus(200)->assertSee('My Addresses');
        $this->actingAs($customer)->get(route('help.support'))->assertStatus(200)->assertSee('Help & Support');
        $this->actingAs($customer)->get(route('about'))->assertStatus(200)->assertSee('About SakhiSevak');
    }

    public function test_customer_can_update_profile_and_addresses(): void
    {
        $customer = User::create([
            'name' => 'Original Name',
            'email' => 'update_test@example.com',
            'phone' => '9111122222',
            'role' => 'customer',
            'address' => 'Old Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'password' => bcrypt('secret123'),
        ]);

        // Update Profile
        $profileUpdate = $this->actingAs($customer)->post(route('profile.update'), [
            'name' => 'Updated Name',
            'phone' => '9111122222',
            'address' => 'New Street Address 505',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380054',
        ]);
        $profileUpdate->assertRedirect(route('profile'));
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Updated Name',
            'address' => 'New Street Address 505',
        ]);

        // Update Address
        $addressUpdate = $this->actingAs($customer)->post(route('profile.addresses.update'), [
            'address' => 'C-201, Green Acre',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
        ]);
        $addressUpdate->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'address' => 'C-201, Green Acre',
        ]);
    }

    public function test_guest_accessing_bookings_redirects_to_login(): void
    {
        $response = $this->get(route('customer.bookings'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_sees_only_own_bookings_across_tabs(): void
    {
        $customerA = User::create([
            'name' => 'Customer A',
            'email' => 'customer_a@example.com',
            'phone' => '9898011111',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $customerB = User::create([
            'name' => 'Customer B',
            'email' => 'customer_b@example.com',
            'phone' => '9898022222',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $activeBooking = Booking::create([
            'booking_number' => 'AJK-ACT-101',
            'customer_id' => $customerA->id,
            'service_id' => $this->service->id,
            'status' => 'in_progress',
            'scheduled_at' => now()->addHours(2),
            'address' => '101 Rose Apartments',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
            'start_otp' => '5432',
        ]);

        $completedBooking = Booking::create([
            'booking_number' => 'AJK-CMP-202',
            'customer_id' => $customerA->id,
            'service_id' => $this->service->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(2),
            'address' => '101 Rose Apartments',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'cash',
            'payment_status' => 'paid',
            'completed_at' => now()->subDays(2),
        ]);

        $cancelledBooking = Booking::create([
            'booking_number' => 'AJK-CNC-303',
            'customer_id' => $customerA->id,
            'service_id' => $this->service->id,
            'status' => 'cancelled',
            'scheduled_at' => now()->subDay(),
            'address' => '101 Rose Apartments',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'online',
            'payment_status' => 'refunded',
            'cancelled_at' => now()->subDay(),
        ]);

        $otherCustomerBooking = Booking::create([
            'booking_number' => 'AJK-OTH-999',
            'customer_id' => $customerB->id,
            'service_id' => $this->service->id,
            'status' => 'in_progress',
            'scheduled_at' => now()->addHours(3),
            'address' => '999 Secret Street',
            'city' => 'Surat',
            'state' => 'Gujarat',
            'pincode' => '395007',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        // Customer A views 'all' bookings
        $allResponse = $this->actingAs($customerA)->get(route('customer.bookings'));
        $allResponse->assertStatus(200);
        $allResponse->assertSee('AJK-ACT-101');
        $allResponse->assertSee('AJK-CMP-202');
        $allResponse->assertSee('AJK-CNC-303');
        $allResponse->assertDontSee('AJK-OTH-999');

        // Customer A views 'active' tab
        $activeResponse = $this->actingAs($customerA)->get(route('customer.bookings', ['tab' => 'active']));
        $activeResponse->assertStatus(200);
        $activeResponse->assertSee('AJK-ACT-101');
        $activeResponse->assertDontSee('AJK-CMP-202');
        $activeResponse->assertDontSee('AJK-CNC-303');

        // Customer A views 'completed' tab
        $completedResponse = $this->actingAs($customerA)->get(route('customer.bookings', ['tab' => 'completed']));
        $completedResponse->assertStatus(200);
        $completedResponse->assertSee('AJK-CMP-202');
        $completedResponse->assertDontSee('AJK-ACT-101');

        // Customer A views 'cancelled' tab
        $cancelledResponse = $this->actingAs($customerA)->get(route('customer.bookings', ['tab' => 'cancelled']));
        $cancelledResponse->assertStatus(200);
        $cancelledResponse->assertSee('AJK-CNC-303');
        $cancelledResponse->assertDontSee('AJK-ACT-101');
    }

    public function test_customer_can_view_detailed_individual_booking_screen(): void
    {
        $customer = User::create([
            'name' => 'Pooja Dave',
            'email' => 'pooja@example.com',
            'phone' => '9898033333',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $technician = User::create([
            'name' => 'Mahesh Sharma',
            'email' => 'mahesh@example.com',
            'phone' => '9898044444',
            'role' => 'provider',
            'password' => bcrypt('secret123'),
        ]);

        $booking = Booking::create([
            'booking_number' => 'AJK-DET-555',
            'customer_id' => $customer->id,
            'provider_id' => $technician->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addDay(),
            'address' => 'Flat 302, Sunrise Towers, Vastrapur',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'discount_amount' => 50.00,
            'tax_amount' => 45.00,
            'total_amount' => 494.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
            'start_otp' => '9876',
            'notes' => 'Please ring bell twice',
        ]);

        $response = $this->actingAs($customer)->get(route('customer.bookings.show', $booking->id));
        $response->assertStatus(200);

        // Asserts presence of all detailed service components
        $response->assertSee('AJK-DET-555');
        $response->assertSee('Full Home Deep Cleaning');
        $response->assertSee('Mahesh Sharma');
        $response->assertSee('9876'); // OTP
        $response->assertSee('Sunrise Towers, Vastrapur');
        $response->assertSee('494.00'); // Total Amount
        $response->assertSee('Please ring bell twice');
        $response->assertSee('Service Progress');
    }

    public function test_customer_cannot_view_another_customer_booking_details(): void
    {
        $customerA = User::create([
            'name' => 'Customer A',
            'email' => 'a_auth@example.com',
            'phone' => '9898077777',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $customerB = User::create([
            'name' => 'Customer B',
            'email' => 'b_auth@example.com',
            'phone' => '9898088888',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $bookingA = Booking::create([
            'booking_number' => 'AJK-PRIV-123',
            'customer_id' => $customerA->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDay(),
            'address' => 'Address A',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'total_amount' => 499.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
        ]);

        $response = $this->actingAs($customerB)->get(route('customer.bookings.show', $bookingA->id));
        $response->assertStatus(403);
    }
}
