@extends('layouts.app')

@section('content')
<div class="page-header" style="flex-wrap: wrap; gap: 10px;">
    <div>
        <h1 class="page-title">Technician Dashboard 🔧</h1>
        <p class="page-subtitle">Welcome, {{ $user->name }} | Skills: {{ implode(', ', (array) ($user->skills ?? ['General'])) }}</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="{{ route('provider.services') }}" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <span>🛠️</span>
            <span>My Services ({{ $servicesCount ?? 0 }})</span>
        </a>
        <a href="{{ route('provider.offers') }}" class="btn btn-primary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700;">
            <span>⚡</span>
            <span>Incoming Offers ({{ $pendingOffersCount }})</span>
        </a>
    </div>
</div>

@if($user->kyc_status === 'pending')
    <div class="alert alert-warning">
        <span>⚠️</span>
        <div style="flex: 1;">
            <strong>KYC Verification Under Review:</strong> Your profile is currently being reviewed by admin. Please ensure you have uploaded clear Aadhaar/PAN cards to receive booking leads.
        </div>
        <a href="{{ route('provider.kyc') }}" class="btn btn-secondary btn-sm">Check KYC</a>
    </div>
@elseif($user->kyc_status === 'rejected')
    <div class="alert alert-danger">
        <span>❌</span>
        <div style="flex: 1;">
            <strong>KYC Rejected:</strong> {{ $user->kyc_rejection_reason ?? 'Please re-upload valid identification documents.' }}
        </div>
        <a href="{{ route('provider.kyc') }}" class="btn btn-danger btn-sm">Re-upload Documents</a>
    </div>
@endif

<!-- Stat Cards -->
<div class="grid-4" style="margin-bottom: 28px;">
    <div class="card stat-card">
        <div class="stat-icon" style="background: #e0f2fe; color: #0284c7;">⚡</div>
        <div>
            <div class="stat-val">{{ $pendingOffersCount }}</div>
            <div class="stat-label">Pending Offers</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #fed7aa; color: #ea580c;">⏳</div>
        <div>
            <div class="stat-val">{{ $activeJobs->count() }}</div>
            <div class="stat-label">Active Jobs</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #dcfce7; color: #16a34a;">💰</div>
        <div>
            <div class="stat-val">₹{{ number_format($user->wallet_balance, 2) }}</div>
            <div class="stat-label">Wallet Balance</div>
        </div>
    </div>
    <div class="card stat-card">
        <div class="stat-icon" style="background: #fef3c7; color: #d97706;">⭐</div>
        <div>
            <div class="stat-val">{{ number_format($rating, 1) }} / 5</div>
            <div class="stat-label">Provider Rating</div>
        </div>
    </div>
</div>

<!-- Active Jobs -->
<div>
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h2 style="font-size: 18px; font-weight: 700;">Currently Assigned Jobs</h2>
        <a href="{{ route('provider.jobs') }}" style="font-size: 13px; color: var(--primary); text-decoration: none; font-weight: 600;">View All Jobs &rarr;</a>
    </div>

    @if($activeJobs->isEmpty())
        <div class="card" style="text-align: center; padding: 40px; color: var(--text-muted);">
            <div style="font-size: 32px; margin-bottom: 8px;">🧰</div>
            <p style="font-size: 15px; font-weight: 600; color: var(--text-main);">No jobs in progress</p>
            <p style="font-size: 13px; margin-top: 4px;">Check your offers tab to accept incoming work requests.</p>
            <a href="{{ route('provider.offers') }}" class="btn btn-primary btn-sm" style="margin-top: 14px;">Check Offers</a>
        </div>
    @else
        <div class="grid-2">
            @foreach($activeJobs as $job)
                <div class="card" style="border-left: 4px solid var(--accent);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
                        <div>
                            <span class="badge badge-{{ $job->status }}">{{ str_replace('_', ' ', $job->status) }}</span>
                            <h3 style="font-size: 16px; font-weight: 700; margin-top: 4px;">{{ $job->service->name }}</h3>
                            <div style="font-size: 12px; color: var(--text-muted);">Booking #{{ $job->booking_number }}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 16px; font-weight: 800; color: var(--primary);">₹{{ number_format($job->total_amount, 2) }}</div>
                            <span style="font-size: 11px; color: var(--text-muted);">Payout: ~₹{{ number_format($job->total_amount * 0.85, 2) }}</span>
                        </div>
                    </div>

                    <div style="background: #f8fafc; padding: 10px 12px; border-radius: var(--radius-sm); font-size: 13px; margin-bottom: 14px;">
                        <div>🕒 <strong>Scheduled:</strong> {{ $job->scheduled_at->format('d M Y @ h:i A') }}</div>
                        <div style="margin-top: 4px;">👤 <strong>Customer:</strong> {{ $job->customer->name }} ({{ $job->customer->phone }})</div>
                        <div style="margin-top: 4px;">📍 <strong>Address:</strong> {{ $job->address }}, {{ $job->city }}</div>
                    </div>

                    <a href="{{ route('provider.jobs.show', $job->id) }}" class="btn btn-primary btn-block btn-sm">
                        Manage Job & Update Status &rarr;
                    </a>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
