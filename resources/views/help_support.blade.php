@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 480px; margin: 0 auto; padding: 12px 16px 85px 16px; box-sizing: border-box;">
    <!-- Top Header with Back Navigation -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; padding: 4px 0;">
        <a href="{{ route('profile') }}" style="display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #F1F5F9; color: #0A2540; text-decoration: none;" title="Back">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            Help &amp; Support
        </h1>

        <div style="width: 38px;"></div> <!-- Spacer -->
    </div>

    <!-- Quick Contact Cards -->
    <div style="margin-bottom: 24px;">
        <h3 style="font-size: 14.5px; font-weight: 800; color: #0A2540; margin: 0 0 12px 2px;">
            Direct Helpdesk
        </h3>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
            <!-- Call Support -->
            <a href="tel:+919320549621" style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 16px; text-decoration: none; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.02); transition: transform 0.15s;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8; margin-bottom: 10px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                    </svg>
                </div>
                <span style="font-size: 14px; font-weight: 700; color: #0A2540; margin-bottom: 2px;">Call Helpline</span>
                <span style="font-size: 11px; color: #64748B;">8 AM - 10 PM Everyday</span>
            </a>

            <!-- WhatsApp Support -->
            <a href="https://wa.me/919320549621" target="_blank" style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 16px; text-decoration: none; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.02); transition: transform 0.15s;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #ECFDF5; display: flex; align-items: center; justify-content: center; color: #10B981; margin-bottom: 10px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                    </svg>
                </div>
                <span style="font-size: 14px; font-weight: 700; color: #0A2540; margin-bottom: 2px;">WhatsApp Chat</span>
                <span style="font-size: 11px; color: #10B981; font-weight: 600;">Instant Response</span>
            </a>
        </div>
    </div>

    <!-- Email Contact Card -->
    <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 16px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 40px; height: 40px; border-radius: 50%; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
            </div>
            <div>
                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540;">Email Care Team</div>
                <div style="font-size: 12px; color: #64748B;">support@sakhisevak.com</div>
            </div>
        </div>
        <a href="mailto:support@sakhisevak.com" style="background: #0D5CA8; color: #FFFFFF; font-size: 12px; font-weight: 700; padding: 8px 14px; border-radius: 9999px; text-decoration: none;">Write</a>
    </div>

    <!-- FAQ Accordion -->
    <div style="margin-bottom: 24px;">
        <h3 style="font-size: 14.5px; font-weight: 800; color: #0A2540; margin: 0 0 12px 2px;">
            Frequently Asked Questions
        </h3>

        <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
            <!-- Q1 -->
            <details style="border-bottom: 1px solid #F1F5F9; padding: 14px 16px; cursor: pointer;">
                <summary style="font-size: 13.5px; font-weight: 700; color: #0A2540; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>How do I book a service?</span>
                    <span style="color: #0D5CA8; font-weight: 800; font-size: 16px;">+</span>
                </summary>
                <div style="font-size: 13px; color: #475569; line-height: 1.5; margin-top: 10px; padding-left: 2px;">
                    Select your required home service from our catalog, pick your preferred date and time slot, enter your delivery address, and click Continue to confirm.
                </div>
            </details>

            <!-- Q2 -->
            <details style="border-bottom: 1px solid #F1F5F9; padding: 14px 16px; cursor: pointer;">
                <summary style="font-size: 13.5px; font-weight: 700; color: #0A2540; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>What is the 4-digit Start OTP?</span>
                    <span style="color: #0D5CA8; font-weight: 800; font-size: 16px;">+</span>
                </summary>
                <div style="font-size: 13px; color: #475569; line-height: 1.5; margin-top: 10px; padding-left: 2px;">
                    For your safety and proof of service commencement, your technician will ask for your unique 4-digit Start OTP when arriving at your doorstep before starting the work.
                </div>
            </details>

            <!-- Q3 -->
            <details style="border-bottom: 1px solid #F1F5F9; padding: 14px 16px; cursor: pointer;">
                <summary style="font-size: 13.5px; font-weight: 700; color: #0A2540; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>How do cancellations &amp; refunds work?</span>
                    <span style="color: #0D5CA8; font-weight: 800; font-size: 16px;">+</span>
                </summary>
                <div style="font-size: 13px; color: #475569; line-height: 1.5; margin-top: 10px; padding-left: 2px;">
                    You can cancel a booking any time prior to job start from the "My Bookings" screen. Paid amounts are credited back immediately into your Sakhi Sevak Wallet or original payment method.
                </div>
            </details>

            <!-- Q4 -->
            <details style="padding: 14px 16px; cursor: pointer;">
                <summary style="font-size: 13.5px; font-weight: 700; color: #0A2540; list-style: none; display: flex; justify-content: space-between; align-items: center;">
                    <span>What is the Sakhi Sevak Guarantee?</span>
                    <span style="color: #0D5CA8; font-weight: 800; font-size: 16px;">+</span>
                </summary>
                <div style="font-size: 13px; color: #475569; line-height: 1.5; margin-top: 10px; padding-left: 2px;">
                    All services are delivered by KYC background-verified professionals and include our 30-day service guarantee with free rework in case of dissatisfaction.
                </div>
            </details>
        </div>
    </div>
</div>
@endsection
