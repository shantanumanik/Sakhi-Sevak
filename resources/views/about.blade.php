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
            About SakhiSevak
        </h1>

        <div style="width: 38px;"></div> <!-- Spacer -->
    </div>

    <!-- Hero Mission Card -->
    <div style="background: linear-gradient(135deg, #0D5CA8 0%, #0A3B6E 100%); border-radius: 24px; padding: 26px 20px; color: #FFFFFF; text-align: center; margin-bottom: 22px; box-shadow: 0 6px 20px rgba(13, 92, 168, 0.18);">
        <div style="display: inline-flex; align-items: center; justify-content: center; width: 60px; height: 60px; border-radius: 18px; background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(8px); margin-bottom: 14px; border: 1.5px solid rgba(255, 255, 255, 0.25);">
            <svg width="34" height="34" viewBox="0 0 40 40" fill="none">
                <circle cx="20" cy="20" r="19" stroke="#F5A623" stroke-width="2.5" />
                <path d="M12 25C12 20 15 17 20 17C25 17 28 20 28 25" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="20" cy="11.5" r="4.5" fill="#F5A623"/>
            </svg>
        </div>

        <h2 style="font-size: 20px; font-weight: 800; color: #FFFFFF; margin: 0 0 8px 0; letter-spacing: -0.3px;">
            Sakhi Sevak
        </h2>

        <p style="font-size: 13.5px; color: rgba(255, 255, 255, 0.9); line-height: 1.55; margin: 0; max-width: 340px; margin: 0 auto;">
            Empowering women micro-entrepreneurs and skilled artisans across India while providing reliable, certified, high-quality home services to every doorstep.
        </p>
    </div>

    <!-- 4 Value Pillars -->
    <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E2E8F0; padding: 18px; margin-bottom: 22px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
        <h3 style="font-size: 14.5px; font-weight: 800; color: #0A2540; margin: 0 0 14px 0;">Our Promise to You</h3>

        <!-- Pillar 1 -->
        <div style="display: flex; gap: 14px; margin-bottom: 14px; align-items: flex-start;">
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8; flex-shrink: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
            </div>
            <div>
                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540;">100% KYC Verified Professionals</div>
                <div style="font-size: 12.5px; color: #64748B; margin-top: 2px;">Aadhaar &amp; police verified skilled service technicians.</div>
            </div>
        </div>

        <!-- Pillar 2 -->
        <div style="display: flex; gap: 14px; margin-bottom: 14px; align-items: flex-start;">
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #ECFDF5; display: flex; align-items: center; justify-content: center; color: #10B981; flex-shrink: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
            </div>
            <div>
                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540;">Standardized &amp; Transparent Pricing</div>
                <div style="font-size: 12.5px; color: #64748B; margin-top: 2px;">Fixed rate cards, no hidden charges, and honest estimates.</div>
            </div>
        </div>

        <!-- Pillar 3 -->
        <div style="display: flex; gap: 14px; align-items: flex-start;">
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #FEF3C7; display: flex; align-items: center; justify-content: center; color: #D97706; flex-shrink: 0;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
            </div>
            <div>
                <div style="font-size: 13.5px; font-weight: 700; color: #0A2540;">30-Day Service Guarantee</div>
                <div style="font-size: 12.5px; color: #64748B; margin-top: 2px;">Full rework protection and dedicated escalation desk.</div>
            </div>
        </div>
    </div>

    <!-- App Info & Version -->
    <div style="text-align: center; padding: 16px 0; color: #94A3B8; font-size: 12px;">
        <div style="font-weight: 700; color: #64748B; margin-bottom: 4px;">SakhiSevak App for Android &amp; Web</div>
        <div>Version 2.4.0 (Build 2026.10)</div>
        <div style="margin-top: 8px;">
            <a href="{{ route('home') }}" style="color: #0D5CA8; text-decoration: none; font-weight: 600;">Terms of Service</a> &bull;
            <a href="{{ route('home') }}" style="color: #0D5CA8; text-decoration: none; font-weight: 600;">Privacy Policy</a>
        </div>
    </div>
</div>
@endsection
