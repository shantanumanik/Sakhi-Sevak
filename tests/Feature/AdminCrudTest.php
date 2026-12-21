<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\PartnerSubscriptionPlan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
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

    public function test_admin_can_crud_categories(): void
    {
        // Create
        $this->post(route('admin.categories.store'), [
            'name' => 'Pest Control',
            'icon' => 'bug',
            'sort_order' => 3,
            'supports_subscription' => '1',
        ])->assertRedirect();

        $category = Category::where('slug', 'pest-control')->firstOrFail();
        $this->assertTrue($category->supports_subscription);

        // Update
        $this->put(route('admin.categories.update', $category), [
            'name' => 'Pest & Termite Control',
            'icon' => 'shield',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect();

        $category->refresh();
        $this->assertSame('Pest & Termite Control', $category->name);
        $this->assertFalse($category->supports_subscription);

        // Toggle active
        $this->post(route('admin.categories.toggle', $category))->assertRedirect();
        $this->assertFalse($category->fresh()->is_active);

        // Delete
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_can_crud_services(): void
    {
        $category = Category::create([
            'name' => 'Electrical',
            'slug' => 'electrical',
            'is_active' => true,
        ]);

        // Create
        $this->post(route('admin.services.store'), [
            'category_id' => $category->id,
            'name' => 'Fan Repair',
            'price' => 299,
            'discount_price' => 199,
            'duration_minutes' => 45,
            'is_popular' => '1',
        ])->assertRedirect();

        $service = Service::where('name', 'Fan Repair')->firstOrFail();

        // Update
        $this->put(route('admin.services.update', $service), [
            'category_id' => $category->id,
            'name' => 'Ceiling Fan Overhaul',
            'price' => 399,
            'discount_price' => 249,
            'duration_minutes' => 60,
            'is_active' => '1',
            'supports_subscription' => '1',
        ])->assertRedirect();

        $service->refresh();
        $this->assertSame('Ceiling Fan Overhaul', $service->name);
        $this->assertTrue($service->supports_subscription);

        // Toggle active
        $this->post(route('admin.services.toggle', $service))->assertRedirect();
        $this->assertFalse($service->fresh()->is_active);

        // Toggle subscription independently of category
        $this->post(route('admin.services.toggle_subscription', $service))->assertRedirect();
        $this->assertFalse($service->fresh()->supports_subscription);

        // Delete
        $this->delete(route('admin.services.destroy', $service))->assertRedirect();
        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_admin_can_crud_memberships_and_partner_plans(): void
    {
        // Membership CRUD
        $this->post(route('admin.memberships.store'), [
            'name' => 'Gold Club',
            'badge' => 'GOLD',
            'price' => 499,
            'duration_days' => 90,
            'discount_percentage' => 15,
        ])->assertRedirect();

        $membership = MembershipPlan::where('slug', 'gold-club')->firstOrFail();

        $this->put(route('admin.memberships.update', $membership), [
            'name' => 'Gold Plus',
            'badge' => 'VIP',
            'price' => 599,
            'duration_days' => 120,
            'discount_percentage' => 20,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Gold Plus', $membership->fresh()->name);

        $this->post(route('admin.memberships.toggle', $membership))->assertRedirect();
        $this->assertFalse($membership->fresh()->is_active);

        $this->delete(route('admin.memberships.destroy', $membership))->assertRedirect();
        $this->assertDatabaseMissing('membership_plans', ['id' => $membership->id]);

        // Partner Plan CRUD
        $this->post(route('admin.partner_plans.store'), [
            'name' => 'Partner Pro',
            'badge' => 'PRO',
            'price' => 999,
            'duration_days' => 30,
            'commission_percentage' => 5,
            'priority_multiplier' => 1.5,
            'lead_priority' => '1',
            'perks' => "5% Commission\nPriority Leads",
        ])->assertRedirect();

        $partnerPlan = PartnerSubscriptionPlan::where('slug', 'partner-pro')->firstOrFail();

        $this->put(route('admin.partner_plans.update', $partnerPlan), [
            'name' => 'Partner Elite',
            'badge' => 'ELITE',
            'price' => 1499,
            'duration_days' => 30,
            'commission_percentage' => 0,
            'priority_multiplier' => 2.0,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('Partner Elite', $partnerPlan->fresh()->name);

        $this->delete(route('admin.partner_plans.destroy', $partnerPlan))->assertRedirect();
        $this->assertDatabaseMissing('partner_subscription_plans', ['id' => $partnerPlan->id]);
    }

    public function test_admin_can_crud_customers(): void
    {
        $this->post(route('admin.customers.store'), [
            'name' => 'Riya Patel',
            'phone' => '9876500011',
            'email' => 'riya@example.com',
            'city' => 'Ahmedabad',
            'pincode' => '380015',
            'wallet_balance' => 250,
        ])->assertRedirect();

        $customer = User::where('phone', '9876500011')->firstOrFail();

        $this->put(route('admin.customers.update', $customer), [
            'name' => 'Riya Shah',
            'phone' => '9876500011',
            'email' => 'riya@example.com',
            'city' => 'Surat',
            'pincode' => '395007',
            'wallet_balance' => 500,
            'is_active' => '1',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertSame('Riya Shah', $customer->name);
        $this->assertSame('Surat', $customer->city);

        $this->post(route('admin.customers.toggle', $customer))->assertRedirect();
        $this->assertFalse($customer->fresh()->is_active);

        $this->delete(route('admin.customers.destroy', $customer))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }
}
