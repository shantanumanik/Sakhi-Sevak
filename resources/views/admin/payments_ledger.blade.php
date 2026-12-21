@extends('layouts.admin', ['title' => 'Financial Ledger & Settlements'])

@section('content')
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Unified Financial Ledger</h1>
            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; background: #ecfdf5; color: #059669; font-size: 11px; font-weight: 700; border: 1px solid #a7f3d0;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span> Double-Entry Verified
            </span>
        </div>
        <p style="font-size: 14px; color: #64748b; margin: 0;">Audit real-time transaction records, Razorpay order bindings, user wallet adjustments, and automated refund operations.</p>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('admin.dashboard') }}" class="btn-admin btn-admin-secondary">
            ← Operational Dashboard
        </a>
    </div>
</div>

<!-- Financial Aggregation KPI Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-label">Gross Processed Volume</div>
        <div class="stat-value" style="color: #0f172a;">₹{{ number_format($grossInflow, 2) }}</div>
        <div class="stat-hint" style="color: #059669;">↑ Total inflow across all customer payments</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Refunded / Disputed</div>
        <div class="stat-value" style="color: #dc2626;">₹{{ number_format($totalRefunded, 2) }}</div>
        <div class="stat-hint" style="color: #64748b;">Total processed refunds to date</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Net Settled Volume</div>
        <div class="stat-value" style="color: #2563eb;">₹{{ number_format($netSettled, 2) }}</div>
        <div class="stat-hint" style="color: #64748b;">Net volume after deducting refunds</div>
    </div>
    <div class="stat-card" style="border-color: #fde68a; background: linear-gradient(180deg, #ffffff 0%, #fffbeb 100%);">
        <div class="stat-label" style="color: #92400e;">Platform Margin (15%)</div>
        <div class="stat-value" style="color: #b45309;">₹{{ number_format($platformMargin, 2) }}</div>
        <div class="stat-hint" style="color: #b45309;">Estimated marketplace commission</div>
    </div>
</div>

<!-- Ledger Filter Strip -->
<div class="admin-card" style="padding: 16px; margin-bottom: 24px;">
    <form action="{{ route('admin.payments') }}" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
        <div style="flex: 1; min-width: 160px;">
            <select name="method" class="admin-input" style="font-size: 13px;">
                <option value="">All Payment Methods</option>
                <option value="razorpay" {{ $method === 'razorpay' ? 'selected' : '' }}>Razorpay Online (UPI/Cards)</option>
                <option value="wallet" {{ $method === 'wallet' ? 'selected' : '' }}>Sakhi Sevak Wallet</option>
                <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Cash on Delivery (COD)</option>
            </select>
        </div>

        <div style="flex: 1; min-width: 180px;">
            <select name="type" class="admin-input" style="font-size: 13px;">
                <option value="">All Transaction Types</option>
                <option value="booking_payment" {{ $type === 'booking_payment' ? 'selected' : '' }}>Booking Payment</option>
                <option value="membership_purchase" {{ $type === 'membership_purchase' ? 'selected' : '' }}>Plus Club Membership</option>
                <option value="wallet_topup" {{ $type === 'wallet_topup' ? 'selected' : '' }}>Wallet Top-up</option>
                <option value="provider_payout" {{ $type === 'provider_payout' ? 'selected' : '' }}>Partner Payout</option>
                <option value="refund" {{ $type === 'refund' ? 'selected' : '' }}>Refund</option>
            </select>
        </div>

        <div style="flex: 1; min-width: 150px;">
            <select name="status" class="admin-input" style="font-size: 13px;">
                <option value="">All Statuses</option>
                <option value="successful" {{ $status === 'successful' ? 'selected' : '' }}>Successful</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="refunded" {{ $status === 'refunded' ? 'selected' : '' }}>Refunded</option>
                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
            </select>
        </div>

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn-admin btn-admin-primary">
                Apply Filters
            </button>
            @if($method || $type || $status)
                <a href="{{ route('admin.payments') }}" class="btn-admin btn-admin-secondary">
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>

<!-- Ledger Transactions Table -->
<div class="admin-card">
    <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">
            Transaction Records ({{ $payments->total() }})
        </h2>
        <span style="font-size: 12px; color: #64748b;">Showing page {{ $payments->currentPage() }} of {{ $payments->lastPage() }}</span>
    </div>

    @if($payments->isEmpty())
        <div style="text-align: center; padding: 48px 24px; color: #94a3b8;">
            <div style="font-size: 32px; margin-bottom: 12px;">🧾</div>
            <div style="font-size: 15px; font-weight: 600; color: #475569; margin-bottom: 4px;">No financial transactions found</div>
            <div style="font-size: 13px;">No payments match your selected filters. Try resetting the filter parameters.</div>
        </div>
    @else
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Txn Ref</th>
                        <th>Customer / Party</th>
                        <th>Type & Context</th>
                        <th>Method & Gateway</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th style="text-align: right;">Refund Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $p)
                        <tr>
                            <td style="font-size: 12px; color: #64748b; white-space: nowrap;">
                                <div style="font-weight: 600; color: #1e293b;">{{ $p->created_at->format('d M Y') }}</div>
                                <div style="font-size: 11px;">{{ $p->created_at->format('h:i:s A') }}</div>
                            </td>
                            <td>
                                <div style="font-family: monospace; font-size: 12px; font-weight: 700; color: #2563eb;">
                                    {{ $p->transaction_id }}
                                </div>
                            </td>
                            <td>
                                @if($p->user)
                                    <div style="font-weight: 600; color: #0f172a; font-size: 13px;">{{ $p->user->name }}</div>
                                    <div style="font-size: 11px; color: #64748b;">{{ ucfirst($p->user->role) }} • {{ $p->user->phone }}</div>
                                @else
                                    <span style="font-size: 12px; color: #94a3b8;">Deleted User</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 600; font-size: 13px; color: #334155;">
                                    {{ ucwords(str_replace('_', ' ', $p->type)) }}
                                </div>
                                @if($p->booking)
                                    <div style="font-size: 11px; margin-top: 2px;">
                                        <a href="{{ route('admin.bookings.show', $p->booking->id) }}" style="color: #2563eb; text-decoration: none; font-weight: 600;">
                                            #{{ $p->booking->booking_number }}
                                        </a>
                                        <span style="color: #64748b;">({{ Str::limit($p->booking->service->name ?? 'Service', 24) }})</span>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <span style="display: inline-block; padding: 2px 7px; border-radius: 6px; font-size: 11px; font-weight: 700; background: #f1f5f9; color: #334155;">
                                    {{ strtoupper($p->method) }}
                                </span>
                                @if($p->gateway_payment_id)
                                    <div style="font-family: monospace; font-size: 10px; color: #64748b; margin-top: 3px;" title="Gateway Payment ID">
                                        pay: {{ Str::limit($p->gateway_payment_id, 16) }}
                                    </div>
                                @endif
                                @if($p->gateway_order_id)
                                    <div style="font-family: monospace; font-size: 10px; color: #94a3b8;" title="Gateway Order ID">
                                        ord: {{ Str::limit($p->gateway_order_id, 16) }}
                                    </div>
                                @endif
                            </td>
                            <td style="font-weight: 800; font-size: 14px; white-space: nowrap; color: {{ $p->type === 'refund' ? '#dc2626' : '#059669' }};">
                                {{ $p->type === 'refund' ? '-' : '+' }}₹{{ number_format($p->amount, 2) }}
                            </td>
                            <td>
                                @if($p->status === 'successful')
                                    <span class="status-pill status-completed">Success</span>
                                @elseif($p->status === 'pending')
                                    <span class="status-pill status-pending">Pending</span>
                                @elseif($p->status === 'refunded')
                                    <span class="status-pill status-cancelled">Refunded</span>
                                @else
                                    <span class="status-pill" style="background: #fef2f2; color: #dc2626; border-color: #fecaca;">{{ ucfirst($p->status) }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                @if($p->status === 'successful' && $p->type !== 'refund' && $p->type !== 'provider_payout')
                                    <form action="{{ route('admin.payments.refund', $p->id) }}" method="POST" onsubmit="return confirm('Process immediate refund of ₹{{ number_format($p->amount, 2) }} for Txn {{ $p->transaction_id }}?');" style="display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end;">
                                        @csrf
                                        <select name="refund_destination" class="admin-input" style="font-size: 11px; padding: 4px 6px; height: 28px; width: auto;">
                                            @if($p->method === 'razorpay')
                                                <option value="gateway">Gateway API</option>
                                            @endif
                                            <option value="wallet">User Wallet</option>
                                        </select>
                                        <button type="submit" class="btn-admin" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; font-size: 11px; padding: 4px 8px; font-weight: 700; height: 28px;">
                                            Refund
                                        </button>
                                    </form>
                                @else
                                    <span style="font-size: 12px; color: #cbd5e1;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding: 16px 20px; border-top: 1px solid #f1f5f9;">
            {{ $payments->links() }}
        </div>
    @endif
</div>
@endsection
