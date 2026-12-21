@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 580px; margin: 40px auto; text-align: center;">
    <div class="card" style="padding: 36px 24px;">
        <div style="width: 64px; height: 64px; background: #dcfce7; color: #16a34a; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; font-size: 32px;">
            ✓
        </div>

        <h1 style="font-size: 24px; font-weight: 800; color: #15803d; margin-bottom: 8px;">{{ $title ?? 'Payment Successful!' }}</h1>
        <p style="font-size: 15px; color: var(--text-muted); margin-bottom: 24px;">{{ $message }}</p>

        @if(isset($transactionId))
            <div style="background: #f8fafc; border: 1px solid var(--border); padding: 12px; border-radius: var(--radius-sm); margin-bottom: 24px; font-size: 13px;">
                <span style="color: var(--text-muted);">Transaction Ref:</span> <strong>{{ $transactionId }}</strong>
            </div>
        @endif

        <a href="{{ $redirectUrl ?? route('customer.dashboard') }}" class="btn btn-primary btn-block" style="padding: 12px; font-size: 15px;">
            {{ $redirectText ?? 'Continue to Dashboard' }}
        </a>
    </div>
</div>
@endsection
