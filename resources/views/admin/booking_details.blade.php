@extends('layouts.admin', ['title' => 'Booking #' . $booking->booking_number])

@section('content')
<div style="margin-bottom: 18px;">
    <a href="{{ route('admin.bookings') }}" style="color: #64748B; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
        &larr; Back to Live Bookings Dispatch
    </a>
</div>

<!-- Booking Hero Header Card -->
<div class="card" style="margin-bottom: 22px;">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                <span class="status-badge badge-{{ $booking->status }}">
                    {{ str_replace('_', ' ', $booking->status) }}
                </span>
                <span style="font-family: 'JetBrains Mono', monospace; font-size: 13px; color: #64748B; font-weight: 700;">
                    #{{ $booking->booking_number }}
                </span>
            </div>
            <h1 style="font-size: 22px; font-weight: 800; color: #0F172A;">{{ $booking->service->name }}</h1>
            <p style="font-size: 13px; color: #64748B; margin-top: 4px;">
                Scheduled on <strong>{{ $booking->scheduled_at ? $booking->scheduled_at->format('d M Y, h:i A') : 'Flexible Schedule' }}</strong>
            </p>
        </div>

        <div style="text-align: right;">
            <div style="font-size: 26px; font-weight: 800; color: #0D5CA8;">₹{{ number_format($booking->total_amount, 2) }}</div>
            <div style="font-size: 12px; font-weight: 700; color: {{ $booking->payment_status === 'paid' ? '#10B981' : '#F59E0B' }};">
                Payment: {{ ucfirst($booking->payment_status) }} ({{ strtoupper($booking->payment_mode) }})
            </div>
        </div>
    </div>

    <!-- Start OTP Security Banner -->
    @if($booking->start_otp)
        <div style="margin-top: 18px; padding: 12px 16px; background: #F8FAFC; border: 1.5px dashed #CBD5E1; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 20px;">🔑</span>
                <div>
                    <span style="font-size: 12px; color: #64748B; font-weight: 600;">Customer Verification OTP:</span>
                    <div style="font-family: 'JetBrains Mono', monospace; font-size: 18px; font-weight: 800; color: #0F172A; letter-spacing: 3px;">
                        {{ $booking->start_otp }}
                    </div>
                </div>
            </div>
            <div>
                @if($booking->otp_verified_at)
                    <span style="background: #DCFCE7; color: #15803D; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 9999px;">
                        ✓ OTP Verified at {{ $booking->otp_verified_at->format('h:i A') }}
                    </span>
                @else
                    <span style="background: #FEF3C7; color: #B45309; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 9999px;">
                        ⚠️ Awaiting OTP Verification
                    </span>
                @endif
            </div>
        </div>
    @endif
</div>

<!-- 2-Column Split: Customer Details & Technician Assignment -->
<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px;">
    <!-- Customer Details Card -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 14px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            👤 Customer Information
        </h3>
        <div style="font-size: 13.5px; line-height: 1.7; color: #334155;">
            <div><strong>Full Name:</strong> {{ $booking->customer->name ?? 'Guest User' }}</div>
            <div><strong>Mobile Phone:</strong> {{ $booking->customer->phone ?? 'Not provided' }}</div>
            <div><strong>Email Address:</strong> {{ $booking->customer->email ?? 'Not provided' }}</div>
            <div style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed #E2E8F0;">
                <strong>Service Address:</strong><br>
                {{ $booking->address }}<br>
                {{ $booking->city }}, {{ $booking->state }} - {{ $booking->pincode }}
            </div>
            @if($booking->notes)
                <div style="margin-top: 10px; padding: 8px 12px; background: #EFF6FF; border-radius: 6px; font-size: 12.5px; color: #1E40AF;">
                    <strong>Customer Notes:</strong> {{ $booking->notes }}
                </div>
            @endif
        </div>
    </div>

    <!-- Technician Assignment Card -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 14px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            🛠️ Technician Assignment &amp; Dispatch
        </h3>
        
        @if($booking->provider)
            <div style="padding: 12px 14px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; margin-bottom: 16px;">
                <div style="font-weight: 800; font-size: 14px; color: #0F172A;">{{ $booking->provider->name }}</div>
                <div style="font-size: 12px; color: #64748B; margin-top: 2px;">
                    📞 {{ $booking->provider->phone }} • ✉️ {{ $booking->provider->email }}
                </div>
                <div style="font-size: 11.5px; color: #10B981; font-weight: 700; margin-top: 4px;">
                    ✓ Verified Service Partner (Payout 85%)
                </div>
            </div>
        @else
            <div style="padding: 12px 14px; background: #FEF3C7; border: 1px solid #FCD34D; border-radius: 8px; margin-bottom: 16px; color: #B45309; font-size: 12.5px; font-weight: 700;">
                ⚠️ No technician currently assigned to this booking.
            </div>
        @endif

        <!-- Reassign / Assign Form -->
        <form action="{{ route('admin.bookings.assign', $booking) }}" method="POST">
            @csrf
            <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                {{ $booking->provider ? 'Reassign to Different Technician:' : 'Assign Verified Technician:' }}
            </label>
            <div style="display: flex; gap: 8px;">
                <select name="provider_id" style="flex: 1; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px; outline: none;" required>
                    <option value="">Select Available Technician</option>
                    @foreach($providers as $p)
                        <option value="{{ $p->id }}" {{ $booking->provider_id === $p->id ? 'selected' : '' }}>
                            {{ $p->name }} ({{ $p->city }} • {{ is_array($p->skills) ? implode(', ', $p->skills) : $p->skills }})
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn-admin-primary">
                    Assign
                </button>
            </div>
        </form>

        <!-- Admin Force Status Override -->
        <form action="{{ route('admin.bookings.force_status', $booking) }}" method="POST" style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #F1F5F9;">
            @csrf
            <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                ⚡ Admin Force Status Override:
            </label>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <select name="status" style="padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12px;">
                    @foreach(['pending', 'accepted', 'on_the_way', 'in_progress', 'completed', 'cancelled'] as $st)
                        <option value="{{ $st }}" {{ $booking->status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>
                <input type="text" name="notes" placeholder="Reason for override..." style="flex: 1; min-width: 140px; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12px;">
                <button type="submit" class="btn-admin-secondary" style="padding: 8px 12px; font-size: 12px;">Force Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Dispute Evidence: Before/After Photos, Add-ons & Chat Log -->
@if(!empty($booking->before_photos) || !empty($booking->after_photos) || ($booking->addons && $booking->addons->isNotEmpty()) || ($booking->relationLoaded('messages') && $booking->messages->isNotEmpty()))
<div class="card">
    <h3 style="font-size: 14px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        🔍 Job Evidence, Add-ons &amp; Chat Transcript
    </h3>

    @if(!empty($booking->before_photos) || !empty($booking->after_photos))
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
            <div>
                <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">Before Work Photos</div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    @forelse($booking->before_photos ?? [] as $photo)
                        <a href="/{{ ltrim($photo, '/') }}" target="_blank"><img src="/{{ ltrim($photo, '/') }}" style="width: 72px; height: 72px; object-fit: cover; border-radius: 8px; border: 1px solid #CBD5E1;"></a>
                    @empty
                        <span style="font-size: 11.5px; color: #94A3B8;">None uploaded</span>
                    @endforelse
                </div>
            </div>
            <div>
                <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">After Work Photos</div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    @forelse($booking->after_photos ?? [] as $photo)
                        <a href="/{{ ltrim($photo, '/') }}" target="_blank"><img src="/{{ ltrim($photo, '/') }}" style="width: 72px; height: 72px; object-fit: cover; border-radius: 8px; border: 1px solid #CBD5E1;"></a>
                    @empty
                        <span style="font-size: 11.5px; color: #94A3B8;">None uploaded</span>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if($booking->addons && $booking->addons->isNotEmpty())
        <div style="margin-bottom: 14px;">
            <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">Doorstep Add-ons / Extra Parts</div>
            @foreach($booking->addons as $addon)
                <div style="font-size: 12px; padding: 6px 10px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; margin-bottom: 4px; display: flex; justify-content: space-between;">
                    <span><strong>{{ $addon->title }}</strong> (₹{{ number_format($addon->amount, 2) }})</span>
                    <span style="text-transform: uppercase; font-weight: 700; font-size: 10.5px;">{{ $addon->status }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if($booking->relationLoaded('messages') && $booking->messages->isNotEmpty())
        <div>
            <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">Customer-Technician Chat Transcript</div>
            <div style="max-height: 180px; overflow-y: auto; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px; font-size: 12px;">
                @foreach($booking->messages as $msg)
                    <div style="margin-bottom: 6px;">
                        <strong>{{ $msg->sender->name ?? ucfirst($msg->sender_role) }}:</strong> {{ $msg->message }}
                        <span style="font-size: 10px; color: #94A3B8;">({{ $msg->created_at->format('d M, h:i A') }})</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endif

<!-- Timeline Activity Logs Card -->
<div class="card">
    <h3 style="font-size: 14px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        📜 Status Change History &amp; Audit Trail
    </h3>
    <div style="display: flex; flex-direction: column; gap: 12px;">
        @forelse($booking->statusLogs as $log)
            <div style="display: flex; align-items: flex-start; gap: 12px; padding-left: 8px; border-left: 2px solid #0D5CA8;">
                <div style="flex: 1;">
                    <div style="font-size: 13px; font-weight: 700; color: #0F172A;">
                        {{ ucfirst(str_replace('_', ' ', $log->to_status)) }}
                    </div>
                    <div style="font-size: 12.5px; color: #475569; margin-top: 2px;">
                        {{ $log->notes ?: 'Status updated' }}
                    </div>
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">
                        {{ $log->created_at->format('d M Y, h:i A') }} • Changed by: <strong>{{ $log->user->name ?? 'System Worker' }}</strong>
                    </div>
                </div>
            </div>
        @empty
            <div style="color: #94A3B8; font-size: 12.5px;">No status change history recorded yet.</div>
        @endforelse
    </div>
</div>
@endsection
