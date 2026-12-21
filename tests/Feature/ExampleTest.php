<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Sakhi');
        $response->assertSee('Sevak');
    }

    public function test_guest_can_browse_services_and_memberships(): void
    {
        $servicesResponse = $this->get('/services');
        $servicesResponse->assertStatus(200);

        $membershipsResponse = $this->get('/memberships');
        $membershipsResponse->assertStatus(200);
    }
}
