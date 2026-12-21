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
            My Addresses
        </h1>

        <div style="width: 38px;"></div> <!-- Spacer -->
    </div>

    @if (session('success'))
        <div style="background: #ECFDF5; border: 1.5px solid #6EE7B7; color: #065F46; padding: 12px 16px; border-radius: 14px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;">
            ✓ {{ session('success') }}
        </div>
    @endif

    <!-- Saved Primary Address Card -->
    <div style="background: #FFFFFF; border-radius: 20px; border: 2px solid #0D5CA8; padding: 20px 18px; margin-bottom: 20px; box-shadow: 0 4px 16px rgba(13, 92, 168, 0.08); position: relative;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 32px; height: 32px; border-radius: 8px; background: #EFF6FF; display: flex; align-items: center; justify-content: center; color: #0D5CA8;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </div>
                <span style="font-size: 15px; font-weight: 800; color: #0A2540;">Home</span>
            </div>
            <span style="background: #10B981; color: #FFFFFF; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 9999px; letter-spacing: 0.3px;">PRIMARY</span>
        </div>

        <div style="font-size: 14px; font-weight: 700; color: #0A2540; margin-bottom: 4px;">{{ $user->name ?? 'Ankit Modi' }}</div>
        <div style="font-size: 13.5px; color: #475569; line-height: 1.5; margin-bottom: 8px;">
            {{ $user->address ?? 'A-302, Shree Residency, Vijay Nagar' }}
        </div>
        <div style="font-size: 13px; color: #64748B; font-weight: 600;">
            {{ $user->city ?? 'Ahmedabad' }}, {{ $user->state ?? 'Gujarat' }} - {{ $user->pincode ?? '380015' }}
        </div>
        <div style="font-size: 12.5px; color: #0D5CA8; font-weight: 700; margin-top: 8px;">
            📞 {{ $user->phone ?? '+91 93205 49621' }}
        </div>
    </div>

    <!-- Update / Manage Address Form -->
    <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #E2E8F0; padding: 20px 18px; margin-bottom: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
        <h3 style="font-size: 15px; font-weight: 800; color: #0A2540; margin: 0 0 14px 0;">
            Update Delivery Address
        </h3>

        <form action="{{ route('profile.addresses.update') }}" method="POST">
            @csrf

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">Street Address / House No. / Society</label>
                <textarea name="address" rows="3" required style="width: 100%; padding: 12px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 13.5px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">{{ old('address', $user->address ?? 'A-302, Shree Residency, Vijay Nagar') }}</textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">City</label>
                    <input type="text" name="city" value="{{ old('city', $user->city ?? 'Ahmedabad') }}" required style="width: 100%; padding: 11px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 13.5px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
                </div>
                <div>
                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">State</label>
                    <input type="text" name="state" value="{{ old('state', $user->state ?? 'Gujarat') }}" required style="width: 100%; padding: 11px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 13.5px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
                </div>
            </div>

            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 6px;">Postal Pincode</label>
                <input type="text" name="pincode" value="{{ old('pincode', $user->pincode ?? '380015') }}" required style="width: 100%; padding: 11px 14px; border: 1.5px solid #CBD5E1; border-radius: 12px; font-size: 13.5px; color: #0A2540; box-sizing: border-box; outline: none; font-family: inherit;">
            </div>

            <button type="submit" style="display: block; width: 100%; padding: 14px 20px; background: #0D5CA8; color: #FFFFFF; font-size: 15px; font-weight: 800; border: none; border-radius: 9999px; cursor: pointer; box-shadow: 0 4px 14px rgba(13, 92, 168, 0.25); text-align: center;">
                Save Address
            </button>
        </form>
    </div>
</div>
@endsection
