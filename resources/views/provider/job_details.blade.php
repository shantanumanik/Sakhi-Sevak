@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto;">
    <div style="margin-bottom: 16px;">
        <a href="{{ route('provider.jobs') }}" style="color: var(--text-muted); text-decoration: none; font-size: 13px;">&larr; Back to My Jobs</a>
    </div>

    <!-- Job Header Card -->
    <div class="card" style="margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div>
                <span class="badge badge-{{ $booking->status }}" style="margin-bottom: 6px;">{{ str_replace('_', ' ', $booking->status) }}</span>
                <h1 style="font-size: 22px; font-weight: 800;">{{ $booking->service->name }}</h1>
                <div style="font-size: 13px; color: var(--text-muted);">Booking #{{ $booking->booking_number }} • Scheduled for {{ $booking->scheduled_at->format('D, d M Y @ h:i A') }}</div>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 24px; font-weight: 800; color: #15803d;">₹{{ number_format($booking->total_amount * 0.85, 2) }}</div>
                <span style="font-size: 12px; color: var(--text-muted);">Net Payout (15% platform fee)</span>
            </div>
        </div>

        <div style="background: #f8fafc; padding: 14px; border-radius: var(--radius-sm); font-size: 13px;">
            <div>👤 <strong>Customer:</strong> {{ $booking->customer->name }} • 📞 <a href="tel:{{ $booking->customer->phone }}" style="color: var(--primary); font-weight: 600;">{{ $booking->customer->phone }}</a></div>
            <div style="margin-top: 6px;">📍 <strong>Service Location:</strong> {{ $booking->address }}, {{ $booking->city }}, {{ $booking->state }} - {{ $booking->pincode }}</div>
            @if($booking->notes)
                <div style="margin-top: 6px; color: #b45309;">📝 <strong>Customer Notes:</strong> "{{ $booking->notes }}"</div>
            @endif
        </div>
    </div>

    <!-- Work Execution & Status Action Box -->
    <div class="card" style="margin-bottom: 20px; border: 2px solid var(--primary-light);">
        <h3 class="card-title">Job Execution Actions</h3>

        @if($booking->status === 'accepted')
            <div style="margin-bottom: 16px; font-size: 14px; color: var(--text-muted);">
                When you start traveling to the customer's location, click the button below. This alerts the customer that you are on the way.
            </div>

            <form action="{{ route('provider.jobs.update_status', $booking->id) }}" method="POST">
                @csrf
                <input type="hidden" name="action" value="on_the_way">
                <button type="submit" class="btn btn-primary btn-block" style="padding: 14px; font-size: 15px;">
                    🚚 I Am On The Way to Customer Location
                </button>
            </form>

        @elseif($booking->status === 'on_the_way')
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; padding: 16px; border-radius: var(--radius-sm); margin-bottom: 16px;">
                <h4 style="font-size: 15px; font-weight: 700; color: #1e40af; margin-bottom: 6px;">🔒 Verify Customer Start OTP</h4>
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px;">
                    Ask the customer for their 4-digit start OTP shown in their Sakhi Sevak app to unlock and begin this service.
                </p>

                <form action="{{ route('provider.jobs.update_status', $booking->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="action" value="start_service">
                    
                    <div style="display: flex; gap: 8px; max-width: 360px;">
                        <input type="text" name="otp" class="form-control" placeholder="Enter 4-digit OTP" maxlength="6" style="font-size: 20px; letter-spacing: 4px; text-align: center; font-weight: 800;" required>
                        <button type="submit" class="btn btn-success" style="padding: 10px 20px; font-weight: 700; white-space: nowrap;">
                            ▶ Verify & Start
                        </button>
                    </div>
                </form>
            </div>

        @elseif($booking->status === 'in_progress')
            <div style="background: #fefce8; border: 1px solid #fef08a; padding: 16px; border-radius: var(--radius-sm); margin-bottom: 16px;">
                <div style="display: flex; align-items: center; gap: 8px; font-weight: 700; color: #854d0e; font-size: 15px; margin-bottom: 4px;">
                    <span>⚡</span> Work is Currently In Progress!
                </div>
                <p style="font-size: 13px; color: #713f12; margin-bottom: 16px;">
                    Service started at {{ $booking->started_at?->format('h:i A') ?? 'Just now' }}. Complete the service inspection, repairs, and testing.
                </p>

                <form action="{{ route('provider.jobs.update_status', $booking->id) }}" method="POST" onsubmit="return confirm('Confirm that all service work and testing is finished?');">
                    @csrf
                    <input type="hidden" name="action" value="complete_service">
                    <button type="submit" class="btn btn-success btn-block" style="padding: 14px; font-size: 16px; font-weight: 800;">
                        ✅ Mark Service Work Completed & Collect Payout
                    </button>
                </form>
            </div>

        @elseif($booking->status === 'completed')
            <div style="background: #ecfdf5; border: 1px solid #a7f3d0; padding: 16px; border-radius: var(--radius-sm); text-align: center;">
                <div style="font-size: 28px; margin-bottom: 6px;">🎉</div>
                <h4 style="font-size: 16px; font-weight: 800; color: #065f46;">Job Completed Successfully!</h4>
                <p style="font-size: 13px; color: #047857; margin-top: 4px;">
                    Payout of <strong>₹{{ number_format($booking->total_amount * 0.85, 2) }}</strong> has been credited to your wallet.
                </p>
            </div>
        @else
            <div style="color: var(--text-muted); font-size: 14px;">
                This booking is in <strong>{{ $booking->status }}</strong> state. No actions required.
            </div>
        @endif
    </div>

    <!-- Timeline History -->
    <div class="card">
        <h3 class="card-title">Activity Logs</h3>
        
        <div class="timeline">
            @foreach($booking->statusLogs as $log)
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-title">{{ ucfirst(str_replace('_', ' ', $log->to_status)) }}</div>
                    <div style="font-size: 13px; color: var(--text-main);">{{ $log->notes }}</div>
                    <div class="timeline-time">{{ $log->created_at->format('d M Y, h:i A') }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
