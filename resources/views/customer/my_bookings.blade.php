@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0;">
    <!-- Compact Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding: 2px 0 4px 0;">
        <div>
            <h1 class="page-title" style="font-size: 20px; font-weight: 800; color: #0A2540; margin: 0 0 2px 0; letter-spacing: -0.2px;">My Bookings</h1>
            <p class="page-subtitle" style="font-size: 12.5px; color: #64748B; margin: 0;">Track appointments, assigned technicians & receipts</p>
        </div>
        <a href="{{ route('customer.services') }}" class="btn btn-primary btn-sm" style="padding: 7px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; white-space: nowrap; box-shadow: 0 2px 6px rgba(13,92,168,0.25);">
            + Book New
        </a>
    </div>

    <!-- Non-Wrapping Horizontal Filter Tabs with Live Badges -->
    <div style="display: flex; gap: 8px; overflow-x: auto; padding: 2px 0 8px 0; margin-bottom: 14px; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
        <a href="{{ route('customer.bookings', ['tab' => 'all']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'all' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>All</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'all' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $counts['all'] ?? 0 }}
            </span>
        </a>

        <a href="{{ route('customer.bookings', ['tab' => 'active']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'active' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span style="display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: {{ $tab === 'active' ? '#6EE7B7' : '#10B981' }};"></span>
            <span>Upcoming / Active</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'active' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $counts['active'] ?? 0 }}
            </span>
        </a>

        <a href="{{ route('customer.bookings', ['tab' => 'completed']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'completed' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>Past / Completed</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'completed' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $counts['completed'] ?? 0 }}
            </span>
        </a>

        <a href="{{ route('customer.bookings', ['tab' => 'cancelled']) }}" 
           style="white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 9999px; font-size: 12.5px; text-decoration: none; transition: all 0.15s; {{ $tab === 'cancelled' ? 'background: #0D5CA8; color: #FFFFFF; font-weight: 700; box-shadow: 0 2px 8px rgba(13,92,168,0.3);' : 'background: #FFFFFF; color: #475569; font-weight: 600; border: 1.5px solid #E2E8F0;' }}">
            <span>Cancelled</span>
            <span style="font-size: 11px; padding: 1px 6px; border-radius: 9999px; {{ $tab === 'cancelled' ? 'background: rgba(255,255,255,0.25); color: #FFFFFF;' : 'background: #F1F5F9; color: #475569;' }}">
                {{ $counts['cancelled'] ?? 0 }}
            </span>
        </a>
    </div>

    <!-- Bookings Listing Container -->
    @if($bookings->isEmpty())
        <div class="card" style="text-align: center; padding: 44px 20px; color: var(--text-muted); background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; margin-top: 8px;">
            <div style="width: 58px; height: 58px; border-radius: 50%; background: #EFF6FF; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px auto;">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="3" ry="3"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <h3 style="font-size: 17px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">No bookings found</h3>
            <p style="font-size: 13px; color: #64748B; margin: 0 auto 16px auto; max-width: 280px; line-height: 1.4;">
                @if($tab === 'active')
                    You have no active or upcoming service appointments scheduled right now.
                @elseif($tab === 'completed')
                    You have no completed service records in your account history yet.
                @elseif($tab === 'cancelled')
                    No cancelled bookings found.
                @else
                    You have not booked any home services yet. Browse our verified technicians!
                @endif
            </p>
            <a href="{{ route('customer.services') }}" class="btn btn-primary btn-sm" style="padding: 8px 20px; border-radius: 9999px; font-weight: 700;">Browse All Services</a>
        </div>
    @else
        <div style="display: flex; flex-direction: column; gap: 12px; padding-bottom: 125px;">
            @foreach($bookings as $booking)
                @php
                    $isCompleted = ($booking->status === 'completed');
                    $isCancelled = in_array($booking->status, ['cancelled', 'refunded']);
                    $isActive = in_array($booking->status, ['pending', 'offer_sent', 'accepted', 'on_the_way', 'in_progress']);
                    
                    if ($isCompleted) {
                        $statusBg = '#DCFCE7';
                        $statusColor = '#15803D';
                        $statusLabel = 'Completed';
                    } elseif ($isCancelled) {
                        $statusBg = '#FEE2E2';
                        $statusColor = '#B91C1C';
                        $statusLabel = ucfirst($booking->status);
                    } elseif ($booking->status === 'in_progress') {
                        $statusBg = '#FEF3C7';
                        $statusColor = '#B45309';
                        $statusLabel = 'In Progress';
                    } elseif ($booking->status === 'on_the_way') {
                        $statusBg = '#DBEAFE';
                        $statusColor = '#1D4ED8';
                        $statusLabel = 'On The Way';
                    } elseif ($booking->status === 'accepted') {
                        $statusBg = '#E0E7FF';
                        $statusColor = '#4338CA';
                        $statusLabel = 'Technician Assigned';
                    } else {
                        $statusBg = '#EFF6FF';
                        $statusColor = '#0D5CA8';
                        $statusLabel = 'Order Placed';
                    }

                    // Service Thumbnail resolution
                    $serviceImg = asset('images/feat_cleaning.png');
                    if (!empty($booking->service->image)) {
                        $serviceImg = asset($booking->service->image);
                    } elseif ($booking->service && str_contains(strtolower($booking->service->name), 'plumb')) {
                        $serviceImg = asset('images/feat_plumbing.png');
                    } elseif ($booking->service && str_contains(strtolower($booking->service->name), 'electr')) {
                        $serviceImg = asset('images/feat_electrical.png');
                    }
                @endphp

                <!-- Interactive Tappable Booking Card -->
                <div class="booking-tap-card" 
                     onclick="window.location='{{ route('customer.bookings.show', $booking->id) }}'"
                     style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 14px 15px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04); cursor: pointer; transition: all 0.18s ease; position: relative;">
                    
                    <!-- Top Metadata Row: Status Badge & Total Amount -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: {{ $statusBg }}; color: {{ $statusColor }}; font-size: 11px; padding: 3px 9px; border-radius: 9999px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                                @if($isActive)
                                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: {{ $statusColor }}; animation: pulseDot 1.8s infinite;"></span>
                                @endif
                                {{ $statusLabel }}
                            </span>
                            <span style="font-size: 11.5px; color: #64748B; font-weight: 600;">#{{ $booking->booking_number }}</span>
                        </div>
                        <div style="font-size: 17px; font-weight: 800; color: #0A2540;">
                            ₹{{ number_format($booking->total_amount, 2) }}
                        </div>
                    </div>

                    <!-- Middle Content: Service Image & Title -->
                    <div style="display: flex; gap: 12px; align-items: flex-start; margin-bottom: 10px;">
                        <div style="width: 58px; height: 58px; min-width: 58px; border-radius: 12px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0;">
                            <img src="{{ $serviceImg }}" alt="{{ $booking->service->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 11px; font-weight: 700; color: #0D5CA8; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 2px;">
                                {{ $booking->service->category->name ?? 'Home Service' }}
                            </div>
                            <h3 style="font-size: 15px; font-weight: 700; color: #0A2540; margin: 0 0 4px 0; line-height: 1.3; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                {{ $booking->service->name }}
                            </h3>
                            <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748B;">
                                <span>🕒 {{ $booking->scheduled_at->format('d M Y, h:i A') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Live Details Pill: OTP / Technician Info -->
                    @if($booking->start_otp && in_array($booking->status, ['accepted', 'on_the_way']))
                        <div style="background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 10px; padding: 6px 10px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: #166534; font-weight: 600;">
                                <span>🔒 Start OTP:</span>
                                <span style="font-size: 14px; font-weight: 800; letter-spacing: 1.5px; color: #15803D;">{{ $booking->start_otp }}</span>
                            </div>
                            <span style="font-size: 10.5px; color: #15803D; font-weight: 500;">Share at arrival</span>
                        </div>
                    @elseif($booking->provider)
                        <div style="display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: #1E293B; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 10px; padding: 6px 10px; margin-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span>👷</span>
                                <span style="font-weight: 600;">{{ $booking->provider->name }}</span>
                                <span style="color: #10B981; font-size: 11px;">(Verified)</span>
                            </div>
                            <span style="font-size: 11px; color: #0D5CA8; font-weight: 600;">Assigned</span>
                        </div>
                    @endif

                    <!-- Bottom Action Row -->
                    <div style="padding-top: 10px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                        <div>
                            @if($booking->payment_status === 'paid' || $booking->payment_status === 'successful')
                                <span style="background: #F0FDF4; color: #166534; border: 1px solid #BBF7D0; font-size: 11px; padding: 3px 8px; border-radius: 6px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    ✓ Paid ({{ ucfirst($booking->payment_mode) }})
                                </span>
                            @elseif($booking->payment_mode === 'cash')
                                <span style="background: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; font-size: 11px; padding: 3px 8px; border-radius: 6px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    💵 Cash on Delivery
                                </span>
                            @else
                                <span style="background: #FEF9C3; color: #854D0E; border: 1px solid #FEF08A; font-size: 11px; padding: 3px 8px; border-radius: 6px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    ⏳ Pending Payment
                                </span>
                            @endif
                        </div>

                        <!-- Right Actions -->
                        <div style="display: flex; gap: 6px;" onclick="event.stopPropagation();">
                            @if($booking->payment_mode === 'online' && $booking->payment_status === 'pending' && $booking->status !== 'cancelled')
                                <a href="{{ route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]) }}" 
                                   class="btn btn-primary btn-sm" 
                                   style="padding: 5px 12px; font-size: 11.5px; border-radius: 9999px; font-weight: 700; box-shadow: 0 2px 6px rgba(13,92,168,0.25);">
                                    Pay Now
                                </a>
                            @endif

                            @if(in_array($booking->status, ['on_the_way', 'in_progress']))
                                <a href="{{ route('bookings.tracking', $booking->id) }}" 
                                   class="btn btn-secondary btn-sm" 
                                   style="padding: 5px 12px; font-size: 11.5px; border-radius: 9999px; font-weight: 600; color: #0D5CA8; background: #EFF6FF; border-color: #BFDBFE;">
                                    📍 Live Track
                                </a>
                            @endif

                            <a href="{{ route('customer.bookings.show', $booking->id) }}" 
                               class="btn btn-secondary btn-sm" 
                               style="padding: 5px 12px; font-size: 11.5px; border-radius: 9999px; font-weight: 600;">
                                Details →
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($bookings->hasPages())
                <div style="margin-top: 14px;">
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    @endif
</div>

<style>
@keyframes pulseDot {
    0% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.3); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.8; }
}
.booking-tap-card:active {
    transform: scale(0.985);
    border-color: #0D5CA8 !important;
}
</style>
@endsection
