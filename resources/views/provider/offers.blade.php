@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Incoming Service Offers</h1>
        <p class="page-subtitle">Accept jobs before the 15-minute countdown expires to claim the booking</p>
    </div>
</div>

@if($offers->isEmpty())
    <div class="card" style="text-align: center; padding: 48px; color: var(--text-muted);">
        <div style="font-size: 36px; margin-bottom: 8px;">📡</div>
        <h2 style="font-size: 18px; font-weight: 700; color: var(--text-main);">No active offers right now</h2>
        <p style="font-size: 13px; margin-top: 4px;">New incoming booking requests matching your skills will appear here automatically.</p>
    </div>
@else
    <div style="display: flex; flex-direction: column; gap: 16px;">
        @foreach($offers as $offer)
            <div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; border-left: 4px solid #3b82f6;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                        <span class="badge badge-offer_sent">Incoming Offer</span>
                        <span style="font-size: 12px; color: #b45309; font-weight: 600;">⏳ Expires in {{ $offer->expires_at->diffForHumans(null, true) }}</span>
                    </div>

                    <h3 style="font-size: 18px; font-weight: 800;">{{ $offer->booking->service->name }}</h3>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                        🕒 Scheduled: <strong>{{ $offer->booking->scheduled_at->format('d M Y @ h:i A') }}</strong> • 📍 {{ $offer->booking->address }}, {{ $offer->booking->city }}
                    </div>
                    <div style="font-size: 13px; color: var(--text-main); margin-top: 4px;">
                        👤 Customer: {{ $offer->booking->customer->name }}
                        @if($offer->booking->notes)
                            • <em style="color: var(--text-muted);">"{{ $offer->booking->notes }}"</em>
                        @endif
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                    <div style="text-align: right;">
                        <div style="font-size: 20px; font-weight: 800; color: #15803d;">+ ₹{{ number_format($offer->booking->total_amount * 0.85, 2) }}</div>
                        <span style="font-size: 11px; color: var(--text-muted);">Net Payout (Total: ₹{{ number_format($offer->booking->total_amount, 2) }})</span>
                    </div>

                    <div style="display: flex; gap: 8px;">
                        <form action="{{ route('provider.offers.accept', $offer->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm" style="padding: 10px 18px; font-weight: 700;">
                                ✓ Accept Job
                            </button>
                        </form>

                        <form action="{{ route('provider.offers.reject', $offer->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm" style="padding: 10px 14px;">
                                ✕ Decline
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div style="margin-top: 24px;">
        {{ $offers->links() }}
    </div>
@endif
@endsection
