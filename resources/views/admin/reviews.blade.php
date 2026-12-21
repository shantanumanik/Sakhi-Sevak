@extends('layouts.admin', ['title' => 'Reviews & Referral Rewards'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>⭐ Customer Reviews, Tips &amp; Referral Audit</h1>
        <p>Moderate customer ratings, audit technician tips, and manage ₹100 referral reward credits.</p>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-label">Platform Average Rating</div>
        <div class="stat-value" style="color: #D97706;">{{ $avgRating ?: '5.0' }} ★</div>
        <div class="stat-hint">Across all verified customer reviews</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Technician Tips</div>
        <div class="stat-value" style="color: #059669;">₹{{ number_format($totalTips, 2) }}</div>
        <div class="stat-hint">100% passed through to technicians</div>
    </div>
</div>

<!-- Reviews Moderation -->
<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Customer Reviews &amp; Ratings
    </h3>
    @if($reviews->isEmpty())
        <div style="text-align: center; padding: 32px; color: #94A3B8;">No reviews submitted yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Booking / Service</th>
                        <th>Customer</th>
                        <th>Technician</th>
                        <th>Rating &amp; Tip</th>
                        <th>Comment</th>
                        <th>Moderation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reviews as $rev)
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: #0D5CA8;">#{{ $rev->booking->booking_number ?? $rev->booking_id }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $rev->booking->service->name ?? 'Service' }}</div>
                            </td>
                            <td style="font-weight: 700;">{{ $rev->customer->name ?? 'Customer' }}</td>
                            <td style="font-weight: 700;">{{ $rev->provider->name ?? 'Partner' }}</td>
                            <td>
                                <span style="font-weight: 800; color: #D97706;">{{ $rev->rating }} ★</span>
                                @if((float) $rev->tip_amount > 0)
                                    <div style="font-size: 11px; color: #059669; font-weight: 700;">+ ₹{{ number_format($rev->tip_amount, 0) }} Tip</div>
                                @endif
                            </td>
                            <td style="max-width: 260px; font-size: 12px; color: #475569;">{{ $rev->comment ?: '—' }}</td>
                            <td>
                                <form action="{{ route('admin.reviews.destroy', $rev) }}" method="POST" onsubmit="return confirm('Remove this review?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="padding: 4px 10px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($reviews, 'links'))
            <div style="margin-top: 16px;">{{ $reviews->links() }}</div>
        @endif
    @endif
</div>

<!-- Referral Rewards Ledger -->
<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        🎁 Referral Rewards Audit ({{ $referrals->count() }})
    </h3>
    @if($referrals->isEmpty())
        <div style="text-align: center; padding: 28px; color: #94A3B8;">No referral rewards recorded yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Referrer</th>
                        <th>New User (Referee)</th>
                        <th>Reward Amounts</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($referrals as $ref)
                        <tr>
                            <td style="font-weight: 700;">{{ $ref->referrer->name ?? 'User' }}</td>
                            <td style="font-weight: 700;">{{ $ref->referee->name ?? 'User' }}</td>
                            <td style="font-size: 12px; font-weight: 700; color: #059669;">
                                Referrer: ₹{{ number_format($ref->referrer_amount, 0) }} • Referee: ₹{{ number_format($ref->referee_amount, 0) }}
                            </td>
                            <td>
                                <span class="status-badge {{ $ref->status === 'credited' ? 'badge-approved' : ($ref->status === 'cancelled' ? 'badge-rejected' : 'badge-pending') }}">
                                    {{ $ref->status }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.referrals.status', $ref) }}" method="POST" style="display: flex; gap: 6px;">
                                    @csrf
                                    <select name="status" style="padding: 4px 8px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px;">
                                        <option value="pending" {{ $ref->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="credited" {{ $ref->status === 'credited' ? 'selected' : '' }}>Credited</option>
                                        <option value="cancelled" {{ $ref->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn-admin-primary" style="padding: 4px 10px; font-size: 11px;">Update</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
