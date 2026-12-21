@extends('layouts.admin', ['title' => 'Partner Payouts & TDS 194-O'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>💸 Partner Payouts &amp; TDS 194-O Settlements</h1>
        <p>Approve or reject partner UPI withdrawal requests, record bank UTR references, and audit Section 194-O TDS deductions.</p>
    </div>
</div>

<!-- KPI Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-label">Pending Withdrawals</div>
        <div class="stat-value" style="color: #D97706;">₹{{ number_format($pendingAmount, 2) }}</div>
        <div class="stat-hint">Awaiting payout settlement</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Processed Payouts</div>
        <div class="stat-value" style="color: #059669;">₹{{ number_format($processedAmount, 2) }}</div>
        <div class="stat-hint">Disbursed to partner UPI / Bank</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">TDS 194-O Withheld (1%)</div>
        <div class="stat-value" style="color: #0D5CA8;">₹{{ number_format($totalTds, 2) }}</div>
        <div class="stat-hint">Cumulative statutory TDS</div>
    </div>
</div>

<!-- Filter Tabs -->
<div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
    @foreach(['' => 'All Payouts', 'pending' => 'Pending', 'processing' => 'Processing', 'processed' => 'Processed (Paid)', 'failed' => 'Rejected / Failed'] as $k => $lbl)
        <a href="{{ route('admin.payouts', $k ? ['status' => $k] : []) }}"
           style="padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; border: 1px solid {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($status === $k || ($k === '' && !$status)) ? '#FFFFFF' : '#475569' }};">
            {{ $lbl }}
        </a>
    @endforeach
</div>

<div class="card">
    @if($payouts->isEmpty())
        <div style="text-align: center; padding: 40px 16px; color: #64748B; font-size: 13px;">
            No partner payout requests found.
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Payout #</th>
                        <th>Partner</th>
                        <th>UPI / Account</th>
                        <th>Gross / Fee / TDS</th>
                        <th>Net Payable</th>
                        <th>Status</th>
                        <th>Settlement Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payouts as $p)
                        <tr>
                            <td>
                                <div style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0D5CA8;">{{ $p->payout_number }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $p->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $p->provider->name ?? 'Partner' }}</div>
                                <div style="font-size: 11px; color: #64748B;">📞 {{ $p->provider->phone ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $p->upi_id ?: ($p->bank_account ?: 'Default UPI') }}</div>
                                <div style="font-size: 11px; color: #64748B; text-transform: uppercase;">{{ $p->payout_method }}</div>
                            </td>
                            <td style="font-size: 11.5px; color: #475569;">
                                Gross: ₹{{ number_format($p->gross_amount, 2) }}<br>
                                TDS (1%): ₹{{ number_format($p->tds_amount, 2) }}
                            </td>
                            <td style="font-weight: 800; color: #059669; font-size: 14px;">
                                ₹{{ number_format($p->net_amount, 2) }}
                            </td>
                            <td>
                                <span class="status-badge {{ $p->status === 'processed' ? 'badge-approved' : ($p->status === 'failed' ? 'badge-rejected' : 'badge-pending') }}">
                                    {{ $p->status }}
                                </span>
                                @if($p->gateway_payout_id)
                                    <div style="font-size: 10px; font-family: 'JetBrains Mono', monospace; color: #64748B; margin-top: 2px;">UTR: {{ $p->gateway_payout_id }}</div>
                                @endif
                            </td>
                            <td>
                                @if(in_array($p->status, ['pending', 'processing']))
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <form action="{{ route('admin.payouts.approve', $p) }}" method="POST" style="display: flex; gap: 4px;">
                                            @csrf
                                            <input type="text" name="gateway_payout_id" placeholder="UTR Ref (opt)" style="width: 95px; padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11px;">
                                            <button type="submit" style="padding: 4px 9px; font-size: 11px; font-weight: 700; border-radius: 6px; border: none; background: #10B981; color: #FFFFFF; cursor: pointer;">Approve &amp; Pay</button>
                                        </form>
                                        <form action="{{ route('admin.payouts.reject', $p) }}" method="POST" onsubmit="return confirm('Reject payout and refund balance to partner wallet?');">
                                            @csrf
                                            <button type="submit" style="padding: 4px 9px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span style="font-size: 11px; color: #94A3B8;">{{ $p->processed_at ? 'Paid '.$p->processed_at->format('d M') : ($p->failure_reason ?: 'Closed') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($payouts, 'links'))
            <div style="margin-top: 16px;">{{ $payouts->links() }}</div>
        @endif
    @endif
</div>
@endsection
