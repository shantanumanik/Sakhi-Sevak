@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">My Assigned Jobs</h1>
        <p class="page-subtitle">Track your job appointments, start work with OTP verification, and manage payouts</p>
    </div>
</div>

<div style="display: flex; gap: 8px; margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 8px;">
    <a href="{{ route('provider.jobs', ['tab' => 'active']) }}" class="btn {{ $tab === 'active' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Active Jobs</a>
    <a href="{{ route('provider.jobs', ['tab' => 'completed']) }}" class="btn {{ $tab === 'completed' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Completed Jobs</a>
    <a href="{{ route('provider.jobs', ['tab' => 'all']) }}" class="btn {{ $tab === 'all' ? 'btn-primary' : 'btn-secondary' }} btn-sm">All</a>
</div>

@if($jobs->isEmpty())
    <div class="card" style="text-align: center; padding: 40px; color: var(--text-muted);">
        <p style="font-size: 16px;">No jobs found in this tab.</p>
    </div>
@else
    <div style="display: flex; flex-direction: column; gap: 16px;">
        @foreach($jobs as $job)
            <div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                        <span class="badge badge-{{ $job->status }}">{{ str_replace('_', ' ', $job->status) }}</span>
                        <span style="font-size: 12px; color: var(--text-muted);">#{{ $job->booking_number }}</span>
                    </div>

                    <h3 style="font-size: 16px; font-weight: 700;">{{ $job->service->name }}</h3>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 2px;">
                        🕒 Scheduled: {{ $job->scheduled_at->format('d M Y @ h:i A') }} • 📍 {{ $job->address }}, {{ $job->city }}
                    </div>
                    <div style="font-size: 13px; color: var(--text-main); margin-top: 4px;">
                        👤 Customer: <strong>{{ $job->customer->name }}</strong> ({{ $job->customer->phone }})
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                    <div style="text-align: right;">
                        <div style="font-size: 18px; font-weight: 800; color: #15803d;">₹{{ number_format($job->total_amount * 0.85, 2) }}</div>
                        <span style="font-size: 11px; color: var(--text-muted);">Your Payout</span>
                    </div>

                    <a href="{{ route('provider.jobs.show', $job->id) }}" class="btn btn-primary btn-sm">
                        Manage & Update &rarr;
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <div style="margin-top: 24px;">
        {{ $jobs->links() }}
    </div>
@endif
@endsection
