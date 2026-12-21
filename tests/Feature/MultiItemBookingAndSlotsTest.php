<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiItemBookingAndSlotsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_slots_api_returns_capacity_based_slots(): void
    {
        $tomorrow = now()->addDay()->format('Y-m-d');
        $response = $this->getJson("/api/v1/services/slots?date={$tomorrow}&pincode=380015");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'date',
                'pincode',
                'slots' => [
                    '*' => [
                        'slot',
                        'label',
                        'period',
                        'available',
                        'remaining_capacity',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('slots'));
        $firstSlot = $response->json('slots.0');
        $this->assertTrue($firstSlot['available']);
        $this->assertGreaterThan(0, $firstSlot['remaining_capacity']);
    }

    public function test_single_service_booking_creates_booking_item_automatically(): void
    {
        $customer = User::where('role', 'customer')->first();
        $service = Service::where('is_active', true)->first();

        $tomorrow = now()->addDay()->format('Y-m-d');

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/bookings', [
                'service_id' => $service->id,
                'scheduled_date' => $tomorrow,
                'time_slot' => '10:00 - 12:00',
                'address' => 'Flat 402, Shivalik Heights, Bodakdev',
                'house_flat_no' => '402',
                'landmark' => 'Near Judges Bungalow',
                'address_label' => 'home',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380054',
                'payment_mode' => 'cash',
            ]);

        $response->assertStatus(201);
        $bookingId = $response->json('booking.id');

        $booking = Booking::with('items')->findOrFail($bookingId);
        $this->assertEquals(1, $booking->items->count());

        $item = $booking->items->first();
        $this->assertEquals($service->id, $item->service_id);
        $this->assertEquals($service->name, $item->service_name);
        $this->assertEquals(1, $item->quantity);
        $this->assertEquals($service->effectivePrice(), $item->unit_price);
        $this->assertEquals($service->effectivePrice(), $item->total_price);
    }

    public function test_multi_item_cart_booking_creates_multiple_booking_items(): void
    {
        $customer = User::where('role', 'customer')->first();
        $services = Service::where('is_active', true)->take(2)->get();
        $this->assertCount(2, $services);

        $svc1 = $services[0];
        $svc2 = $services[1];

        $tomorrow = now()->addDay()->format('Y-m-d');

        $cartItems = [
            [
                'service_id' => $svc1->id,
                'quantity' => 2,
                'variant_name' => '1.5 Ton Split AC',
            ],
            [
                'service_id' => $svc2->id,
                'quantity' => 1,
                'variant_name' => 'Standard',
            ],
        ];

        $expectedSubtotal = ($svc1->effectivePrice() * 2) + ($svc2->effectivePrice() * 1);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/bookings', [
                'items' => $cartItems,
                'scheduled_date' => $tomorrow,
                'time_slot' => '14:00 - 16:00',
                'address' => 'Plot 12, Sunrise Park, Vastrapur',
                'house_flat_no' => 'Villa 12',
                'landmark' => 'Opp Vastrapur Lake',
                'address_label' => 'home',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'payment_mode' => 'cash',
            ]);

        $response->assertStatus(201);
        $bookingId = $response->json('booking.id');

        $booking = Booking::with('items')->findOrFail($bookingId);
        $this->assertEquals(2, $booking->items->count());
        $this->assertEquals($expectedSubtotal, (float) $booking->service_amount);

        $item1 = $booking->items->where('service_id', $svc1->id)->first();
        $this->assertNotNull($item1);
        $this->assertEquals(2, $item1->quantity);
        $this->assertEquals('1.5 Ton Split AC', $item1->variant_name);
        $this->assertEquals(round($svc1->effectivePrice() * 2, 2), (float) $item1->total_price);

        $item2 = $booking->items->where('service_id', $svc2->id)->first();
        $this->assertNotNull($item2);
        $this->assertEquals(1, $item2->quantity);
        $this->assertEquals('Standard', $item2->variant_name);
        $this->assertEquals(round($svc2->effectivePrice() * 1, 2), (float) $item2->total_price);
    }

    public function test_booking_fails_when_neither_service_id_nor_items_provided(): void
    {
        $customer = User::where('role', 'customer')->first();
        $tomorrow = now()->addDay()->format('Y-m-d');

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/bookings', [
                'scheduled_date' => $tomorrow,
                'time_slot' => '10:00 - 12:00',
                'address' => 'Some address',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'payment_mode' => 'cash',
            ]);

        $response->assertStatus(422);
    }

    public function test_booking_details_api_eager_loads_items(): void
    {
        $customer = User::where('role', 'customer')->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-TEST-ITEMS',
            'customer_id' => $customer->id,
            'service_id' => $service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDay(),
            'time_slot' => '10:00 - 12:00',
            'address' => 'Test Address',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 500,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 500,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '1234',
        ]);

        $booking->items()->create([
            'service_id' => $service->id,
            'service_name' => $service->name,
            'unit_price' => 500,
            'quantity' => 1,
            'total_price' => 500,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson("/api/v1/bookings/{$booking->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'booking' => [
                    'id',
                    'booking_number',
                    'items' => [
                        '*' => [
                            'id',
                            'service_id',
                            'service_name',
                            'quantity',
                            'unit_price',
                            'total_price',
                        ],
                    ],
                ],
            ]);

        $this->assertCount(1, $response->json('booking.items'));
    }
}
