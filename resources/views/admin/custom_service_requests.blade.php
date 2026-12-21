@extends('layouts.admin', ['title' => 'Partner Custom Service Requests'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>📝 Partner Custom Service Listing Requests</h1>
        <p>Review new service offerings proposed by Partners in the Partner App, and approve to publish directly to the live catalog.</p>
    </div>
</div>

<!-- Filter Tabs -->
<div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
    @foreach(['' => 'All Requests', 'pending' => 'Pending Review', 'approved' => 'Approved & Published', 'rejected' => 'Rejected'] as $k => $lbl)
        <a href="{{ route('admin.service_requests', $k ? ['status' => $k] : []) }}"
           style="padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; border: 1px solid {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($status === $k || ($k === '' && !$status)) ? '#FFFFFF' : '#475569' }};">
            {{ $lbl }}
        </a>
    @endforeach
</div>

<div class="card">
    @if($requests->isEmpty())
        <div style="text-align: center; padding: 40px 16px; color: #64748B; font-size: 13px;">
            No custom service requests found.
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Category</th>
                        <th>Requested Service &amp; Scope</th>
                        <th>Suggested Price</th>
                        <th>Status</th>
                        <th>Review Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requests as $req)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $req->provider->name ?? 'Partner' }}</div>
                                <div style="font-size: 11px; color: #64748B;">📞 {{ $req->provider->phone ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <span style="background: #F1F5F9; color: #0D5CA8; font-weight: 700; font-size: 11.5px; padding: 3px 8px; border-radius: 6px;">
                                    {{ $req->category->name ?? 'General' }}
                                </span>
                            </td>
                            <td style="max-width: 260px;">
                                <div style="font-weight: 800; color: #0F172A;">{{ $req->service_name }}</div>
                                <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">{{ $req->description ?: 'No description provided' }}</div>
                                <div style="font-size: 10.5px; color: #64748B; margin-top: 2px;">Duration: {{ $req->duration_minutes }} mins</div>
                            </td>
                            <td style="font-weight: 800; color: #059669;">
                                ₹{{ number_format($req->suggested_price, 2) }}
                            </td>
                            <td>
                                <span class="status-badge {{ $req->status === 'approved' ? 'badge-approved' : ($req->status === 'rejected' ? 'badge-rejected' : 'badge-pending') }}">
                                    {{ $req->status }}
                                </span>
                                @if($req->admin_notes)
                                    <div style="font-size: 10.5px; color: #64748B; margin-top: 3px;">{{ $req->admin_notes }}</div>
                                @endif
                            </td>
                            <td>
                                @if($req->status === 'pending')
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <form action="{{ route('admin.service_requests.approve', $req) }}" method="POST">
                                            @csrf
                                            <button type="submit" style="padding: 5px 10px; font-size: 11px; font-weight: 700; border-radius: 6px; border: none; background: #10B981; color: #FFFFFF; cursor: pointer;">
                                                ✓ Approve &amp; Publish
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.service_requests.reject', $req) }}" method="POST" onsubmit="var r = prompt('Rejection reason (optional):'); if(r !== null) this.admin_notes.value = r;">
                                            @csrf
                                            <input type="hidden" name="admin_notes" value="">
                                            <button type="submit" style="padding: 5px 10px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span style="font-size: 11px; color: #94A3B8;">Reviewed {{ $req->reviewed_at?->format('d M Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($requests, 'links'))
            <div style="margin-top: 16px;">{{ $requests->links() }}</div>
        @endif
    @endif
</div>
@endsection
