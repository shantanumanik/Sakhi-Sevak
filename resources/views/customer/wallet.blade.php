@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Sakhi Sevak Wallet</h1>
        <p class="page-subtitle">Instant 1-click checkout, automatic instant refunds, and transaction history</p>
    </div>
</div>

<div class="grid-3" style="margin-bottom: 28px;">
    <!-- Balance Card -->
    <div class="card" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: #ffffff; padding: 24px;">
        <div style="font-size: 13px; opacity: 0.85; text-transform: uppercase; letter-spacing: 1px;">Available Balance</div>
        <div style="font-size: 34px; font-weight: 800; margin: 8px 0 16px;">₹{{ number_format($user->wallet_balance, 2) }}</div>
        <div style="font-size: 12px; opacity: 0.9;">Use your wallet for instant payments and receiving cancellation refunds.</div>
    </div>

    <!-- Quick Top-up Card -->
    <div class="card" style="grid-column: span 2;">
        <h3 class="card-title">Top Up Wallet via Razorpay</h3>
        <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 16px;">Select an amount to add funds using UPI, Cards, or Net Banking:</p>

        <form action="{{ route('payments.checkout', ['type' => 'wallet', 'id' => '0']) }}" method="GET">
            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px;">
                <button type="submit" name="amount" value="200" class="btn btn-secondary">₹200</button>
                <button type="submit" name="amount" value="500" class="btn btn-secondary">₹500</button>
                <button type="submit" name="amount" value="1000" class="btn btn-secondary">₹1,000</button>
                <button type="submit" name="amount" value="2000" class="btn btn-secondary">₹2,000</button>
            </div>

            <div style="display: flex; gap: 8px;">
                <input type="number" name="amount" class="form-control" placeholder="Or enter custom amount (e.g. 750)" min="50" style="flex: 1;" required>
                <button type="submit" class="btn btn-primary">Top-Up Online</button>
            </div>
        </form>
    </div>
</div>

<!-- Transactions Statement -->
<div class="card">
    <h3 class="card-title" style="margin-bottom: 16px;">Wallet Statement & Transactions</h3>

    @if($transactions->isEmpty())
        <div style="text-align: center; padding: 32px; color: var(--text-muted); font-size: 14px;">
            No wallet transactions yet.
        </div>
    @else
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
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
                                @if($txn->type === 'credit')
                                    <span class="badge badge-completed">+ Credit</span>
                                @else
                                    <span class="badge badge-cancelled">- Debit</span>
                                @endif
                            </td>
                            <td style="font-weight: 700; color: {{ $txn->type === 'credit' ? '#15803d' : '#b91c1c' }};">
                                {{ $txn->type === 'credit' ? '+' : '-' }}₹{{ number_format($txn->amount, 2) }}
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
