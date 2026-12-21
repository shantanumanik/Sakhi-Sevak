@extends('layouts.admin', ['title' => 'SOS & Support Desk'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>🚨 Safety SOS &amp; Customer Support Desk</h1>
        <p>Monitor live emergency SOS triggers, inspect GPS coordinates, and resolve customer or partner complaints.</p>
    </div>
</div>

<!-- KPI Strip -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card" style="border-color: {{ $openSosCount > 0 ? '#FECACA' : '#E2E8F0' }}; background: {{ $openSosCount > 0 ? '#FEF2F2' : '#FFFFFF' }};">
        <div class="stat-label" style="color: #991B1B;">Active SOS Alerts</div>
        <div class="stat-value" style="color: #DC2626;">{{ $openSosCount }}</div>
        <div class="stat-hint">Requires immediate safety response</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Open Support Tickets</div>
        <div class="stat-value" style="color: #0D5CA8;">{{ $openTicketsCount }}</div>
        <div class="stat-hint">Open &amp; in-progress complaints</div>
    </div>
</div>

<!-- Live SOS Alerts Table -->
<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        🆘 Emergency SOS Alerts ({{ $sosAlerts->count() }})
    </h3>

    @if($sosAlerts->isEmpty())
        <div style="text-align: center; padding: 28px 16px; color: #64748B; font-size: 13px;">
            ✅ No SOS emergency alerts recorded.
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Alert &amp; Time</th>
                        <th>Raised By</th>
                        <th>Booking / Service</th>
                        <th>GPS Location</th>
                        <th>Status</th>
                        <th>Response Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sosAlerts as $alert)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #DC2626;">#SOS-{{ $alert->id }} ({{ strtoupper($alert->alert_type ?? 'emergency') }})</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $alert->created_at->format('d M Y, h:i A') }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $alert->user->name ?? 'User' }} ({{ ucfirst($alert->user_role ?? 'user') }})</div>
                                <div style="font-size: 11.5px; color: #475569;">📞 {{ $alert->user->phone ?? 'N/A' }}</div>
                            </td>
                            <td>
                                @if($alert->booking)
                                    <a href="{{ route('admin.bookings.show', $alert->booking) }}" style="font-weight: 700; color: #0D5CA8; text-decoration: none;">
                                        #{{ $alert->booking->booking_number }}
                                    </a>
                                    <div style="font-size: 11px; color: #64748B;">{{ $alert->booking->service->name ?? 'Service' }}</div>
                                @else
                                    <span style="color: #94A3B8;">—</span>
                                @endif
                            </td>
                            <td>
                                @if($alert->latitude && $alert->longitude)
                                    <a href="https://maps.google.com/?q={{ $alert->latitude }},{{ $alert->longitude }}" target="_blank" style="font-size: 11.5px; font-weight: 700; color: #0D5CA8;">
                                        📍 Open Map
                                    </a>
                                @else
                                    <span style="color: #94A3B8; font-size: 11px;">No GPS</span>
                                @endif
                            </td>
                            <td>
                                <span class="status-badge {{ in_array($alert->status, ['resolved', 'false_alarm']) ? 'badge-approved' : 'badge-rejected' }}">
                                    {{ str_replace('_', ' ', $alert->status) }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.support.sos.update', $alert) }}" method="POST" style="display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    @csrf
                                    <select name="status" style="padding: 4px 8px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px;">
                                        <option value="active" {{ $alert->status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="acknowledged" {{ $alert->status === 'acknowledged' ? 'selected' : '' }}>Acknowledged</option>
                                        <option value="resolved" {{ $alert->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                        <option value="false_alarm" {{ $alert->status === 'false_alarm' ? 'selected' : '' }}>False Alarm</option>
                                    </select>
                                    <input type="text" name="admin_notes" value="{{ $alert->admin_notes }}" placeholder="Safety notes..." style="padding: 4px 8px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px; width: 130px;">
                                    <button type="submit" class="btn-admin-primary" style="padding: 4px 10px; font-size: 11.5px;">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Support Tickets Queue -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin: 0;">
            🎫 Customer &amp; Partner Support Tickets
        </h3>
        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
            @foreach(['' => 'All', 'open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $lbl)
                <a href="{{ route('admin.support', $k ? ['status' => $k] : []) }}"
                   style="padding: 5px 11px; border-radius: 8px; font-size: 11.5px; font-weight: 700; text-decoration: none; border: 1px solid {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($status === $k || ($k === '' && !$status)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($status === $k || ($k === '' && !$status)) ? '#FFFFFF' : '#475569' }};">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
    </div>

    @if($tickets->isEmpty())
        <div style="text-align: center; padding: 36px 16px; color: #64748B; font-size: 13px;">
            No support tickets found.
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>User &amp; Booking</th>
                        <th>Complaint / Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Admin Resolution</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $t)
                        <tr>
                            <td>
                                <div style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #0D5CA8;">{{ $t->ticket_number }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $t->created_at->format('d M Y') }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $t->user->name ?? 'User' }}</div>
                                <div style="font-size: 11px; color: #64748B;">📞 {{ $t->user->phone ?? 'N/A' }}</div>
                                @if($t->booking)
                                    <div style="font-size: 11px; color: #0D5CA8;">Booking #{{ $t->booking->booking_number }}</div>
                                @endif
                            </td>
                            <td style="max-width: 260px;">
                                <div style="font-weight: 800; color: #0F172A;">{{ $t->subject }}</div>
                                <div style="font-size: 11.5px; color: #475569; margin-top: 2px;">{{ $t->description }}</div>
                            </td>
                            <td>
                                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; padding: 2px 7px; border-radius: 4px; background: {{ $t->priority === 'high' ? '#FEE2E2' : '#F1F5F9' }}; color: {{ $t->priority === 'high' ? '#B91C1C' : '#334155' }};">
                                    {{ $t->priority ?? 'normal' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-badge {{ in_array($t->status, ['resolved', 'closed']) ? 'badge-approved' : 'badge-pending' }}">
                                    {{ str_replace('_', ' ', $t->status) }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.support.tickets.update', $t) }}" method="POST" style="display: flex; flex-direction: column; gap: 6px; min-width: 210px;">
                                    @csrf
                                    <div style="display: flex; gap: 6px;">
                                        <select name="status" style="flex: 1; padding: 5px 8px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px;">
                                            <option value="open" {{ $t->status === 'open' ? 'selected' : '' }}>Open</option>
                                            <option value="in_progress" {{ $t->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                            <option value="resolved" {{ $t->status === 'resolved' ? 'selected' : '' }}>Resolved</option>
                                            <option value="closed" {{ $t->status === 'closed' ? 'selected' : '' }}>Closed</option>
                                        </select>
                                        <button type="submit" class="btn-admin-primary" style="padding: 5px 10px; font-size: 11.5px;">Update</button>
                                    </div>
                                    <input type="text" name="resolution_notes" value="{{ $t->resolution_notes }}" placeholder="Admin reply / resolution notes..." style="padding: 5px 8px; border-radius: 6px; border: 1px solid #CBD5E1; font-size: 11.5px;">
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($tickets, 'links'))
            <div style="margin-top: 16px;">{{ $tickets->links() }}</div>
        @endif
    @endif
</div>
@endsection
