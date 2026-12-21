@extends('layouts.admin', ['title' => 'Executive Command Center'])

@section('content')
<!-- Page Header -->
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Platform Administration Overview 🛡️</h1>
        <p>Real-time booking dispatch, technician KYC verification queue, and financial reconciliation.</p>
    </div>
    <div style="display: flex; gap: 10px;">
        <a href="{{ route('cron.run', ['token' => config('services.cron_token', 'sakhisevak_cron_token_2026')]) }}" target="_blank" class="btn-admin-secondary">
            ⚡ Run Background Cron
        </a>
        <a href="{{ route('admin.bookings') }}" class="btn-admin-primary">
            📦 Open Dispatch Desk &rarr;
        </a>
    </div>
</div>

<!-- Operations Pulse Alert if action needed -->
@if($pendingBookings > 0 || $pendingKycCount > 0)
<div style="background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%); border: 1.5px solid #FCD34D; border-radius: 12px; padding: 14px 20px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <div style="display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 24px;">🚨</span>
        <div>
            <strong style="color: #92400E; font-size: 13.5px;">Attention Required: Live Platform Action Queue</strong>
            <p style="color: #B45309; font-size: 12.5px; margin-top: 2px;">
                @if($pendingBookings > 0)
                    <strong>{{ $pendingBookings }}</strong> booking(s) pending technician dispatch.
                @endif
                @if($pendingKycCount > 0)
                    <strong>{{ $pendingKycCount }}</strong> technician KYC application(s) awaiting approval.
                @endif
            </p>
        </div>
    </div>
    <div style="display: flex; gap: 8px;">
        @if($pendingBookings > 0)
            <a href="{{ route('admin.bookings', ['status' => 'pending']) }}" style="background: #F59E0B; color: #FFFFFF; font-size: 11.5px; font-weight: 700; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                Assign Bookings ({{ $pendingBookings }}) &rarr;
            </a>
        @endif
        @if($pendingKycCount > 0)
            <a href="{{ route('admin.providers', ['kyc_status' => 'pending']) }}" style="background: #D97706; color: #FFFFFF; font-size: 11.5px; font-weight: 700; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                Review KYC ({{ $pendingKycCount }}) &rarr;
            </a>
        @endif
    </div>
</div>
@endif

<!-- Hero Operational Metrics (Grid 4) -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <!-- Gross Revenue -->
    <div class="card" style="margin-bottom: 0; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px;">Gross Volume (GMV)</span>
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #DCFCE7; color: #16A34A; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                💳
            </div>
        </div>
        <div style="font-size: 26px; font-weight: 800; color: #0F172A; letter-spacing: -0.5px;">
            ₹{{ number_format($totalRevenue, 2) }}
        </div>
        <div style="font-size: 12px; color: #10B981; font-weight: 700; margin-top: 6px; display: flex; align-items: center; gap: 4px;">
            <span>★ Platform Net Margin (15%):</span>
            <strong>₹{{ number_format($netMargin, 2) }}</strong>
        </div>
    </div>

    <!-- Active Jobs in Progress -->
    <div class="card" style="margin-bottom: 0; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px;">Live Jobs In-Progress</span>
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #DBEAFE; color: #2563EB; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                ⚡
            </div>
        </div>
        <div style="font-size: 26px; font-weight: 800; color: #0F172A; letter-spacing: -0.5px;">
            {{ $activeBookings }}
        </div>
        <div style="font-size: 12px; color: #2563EB; font-weight: 600; margin-top: 6px;">
            OTP Verified &amp; On-The-Way
        </div>
    </div>

    <!-- KYC Verifications Queue -->
    <div class="card" style="margin-bottom: 0; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px;">KYC Verification Queue</span>
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                📋
            </div>
        </div>
        <div style="font-size: 26px; font-weight: 800; color: #0F172A; letter-spacing: -0.5px;">
            {{ $pendingKycCount }}
        </div>
        <div style="font-size: 12px; color: #D97706; font-weight: 600; margin-top: 6px;">
            From {{ $totalProviders }} total registered technicians
        </div>
    </div>

    <!-- Total Bookings & Completed Rate -->
    <div class="card" style="margin-bottom: 0; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
            <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px;">Total Bookings</span>
            <div style="width: 36px; height: 36px; border-radius: 10px; background: #F3E8FF; color: #9333EA; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                📦
            </div>
        </div>
        <div style="font-size: 26px; font-weight: 800; color: #0F172A; letter-spacing: -0.5px;">
            {{ $totalBookings }}
        </div>
        <div style="font-size: 12px; color: #7C3AED; font-weight: 600; margin-top: 6px;">
            {{ $completedBookings }} successfully completed
        </div>
    </div>
</div>

<!-- Secondary Stats Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 24px;">
    <div style="background: #FFFFFF; border: 1px solid var(--admin-border); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 20px;">👥</span>
        <div>
            <div style="font-size: 16px; font-weight: 800; color: #0F172A;">{{ $totalCustomers }}</div>
            <div style="font-size: 11px; color: #64748B; font-weight: 600;">Registered Customers</div>
        </div>
    </div>
    <div style="background: #FFFFFF; border: 1px solid var(--admin-border); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 20px;">👷</span>
        <div>
            <div style="font-size: 16px; font-weight: 800; color: #0F172A;">{{ $totalProviders }}</div>
            <div style="font-size: 11px; color: #64748B; font-weight: 600;">Total Technicians</div>
        </div>
    </div>
    <div style="background: #FFFFFF; border: 1px solid var(--admin-border); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 20px;">📅</span>
        <div>
            <div style="font-size: 16px; font-weight: 800; color: #0F172A;">{{ $todayBookings }}</div>
            <div style="font-size: 11px; color: #64748B; font-weight: 600;">Bookings Logged Today</div>
        </div>
    </div>
    <div style="background: #FFFFFF; border: 1px solid var(--admin-border); border-radius: 10px; padding: 14px 18px; display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 20px;">⭐</span>
        <div>
            <div style="font-size: 16px; font-weight: 800; color: #0F172A;">4.9 / 5.0</div>
            <div style="font-size: 11px; color: #64748B; font-weight: 600;">Platform Average Rating</div>
        </div>
    </div>
</div>

<!-- Main Split Section: Live Bookings Desk & KYC Review Stream -->
<div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px; margin-bottom: 24px;">
    <!-- Left Column: Live Bookings Desk -->
    <div class="card" style="margin-bottom: 0;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #F1F5F9;">
            <div>
                <h3 style="font-size: 15px; font-weight: 800; color: #0F172A;">Recent Service Bookings &amp; Live Dispatch</h3>
                <p style="font-size: 12px; color: #64748B; margin-top: 2px;">Orders submitted by customers across Ahmedabad &amp; Gandhinagar</p>
            </div>
            <a href="{{ route('admin.bookings') }}" style="font-size: 12.5px; color: #0D5CA8; font-weight: 700; text-decoration: none;">View All &rarr;</a>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Booking #</th>
                        <th>Customer</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentBookings as $b)
                        <tr>
                            <td>
                                <a href="{{ route('admin.bookings.show', $b) }}" style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0D5CA8; text-decoration: none;">
                                    #{{ $b->booking_number }}
                                </a>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $b->customer->name ?? 'Guest' }}</div>
                                <div style="font-size: 11px; color: #94A3B8;">{{ $b->customer->phone ?? '' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">{{ $b->service->name ?? 'Custom Service' }}</div>
                                <div style="font-size: 11px; color: #94A3B8;">{{ $b->service->category->name ?? 'General' }}</div>
                            </td>
                            <td>
                                <span class="status-badge badge-{{ $b->status }}">
                                    {{ str_replace('_', ' ', $b->status) }}
                                </span>
                            </td>
                            <td style="font-weight: 700; color: #0F172A;">
                                ₹{{ number_format($b->total_amount, 2) }}
                            </td>
                            <td>
                                <a href="{{ route('admin.bookings.show', $b) }}" style="font-size: 12px; font-weight: 700; color: #0D5CA8; text-decoration: none;">
                                    Manage &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #94A3B8; padding: 24px;">No service bookings logged yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Column: KYC Verification & Financial Stream -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
        <!-- KYC Verification Stream -->
        <div class="card" style="margin-bottom: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
                <div>
                    <h3 style="font-size: 14px; font-weight: 800; color: #0F172A;">Technician KYC Queue</h3>
                    <p style="font-size: 11.5px; color: #64748B;">Verify government IDs before dispatch</p>
                </div>
                <a href="{{ route('admin.providers', ['kyc_status' => 'pending']) }}" style="font-size: 12px; color: #D97706; font-weight: 700; text-decoration: none;">View All &rarr;</a>
            </div>

            @forelse($pendingKycProviders as $prv)
                <div style="padding: 10px 12px; border: 1px solid #E2E8F0; border-radius: 8px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="font-weight: 700; font-size: 13px; color: #0F172A;">{{ $prv->name }}</div>
                        <div style="font-size: 11.5px; color: #64748B;">
                            {{ $prv->primaryCategory->name ?? 'General Technician' }} • {{ $prv->phone }}
                        </div>
                    </div>
                    <form action="{{ route('admin.providers.kyc', $prv) }}" method="POST" style="margin: 0;">
                        @csrf
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" style="background: #10B981; color: #FFFFFF; font-size: 11px; font-weight: 700; padding: 5px 10px; border: none; border-radius: 6px; cursor: pointer;">
                            ✓ Approve
                        </button>
                    </form>
                </div>
            @empty
                <div style="text-align: center; padding: 18px; color: #10B981; font-size: 12.5px; font-weight: 600;">
                    ✓ All registered technicians are KYC approved.
                </div>
            @endforelse
        </div>

        <!-- Recent Ledger Stream -->
        <div class="card" style="margin-bottom: 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
                <div>
                    <h3 style="font-size: 14px; font-weight: 800; color: #0F172A;">Recent Financial Ledger</h3>
                    <p style="font-size: 11.5px; color: #64748B;">Live payment transactions &amp; payouts</p>
                </div>
                <a href="{{ route('admin.payments') }}" style="font-size: 12px; color: #0D5CA8; font-weight: 700; text-decoration: none;">Full Ledger &rarr;</a>
            </div>

            @forelse($recentPayments as $p)
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #F8FAFC; font-size: 12.5px;">
                    <div>
                        <div style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #334155; font-size: 11.5px;">{{ $p->transaction_id }}</div>
                        <div style="font-size: 11px; color: #94A3B8;">{{ $p->user->name ?? 'Customer' }} • {{ strtoupper($p->method) }}</div>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-weight: 800; color: #0F172A;">₹{{ number_format($p->amount, 2) }}</div>
                        <div style="font-size: 10.5px; color: #10B981; font-weight: 700;">{{ strtoupper($p->status) }}</div>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 18px; color: #94A3B8; font-size: 12.5px;">
                    No payment transactions recorded yet.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
