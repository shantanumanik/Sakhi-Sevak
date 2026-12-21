@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0 0 120px 0;">

    <!-- Top Navigation Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding: 2px 0;">
        <a href="{{ route('customer.bookings') }}" style="display: inline-flex; align-items: center; gap: 6px; color: #0D5CA8; text-decoration: none; font-size: 13.5px; font-weight: 700;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
            <span>My Bookings</span>
        </a>
        <a href="{{ route('help.support') }}" style="display: inline-flex; align-items: center; gap: 4px; color: #64748B; text-decoration: none; font-size: 12px; font-weight: 600; background: #F1F5F9; padding: 4px 10px; border-radius: 9999px;">
            <span>💬 Need Help?</span>
        </a>
    </div>

    @php
        $isCompleted = ($booking->status === 'completed');
        $isCancelled = in_array($booking->status, ['cancelled', 'refunded']);
        $isInProgress = ($booking->status === 'in_progress');
        $isOnTheWay = ($booking->status === 'on_the_way');
        $isAssigned = in_array($booking->status, ['accepted', 'on_the_way', 'in_progress', 'completed']);
        
        // Status Stepper Index: 1=Booked, 2=Assigned, 3=OnTheWay, 4=InProgress, 5=Completed
        $currentStep = 1;
        if ($isCompleted) {
            $currentStep = 5;
        } elseif ($isInProgress) {
            $currentStep = 4;
        } elseif ($isOnTheWay) {
            $currentStep = 3;
        } elseif ($booking->status === 'accepted') {
            $currentStep = 2;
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

    <!-- Service Header Card -->
    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <div style="display: flex; gap: 14px; align-items: flex-start;">
            <div style="width: 64px; height: 64px; min-width: 64px; border-radius: 14px; overflow: hidden; background: #F1F5F9; border: 1px solid #E2E8F0;">
                <img src="{{ $serviceImg }}" alt="{{ $booking->service->name }}" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div style="flex: 1; min-width: 0;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <div>
                        <span style="font-size: 11px; font-weight: 700; color: #0D5CA8; text-transform: uppercase; letter-spacing: 0.3px;">
                            {{ $booking->service->category->name ?? 'Home Service' }}
                        </span>
                        <h1 style="font-size: 17px; font-weight: 800; color: #0A2540; margin: 2px 0 4px 0; line-height: 1.25;">
                            {{ $booking->service->name }}
                        </h1>
                    </div>
                    <div style="font-size: 19px; font-weight: 800; color: #0A2540; white-space: nowrap;">
                        ₹{{ number_format($booking->total_amount, 2) }}
                    </div>
                </div>
                <div style="font-size: 12px; color: #64748B;">
                    Booking <strong style="color: #0A2540;">#{{ $booking->booking_number }}</strong> • {{ $booking->created_at->format('d M, h:i A') }}
                </div>
            </div>
        </div>

        <!-- Pending Payment Banner inside Header if applicable -->
        @if($booking->payment_mode === 'online' && $booking->payment_status === 'pending' && !$isCancelled)
            <div style="margin-top: 14px; padding: 10px 12px; background: #FEF3C7; border: 1px solid #FDE68A; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <div style="font-size: 12px; color: #92400E; font-weight: 600;">
                    ⚠️ Payment pending for this booking.
                </div>
                <a href="{{ route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]) }}" 
                   class="btn btn-primary btn-sm" 
                   style="padding: 6px 14px; font-size: 12px; border-radius: 9999px; font-weight: 700; white-space: nowrap; box-shadow: 0 2px 6px rgba(13,92,168,0.25);">
                    Pay ₹{{ number_format($booking->total_amount, 2) }}
                </a>
            </div>
        @endif
    </div>

    <!-- Live Status Stepper Card -->
    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0;">Service Progress</h3>
            @if($isCancelled)
                <span style="background: #FEE2E2; color: #B91C1C; font-size: 11px; padding: 3px 9px; border-radius: 9999px; font-weight: 700;">
                    Cancelled
                </span>
            @elseif($isCompleted)
                <span style="background: #DCFCE7; color: #15803D; font-size: 11px; padding: 3px 9px; border-radius: 9999px; font-weight: 700;">
                    ✓ Service Completed
                </span>
            @else
                <span style="background: #EFF6FF; color: #0D5CA8; font-size: 11px; padding: 3px 9px; border-radius: 9999px; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: #0D5CA8; animation: pulseDot 1.8s infinite;"></span>
                    Live Tracking
                </span>
            @endif
        </div>

        @if($isCancelled)
            <div style="background: #FEF2F2; border: 1px solid #FECACA; border-radius: 12px; padding: 12px; text-align: center;">
                <div style="font-size: 13.5px; font-weight: 700; color: #991B1B; margin-bottom: 3px;">This booking was cancelled</div>
                <div style="font-size: 12px; color: #7F1D1D;">Reason: {{ $booking->cancellation_reason ?? 'Cancelled by customer' }}</div>
                @if($booking->isPaid())
                    <div style="font-size: 11.5px; color: #166534; font-weight: 600; margin-top: 6px;">
                        ✓ Refund of ₹{{ number_format($booking->total_amount, 2) }} credited to your wallet balance.
                    </div>
                @endif
            </div>
        @else
            <!-- 5-Step Visual Stepper -->
            <div class="stepper-container" style="display: flex; justify-content: space-between; position: relative; margin: 6px 0 10px 0;">
                <!-- Background Connection Line -->
                <div style="position: absolute; top: 14px; left: 16px; right: 16px; height: 3px; background: #E2E8F0; z-index: 1;"></div>
                <!-- Filled Connection Line -->
                @php
                    $fillPercent = ($currentStep - 1) * 25;
                @endphp
                <div style="position: absolute; top: 14px; left: 16px; width: calc({{ $fillPercent }}% - 10px); height: 3px; background: #0D5CA8; z-index: 2; transition: width 0.3s ease;"></div>

                <!-- Step 1: Placed -->
                <div style="display: flex; flex-direction: column; align-items: center; z-index: 3; width: 56px; text-align: center;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; {{ $currentStep >= 1 ? 'background: #0D5CA8; color: #FFFFFF;' : 'background: #FFFFFF; color: #94A3B8; border: 2px solid #CBD5E1;' }}">
                        ✓
                    </div>
                    <span style="font-size: 10.5px; font-weight: {{ $currentStep === 1 ? '700' : '600' }}; color: {{ $currentStep >= 1 ? '#0A2540' : '#94A3B8' }}; margin-top: 6px; line-height: 1.1;">Placed</span>
                </div>

                <!-- Step 2: Assigned -->
                <div style="display: flex; flex-direction: column; align-items: center; z-index: 3; width: 56px; text-align: center;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; {{ $currentStep >= 2 ? 'background: #0D5CA8; color: #FFFFFF;' : 'background: #FFFFFF; color: #94A3B8; border: 2px solid #CBD5E1;' }}">
                        {{ $currentStep > 2 ? '✓' : '2' }}
                    </div>
                    <span style="font-size: 10.5px; font-weight: {{ $currentStep === 2 ? '700' : '600' }}; color: {{ $currentStep >= 2 ? '#0A2540' : '#94A3B8' }}; margin-top: 6px; line-height: 1.1;">Assigned</span>
                </div>

                <!-- Step 3: On The Way -->
                <div style="display: flex; flex-direction: column; align-items: center; z-index: 3; width: 56px; text-align: center;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; {{ $currentStep >= 3 ? 'background: #0D5CA8; color: #FFFFFF;' : 'background: #FFFFFF; color: #94A3B8; border: 2px solid #CBD5E1;' }}">
                        {{ $currentStep > 3 ? '✓' : '3' }}
                    </div>
                    <span style="font-size: 10.5px; font-weight: {{ $currentStep === 3 ? '700' : '600' }}; color: {{ $currentStep >= 3 ? '#0A2540' : '#94A3B8' }}; margin-top: 6px; line-height: 1.1;">On Way</span>
                </div>

                <!-- Step 4: In Progress -->
                <div style="display: flex; flex-direction: column; align-items: center; z-index: 3; width: 56px; text-align: center;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; {{ $currentStep >= 4 ? 'background: #0D5CA8; color: #FFFFFF;' : 'background: #FFFFFF; color: #94A3B8; border: 2px solid #CBD5E1;' }}">
                        {{ $currentStep > 4 ? '✓' : '4' }}
                    </div>
                    <span style="font-size: 10.5px; font-weight: {{ $currentStep === 4 ? '700' : '600' }}; color: {{ $currentStep >= 4 ? '#0A2540' : '#94A3B8' }}; margin-top: 6px; line-height: 1.1;">Working</span>
                </div>

                <!-- Step 5: Completed -->
                <div style="display: flex; flex-direction: column; align-items: center; z-index: 3; width: 56px; text-align: center;">
                    <div style="width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; {{ $currentStep === 5 ? 'background: #10B981; color: #FFFFFF;' : 'background: #FFFFFF; color: #94A3B8; border: 2px solid #CBD5E1;' }}">
                        ✓
                    </div>
                    <span style="font-size: 10.5px; font-weight: {{ $currentStep === 5 ? '700' : '600' }}; color: {{ $currentStep === 5 ? '#10B981' : '#94A3B8' }}; margin-top: 6px; line-height: 1.1;">Done</span>
                </div>
            </div>
        @endif
    </div>

    <!-- 4-Digit Service Start OTP Security Card (Active Bookings) -->
    @if($booking->start_otp && in_array($booking->status, ['accepted', 'on_the_way']))
        <div class="card" style="background: linear-gradient(135deg, #F0FDF4 0%, #DCFCE7 100%); border-radius: 18px; border: 1.5px solid #86EFAC; padding: 16px; margin-bottom: 12px; box-shadow: 0 3px 10px rgba(16, 185, 129, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #166534; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#166534" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Start Service OTP</span>
                </div>
                <span style="font-size: 11px; background: #FFFFFF; color: #15803D; padding: 2px 8px; border-radius: 9999px; font-weight: 700; border: 1px solid #BBF7D0;">
                    Secure Code
                </span>
            </div>

            <!-- Prominent OTP Digits Box -->
            <div style="background: #FFFFFF; border-radius: 14px; padding: 12px; text-align: center; border: 1px solid #BBF7D0; margin-bottom: 8px;">
                <div style="font-size: 32px; font-weight: 900; letter-spacing: 8px; color: #15803D; font-family: monospace;">
                    {{ $booking->start_otp }}
                </div>
            </div>

            <div style="font-size: 12px; color: #166534; line-height: 1.35; text-align: center;">
                Share this 4-digit code with the technician <strong>only upon arrival at your home</strong> to begin service.
            </div>
        </div>
    @endif

    <!-- Assigned Professional / Technician Card -->
    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Assigned Technician</h3>

        @if($booking->provider)
            <div style="display: flex; gap: 12px; align-items: center; margin-bottom: 14px;">
                <div style="width: 50px; height: 50px; border-radius: 50%; overflow: hidden; background: #F1F5F9; border: 2px solid #0D5CA8;">
                    <img src="{{ asset('images/app/rakesh_avatar.png') }}" 
                         onerror="this.src='{{ asset('images/user_avatar.png') }}'" 
                         alt="{{ $booking->provider->name }}" 
                         style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 6px;">
                        <h4 style="font-size: 15px; font-weight: 700; color: #0A2540; margin: 0;">{{ $booking->provider->name }}</h4>
                        <span style="background: #DCFCE7; color: #15803D; font-size: 10.5px; padding: 1px 6px; border-radius: 9999px; font-weight: 700;">Verified Pro</span>
                    </div>
                    <div style="font-size: 12px; color: #64748B; margin-top: 2px;">
                        ★ 4.8 Rating • 240+ jobs completed
                    </div>
                </div>
            </div>

            <!-- Quick Action Buttons: Call & Track -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                @if($booking->provider->phone)
                    <a href="tel:{{ $booking->provider->phone }}" 
                       class="btn btn-secondary btn-sm" 
                       style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 12px; border-radius: 12px; font-size: 12px; font-weight: 700; color: #0D5CA8; background: #EFF6FF; border-color: #BFDBFE;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        <span>Call Tech</span>
                    </a>
                @endif

                @if(in_array($booking->status, ['on_the_way', 'in_progress', 'accepted']))
                    <a href="{{ route('bookings.tracking', $booking->id) }}" 
                       class="btn btn-primary btn-sm" 
                       style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 12px; border-radius: 12px; font-size: 12px; font-weight: 700; box-shadow: 0 2px 6px rgba(13,92,168,0.25);">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="3 11 22 2 13 21 11 13 3 11"></polygon>
                        </svg>
                        <span>Track Live</span>
                    </a>
                @else
                    <a href="https://wa.me/919876543210?text=Hi%2C%20regarding%20booking%20{{ $booking->booking_number }}" 
                       target="_blank"
                       class="btn btn-secondary btn-sm" 
                       style="display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px 12px; border-radius: 12px; font-size: 12px; font-weight: 700; color: #166534; background: #F0FDF4; border-color: #BBF7D0;">
                        <span>💬 WhatsApp</span>
                    </a>
                @endif
            </div>
        @else
            <div style="background: #F8FAFC; border: 1.5px dashed #CBD5E1; border-radius: 14px; padding: 18px 14px; text-align: center;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #EFF6FF; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto;">
                    <span style="font-size: 20px;">🔍</span>
                </div>
                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540; margin-bottom: 4px;">Assigning Best Technician</div>
                <div style="font-size: 12px; color: #64748B; max-width: 270px; margin: 0 auto;">
                    We are currently notifying top-rated professionals in your area. You'll receive their contact info shortly!
                </div>
            </div>
        @endif
    </div>

    <!-- Appointment & Location Card -->
    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Visit & Location Details</h3>

        <div style="display: flex; flex-direction: column; gap: 12px;">
            <!-- Scheduled Date & Time -->
            <div style="display: flex; gap: 12px; align-items: flex-start;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: #64748B; font-weight: 600;">SCHEDULED APPOINTMENT</div>
                    <div style="font-size: 14px; font-weight: 700; color: #0A2540; margin-top: 2px;">
                        {{ $booking->scheduled_at->format('l, d M Y') }}
                    </div>
                    <div style="font-size: 12.5px; color: #0D5CA8; font-weight: 600;">
                        {{ $booking->scheduled_at->format('h:i A') }} (approx. {{ $booking->service->duration_minutes ?? 60 }} mins)
                    </div>
                </div>
            </div>

            <!-- Service Address -->
            <div style="display: flex; gap: 12px; align-items: flex-start; padding-top: 10px; border-top: 1px solid #F1F5F9;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #F0FDF4; display: flex; align-items: center; justify-content: center; color: #166534;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                        <circle cx="12" cy="10" r="3"></circle>
                    </svg>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: #64748B; font-weight: 600;">SERVICE ADDRESS</div>
                    <div style="font-size: 13.5px; font-weight: 600; color: #0A2540; margin-top: 2px; line-height: 1.35;">
                        {{ $booking->address }}
                    </div>
                    <div style="font-size: 12px; color: #64748B; margin-top: 1px;">
                        {{ $booking->city }}, {{ $booking->state }} - {{ $booking->pincode }}
                    </div>
                    @if($booking->notes)
                        <div style="font-size: 11.5px; color: #92400E; background: #FEF3C7; padding: 4px 8px; border-radius: 6px; margin-top: 6px; display: inline-block;">
                            Note: {{ $booking->notes }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Itemized Payment Summary -->
    <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
            <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0;">Payment Details</h3>
            @if($booking->payment_status === 'paid' || $booking->payment_status === 'successful')
                <span style="background: #DCFCE7; color: #15803D; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: 700;">
                    ✓ Paid ({{ ucfirst($booking->payment_mode) }})
                </span>
            @elseif($booking->payment_mode === 'cash')
                <span style="background: #F1F5F9; color: #475569; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: 700;">
                    💵 Cash on Delivery
                </span>
            @else
                <span style="background: #FEF3C7; color: #92400E; font-size: 11px; padding: 2px 8px; border-radius: 6px; font-weight: 700;">
                    ⚠️ Pending Payment
                </span>
            @endif
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between; color: #64748B;">
                <span>Base Service Charge</span>
                <span>₹{{ number_format($booking->service_amount, 2) }}</span>
            </div>

            @if($booking->discount_amount > 0)
                <div style="display: flex; justify-content: space-between; color: #15803D; font-weight: 600;">
                    <span>Member Discount</span>
                    <span>- ₹{{ number_format($booking->discount_amount, 2) }}</span>
                </div>
            @endif

            <div style="display: flex; justify-content: space-between; color: #64748B;">
                <span>Taxes & Safety Fee</span>
                <span>₹{{ number_format($booking->tax_amount, 2) }}</span>
            </div>

            <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1.5px dashed #E2E8F0; font-size: 16px; font-weight: 800; color: #0A2540;">
                <span>Total Amount</span>
                <span style="color: #0D5CA8;">₹{{ number_format($booking->total_amount, 2) }}</span>
            </div>
        </div>

        @if($booking->payment_mode === 'online' && $booking->payment_status === 'pending' && !$isCancelled)
            <div style="margin-top: 14px;">
                <a href="{{ route('payments.checkout', ['type' => 'booking', 'id' => $booking->id]) }}" 
                   class="btn btn-primary" 
                   style="width: 100%; justify-content: center; padding: 10px; border-radius: 12px; font-weight: 800; font-size: 14px;">
                    Pay ₹{{ number_format($booking->total_amount, 2) }} Online Now
                </a>
            </div>
        @endif
    </div>

    <!-- Rating & Review Section (if Completed) -->
    @if($isCompleted)
        <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
            <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Service Review & Rating</h3>

            @if($booking->review)
                <div style="background: #F8FAFC; border: 1px solid #E2E8F0; padding: 14px; border-radius: 12px;">
                    <div style="color: #F59E0B; font-size: 18px; margin-bottom: 4px; letter-spacing: 2px;">
                        {{ str_repeat('★', $booking->review->rating) }}{{ str_repeat('☆', 5 - $booking->review->rating) }}
                    </div>
                    <div style="font-size: 13.5px; color: #0A2540; font-weight: 600;">
                        "{{ $booking->review->comment ?? 'Service completed satisfactorily.' }}"
                    </div>
                    <div style="font-size: 11.5px; color: #64748B; margin-top: 6px;">
                        Submitted on {{ $booking->review->created_at->format('d M Y') }}
                    </div>
                </div>
            @else
                <form action="{{ route('customer.bookings.review', $booking->id) }}" method="POST">
                    @csrf
                    <div style="margin-bottom: 12px;">
                        <label style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 6px;">Select Rating</label>
                        <select name="rating" class="form-control" style="border-radius: 10px; font-size: 13px;" required>
                            <option value="5">★★★★★ 5 Stars - Outstanding</option>
                            <option value="4">★★★★☆ 4 Stars - Very Good</option>
                            <option value="3">★★★☆☆ 3 Stars - Average</option>
                            <option value="2">★★☆☆☆ 2 Stars - Below Expectations</option>
                            <option value="1">★☆☆☆☆ 1 Star - Poor</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="font-size: 12px; font-weight: 700; color: #475569; display: block; margin-bottom: 6px;">Your Feedback</label>
                        <textarea name="comment" class="form-control" rows="2" placeholder="Tell us about the technician's punctuality and quality of work..." style="border-radius: 10px; font-size: 13px;"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm" style="width: 100%; border-radius: 10px; padding: 9px; font-weight: 700;">
                        Submit Review
                    </button>
                </form>
            @endif
        </div>
    @endif

    <!-- Activity Status Logs -->
    @if($booking->statusLogs->isNotEmpty())
        <div class="card" style="background: #FFFFFF; border-radius: 18px; border: 1.5px solid #E2E8F0; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);">
            <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 12px 0;">Activity Timeline</h3>
            
            <div style="display: flex; flex-direction: column; gap: 10px;">
                @foreach($booking->statusLogs as $log)
                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                        <div style="width: 8px; height: 8px; border-radius: 50%; background: #0D5CA8; margin-top: 5px;"></div>
                        <div style="flex: 1;">
                            <div style="font-size: 12.5px; font-weight: 700; color: #0A2540;">
                                {{ ucfirst(str_replace('_', ' ', $log->to_status)) }}
                            </div>
                            @if($log->notes)
                                <div style="font-size: 12px; color: #64748B;">{{ $log->notes }}</div>
                            @endif
                            <div style="font-size: 11px; color: #94A3B8;">{{ $log->created_at->format('d M, h:i A') }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Cancel Booking Option (if eligible) -->
    @if($booking->canBeCancelled())
        <div class="card" style="background: #FFFDFD; border-radius: 18px; border: 1.5px solid #FECACA; padding: 16px; margin-bottom: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <h3 style="font-size: 14px; font-weight: 800; color: #B91C1C; margin: 0;">Cancel Service</h3>
                <span style="font-size: 11px; color: #166534; font-weight: 700; background: #DCFCE7; padding: 2px 8px; border-radius: 9999px;">Free Cancellation</span>
            </div>
            <p style="font-size: 12px; color: #64748B; margin: 0 0 10px 0; line-height: 1.35;">
                Need to cancel or reschedule? Any payment already made will be immediately refunded to your wallet.
            </p>

            <form action="{{ route('customer.bookings.cancel', $booking->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                @csrf
                <div style="display: flex; gap: 8px;">
                    <input type="text" name="reason" class="form-control" placeholder="Reason for cancelling..." required style="border-radius: 10px; font-size: 12.5px;">
                    <button type="submit" class="btn btn-danger btn-sm" style="white-space: nowrap; border-radius: 10px; font-weight: 700; padding: 7px 14px;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    @endif

</div>

<style>
@keyframes pulseDot {
    0% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.3); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.8; }
}
</style>
@endsection
