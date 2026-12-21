<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Notification\Drivers\EmailNotificationDriver;
use App\Services\Notification\Drivers\SmsWhatsappNotificationDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Msg91IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function enableMsg91Config(): void
    {
        config([
            'services.msg91.enabled' => true,
            'services.msg91.authkey' => 'test_msg91_authkey',
            'services.msg91.otp.template_id' => 'otp_tpl_123',
            'services.msg91.sms.default_template_id' => 'sms_flow_123',
            'services.msg91.whatsapp.integrated_number' => '919999999999',
            'services.msg91.whatsapp.default_template' => 'booking_alert_wa',
            'services.msg91.email.domain' => 'mail.sakhisevak.com',
            'services.msg91.email.template_id' => 'email_tpl_123',
        ]);
    }

    public function test_send_otp_and_verify_creates_and_logs_in_user_via_msg91(): void
    {
        $this->enableMsg91Config();

        Http::fake([
            'control.msg91.com/api/v5/otp?*' => Http::response([
                'request_id' => 'req_123',
                'type' => 'success',
            ], 200),
            'control.msg91.com/api/v5/otp/verify*' => Http::response([
                'message' => 'OTP verified success',
                'type' => 'success',
            ], 200),
        ]);

        // 1. Send OTP
        $sendResp = $this->postJson('/api/v1/auth/otp/send', [
            'phone' => '9876543210',
        ]);

        $sendResp->assertOk()
            ->assertJsonPath('mobile', '919876543210')
            ->assertJsonPath('request_id', 'req_123');

        // 2. Verify OTP for new user -> creates account and returns 201 + token
        $verifyNew = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '9876543210',
            'otp' => '4567',
            'name' => 'Anita Sharma',
        ]);

        $verifyNew->assertCreated()
            ->assertJsonPath('is_new_user', true)
            ->assertJsonPath('user.name', 'Anita Sharma')
            ->assertJsonPath('user.phone', '9876543210')
            ->assertJsonStructure(['token', 'user']);

        // 3. Verify OTP again for existing user -> logs in with 200
        $verifyExisting = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '+919876543210',
            'otp' => '4567',
        ]);

        $verifyExisting->assertOk()
            ->assertJsonPath('is_new_user', false)
            ->assertJsonPath('user.name', 'Anita Sharma');

        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), '/api/v5/otp')
            && $req->hasHeader('authkey', 'test_msg91_authkey'));
    }

    public function test_verify_otp_rejects_msg91_error_type_even_on_http_200(): void
    {
        $this->enableMsg91Config();

        Http::fake([
            'control.msg91.com/api/v5/otp/verify*' => Http::response([
                'message' => 'OTP not match',
                'type' => 'error',
            ], 200),
        ]);

        $resp = $this->postJson('/api/v1/auth/otp/verify', [
            'phone' => '9876543210',
            'otp' => '0000',
        ]);

        $resp->assertStatus(422)
            ->assertJsonPath('message', 'OTP not match');
    }

    public function test_resend_otp_calls_msg91_retry_endpoint(): void
    {
        $this->enableMsg91Config();

        Http::fake([
            'control.msg91.com/api/v5/otp/retry*' => Http::response([
                'message' => 'retry send successfully',
                'type' => 'success',
            ], 200),
        ]);

        $resp = $this->postJson('/api/v1/auth/otp/resend', [
            'phone' => '9876543210',
            'retry_type' => 'voice',
        ]);

        $resp->assertOk();

        Http::assertSent(fn (Request $req): bool => str_contains($req->url(), '/api/v5/otp/retry')
            && str_contains($req->url(), 'retrytype=voice')
            && str_contains($req->url(), 'mobile=919876543210'));
    }

    public function test_sms_whatsapp_and_email_drivers_dispatch_via_msg91(): void
    {
        $this->enableMsg91Config();
        config([
            'notifications.channels.sms_whatsapp.sms_enabled' => true,
            'notifications.channels.sms_whatsapp.whatsapp_enabled' => true,
        ]);

        Http::fake([
            'control.msg91.com/api/v5/flow' => Http::response(['type' => 'success', 'message' => 'queued'], 200),
            'control.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/' => Http::response(['status' => 'success'], 200),
            'control.msg91.com/api/v5/email/send' => Http::response(['status' => 'success'], 200),
        ]);

        $user = User::factory()->create([
            'name' => 'Ramesh Kumar',
            'email' => 'ramesh@example.com',
            'phone' => '9811122233',
        ]);

        $smsWaDriver = new SmsWhatsappNotificationDriver;
        $smsWaResult = $smsWaDriver->send(
            $user,
            'provider_on_the_way',
            'Technician On The Way',
            'Your technician is on the way.',
            ['booking_number' => 'BK-1001', 'provider_name' => 'Suresh', 'otp' => '4321']
        );

        $emailDriver = new EmailNotificationDriver;
        $emailResult = $emailDriver->send(
            $user,
            'provider_on_the_way',
            'Technician On The Way',
            'Your technician is on the way.',
            ['booking_number' => 'BK-1001', 'otp' => '4321']
        );

        $this->assertTrue($smsWaResult);
        $this->assertTrue($emailResult);

        Http::assertSent(fn (Request $req): bool => $req->url() === 'https://control.msg91.com/api/v5/flow'
            && $req['template_id'] === 'sms_flow_123'
            && $req['recipients'][0]['mobiles'] === '919811122233');

        Http::assertSent(fn (Request $req): bool => $req->url() === 'https://control.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/'
            && $req['integrated_number'] === '919999999999'
            && $req['payload']['template']['name'] === 'booking_alert_wa');

        Http::assertSent(fn (Request $req): bool => $req->url() === 'https://control.msg91.com/api/v5/email/send'
            && $req['domain'] === 'mail.sakhisevak.com'
            && $req['template_id'] === 'email_tpl_123');
    }
}
