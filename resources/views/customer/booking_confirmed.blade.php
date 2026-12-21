@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto; padding: 24px 14px 105px 14px; box-sizing: border-box;">
    <!-- Celebration Badge with Confetti Sprinkles (Matching Screen 7) -->
    <div style="position: relative; width: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom: 24px;">
        <!-- Confetti Particles SVG -->
        <svg width="220" height="90" viewBox="0 0 220 90" fill="none" style="position: absolute; top: 0; pointer-events: none;">
            <circle cx="35" cy="45" r="3.5" fill="#3B82F6"/>
            <rect x="55" y="20" width="7" height="3.5" rx="1.5" transform="rotate(25 55 20)" fill="#F5A623"/>
            <rect x="80" y="15" width="6" height="3" rx="1" transform="rotate(-30 80 15)" fill="#10B981"/>
            <circle cx="105" cy="22" r="3" fill="#EC4899"/>
            <rect x="140" y="18" width="6" height="3" rx="1" transform="rotate(45 140 18)" fill="#F5A623"/>
            <rect x="165" y="32" width="7" height="3.5" rx="1.5" transform="rotate(-20 165 32)" fill="#3B82F6"/>
            <circle cx="185" cy="48" r="3" fill="#10B981"/>
        </svg>

        <!-- Green Checkmark Badge -->
        <div style="width: 72px; height: 72px; border-radius: 50%; background: #22C55E; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 20px rgba(34, 197, 94, 0.35); margin-bottom: 16px; z-index: 2;">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </div>

        <h1 style="font-size: 24px; font-weight: 800; color: #0A2540; margin: 0 0 6px 0; text-align: center;">
            Booking Confirmed!
        </h1>
        <p style="font-size: 13.5px; color: #64748B; margin: 0; text-align: center;">
            Your service has been booked successfully.
        </p>
    </div>

    <!-- Booking Summary Card (Matching Screen 7) -->
    <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E2E8F0; padding: 18px 20px; margin-bottom: 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.03);">
        <!-- Service Row -->
        <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 16px; border-bottom: 1px solid #F1F5F9;">
            <img src="{{ $serviceImage ?? '/images/app/confirmed_clean_thumb.png' }}" alt="{{ $serviceName ?? 'Home Cleaning' }}" style="width: 60px; height: 60px; border-radius: 12px; object-fit: cover; flex-shrink: 0;">
            <div style="flex: 1;">
                <h3 style="font-size: 16px; font-weight: 700; color: #0A2540; margin: 0 0 3px 0;">
                    {{ $serviceName ?? 'Home Cleaning' }}
                </h3>
                <div style="font-size: 12.5px; color: #64748B; margin-bottom: 3px;">
                    {{ $duration ?? '2 hrs' }} &bull; <strong style="color: #0A2540;">&#8377;{{ number_format($amount ?? 499, 0) }}</strong>
                </div>
                <div style="font-size: 12px; color: #64748B;">
                    {{ $dateTime ?? '14 Oct 2026, 10:00 AM' }}
                </div>
            </div>
        </div>

        <!-- Address Row -->
        <div style="padding: 16px 0; border-bottom: 1px solid #F1F5F9;">
            <div style="display: flex; align-items: flex-start; gap: 10px;">
                <span style="font-size: 16px; color: #0D5CA8; margin-top: 1px;">📍</span>
                <div style="flex: 1;">
                    <div style="font-size: 12px; font-weight: 700; color: #0A2540; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 4px;">
                        Service Address
                    </div>
                    <div style="font-size: 13px; color: #475569; line-height: 1.4; margin-bottom: 4px;">
                        {{ $address ?? 'A-302, Shree Residency, Vijay Nagar, Ahmedabad - 380015' }}
                    </div>
                    <a href="#details" style="font-size: 12px; font-weight: 700; color: #0D5CA8; text-decoration: none;">View Details</a>
                </div>
            </div>
        </div>

        <!-- Booking ID Row -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 14px;">
            <span style="font-size: 14px; font-weight: 600; color: #64748B;">Booking ID</span>
            <span style="font-size: 15px; font-weight: 800; color: #0D5CA8;">{{ $bookingNumber ?? '#SS123456' }}</span>
        </div>
    </div>

    <!-- Actions (Matching Screen 7) -->
    <div style="display: flex; flex-direction: column; gap: 12px;">
        <!-- Yellow Primary Button: Track Booking -->
        <a href="{{ route('bookings.tracking', ['booking' => $booking?->id ?? 'demo']) }}" style="display: block; width: 100%; padding: 15px 20px; background: #F5A623; color: #0A2540; font-size: 15.5px; font-weight: 800; text-align: center; text-decoration: none; border-radius: 9999px; box-shadow: 0 4px 14px rgba(245, 166, 35, 0.35); transition: transform 0.15s;">
            Track Booking
        </a>

        <!-- Outlined Secondary Button: View My Bookings -->
        <a href="{{ auth()->check() ? route('customer.bookings') : route('services') }}" style="display: block; width: 100%; padding: 14px 20px; background: #FFFFFF; color: #0D5CA8; font-size: 15.5px; font-weight: 700; text-align: center; text-decoration: none; border-radius: 9999px; border: 1.5px solid #0D5CA8; transition: transform 0.15s;">
            View My Bookings
        </a>
    </div>
</div>
@endsection
