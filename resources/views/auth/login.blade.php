@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 480px; margin: 40px auto; box-sizing: border-box;">
    <div class="card" style="padding: 30px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <h1 style="font-size: 24px; font-weight: 800; color: var(--primary);">Welcome to Sakhi Sevak</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Sign in to your account</p>
        </div>

        @if (session('info'))
            <div style="background: #EFF6FF; border: 1.5px solid #93C5FD; color: #1E40AF; padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600; text-align: center;">
                ℹ️ {{ session('info') }}
            </div>
        @endif

        @if (session('status'))
            <div style="background: #ECFDF5; border: 1.5px solid #6EE7B7; color: #065F46; padding: 12px 16px; border-radius: 12px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600; text-align: center;">
                ✓ {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', request('email')) }}" required autofocus placeholder="name@domain.com">
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" value="{{ request('password') }}" required placeholder="••••••••">
            </div>

            <div class="form-group" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text-muted); cursor: pointer;">
                    <input type="checkbox" name="remember" {{ request('autologin') ? 'checked' : '' }}> Remember me
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="padding: 12px;">Sign In</button>
        </form>

        @if(request('autologin'))
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                document.querySelector('form').submit();
            });
        </script>
        @endif

        <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border); text-align: center; font-size: 13px; color: var(--text-muted);">
            Don't have an account? <a href="{{ route('register') }}" style="color: var(--primary); font-weight: 600; text-decoration: none;">Create one now</a>
        </div>

        <div style="margin-top: 20px; background: #f8fafc; border: 1px solid var(--border); padding: 12px; border-radius: var(--radius-sm); font-size: 12px;">
            <strong style="color: var(--text-muted); display: block; margin-bottom: 8px;">Quick One-Tap Demo Sign In:</strong>
            <div style="display: flex; gap: 8px;">
                <form action="{{ route('login') }}" method="POST" style="flex: 1; margin: 0;">
                    @csrf
                    <input type="hidden" name="email" value="{{ \App\Models\User::where('role', 'customer')->value('email') ?? 'customer@aajivika.com' }}">
                    <input type="hidden" name="password" value="password">
                    <button type="submit" id="tap-customer-btn" style="width: 100%; padding: 10px 4px; background: #0D5CA8; color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;">Customer</button>
                </form>

                <form action="{{ route('login') }}" method="POST" style="flex: 1; margin: 0;">
                    @csrf
                    <input type="hidden" name="email" value="{{ \App\Models\User::where('role', 'provider')->value('email') ?? 'provider@aajivika.com' }}">
                    <input type="hidden" name="password" value="password">
                    <button type="submit" id="tap-provider-btn" style="width: 100%; padding: 10px 4px; background: #10B981; color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;">Provider</button>
                </form>

                <form action="{{ route('login') }}" method="POST" style="flex: 1; margin: 0;">
                    @csrf
                    <input type="hidden" name="email" value="{{ \App\Models\User::where('role', 'admin')->value('email') ?? 'admin@aajivika.com' }}">
                    <input type="hidden" name="password" value="password">
                    <button type="submit" id="tap-admin-btn" style="width: 100%; padding: 10px 4px; background: #64748B; color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 12px; cursor: pointer;">Admin</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
