<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CallSession;
use App\Models\PayoutTransaction;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAutomationAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_provider_can_update_payout_upi_account(): void
    {
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/v1/provider/payout-account', [
                'upi_id' => 'suresh.technician@okhdfcbank',
                'bank_account_number' => '123456789012',
                'bank_ifsc' => 'HDFC0001234',
                'bank_beneficiary_name' => 'Suresh Kumar',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'upi_id' => 'suresh.technician@okhdfcbank',
                'bank_ifsc' => 'HDFC0001234',
            ]);

        $provider->refresh();
        $this->assertEquals('suresh.technician@okhdfcbank', $provider->upi_id);
    }

    public function test_job_completion_triggers_automated_payout_with_commission_and_tds(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $provider->update(['upi_id' => 'technician@upi']);

        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-PAYOUT-01',
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'in_progress',
            'scheduled_at' => now(),
            'address' => 'Flat 101, Galaxy Complex',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 1000.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 1000.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '4829',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson("/api/v1/provider/jobs/{$booking->id}/update-status", [
                'status' => 'completed',
            ]);

        $response->assertStatus(200);

        $payout = PayoutTransaction::where('booking_id', $booking->id)->first();
        $this->assertNotNull($payout);
        $this->assertEquals('processed', $payout->status);
        $this->assertEquals(1000.00, (float) $payout->gross_amount);
        $this->assertEquals(150.00, (float) $payout->platform_fee); // 15% platform commission
        $this->assertEquals(10.00, (float) $payout->tds_amount);    // 1% Section 194-O TDS
        $this->assertEquals(840.00, (float) $payout->net_amount);   // 1000 - 150 - 10 = 840
        $this->assertEquals('technician@upi', $payout->upi_id);
    }

    public function test_provider_can_initiate_instant_wallet_withdrawal_to_upi(): void
    {
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $provider->update([
            'wallet_balance' => 2500.00,
            'upi_id' => 'provider.instant@upi',
        ]);

        $response = $this->actingAs($provider, 'sanctum')
            ->postJson('/api/v1/provider/withdraw', [
                'amount' => 500.00,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'wallet_balance' => 2000.00,
            ]);

        $provider->refresh();
        $this->assertEquals(2000.00, (float) $provider->wallet_balance);

        $payout = PayoutTransaction::where('provider_id', $provider->id)
            ->where('status', 'processed')
            ->latest()
            ->first();

        $this->assertNotNull($payout);
        $this->assertEquals(500.00, (float) $payout->net_amount);
        $this->assertEquals('provider.instant@upi', $payout->upi_id);
    }

    public function test_invoice_generation_computes_gst_breakdown_and_tds(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-INV-TEST',
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'completed',
            'scheduled_at' => now(),
            'completed_at' => now(),
            'address' => 'Plot 42, Sunrise Park',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 1180.00,
            'discount_amount' => 0.00,
            'tax_amount' => 180.00,
            'total_amount' => 1180.00,
            'payment_mode' => 'online',
            'payment_status' => 'paid',
            'start_otp' => '1234',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson("/api/v1/bookings/{$booking->id}/invoice");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'invoice' => [
                    'invoice_number',
                    'invoice_date',
                    'booking_number',
                    'sac_code',
                    'company' => ['name', 'gstin', 'pan', 'address'],
                    'customer' => ['name', 'phone', 'address', 'city'],
                    'tax_breakdown' => [
                        'taxable_value',
                        'cgst_amount',
                        'sgst_amount',
                        'igst_amount',
                        'total_tax',
                        'grand_total',
                    ],
                    'tds_section_194_o' => [
                        'applicable',
                        'tds_rate',
                        'tds_withheld',
                    ],
                ],
            ]);

        $booking->refresh();
        $this->assertNotNull($booking->invoice_number);
        $this->assertStringStartsWith('INV-', $booking->invoice_number);
        $this->assertEquals(90.00, (float) $booking->cgst_amount);
        $this->assertEquals(90.00, (float) $booking->sgst_amount);
    }

    public function test_masked_call_session_initiates_without_exposing_real_phone_numbers(): void
    {
        $customer = User::where('role', 'customer')->first();
        $provider = User::where('role', 'provider')->where('is_approved', true)->first();
        $service = Service::where('is_active', true)->first();

        $booking = Booking::create([
            'booking_number' => 'AJK-CALL-TEST',
            'customer_id' => $customer->id,
            'provider_id' => $provider->id,
            'service_id' => $service->id,
            'status' => 'on_the_way',
            'scheduled_at' => now(),
            'address' => 'Flat 502, Orchid Heights',
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'pincode' => '380015',
            'service_amount' => 499.00,
            'discount_amount' => 0.00,
            'tax_amount' => 0.00,
            'total_amount' => 499.00,
            'payment_mode' => 'cash',
            'payment_status' => 'pending',
            'start_otp' => '5555',
        ]);

        // Customer initiates call to technician
        $callResponse = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/call");

        $callResponse->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'call_session_id',
                'channel_name',
                'call_token',
                'virtual_bridge_number',
                'recipient' => ['name', 'masked_phone', 'role'],
                'dial_intent_url',
            ]);

        $maskedPhone = $callResponse->json('recipient.masked_phone');
        $this->assertStringContainsString('******', $maskedPhone);
        $this->assertStringNotContainsString($provider->phone, $maskedPhone);

        $sessionId = $callResponse->json('call_session_id');

        // End call session
        $endResponse = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/v1/bookings/{$booking->id}/call-end", [
                'call_session_id' => $sessionId,
                'duration_seconds' => 45,
            ]);

        $endResponse->assertStatus(200);

        $session = CallSession::findOrFail($sessionId);
        $this->assertEquals('completed', $session->status);
        $this->assertEquals(45, $session->duration_seconds);
    }
}
