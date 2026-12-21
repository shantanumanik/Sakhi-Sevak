<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingRescheduleSosAndDisputeTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $provider;

    protected Booking $booking;

    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->provider = User::factory()->create([
            'role' => 'provider',
            'is_active' => true,
            'is_approved' => true,
            'kyc_status' => 'approved',
        ]);

        $category = Category::create([
            'name' => 'Home Cleaning',
            'slug' => 'home-cleaning',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Sofa Deep Cleaning',
            'slug' => 'sofa-deep-cleaning',
            'price' => 799.00,
            'is_active' => true,
        ]);

        $this->booking = Booking::create([
            'booking_number' => 'AJK-RESCH-01',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addDays(2),
            'time_slot' => '10:00 - 12:00',
            'address' => 'Flat 202, Shivalik Avenue',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 799.00,
            'total_amount' => 799.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '1234',
        ]);
    }

    public function test_customer_can_reschedule_active_booking(): void
    {
        Sanctum::actingAs($this->customer);

        $newDate = now()->addDays(3)->toDateString();

        $response = $this->postJson("/api/v1/bookings/{$this->booking->id}/reschedule", [
            'scheduled_date' => $newDate,
            'time_slot' => '14:00 - 16:00',
            'reason' => 'Guest visiting in the morning',
        ]);

        $response->assertStatus(200);

        $this->booking->refresh();
        $this->assertEquals('14:00 - 16:00', $this->booking->time_slot);
        $this->assertEquals(1, $this->booking->reschedule_count);
        $this->assertNotNull($this->booking->rescheduled_at);
        $this->assertEquals('Guest visiting in the morning', $this->booking->reschedule_reason);
    }

    public function test_cannot_reschedule_completed_or_cancelled_booking(): void
    {
        $this->booking->update(['status' => 'completed']);

        Sanctum::actingAs($this->customer);

        $response = $this->postJson("/api/v1/bookings/{$this->booking->id}/reschedule", [
            'scheduled_date' => now()->addDays(4)->toDateString(),
            'time_slot' => '10:00 - 12:00',
        ]);

        $response->assertStatus(422);
    }

    public function test_user_can_trigger_in_service_emergency_sos(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson("/api/v1/bookings/{$this->booking->id}/sos", [
            'latitude' => 23.0225,
            'longitude' => 72.5714,
            'alert_type' => 'emergency',
            'notes' => 'Customer triggered test emergency alert',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'sos_alert' => ['id', 'booking_id', 'status', 'alert_type'],
                'emergency_contacts' => ['police', 'ambulance', 'safety_desk'],
            ]);

        $this->assertDatabaseHas('booking_sos_alerts', [
            'booking_id' => $this->booking->id,
            'user_id' => $this->customer->id,
            'user_role' => 'customer',
            'status' => 'triggered',
        ]);
    }

    public function test_customer_can_create_support_ticket_with_auto_resolution(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/support/tickets', [
            'booking_id' => $this->booking->id,
            'category' => 'technician_delay',
            'subject' => 'Technician not arrived yet',
            'description' => 'It is 15 minutes past the slot time, please update.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('ticket.category', 'technician_delay')
            ->assertJsonPath('ticket.priority', 'high')
            ->assertJsonStructure(['ticket', 'auto_resolution']);

        $ticket = SupportTicket::first();
        $this->assertNotNull($ticket);
        $this->assertStringContainsString('TKT-', $ticket->ticket_number);
    }
}
