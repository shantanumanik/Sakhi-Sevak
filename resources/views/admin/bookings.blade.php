@extends('layouts.admin', ['title' => 'Service Bookings & Live Dispatch'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Service Bookings &amp; Live Dispatch</h1>
        <p>Monitor real-time customer requests, technician arrival progress, and manual dispatch assignments.</p>
    </div>
    <div>
        <a href="{{ route('cron.run', ['token' => config('services.cron_token', 'sakhisevak_cron_token_2026')]) }}" target="_blank" class="btn-admin-secondary">
            ⚡ Run Dispatch Worker
        </a>
    </div>
</div>

<!-- Status Filter Tabs Strip -->
<div style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 12px; margin-bottom: 16px;">
    @php
        $statuses = [
            '' => 'All Bookings',
            'pending' => 'Pending Dispatch',
            'accepted' => 'Accepted',
            'on_the_way' => 'On The Way',
            'in_progress' => 'In Progress',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    @endphp
    @foreach($statuses as $k => $label)
        <a href="{{ route('admin.bookings', array_merge(request()->query(), ['status' => $k])) }}"
           style="padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; border: 1px solid {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($status === $k || ($k === '' && !$status)) ? '#FFFFFF' : '#475569' }};">
            {{ $label }}
        </a>
    @endforeach
</div>

<!-- Search & Filter Card -->
<div class="card" style="padding: 14px 18px; margin-bottom: 20px;">
    <form action="{{ route('admin.bookings') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search booking #, customer name, phone, or service..."
               style="flex: 1; min-width: 240px; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; outline: none;">
        <button type="submit" class="btn-admin-primary">Search</button>
        @if($search || $status)
            <a href="{{ route('admin.bookings') }}" class="btn-admin-secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Bookings Table Card -->
<div class="card">
    @if($bookings->isEmpty())
        <div style="text-align: center; padding: 48px 16px; color: #94A3B8;">
            <div style="font-size: 32px; margin-bottom: 8px;">📦</div>
            <div style="font-size: 14px; font-weight: 700; color: #334155;">No bookings found matching criteria</div>
            <p style="font-size: 12px; margin-top: 4px;">Try clearing filters or search terms.</p>
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Booking #</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Scheduled For</th>
                        <th>Assigned Technician</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bookings as $b)
                        <tr>
                            <td>
                                <a href="{{ route('admin.bookings.show', $b) }}" style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0D5CA8; text-decoration: none;">
                                    #{{ $b->booking_number }}
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $b->customer->name ?? 'Guest' }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $b->customer->phone ?? '' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">{{ $b->service->name ?? 'Service' }}</div>
                                <div style="font-size: 11px; color: #94A3B8;">{{ $b->service->category->name ?? '' }}</div>
                            </td>
                            <td style="font-size: 12px; color: #334155;">
                                {{ $b->scheduled_at ? $b->scheduled_at->format('d M, h:i A') : 'Flexible' }}
                            </td>
                            <td>
                                @if($b->provider)
                                    <div style="font-weight: 700; color: #0F172A;">{{ $b->provider->name }}</div>
                                    <div style="font-size: 11px; color: #10B981;">✓ Verified Partner</div>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #FEF3C7; color: #B45309; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;">
                                        🚨 Unassigned
                                    </span>
                                @endif
                            </td>
                            <td style="font-weight: 800; color: #0F172A;">
                                ₹{{ number_format($b->total_amount, 2) }}
                            </td>
                            <td>
                                <span style="font-size: 11px; font-weight: 700; color: {{ $b->payment_status === 'paid' ? '#10B981' : '#F59E0B' }};">
                                    {{ ucfirst($b->payment_status) }}
                                </span>
                                <div style="font-size: 10.5px; color: #94A3B8; text-transform: uppercase;">
                                    {{ $b->payment_mode }}
                                </div>
                            </td>
                            <td>
                                <span class="status-badge badge-{{ $b->status }}">
                                    {{ str_replace('_', ' ', $b->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.bookings.show', $b) }}" class="btn-admin-secondary" style="font-size: 11px; padding: 4px 10px;">
                                    Manage &rarr;
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 18px;">
            {{ $bookings->links() }}
        </div>
    @endif
</div>
@endsection
