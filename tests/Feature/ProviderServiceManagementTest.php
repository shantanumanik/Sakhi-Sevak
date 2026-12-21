<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\ProviderService;
use App\Models\Service;
use App\Models\User;
use App\Services\Booking\BookingDispatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private Service $electricalService;

    private Service $plumbingService;

    private Category $electricalCat;

    private Category $plumbingCat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->electricalCat = Category::create([
            'name' => 'Electrical',
            'slug' => 'electrical',
            'icon' => 'bolt',
            'is_active' => true,
        ]);

        $this->plumbingCat = Category::create([
            'name' => 'Plumbing',
            'slug' => 'plumbing',
            'icon' => 'wrench',
            'is_active' => true,
        ]);

        $this->electricalService = Service::create([
            'category_id' => $this->electricalCat->id,
            'name' => 'Ceiling Fan Installation',
            'slug' => 'ceiling-fan-install',
            'description' => 'Install and repair ceiling fans.',
            'price' => 199.00,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $this->plumbingService = Service::create([
            'category_id' => $this->plumbingCat->id,
            'name' => 'Pipe Leak Repair',
            'slug' => 'pipe-leak-repair',
            'description' => 'Fix leaking pipes and joints.',
            'price' => 249.00,
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $this->provider = User::create([
            'name' => 'Ramesh Electrician',
            'email' => 'ramesh@test.com',
            'phone' => '9876500001',
            'role' => 'provider',
            'is_active' => true,
            'kyc_status' => 'approved',
            'skills' => ['electrical'],
            'hourly_rate' => 350.00,
            'password' => bcrypt('secret123'),
        ]);
    }

    public function test_guest_cannot_access_provider_services(): void
    {
        $response = $this->get(route('provider.services'));
        $response->assertRedirect(route('login'));
    }

    public function test_customer_cannot_access_provider_services(): void
    {
        $customer = User::create([
            'name' => 'Customer Test',
            'email' => 'cust@test.com',
            'phone' => '9876500002',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->actingAs($customer)->get(route('provider.services'));
        $response->assertStatus(403);
    }

    public function test_provider_can_view_services_page_and_auto_seed_from_skills(): void
    {
        $response = $this->actingAs($this->provider)->get(route('provider.services'));
        $response->assertStatus(200);

        // Asserts page title and tabs
        $response->assertSee('Manage Service Listings');
        $response->assertSee('My Services');
        $response->assertSee('Ceiling Fan Installation');

        // Verify auto-seeding occurred for provider's electrical skill
        $this->assertDatabaseHas('provider_services', [
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'is_active' => true,
        ]);
    }

    public function test_provider_can_add_service_from_catalog_with_custom_price(): void
    {
        $response = $this->actingAs($this->provider)->post(route('provider.services.store'), [
            'service_id' => $this->plumbingService->id,
            'custom_price' => 280.00,
            'experience_years' => 4,
            'notes' => 'Experienced with copper and PVC pipes',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('provider_services', [
            'provider_id' => $this->provider->id,
            'service_id' => $this->plumbingService->id,
            'custom_price' => 280.00,
            'is_active' => true,
            'experience_years' => 4,
        ]);

        // Asserts provider's skills were updated with plumbing
        $this->provider->refresh();
        $this->assertContains('plumbing', (array) $this->provider->skills);
    }

    public function test_provider_can_toggle_service_active_status(): void
    {
        $ps = ProviderService::create([
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'custom_price' => 200.00,
            'is_active' => true,
        ]);

        // Toggle to paused/inactive
        $response = $this->actingAs($this->provider)->post(route('provider.services.toggle', $this->electricalService->id));
        $response->assertRedirect();
        $ps->refresh();
        $this->assertFalse($ps->is_active);

        // Toggle back to active
        $this->actingAs($this->provider)->post(route('provider.services.toggle', $this->electricalService->id));
        $ps->refresh();
        $this->assertTrue($ps->is_active);
    }

    public function test_provider_can_update_service_custom_price(): void
    {
        ProviderService::create([
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'custom_price' => 200.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->provider)->post(route('provider.services.update_price', $this->electricalService->id), [
            'custom_price' => 225.50,
            'experience_years' => 5,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('provider_services', [
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'custom_price' => 225.50,
            'experience_years' => 5,
        ]);
    }

    public function test_provider_can_remove_service_from_listing(): void
    {
        ProviderService::create([
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'custom_price' => 200.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->provider)->delete(route('provider.services.destroy', $this->electricalService->id));
        $response->assertRedirect();

        $this->assertDatabaseMissing('provider_services', [
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
        ]);
    }

    public function test_provider_can_update_category_skills_and_hourly_rate(): void
    {
        $response = $this->actingAs($this->provider)->post(route('provider.services.skills'), [
            'skills' => ['electrical', 'plumbing'],
            'hourly_rate' => 400.00,
        ]);

        $response->assertRedirect();
        $this->provider->refresh();
        $this->assertEquals(['electrical', 'plumbing'], $this->provider->skills);
        $this->assertEquals(400.00, (float) $this->provider->hourly_rate);
    }

    public function test_provider_profile_displays_manage_service_listings_link(): void
    {
        $response = $this->actingAs($this->provider)->get(route('profile'));
        $response->assertStatus(200);
        $response->assertSee(route('provider.services'));
        $response->assertSee('Manage Service Listings');
    }

    public function test_dispatch_service_skips_provider_if_service_is_paused(): void
    {
        // Provider has paused the electrical service
        ProviderService::create([
            'provider_id' => $this->provider->id,
            'service_id' => $this->electricalService->id,
            'custom_price' => 200.00,
            'is_active' => false, // Paused!
        ]);

        $customer = User::create([
            'name' => 'Booking Client',
            'email' => 'client@test.com',
            'phone' => '9876500003',
            'role' => 'customer',
            'password' => bcrypt('secret123'),
        ]);

        $booking = Booking::create([
            'booking_number' => 'AJK-DISP-001',
            'customer_id' => $customer->id,
            'service_id' => $this->electricalService->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDay(),
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 199.00,
            'total_amount' => 199.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        $dispatchService = app(BookingDispatchService::class);
        $dispatchService->dispatchOffers($booking);

        // Verify NO offer was dispatched to this provider because they paused the service
        $this->assertDatabaseMissing('booking_offers', [
            'booking_id' => $booking->id,
            'provider_id' => $this->provider->id,
        ]);
    }
}
