<?php

namespace App\Services\Privacy;

use App\Models\Booking;
use App\Models\CallSession;
use App\Models\User;
use Exception;

class CallPrivacyService
{
    protected string $virtualBridgeNumber = '+91 79 4000 7254'; // Sakhi Sevak Virtual Call Gateway

    /**
     * Initiate a privacy-preserving call session between customer and technician.
     */
    public function initiateCallSession(Booking $booking, User $caller): CallSession
    {
        $isCustomer = $caller->id === $booking->customer_id;
        $isProvider = $caller->id === $booking->provider_id;

        if (! $isCustomer && ! $isProvider && ! $caller->isAdmin()) {
            throw new Exception('Unauthorized to initiate call for this booking.');
        }

        $receiver = $isCustomer ? $booking->provider : $booking->customer;
        if (! $receiver) {
            throw new Exception('Call recipient not assigned to this booking yet.');
        }

        $channelName = CallSession::generateChannelName($booking->id);

        // Ephemeral RTC token (Agora / WebRTC compatible token)
        $callToken = 'rtc_'.bin2hex(random_bytes(16));

        return CallSession::create([
            'booking_id' => $booking->id,
            'caller_id' => $caller->id,
            'receiver_id' => $receiver->id,
            'channel_name' => $channelName,
            'virtual_bridge_number' => $this->virtualBridgeNumber,
            'call_token' => $callToken,
            'status' => 'initiated',
            'started_at' => now(),
            'metadata' => [
                'booking_number' => $booking->booking_number,
                'caller_role' => $caller->role,
                'caller_masked' => $caller->maskedPhone(),
                'receiver_masked' => $receiver->maskedPhone(),
                'codec' => 'opus_16khz',
                'encryption' => 'AES-128-GCM',
            ],
        ]);
    }

    /**
     * Terminate call session and log duration.
     */
    public function endCallSession(CallSession $session, int $durationSeconds = 0): CallSession
    {
        $session->update([
            'status' => 'completed',
            'duration_seconds' => $durationSeconds,
            'ended_at' => now(),
        ]);

        return $session;
    }
}
