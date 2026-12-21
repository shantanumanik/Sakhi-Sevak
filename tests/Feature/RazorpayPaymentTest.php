<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $provider;

    protected User $admin;

    protected Service $service;

    protected MembershipPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin_test@aajivika.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $this->customer = User::create([
            'name' => 'Customer Test',
            'email' => 'customer_test@aajivika.com',
            'role' => 'customer',
            'phone' => '9876543201',
            'wallet_balance' => 500.00,
            'password' => bcrypt('password'),
        ]);

        $this->provider = User::create([
            'name' => 'Provider Test',
            'email' => 'provider_test@aajivika.com',
            'role' => 'provider',
            'phone' => '9876543202',
            'kyc_status' => 'approved',
            'password' => bcrypt('password'),
        ]);

        $category = Category::create([
            'name' => 'Electrical',
            'slug' => 'electrical',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Fan Repair',
            'slug' => 'fan-repair',
            'price' => 200.00,
            'duration_minutes' => 45,
            'is_active' => true,
        ]);

        $this->plan = MembershipPlan::create([
            'name' => 'Gold Plus',
            'slug' => 'gold-plus',
            'price' => 499.00,
            'duration_days' => 90,
            'discount_percentage' => 15.00,
            'is_active' => true,
        ]);
    }

    public function test_razorpay_checkout_view_renders_with_order_id(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-TEST1',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2),
            'address' => '123 Test Street',
            'service_amount' => 200.00,
            'total_amount' => 200.00,
            'payment_mode' => 'online',
            'payment_status' => 'pending',
        ]);

        $response = $this->actingAs($this->customer)->get(route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]));

        $response->assertStatus(200);
        $response->assertSee('Secure Online Checkout');
        $response->assertSee('Fan Repair');
        $response->assertSee('200.00');
    }

    public function test_server_side_signature_verification_and_ledger_credit(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-TEST2',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2),
            'address' => '123 Test Street',
            'service_amount' => 200.00,
            'total_amount' => 200.00,
            'payment_mode' => 'online',
            'payment_status' => 'pending',
        ]);

        $orderId = 'order_test_12345';
        $paymentId = 'pay_test_67890';
        $signature = 'mock_sig_valid123';

        $response = $this->actingAs($this->customer)->post(route('payments.verify'), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'type' => 'booking',
            'reference_id' => $booking->id,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Payment Successful');

        $booking->refresh();
        $this->assertEquals('paid', $booking->payment_status);

        $this->assertDatabaseHas('payments', [
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'type' => 'booking_payment',
            'method' => 'razorpay',
            'gateway_order_id' => $orderId,
            'gateway_payment_id' => $paymentId,
            'status' => 'successful',
        ]);
    }

    public function test_membership_purchase_online_payment(): void
    {
        $orderId = 'order_mem_12345';
        $paymentId = 'pay_mem_67890';
        $signature = 'mock_sig_valid_mem';

        $response = $this->actingAs($this->customer)->post(route('payments.verify'), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'type' => 'membership',
            'reference_id' => $this->plan->id,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Membership Activated');

        $this->customer->refresh();
        $this->assertEquals($this->plan->id, $this->customer->membership_plan_id);
        $this->assertTrue($this->customer->hasActiveMembership());

        $this->assertDatabaseHas('payments', [
            'user_id' => $this->customer->id,
            'membership_plan_id' => $this->plan->id,
            'type' => 'membership_purchase',
            'status' => 'successful',
        ]);
    }

    public function test_wallet_topup_online_payment(): void
    {
        $orderId = 'order_wlt_12345';
        $paymentId = 'pay_wlt_67890';
        $signature = 'mock_sig_valid_wlt';

        $initialBalance = (float) $this->customer->wallet_balance;

        $response = $this->actingAs($this->customer)->post(route('payments.verify'), [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
            'type' => 'wallet',
            'reference_id' => '0',
            'amount' => 500.00,
        ]);

        $response->assertStatus(200);
        $response->assertSee('Wallet Top-up Successful');

        $this->customer->refresh();
        $this->assertEquals($initialBalance + 500.00, (float) $this->customer->wallet_balance);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $this->customer->id,
            'amount' => 500.00,
            'type' => 'credit',
            'reference_type' => 'razorpay_topup',
        ]);
    }

    public function test_webhook_idempotency(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-WH-TEST',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2),
            'address' => '123 Test Street',
            'service_amount' => 200.00,
            'total_amount' => 200.00,
            'payment_mode' => 'online',
            'payment_status' => 'pending',
        ]);

        $payload = [
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_webhook_12345',
                        'order_id' => 'order_webhook_12345',
                        'amount' => 20000,
                        'notes' => [
                            'type' => 'booking',
                            'reference_id' => (string) $booking->id,
                        ],
                    ],
                ],
            ],
        ];

        // First Webhook Call
        $response1 = $this->withHeaders([
            'X-Razorpay-Signature' => 'mock_webhook_sig_123',
            'Content-Type' => 'application/json',
        ])->postJson(route('payments.webhook'), $payload);

        $response1->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('paid', $booking->payment_status);

        // Second Webhook Call with identical event (Idempotency test)
        $response2 = $this->withHeaders([
            'X-Razorpay-Signature' => 'mock_webhook_sig_123',
            'Content-Type' => 'application/json',
        ])->postJson(route('payments.webhook'), $payload);

        $response2->assertStatus(200);
        $response2->assertJson(['status' => 'already_processed']);

        // Verify only 1 payment ledger entry was created
        $this->assertEquals(1, Payment::where('gateway_payment_id', 'pay_webhook_12345')->count());
    }

    public function test_admin_process_gateway_and_wallet_refund(): void
    {
        $booking = Booking::create([
            'booking_number' => 'AJK-RFND-1',
            'customer_id' => $this->customer->id,
            'service_id' => $this->service->id,
            'status' => 'accepted',
            'scheduled_at' => now()->addDays(2),
            'address' => '123 Test Street',
            'service_amount' => 200.00,
            'total_amount' => 200.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
        ]);

        $payment = Payment::create([
            'transaction_id' => 'RZP_TEST_TXN',
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'type' => 'booking_payment',
            'method' => 'razorpay',
            'gateway_payment_id' => 'pay_demo_refund_123',
            'amount' => 200.00,
            'net_amount' => 200.00,
            'status' => 'successful',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.payments.refund', $payment->id), [
            'refund_destination' => 'gateway',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);

        $booking->refresh();
        $this->assertEquals('refunded', $booking->payment_status);

        $this->assertDatabaseHas('payments', [
            'user_id' => $this->customer->id,
            'booking_id' => $booking->id,
            'type' => 'refund',
            'status' => 'successful',
        ]);
    }
}
