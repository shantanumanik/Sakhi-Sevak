@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Welcome back, {{ $user->name }}! 👋</h1>
        <p class="page-subtitle">Manage your home services, active bookings, and wallet balance</p>
    </div>
    <div>
        <a href="{{ route('customer.services') }}" class="btn btn-primary">Book New Service</a>
    </div>
</div>

@if($user->hasActiveMembership())
    <div class="alert alert-info" style="margin-bottom: 24px;">
        <span>⭐</span>
        <div style="flex: 1;">
            <strong>{{ $user->membershipPlan->name }} Active</strong> — You enjoy {{ $user->membershipPlan->discount_percentage }}% discount on all bookings. Valid until {{ $user->membership_expires_at->format('d M Y') }}.
        </div>
        <a href="{{ route('customer.memberships') }}" class="btn btn-secondary btn-sm">Manage</a>
    </div>
@else
    <div class="alert alert-warning" style="margin-bottom: 24px;">
        <span>🎁</span>
        <div style="flex: 1;">
            <strong>Save up to 20% on every service!</strong> Join Sakhi Sevak Membership starting at just ₹199/month.
        </div>
        <a href="{{ route('customer.memberships') }}" class="btn btn-primary btn-sm">View Plans</a>
    </div>
@endif

<!-- Quick Stats -->
<div class="grid-4" style="margin-bottom: 28px;">
    <div class="card stat-card">
        <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">📅</div>
        <div>
            <div class="stat-val">{{ $activeBookings->count() }}</div>
            <div class="stat-label">Active Bookings</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #dcfce7; color: #16a34a;">✅</div>
        <div>
            <div class="stat-val">{{ $completedCount }}</div>
            <div class="stat-label">Completed Services</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #fef3c7; color: #d97706;">💰</div>
        <div>
            <div class="stat-val">₹{{ number_format($user->wallet_balance, 2) }}</div>
            <div class="stat-label">Wallet Balance</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #f3e8ff; color: #9333ea;">💳</div>
        <div>
            <div class="stat-val">₹{{ number_format($totalSpent, 2) }}</div>
            <div class="stat-label">Total Spent</div>
        </div>
    </div>
</div>

<!-- Active Bookings List -->
<div style="margin-bottom: 32px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2 style="font-size: 18px; font-weight: 700;">Ongoing & Upcoming Bookings</h2>
        <a href="{{ route('customer.bookings') }}" style="font-size: 13px; color: var(--primary); text-decoration: none; font-weight: 600;">View All &rarr;</a>
    </div>

    @if($activeBookings->isEmpty())
        <div class="card" style="text-align: center; padding: 36px; color: var(--text-muted);">
            <div style="font-size: 32px; margin-bottom: 8px;">🛋️</div>
            <div style="font-weight: 600; font-size: 16px; color: var(--text-main);">No active bookings</div>
            <p style="font-size: 13px; margin-top: 4px; margin-bottom: 16px;">Need an electrician, plumber, or deep cleaning? Book a certified professional in 60 seconds.</p>
            <a href="{{ route('customer.services') }}" class="btn btn-primary btn-sm">Explore Services</a>
        </div>
    @else
        <div class="grid-2">
            @foreach($activeBookings as $booking)
                <div class="card" style="border-left: 4px solid var(--primary);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                        <div>
                            <span class="badge badge-{{ $booking->status }}">{{ str_replace('_', ' ', $booking->status) }}</span>
                            <h3 style="font-size: 16px; font-weight: 700; margin-top: 6px;">{{ $booking->service->name }}</h3>
                            <div style="font-size: 12px; color: var(--text-muted);">Booking #{{ $booking->booking_number }}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 16px; font-weight: 800; color: var(--primary);">₹{{ number_format($booking->total_amount, 2) }}</div>
                            <span class="badge badge-{{ $booking->payment_status }}" style="font-size: 10px;">{{ ucfirst($booking->payment_status) }} ({{ ucfirst($booking->payment_mode) }})</span>
                        </div>
                    </div>

                    <div style="background: #f8fafc; padding: 10px 12px; border-radius: var(--radius-sm); font-size: 13px; margin-bottom: 14px;">
                        <div>🕒 <strong>Scheduled:</strong> {{ $booking->scheduled_at->format('D, d M Y @ h:i A') }}</div>
                        <div style="margin-top: 4px;">📍 <strong>Location:</strong> {{ $booking->address }}, {{ $booking->city }}</div>
                        @if($booking->provider)
                            <div style="margin-top: 4px; color: #15803d;">👷 <strong>Technician:</strong> {{ $booking->provider->name }} ({{ $booking->provider->phone }})</div>
                        @endif
                    </div>

                    @if($booking->start_otp && in_array($booking->status, ['accepted', 'on_the_way']))
                        <div style="background: #f0fdf4; border: 1px dashed #86efac; padding: 8px 12px; border-radius: var(--radius-sm); text-align: center; margin-bottom: 12px;">
                            <span style="font-size: 12px; color: #166534;">Share Start OTP with Technician upon arrival:</span>
                            <span style="font-size: 18px; font-weight: 800; letter-spacing: 3px; color: #15803d; margin-left: 8px;">{{ $booking->start_otp }}</span>
                        </div>
                    @endif

                    <div style="display: flex; gap: 8px;">
                        <a href="{{ route('customer.bookings.show', $booking->id) }}" class="btn btn-secondary btn-sm" style="flex: 1;">View Details</a>
                        @if($booking->payment_mode === 'online' && $booking->payment_status === 'pending')
                            <a href="{{ route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]) }}" class="btn btn-primary btn-sm" style="flex: 1;">Pay Now</a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Popular Categories -->
<div>
    <h2 style="font-size: 18px; font-weight: 700; margin-bottom: 16px;">Popular Service Categories</h2>
    <div class="grid-3">
        @foreach($categories as $category)
            <a href="{{ route('customer.services', ['category' => $category->slug]) }}" class="card" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 14px; padding: 16px;">
                <div style="width: 44px; height: 44px; border-radius: var(--radius-sm); background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                    🔧
                </div>
                <div>
                    <h3 style="font-size: 15px; font-weight: 700;">{{ $category->name }}</h3>
                    <p style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ Str::limit($category->description, 50) }}</p>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection
