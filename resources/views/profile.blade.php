@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0; padding: 0;">
    @auth
    <!-- Authenticated User Profile -->
    <div style="width: 100%; background: linear-gradient(180deg, #0D5CA8 0%, #0A4B82 100%); padding: 26px 18px 22px 18px; border-bottom-left-radius: 30px; border-bottom-right-radius: 30px; text-align: center; color: #FFFFFF; box-shadow: 0 6px 20px rgba(13, 91, 158, 0.18); box-sizing: border-box;">
        <div style="position: relative; width: 86px; height: 86px; margin: 0 auto 12px auto;">
            <div style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 3.5px solid #FFFFFF; box-shadow: 0 6px 16px rgba(0,0,0,0.22); background: #E2E8F0;">
                <img src="{{ auth()->user()->avatar ?? asset('images/app/user_avatar_hd.png') }}" alt="{{ auth()->user()->name }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
            <!-- Verified Status Badge -->
            <div style="position: absolute; bottom: 0; right: 0; width: 26px; height: 26px; background: #10B981; border: 2.5px solid #FFFFFF; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.2);" title="KYC Verified">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
        </div>

        <h1 style="font-size: 20px; font-weight: 800; color: #FFFFFF; margin: 0 0 4px 0; letter-spacing: -0.3px;">
            {{ auth()->user()->name }}
        </h1>

        <div style="display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 12.5px; color: rgba(255, 255, 255, 0.9); margin-bottom: 3px;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
            <span>{{ auth()->user()->phone ?? 'Phone not set' }}</span>
        </div>

        <div style="display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 12.5px; color: rgba(255, 255, 255, 0.8);">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
            <span>{{ auth()->user()->email }}</span>
        </div>

        <!-- Single Active Role Badge -->
        <div style="margin-top: 10px;">
            <span style="display: inline-flex; align-items: center; gap: 6px; background: rgba(255, 255, 255, 0.18); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 9999px; padding: 4px 14px; font-size: 11.5px; font-weight: 700; color: #FFFFFF;">
                <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ auth()->user()->isProvider() ? '#F5A623' : '#34D399' }};"></span>
                {{ auth()->user()->isProvider() ? 'Service Partner' : 'Customer' }}
            </span>
        </div>
    </div>

    <!-- Authenticated Menu List -->
    <div style="width: 100%; padding: 14px 14px 125px 14px; box-sizing: border-box;" class="max-w-md mx-auto">
        <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 3px 12px rgba(13, 92, 168, 0.04);">
            @if(auth()->user()->isProvider())
            <!-- Manage Service Listings (Partner / Provider Feature) -->
            <a href="{{ route('provider.services') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1.5px solid #EFF6FF; background: #F8FAFC; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                        </svg>
                    </div>
                    <div>
                        <span style="font-size: 14px; font-weight: 700; color: #0A2540; display: block;">Manage Service Listings</span>
                        <span style="font-size: 11.5px; color: #0D5CA8; font-weight: 600;">Configure services, custom pricing & skills</span>
                    </div>
                </div>
                <span style="color: #0D5CA8; font-size: 18px; font-weight: 700;">&rsaquo;</span>
            </a>
            @else
            <!-- Become a Service Partner -->
            <a href="{{ route('partner.register') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1.5px solid #EFF6FF; background: #F0F9FF; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #E0F2FE; display: flex; align-items: center; justify-content: center; color: #0284C7;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                    </div>
                    <div>
                        <span style="font-size: 14px; font-weight: 700; color: #0A2540; display: block;">Become a Service Partner</span>
                        <span style="font-size: 11.5px; color: #0284C7; font-weight: 600;">Apply via 3-Stage Partner Onboarding Portal</span>
                    </div>
                </div>
                <span style="color: #0284C7; font-size: 18px; font-weight: 700;">&rsaquo;</span>
            </a>
            @endif

            <!-- 1. Edit Profile -->
            <a href="{{ route('profile.edit') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Edit Profile</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 2. My Addresses -->
            <a href="{{ route('profile.addresses') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">My Addresses</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 3. My Bookings -->
            <a href="{{ auth()->user()->isProvider() ? route('provider.jobs') : route('customer.bookings') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">My Bookings</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 4. Saved Cards & Wallet / Earnings -->
            @php
                $walletRoute = route('customer.wallet');
                $walletLabel = 'Saved Cards &amp; Wallet';
                if (auth()->user()->isProvider()) {
                    $walletRoute = route('provider.earnings');
                    $walletLabel = 'My Earnings &amp; Wallet';
                } elseif (auth()->user()->isAdmin()) {
                    $walletRoute = route('admin.payments');
                    $walletLabel = 'Ledger &amp; Financials';
                }
            @endphp
            <a href="{{ $walletRoute }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">{!! $walletLabel !!}</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 5. Help & Support -->
            <a href="{{ route('help.support') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Help &amp; Support</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 6. About SakhiSevak -->
            <a href="{{ route('about') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9; transition: background 0.15s;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">About SakhiSevak</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <!-- 7. Sign Out Option -->
            <form action="{{ route('logout') }}" method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to sign out?');">
                @csrf
                <button type="submit" style="width: 100%; display: flex; align-items: center; justify-content: space-between; padding: 13px 16px; background: none; border: none; cursor: pointer; text-align: left;">
                    <div style="display: flex; align-items: center; gap: 14px;">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#EF4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span style="font-size: 14px; font-weight: 600; color: #EF4444;">Sign Out</span>
                    </div>
                    <span style="color: #FCA5A5; font-size: 18px; font-weight: 600;">&rsaquo;</span>
                </button>
            </form>
        </div>
    </div>
    @else
    <!-- Guest User (Not Signed In): Display Login Options & Hide Page Content -->
    <div style="width: 100%; background: linear-gradient(180deg, #0D5CA8 0%, #0A4B82 100%); padding: 28px 18px 24px 18px; border-bottom-left-radius: 30px; border-bottom-right-radius: 30px; text-align: center; color: #FFFFFF; box-shadow: 0 6px 20px rgba(13, 91, 158, 0.18); box-sizing: border-box;">
        <div style="width: 82px; height: 82px; border-radius: 50%; background: rgba(255, 255, 255, 0.16); border: 3px solid rgba(255, 255, 255, 0.35); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px auto; color: #FFFFFF; box-shadow: 0 4px 14px rgba(0,0,0,0.15);">
            <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        </div>

        <h1 style="font-size: 22px; font-weight: 800; color: #FFFFFF; margin: 0 0 6px 0; letter-spacing: -0.3px;">
            Welcome to Sakhi Sevak
        </h1>
        <p style="font-size: 13px; color: rgba(255, 255, 255, 0.88); margin: 0 auto; max-width: 320px; line-height: 1.45;">
            Sign in to access your profile, active bookings, wallet balance, and saved addresses.
        </p>
    </div>

    <!-- Guest Login Box Container -->
    <div style="width: 100%; padding: 20px 16px 125px 16px; box-sizing: border-box;" class="max-w-md mx-auto">
        <div style="background: #FFFFFF; border-radius: 24px; border: 1.5px solid #E2E8F0; padding: 24px 20px; box-shadow: 0 4px 18px rgba(13, 92, 168, 0.05); margin-bottom: 16px;">
            <h2 style="font-size: 17px; font-weight: 800; color: #0A2540; margin: 0 0 6px 0;">
                Account Access
            </h2>
            <p style="font-size: 12.5px; color: #64748B; margin: 0 0 18px 0; line-height: 1.45;">
                Please sign in with your email or mobile number to view and manage your profile details.
            </p>

            <a href="{{ route('login') }}" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 13px; background: #0D5CA8; color: #FFFFFF; border-radius: 14px; font-size: 14px; font-weight: 800; text-decoration: none; box-shadow: 0 4px 14px rgba(13, 92, 168, 0.25); box-sizing: border-box; margin-bottom: 10px;">
                Sign In to Your Account
            </a>

            <a href="{{ route('register') }}" style="display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 12px; background: #FFFFFF; color: #0D5CA8; border: 1.5px solid #0D5CA8; border-radius: 14px; font-size: 13.5px; font-weight: 700; text-decoration: none; box-sizing: border-box; margin-bottom: 18px;">
                New User? Create Account
            </a>

            <!-- Quick Demo Login -->
            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 14px; padding: 12px;">
                <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; text-align: center;">
                    Quick 1-Click Demo Login:
                </div>
                <div style="display: flex; gap: 8px;">
                    <form action="{{ route('login') }}" method="POST" style="flex: 1; margin: 0;">
                        @csrf
                        <input type="hidden" name="email" value="customer@sakhisevak.com">
                        <input type="hidden" name="password" value="password">
                        <button type="submit" style="width: 100%; padding: 9px 4px; background: #0D5CA8; color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;">Customer</button>
                    </form>
                    <form action="{{ route('login') }}" method="POST" style="flex: 1; margin: 0;">
                        @csrf
                        <input type="hidden" name="email" value="provider@sakhisevak.com">
                        <input type="hidden" name="password" value="password">
                        <button type="submit" style="width: 100%; padding: 9px 4px; background: #10B981; color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;">Provider</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Become a Partner Callout -->
        <a href="{{ route('partner.register') }}" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #EFF6FF; border: 1.5px solid #BFDBFE; border-radius: 20px; padding: 14px 16px; text-decoration: none; margin-bottom: 16px; box-shadow: 0 2px 8px rgba(13, 92, 168, 0.04);">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #DBEAFE; display: flex; align-items: center; justify-content: center; color: #1D4ED8;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                </div>
                <div>
                    <span style="font-size: 13.5px; font-weight: 800; color: #1E40AF; display: block;">Become a Service Partner</span>
                    <span style="font-size: 11.5px; color: #3B82F6; font-weight: 500;">Join our verified blue-collar technician network</span>
                </div>
            </div>
            <span style="color: #1D4ED8; font-size: 18px; font-weight: 700;">&rsaquo;</span>
        </a>

        <!-- Public Menu Options -->
        <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <a href="{{ route('help.support') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Help &amp; Support</span>
                </div>
                <span style="color: #94A3B8; font-size: 18px; font-weight: 600;">&rsaquo;</span>
            </a>

            <a href="{{ route('about') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; text-decoration: none;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">About SakhiSevak</span>
                </div>
                <span style="font-size: 11px; color: #94A3B8; font-weight: 600;">v1.0.0</span>
            </a>
        </div>
    </div>
    @endauth
</div>
@endsection
