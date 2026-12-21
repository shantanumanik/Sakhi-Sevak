<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_clean_mobile_header_without_bell_or_avatar_and_no_bottom_navbar(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('mobile-auth-header-bar');
        $response->assertDontSee('mobile-user-avatar');
        $response->assertDontSee('app-bottom-navbar');
    }

    public function test_customer_login_redirects_to_main_dashboard_home(): void
    {
        $customer = User::create([
            'name' => 'Amit Sharma',
            'email' => 'customer@test.com',
            'phone' => '9876543210',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $customer->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($customer);
    }

    public function test_provider_login_redirects_to_provider_dashboard(): void
    {
        $provider = User::create([
            'name' => 'Ramesh Patel',
            'email' => 'provider@test.com',
            'phone' => '9876543211',
            'role' => 'provider',
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $provider->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('provider.dashboard'));
        $this->assertAuthenticatedAs($provider);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'phone' => '9876543212',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }
}
