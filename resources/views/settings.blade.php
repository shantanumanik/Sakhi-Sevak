@extends('layouts.app')

@section('content')
<div class="container" style="max-width: 480px; margin: 0 auto; padding: 12px 16px 80px 16px;">
    <!-- Top App Navigation Header (Matching Screen 11) -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding: 4px 0;">
        <a href="javascript:history.back()" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none; color: #0A2540;" title="Back">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            Settings
        </h1>

        <div style="width: 36px;"></div> <!-- Spacer -->
    </div>

    <!-- Section 1: Account (Matching Screen 11) -->
    <div style="margin-bottom: 24px;">
        <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 10px 4px;">Account</h3>

        <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <!-- Edit Profile -->
            <a href="{{ route('profile.edit') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Edit Profile</span>
                </div>
                <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
            </a>

            <!-- Change Password -->
            <a href="#change-password" onclick="alert('Password change dialog'); return false;" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Change Password</span>
                </div>
                <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
            </a>

            <!-- Notifications Toggle -->
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Notifications</span>
                </div>
                <!-- Toggle switch (active blue) -->
                <div onclick="this.classList.toggle('active')" style="width: 44px; height: 26px; border-radius: 9999px; background: #0D5CA8; position: relative; cursor: pointer; transition: background 0.2s;">
                    <div style="width: 20px; height: 20px; border-radius: 50%; background: #FFFFFF; position: absolute; top: 3px; right: 3px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);"></div>
                </div>
            </div>

            <!-- Language -->
            <a href="#language" onclick="alert('Language selection: English'); return false;" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Language</span>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 13.5px; color: #64748B;">English</span>
                    <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
                </div>
            </a>
        </div>
    </div>

    <!-- Section 2: Preferences (Matching Screen 11) -->
    <div style="margin-bottom: 24px;">
        <h3 style="font-size: 14px; font-weight: 800; color: #0A2540; margin: 0 0 10px 4px;">Preferences</h3>

        <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.03);">
            <!-- Service Preferences -->
            <a href="#service-preferences" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Service Preferences</span>
                </div>
                <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
            </a>

            <!-- Location -->
            <a href="{{ route('profile.addresses') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Location</span>
                </div>
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 13.5px; color: #64748B;">Ahmedabad</span>
                    <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
                </div>
            </a>

            <!-- Payment Methods -->
            <a href="{{ route('customer.wallet') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none; border-bottom: 1px solid #F1F5F9;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Payment Methods</span>
                </div>
                <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
            </a>

            <!-- Help & Support -->
            <a href="{{ route('help.support') }}" style="display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; text-decoration: none;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span style="font-size: 14px; font-weight: 600; color: #0A2540;">Help &amp; Support</span>
                </div>
                <span style="color: #CBD5E1; font-size: 18px;">&rsaquo;</span>
            </a>
        </div>
    </div>

    <!-- Section 3: Log Out (Matching Screen 11 Red Text Card) -->
    <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #FEE2E2; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
        <form action="{{ route('logout') }}" method="POST" id="logout-form" style="margin: 0;">
            @csrf
            <button type="submit" style="width: 100%; display: flex; align-items: center; gap: 14px; padding: 16px 18px; background: none; border: none; cursor: pointer; text-align: left;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span style="font-size: 14.5px; font-weight: 700; color: #DC2626;">Log Out</span>
            </button>
        </form>
    </div>
</div>
@endsection
