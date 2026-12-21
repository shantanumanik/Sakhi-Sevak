<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use App\Services\Notification\Drivers\SmsWhatsappNotificationDriver;
use App\Services\Notification\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class NotificationDriverTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $provider;

    protected Service $service;

    protected NotificationService $notificationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'name' => 'John Customer',
            'email' => 'john@aajivika.com',
            'phone' => '9876543201',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $this->provider = User::create([
            'name' => 'Rajesh Electrician',
            'email' => 'rajesh@aajivika.com',
            'phone' => '9876543202',
            'role' => 'provider',
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $category = Category::create([
            'name' => 'Plumbing',
            'slug' => 'plumbing',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Tap Repair',
            'slug' => 'tap-repair',
            'price' => 199.00,
            'duration_minutes' => 30,
        ]);

        $this->notificationService = app(NotificationService::class);
    }

    public function test_database_notification_driver_creates_in_app_notification(): void
    {
        $this->notificationService->notify(
            $this->customer,
            'system',
            'Welcome Test',
            'Welcome to our test platform.',
            ['action_url' => '/test-url']
        );

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'title' => 'Welcome Test',
            'message' => 'Welcome to our test platform.',
            'action_url' => '/test-url',
        ]);
    }

    public function test_booking_state_machine_triggers_notifications(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-NOTIF-1',
            'customer_id' => $this->customer->id,
            'provider_id' => $this->provider->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addDays(1),
            'address' => 'Test Location',
            'service_amount' => 199.00,
            'total_amount' => 199.00,
            'payment_mode' => 'cash',
            'start_otp' => '1234',
        ]);

        // 1. Offer Sent
        $this->notificationService->notifyOfferSent($booking, $this->provider, 15);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->provider->id,
            'type' => 'booking_offer',
        ]);

        // 2. Offer Accepted
        $this->notificationService->notifyOfferAccepted($booking);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'offer_accepted',
        ]);

        // 3. Provider on the way
        $this->notificationService->notifyProviderOnTheWay($booking);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'provider_on_the_way',
        ]);

        // 4. Service started
        $this->notificationService->notifyServiceStarted($booking);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'service_started',
        ]);

        // 5. Service completed
        $this->notificationService->notifyServiceCompleted($booking);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'service_completed',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->provider->id,
            'type' => 'service_completed',
        ]);
    }

    public function test_sms_whatsapp_driver_template_interpolation(): void
    {
        $driver = new SmsWhatsappNotificationDriver;
        $reflector = new ReflectionClass($driver);
        $method = $reflector->getMethod('interpolateTemplate');
        $method->setAccessible(true);

        $template = 'Hello {name}, your booking #{booking_number} for {service_name} has OTP {otp}. Amount: Rs.{amount}.';
        $data = [
            'name' => 'Amit',
            'booking_number' => 'AJK-999',
            'service_name' => 'AC Cleaning',
            'otp' => '5432',
            'amount' => '499.00',
        ];

        $interpolated = $method->invoke($driver, $template, $data);

        $this->assertEquals('Hello Amit, your booking #AJK-999 for AC Cleaning has OTP 5432. Amount: Rs.499.00.', $interpolated);
    }
}
