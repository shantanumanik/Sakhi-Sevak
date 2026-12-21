@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Technician Earnings & Payout Ledger</h1>
        <p class="page-subtitle">Track your completed job payouts, platform fees, and credited wallet balances</p>
    </div>
</div>

<div class="card" style="background: linear-gradient(135deg, #065f46 0%, #10b981 100%); color: #ffffff; padding: 24px; margin-bottom: 24px;">
    <div style="font-size: 13px; opacity: 0.85; text-transform: uppercase; letter-spacing: 1px;">Withdrawable Wallet Balance</div>
    <div style="font-size: 34px; font-weight: 800; margin: 8px 0 8px;">₹{{ number_format($user->wallet_balance, 2) }}</div>
    <div style="font-size: 13px; opacity: 0.9;">Payouts for completed service jobs are credited instantly upon completion.</div>
</div>

<div class="card">
    <h3 class="card-title" style="margin-bottom: 16px;">Payout & Earnings History</h3>

    @if($transactions->isEmpty())
        <div style="text-align: center; padding: 32px; color: var(--text-muted); font-size: 14px;">
            No earnings records found yet. Complete your first assigned job to earn payouts!
        </div>
    @else
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Job / Payout Description</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Wallet Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $txn)
                        <tr>
                            <td style="font-size: 13px; color: var(--text-muted);">{{ $txn->created_at->format('d M Y, h:i A') }}</td>
                            <td>
                                <div style="font-weight: 600;">{{ $txn->description }}</div>
                                <div style="font-size: 11px; color: var(--text-muted);">Ref: {{ $txn->reference_type }} #{{ $txn->reference_id }}</div>
                            </td>
                            <td>
                                <span class="badge badge-completed">+ Credit</span>
                            </td>
                            <td style="font-weight: 800; color: #15803d;">
                                +₹{{ number_format($txn->amount, 2) }}
                            </td>
                            <td style="font-weight: 600;">₹{{ number_format($txn->balance_after, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 16px;">
            {{ $transactions->links() }}
        </div>
    @endif
</div>
@endsection
