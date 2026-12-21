@extends('layouts.admin', ['title' => 'Recurring Service Subscriptions'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>🔁 Customer Recurring Service Subscriptions</h1>
        <p>Manage Weekly, Bi-weekly, Monthly, and Custom recurring plans, assign dedicated technicians, or pause/cancel schedules.</p>
    </div>
</div>

<!-- KPI Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-label">Active Recurring Plans</div>
        <div class="stat-value" style="color: #059669;">{{ $activeCount }}</div>
        <div class="stat-hint">Auto-generating scheduled visits</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Paused Plans</div>
        <div class="stat-value" style="color: #D97706;">{{ $pausedCount }}</div>
        <div class="stat-hint">Temporarily on hold</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Plan Value</div>
        <div class="stat-value" style="color: #0D5CA8;">₹{{ number_format($monthlyValue, 2) }}</div>
        <div class="stat-hint">Total committed recurring value</div>
    </div>
</div>

<!-- Filter Tabs -->
<div style="display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap;">
    @foreach(['' => 'All Plans', 'active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $k => $lbl)
        <a href="{{ route('admin.subscriptions', $k ? ['status' => $k] : []) }}"
           style="padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; border: 1px solid {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($status === $k || ($k === '' && !$status)) ? '#FFFFFF' : '#475569' }};">
            {{ $lbl }}
        </a>
    @endforeach
</div>

<div class="card">
    @if($subscriptions->isEmpty())
        <div style="text-align: center; padding: 40px 16px; color: #64748B; font-size: 13px;">
            No recurring service subscriptions found.
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Subscription #</th>
                        <th>Customer</th>
                        <th>Service &amp; Frequency</th>
                        <th>Progress &amp; Next Visit</th>
                        <th>Assigned Technician</th>
                        <th>Status</th>
                        <th>Admin Controls</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($subscriptions as $sub)
                        <tr>
                            <td>
                                <div style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0D5CA8;">{{ $sub->subscription_number }}</div>
                                <div style="font-size: 11px; color: #64748B;">₹{{ number_format($sub->total_amount, 0) }} total</div>
                            </td>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $sub->customer->name ?? 'Customer' }}</div>
                                <div style="font-size: 11px; color: #64748B;">📞 {{ $sub->customer->phone ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $sub->service->name ?? 'Service' }}</div>
                                <span style="background: #EFF6FF; color: #0D5CA8; font-weight: 700; font-size: 10.5px; padding: 2px 6px; border-radius: 4px; text-transform: uppercase;">
                                    {{ $sub->frequency }} • {{ $sub->time_slot }}
                                </span>
                            </td>
                            <td style="font-size: 12px;">
                                <div style="font-weight: 700;">{{ $sub->total_visits_completed }} / {{ $sub->total_visits_planned }} visits</div>
                                <div style="font-size: 11px; color: #64748B;">Next: {{ $sub->next_visit_date?->format('d M Y') ?? '—' }}</div>
                            </td>
                            <td>
                                <form action="{{ route('admin.subscriptions.assign', $sub) }}" method="POST" style="display: flex; gap: 4px; align-items: center;">
                                    @csrf
                                    <select name="provider_id" style="padding: 4px 6px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px; max-width: 140px;">
                                        <option value="">Unassigned</option>
                                        @foreach($providers as $prov)
                                            <option value="{{ $prov->id }}" {{ (int) $sub->provider_id === (int) $prov->id ? 'selected' : '' }}>{{ $prov->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; cursor: pointer;">Assign</button>
                                </form>
                            </td>
                            <td>
                                <span class="status-badge {{ $sub->status === 'active' ? 'badge-approved' : ($sub->status === 'paused' ? 'badge-pending' : 'badge-rejected') }}">
                                    {{ $sub->status }}
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                    @if($sub->status === 'active')
                                        <form action="{{ route('admin.subscriptions.status', $sub) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="paused">
                                            <button type="submit" style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FDE68A; background: #FFFBEB; color: #B45309; cursor: pointer;">Pause</button>
                                        </form>
                                    @elseif($sub->status === 'paused')
                                        <form action="{{ route('admin.subscriptions.status', $sub) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #A7F3D0; background: #ECFDF5; color: #047857; cursor: pointer;">Resume</button>
                                        </form>
                                    @endif
                                    @if($sub->status !== 'cancelled')
                                        <form action="{{ route('admin.subscriptions.status', $sub) }}" method="POST" onsubmit="return confirm('Cancel this recurring subscription?');" style="display: inline;">
                                            @csrf
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Cancel</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($subscriptions, 'links'))
            <div style="margin-top: 16px;">{{ $subscriptions->links() }}</div>
        @endif
    @endif
</div>
@endsection
