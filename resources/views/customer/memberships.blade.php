@extends('layouts.app')

@section('content')
<div class="page-header" style="text-align: center; width: 100%; max-width: 100%; margin: 0 auto 30px;">
    <h1 class="page-title" style="font-size: 28px;">Sakhi Sevak Plus Memberships</h1>
    <p class="page-subtitle" style="font-size: 15px;">Unlock exclusive flat discounts on every service booking, priority emergency technician dispatch, and zero cancellation charges.</p>
</div>

@if($user->hasActiveMembership())
    <div class="card" style="width: 100%; max-width: 100%; margin: 0 auto 32px; background: #f0fdf4; border: 2px solid #86efac; text-align: center; padding: 24px;">
        <div style="font-size: 32px; margin-bottom: 8px;">👑</div>
        <h2 style="font-size: 20px; font-weight: 800; color: #166534;">You are a proud {{ $user->membershipPlan->name }} Member!</h2>
        <p style="font-size: 14px; color: #15803d; margin: 6px 0 16px;">
            Enjoy <strong>{{ $user->membershipPlan->discount_percentage }}% flat discount</strong> on every service. Your membership is active until <strong>{{ $user->membership_expires_at->format('d M Y') }}</strong>.
        </p>
        <a href="{{ route('customer.services') }}" class="btn btn-primary btn-sm">Book Services with Discount</a>
    </div>
@endif

<div class="grid-3" style="width: 100%; max-width: 100%; margin: 0 auto 40px;">
    @foreach($plans as $plan)
        <div class="card" style="display: flex; flex-direction: column; justify-content: space-between; position: relative; {{ $plan->badge === 'Gold' ? 'border: 2px solid var(--primary); transform: scale(1.02);' : '' }}">
            @if($plan->badge === 'Gold')
                <div style="position: absolute; top: -12px; left: 50%; transform: translateX(-50%); background: var(--primary); color: #fff; font-size: 11px; font-weight: 800; padding: 2px 12px; border-radius: 20px; text-transform: uppercase;">
                    Most Popular
                </div>
            @endif

            <div>
                <div style="margin-bottom: 12px; text-align: center;">
                    <span class="badge" style="background: #eff6ff; color: var(--primary); font-size: 12px;">{{ $plan->badge ?? 'Plan' }}</span>
                    <h3 style="font-size: 20px; font-weight: 800; margin-top: 8px;">{{ $plan->name }}</h3>
                    <p style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $plan->description }}</p>
                </div>

                <div style="text-align: center; margin: 16px 0; padding: 12px 0; border-top: 1px dashed var(--border); border-bottom: 1px dashed var(--border);">
                    <div style="font-size: 32px; font-weight: 800; color: var(--primary);">₹{{ number_format($plan->price, 0) }}</div>
                    <div style="font-size: 12px; color: var(--text-muted);">for {{ $plan->duration_days }} days duration</div>
                </div>

                <ul style="list-style: none; font-size: 13px; margin-bottom: 24px;">
                    <li style="margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                        <span style="color: #16a34a; font-weight: 800;">✓</span>
                        <span><strong>{{ $plan->discount_percentage }}% Off</strong> on all services</span>
                    </li>
                    @if($plan->perks)
                        @foreach($plan->perks as $perk)
                            <li style="margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                                <span style="color: #16a34a; font-weight: 800;">✓</span>
                                <span>{{ $perk }}</span>
                            </li>
                        @endforeach
                    @endif
                </ul>
            </div>

            <div>
                <a href="{{ route('payments.checkout', ['type' => 'membership', 'id' => $plan->id]) }}" class="btn {{ $plan->badge === 'Gold' ? 'btn-primary' : 'btn-secondary' }} btn-block" style="padding: 12px;">
                    Subscribe with Razorpay
                </a>
            </div>
        </div>
    @endforeach
</div>
@endsection
