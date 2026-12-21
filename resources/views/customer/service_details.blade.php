@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 100%; margin: 0 auto;">
    <div style="margin-bottom: 16px;">
        <a href="{{ route('customer.services') }}" style="color: var(--text-muted); text-decoration: none; font-size: 13px;">&larr; Back to Services</a>
    </div>

    <div class="card" style="padding: 28px; margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
            <div>
                <span class="badge" style="background: #e0f2fe; color: #0369a1; margin-bottom: 6px;">{{ $service->category->name }}</span>
                <h1 style="font-size: 24px; font-weight: 800; color: var(--text-main);">{{ $service->name }}</h1>
            </div>
            <div style="text-align: right;">
                @if($service->discount_price && $service->discount_price < $service->price)
                    <div style="font-size: 26px; font-weight: 800; color: var(--primary);">₹{{ number_format($service->discount_price, 2) }}</div>
                    <div style="font-size: 14px; color: var(--text-muted); text-decoration: line-through;">Original: ₹{{ number_format($service->price, 2) }}</div>
                @else
                    <div style="font-size: 26px; font-weight: 800; color: var(--primary);">₹{{ number_format($service->price, 2) }}</div>
                @endif
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Duration: ~{{ $service->duration_minutes }} minutes</div>
            </div>
        </div>

        <div style="background: #f8fafc; padding: 16px; border-radius: var(--radius-sm); margin-bottom: 20px;">
            <h3 style="font-size: 15px; font-weight: 700; margin-bottom: 8px;">About this Service:</h3>
            <p style="font-size: 14px; color: var(--text-main); line-height: 1.6;">
                {{ $service->description }}
            </p>
        </div>

        @if($membershipDiscount > 0)
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <span>⭐</span>
                <div>
                    <strong>Member Benefit Applied:</strong> As an active member, you will get an additional <strong>{{ $membershipDiscount }}% discount</strong> at checkout!
                </div>
            </div>
        @endif

        <div style="display: flex; gap: 12px;">
            <a href="{{ route('customer.book', $service->id) }}" class="btn btn-primary" style="flex: 2; padding: 14px; font-size: 16px;">
                Book This Service Now
            </a>
            <a href="{{ route('customer.services') }}" class="btn btn-secondary" style="flex: 1; padding: 14px;">
                Browse Other
            </a>
        </div>
    </div>
</div>
@endsection
