<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBrowsingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_can_access_home_screen_1()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Service Categories');
        $response->assertSee('Featured Services');
        $response->assertSee('Your Home');
        $response->assertSee('Our Priority');
    }

    public function test_guest_can_access_services_catalog_screen_2()
    {
        $response = $this->get('/services');
        $response->assertStatus(200);
        $response->assertSee('Most Popular Services');
        $response->assertSee('View Profile');
        $response->assertSee('Book Now');
    }

    public function test_guest_can_filter_services_by_category()
    {
        $response = $this->get('/services?category=plumbing');
        $response->assertStatus(200);
        $response->assertSee('Plumbing');
    }

    public function test_guest_can_search_services_catalog()
    {
        $response = $this->get('/services?search=pest');
        $response->assertStatus(200);
        $response->assertSee('Cockroach');
    }

    public function test_guest_search_with_category_finds_results()
    {
        $response = $this->get('/services?category=cleaning&search=pest');
        $response->assertStatus(200);
        $response->assertSee('Cockroach');
    }

    public function test_guest_can_access_service_details_screen_3()
    {
        $service = Service::first();
        $this->assertNotNull($service);

        $response = $this->get('/services/'.$service->id);
        $response->assertStatus(200);
        $response->assertSee('About Me');
        $response->assertSee('Gallery');
        $response->assertSee('What is Included');
        $response->assertSee('4-Digit Start OTP');
        $response->assertSee('Book Now');
    }

    public function test_guest_can_access_memberships_page()
    {
        $response = $this->get('/memberships');
        $response->assertStatus(200);
        $response->assertSee('Sakhi Sevak Plus');
    }
}
