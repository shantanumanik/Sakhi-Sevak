<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingOffer;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\Cron\CronService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CronTasksTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $provider;

    protected Service $service;

    protected CronService $cronService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'Cron Customer',
            'email' => 'cron_customer@test.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->provider = User::create([
            'name' => 'Cron Provider',
            'email' => 'cron_provider@test.com',
            'role' => 'provider',
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $category = Category::create([
            'name' => 'Cleaning',
            'slug' => 'cleaning',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Deep Cleaning',
            'slug' => 'deep-cleaning',
            'price' => 400.00,
            'duration_minutes' => 60,
        ]);

        $this->cronService = app(CronService::class);
    }

    public function test_offer_timeout_marks_expired_offers(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-EXP-1',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'offer_sent',
            'scheduled_at' => now()->addDays(1),
            'address' => 'Test Location',
            'service_amount' => 400.00,
            'total_amount' => 400.00,
            'payment_mode' => 'cash',
        ]);

        $offer = BookingOffer::create([
            'booking_id' => $booking->id,
            'provider_id' => $this->provider->id,
            'status' => 'pending',
            'sent_at' => now()->subMinutes(20),
            'expires_at' => now()->subMinutes(5), // Expired 5 mins ago
        ]);

        $result = $this->cronService->handleOfferTimeouts();

        $this->assertEquals(1, $result['count']);
        $offer->refresh();
        $this->assertEquals('expired', $offer->status);

        $booking->refresh();
        $this->assertEquals('pending', $booking->status);
    }

    public function test_24h_and_1h_service_reminders(): void
    {
        $booking24h = Booking::create([
            'booking_number' => 'AJK-REM-24',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addHours(18), // Scheduled in 18h
            'address' => 'Test Location',
            'service_amount' => 400.00,
            'total_amount' => 400.00,
            'payment_mode' => 'cash',
            'reminder_24h_sent' => false,
        ]);

        $booking1h = Booking::create([
            'booking_number' => 'AJK-REM-1',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addMinutes(45), // Scheduled in 45m
            'address' => 'Test Location',
            'service_amount' => 400.00,
            'total_amount' => 400.00,
            'payment_mode' => 'cash',
            'reminder_1h_sent' => false,
        ]);

        $result24h = $this->cronService->handle24hReminders();
        $this->assertEquals(1, $result24h['count']);
        $booking24h->refresh();
        $this->assertTrue($booking24h->reminder_24h_sent);

        $result1h = $this->cronService->handle1hReminders();
        $this->assertEquals(1, $result1h['count']);
        $booking1h->refresh();
        $this->assertTrue($booking1h->reminder_1h_sent);
    }

    public function test_auto_cancel_unpaid_online_bookings(): void
    {
        $staleBooking = Booking::create([
            'booking_number' => 'AJK-UNPAID',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2),
            'address' => 'Test Location',
            'service_amount' => 400.00,
            'total_amount' => 400.00,
            'payment_mode' => 'online',
            'payment_status' => 'pending',
        ]);

        DB::table('bookings')
            ->where('id', $staleBooking->id)
            ->update(['created_at' => now()->subMinutes(35)]);

        $result = $this->cronService->handleAutoCancelUnpaidBookings();

        $this->assertEquals(1, $result['count']);
        $staleBooking->refresh();
        $this->assertEquals('cancelled', $staleBooking->status);
    }
}
