@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto; padding: 12px 14px 105px 14px; box-sizing: border-box;">
    <!-- Top App Navigation Header (Matching Screen 8) -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding: 4px 0;">
        <a href="javascript:history.back()" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none; color: #0A2540;" title="Back">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            Live Tracking
        </h1>

        <div style="width: 36px;"></div> <!-- Spacer -->
    </div>

    <!-- Technician Card (Matching Screen 8) -->
    <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 14px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
        <div style="display: flex; align-items: center; gap: 12px;">
            <img src="{{ $technicianAvatar ?? '/images/app/rakesh_avatar.png' }}" alt="{{ $technicianName ?? 'Rakesh Kumar' }}" style="width: 52px; height: 52px; border-radius: 50%; object-fit: cover; border: 2px solid #E2E8F0;">
            <div>
                <h3 style="font-size: 15.5px; font-weight: 700; color: #0A2540; margin: 0 0 2px 0;">
                    {{ $technicianName ?? 'Rakesh Kumar' }}
                </h3>
                <div style="font-size: 12px; color: #64748B; margin-bottom: 3px;">
                    {{ $technicianRole ?? 'Cleaning Professional' }}
                </div>
                <div style="display: flex; align-items: center; gap: 4px; font-size: 11.5px; font-weight: 600; color: #475569;">
                    <span style="color: #F5A623;">★</span> {{ $technicianRating ?? 4.8 }} <span style="color: #94A3B8;">({{ $technicianReviews ?? 245 }} reviews)</span>
                </div>
            </div>
        </div>

        <!-- Call & Chat Action Icons -->
        <div style="display: flex; align-items: center; gap: 8px;">
            <a href="tel:+919876543210" style="width: 38px; height: 38px; border-radius: 50%; background: #F0F7FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8; text-decoration: none;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
            </a>
            <a href="sms:+919876543210" style="width: 38px; height: 38px; border-radius: 50%; background: #F0F7FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8; text-decoration: none;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
            </a>
        </div>
    </div>

    <!-- Live Map Route Graphic (Matching Screen 8) -->
    <div style="position: relative; width: 100%; border-radius: 20px; overflow: hidden; margin-bottom: 16px; border: 1px solid #E2E8F0; box-shadow: 0 4px 14px rgba(0,0,0,0.04);">
        <img src="/images/app/tracking_map.png" alt="Live Route Tracking" style="width: 100%; height: 230px; object-fit: cover; display: block;">
    </div>

    <!-- Booking ID Row Card (Matching Screen 8) -->
    <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0; padding: 14px 16px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
        <div style="display: flex; align-items: center; gap: 12px;">
            <img src="/images/app/rakesh_avatar.png" alt="Technician" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1.5px solid #E2E8F0;">
            <div>
                <div style="font-size: 12px; font-weight: 600; color: #64748B;">Booking ID</div>
                <div style="font-size: 14.5px; font-weight: 800; color: #0A2540;">{{ $bookingNumber ?? '#SS123456' }}</div>
            </div>
        </div>
        <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
    </div>

    <!-- Service Details Row Card (Matching Screen 8) -->
    <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid #E2E8F0; padding: 14px 16px; margin-bottom: 20px;">
        <div style="font-size: 12px; font-weight: 700; color: #0A2540; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 10px;">
            Service Details
        </div>
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <img src="/images/app/srv_home_clean.png" alt="{{ $serviceName ?? 'Home Cleaning' }}" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover;">
                <div>
                    <div style="font-size: 14px; font-weight: 700; color: #0A2540;">
                        {{ $serviceName ?? 'Home Cleaning' }} &bull; {{ $duration ?? '2 hrs' }} &bull; &#8377;{{ number_format($amount ?? 499, 0) }}
                    </div>
                    <div style="font-size: 12px; color: #64748B;">
                        Started at {{ $startTime ?? '09:55 AM' }}
                    </div>
                </div>
            </div>
            <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
        </div>
    </div>

    <!-- Bottom Action to Leave Review (Links to Screen 9) -->
    <a href="{{ route('bookings.review_page', ['booking' => $booking?->id ?? 'demo']) }}" style="display: block; width: 100%; padding: 14px 20px; background: #0D5CA8; color: #FFFFFF; font-size: 15px; font-weight: 700; text-align: center; text-decoration: none; border-radius: 9999px; box-shadow: 0 4px 14px rgba(13, 92, 168, 0.25);">
        Complete Service &amp; Rate Experience &rarr;
    </a>
</div>
@endsection
