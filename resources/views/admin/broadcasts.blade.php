@extends('layouts.admin', ['title' => 'Broadcasts & Wallet Adjustments'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>📢 Broadcast Center &amp; Manual Wallet Adjustments</h1>
        <p>Send targeted announcements to Customers &amp; Partners, and issue audited wallet credits or debits.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <!-- Broadcast Notification Form -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            📣 Send In-App Broadcast
        </h3>
        <form action="{{ route('admin.broadcasts.send') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Target Audience *</label>
                <select name="audience" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    <option value="all">All Customers &amp; Partners</option>
                    <option value="customer">Customers Only</option>
                    <option value="provider">Service Partners Only</option>
                    <option value="specific">Specific User (Select Below)</option>
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Specific User (Optional)</label>
                <select name="user_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    <option value="">-- Only if Specific User selected --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ ucfirst($u->role) }} • {{ $u->phone }})</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Notification Title *</label>
                <input type="text" name="title" required placeholder="e.g. Monsoon AC Service Offer: 20% Off!" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Message *</label>
                <textarea name="message" rows="3" required placeholder="Write announcement body..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <button type="submit" class="btn-admin-primary" style="width: 100%; justify-content: center;">
                Send Broadcast Notification
            </button>
        </form>
    </div>

    <!-- Manual Wallet Credit/Debit Form -->
    <div class="card" style="margin-bottom: 0;">
        <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            💰 Manual Wallet Credit / Debit
        </h3>
        <form action="{{ route('admin.wallet.adjust') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Select User *</label>
                <select name="user_id" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    <option value="">Choose Customer or Partner...</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ ucfirst($u->role) }} • ₹{{ number_format($u->wallet_balance, 0) }})</option>
                    @endforeach
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Action *</label>
                    <select name="direction" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                        <option value="credit">+ Credit (Add Funds)</option>
                        <option value="debit">- Debit (Deduct Funds)</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Amount (₹) *</label>
                    <input type="number" step="0.01" min="1" name="amount" required placeholder="100" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Audit Reason *</label>
                <input type="text" name="reason" required placeholder="e.g. Goodwill compensation for delayed visit" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <button type="submit" class="btn-admin-primary" style="width: 100%; justify-content: center; background: #059669;">
                Apply Wallet Adjustment
            </button>
        </form>
    </div>
</div>

<!-- Recent Wallet Adjustments Ledger -->
<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Recent Admin Wallet Adjustments
    </h3>
    @if($recentWalletTxns->isEmpty())
        <div style="text-align: center; padding: 24px; color: #94A3B8; font-size: 12.5px;">No manual wallet adjustments recorded yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
                        <th>Audit Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentWalletTxns as $wt)
                        <tr>
                            <td style="font-size: 12px; color: #64748B;">{{ $wt->created_at->format('d M Y, h:i A') }}</td>
                            <td style="font-weight: 700;">{{ $wt->user->name ?? 'User' }}</td>
                            <td><span class="status-badge {{ $wt->type === 'credit' ? 'badge-approved' : 'badge-rejected' }}">{{ $wt->type }}</span></td>
                            <td style="font-weight: 800; color: {{ $wt->type === 'credit' ? '#059669' : '#DC2626' }};">
                                {{ $wt->type === 'credit' ? '+' : '-' }}₹{{ number_format($wt->amount, 2) }}
                            </td>
                            <td style="font-weight: 700;">₹{{ number_format($wt->balance_after, 2) }}</td>
                            <td style="font-size: 12px; color: #475569;">{{ $wt->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
