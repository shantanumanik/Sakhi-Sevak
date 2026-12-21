@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 580px; margin: 40px auto; text-align: center;">
    <div class="card" style="padding: 36px 24px;">
        <div style="width: 64px; height: 64px; background: #fee2e2; color: #dc2626; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 32px;">
            ✕
        </div>

        <h1 style="font-size: 24px; font-weight: 800; color: #b91c1c; margin-bottom: 8px;">Payment Incomplete</h1>
        <p style="font-size: 14px; color: var(--text-muted); margin-bottom: 24px;">
            {{ $errorMessage ?? 'We were unable to verify your payment with the gateway. No funds were debited.' }}
        </p>

        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-sm); padding: 14px; text-align: left; margin-bottom: 24px; font-size: 13px; color: #92400e;">
            <strong>Common reasons for failure:</strong>
            <ul style="margin-top: 6px; margin-left: 18px;">
                <li>Cancelled by user or bank OTP timed out</li>
                <li>Temporary bank server or network glitch</li>
                <li>Insufficient limit or incorrect card details</li>
            </ul>
        </div>

        <div style="display: flex; gap: 12px;">
            <a href="{{ route('payments.retry', ['id' => $id, 'type' => $type]) }}" class="btn btn-primary" style="flex: 1; padding: 12px;">
                🔄 Try Again
            </a>
            @if($type === 'booking')
                <a href="{{ route('customer.bookings.show', $id) }}" class="btn btn-secondary" style="flex: 1; padding: 12px;">
                    View Booking
                </a>
            @else
                <a href="{{ route('customer.dashboard') }}" class="btn btn-secondary" style="flex: 1; padding: 12px;">
                    Dashboard
                </a>
            @endif
        </div>
    </div>
</div>
@endsection
