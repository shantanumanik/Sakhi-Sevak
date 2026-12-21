@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 480px; margin: 0 auto; padding: 12px 16px 85px 16px; box-sizing: border-box;">
    <!-- Top Header with Back Navigation -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; padding: 4px 0;">
        <a href="{{ route('profile') }}" style="display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #F1F5F9; color: #0A2540; text-decoration: none;" title="Back to Profile">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
        </a>

        <h1 style="font-size: 19px; font-weight: 800; color: #0A2540; margin: 0; text-align: center; flex: 1;">
            Edit Profile
        </h1>

        <div style="width: 38px;"></div> <!-- Spacer -->
    </div>

    @if (session('success'))
        <div style="background: #ECFDF5; border: 1.5px solid #6EE7B7; color: #065F46; padding: 12px 16px; border-radius: 14px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background: #FEF2F2; border: 1.5px solid #FCA5A5; color: #991B1B; padding: 12px 16px; border-radius: 14px; margin-bottom: 18px; font-size: 13px;">
            <div style="font-weight: 700; margin-bottom: 4px;">⚠️ Please check the following:</div>
            <ul style="margin: 0; padding-left: 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Profile Avatar Preview -->
    <div style="text-align: center; margin-bottom: 24px;">
        <div style="position: relative; width: 92px; height: 92px; margin: 0 auto 10px auto;">
            <div style="width: 100%; height: 100%; border-radius: 50%; overflow: hidden; border: 3px solid #0D5CA8; box-shadow: 0 4px 14px rgba(13, 92, 168, 0.15); background: #E2E8F0;">
                <img src="{{ asset('images/app/user_avatar_hd.png') }}" alt="{{ $user->name ?? 'User Avatar' }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
            </div>
            <div style="position: absolute; bottom: 0; right: 0; width: 28px; height: 28px; background: #0D5CA8; border: 2px solid #FFFFFF; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;" title="Change Photo">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                    <circle cx="12" cy="13" r="4"></circle>
                </svg>
            </div>
        </div>
        <div style="font-size: 12px; font-weight: 600; color: #64748B;">Tap photo to update profile picture</div>
    </div>

    <!-- Edit Profile Form -->
    <form action="{{ route('profile.update') }}" method="POST">
        @csrf

        <div style="background: #FFFFFF; border-radius: 18px; border: 1px solid #E2E8F0; padding: 18px 16px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
            <!-- Full Name -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">Full Name</label>
                <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
            </div>

            <!-- Phone Number -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
            </div>

            <!-- Email Address (Read-Only) -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">Email Address</label>
                <input type="email" value="{{ $user->email ?? 'ankit@gmail.com' }}" disabled style="width: 100%; padding: 12px 14px; border: 1.5px solid #E2E8F0; background: #F8FAFC; border-radius: 12px; font-size: 14px; color: #64748B; box-sizing: border-box; outline: none; font-family: inherit;">
                <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Email is linked to your account authentication and cannot be changed.</div>
            </div>

            <!-- Street Address -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">Primary Address</label>
                <textarea name="address" rows="3" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit; resize: vertical;">{{ old('address', $user->address ?? '') }}</textarea>
            </div>

            <!-- City & State -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">City</label>
                    <input type="text" name="city" value="{{ old('city', $user->city ?? 'Ahmedabad') }}" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">State</label>
                    <input type="text" name="state" value="{{ old('state', $user->state ?? 'Gujarat') }}" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
                </div>
            </div>

            <!-- Pincode -->
            <div>
                <label style="display: block; font-size: 13px; font-weight: 700; color: #0A2540; margin-bottom: 6px;">Postal Pincode</label>
                <input type="text" name="pincode" value="{{ old('pincode', $user->pincode ?? '380015') }}" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 14px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
            </div>
        </div>

        <button type="submit" style="display: block; width: 100%; padding: 15px 20px; background: #F5A623; color: #0A2540; font-size: 15.5px; font-weight: 800; border: none; border-radius: 9999px; cursor: pointer; box-shadow: 0 4px 14px rgba(245, 166, 35, 0.35); text-align: center;">
            Save Changes
        </button>
    </form>
</div>
@endsection
