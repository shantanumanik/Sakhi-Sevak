@extends('layouts.admin', ['title' => 'Background Jobs & Cron Audit'])

@section('content')
<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Background Jobs & Cron Logs</h1>
            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 9999px; background: #eff6ff; color: #2563eb; font-size: 11px; font-weight: 700; border: 1px solid #bfdbfe;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: #3b82f6;"></span> Scheduled Automation
            </span>
        </div>
        <p style="font-size: 14px; color: #64748b; margin: 0;">Audit automated task executions, provider offer timeout expiries, booking reminder dispatches, and expired OTP purges.</p>
    </div>
    <div style="display: flex; gap: 8px;">
        <a href="{{ route('cron.run', ['token' => config('services.cron_token', 'sakhisevak_cron_token_2026')]) }}" target="_blank" class="btn-admin btn-admin-primary" style="display: inline-flex; align-items: center; gap: 6px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            Trigger /cron/run Now
        </a>
    </div>
</div>

<!-- Automation Status Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="stat-card">
        <div class="stat-label">Automation Engine</div>
        <div class="stat-value" style="color: #059669; font-size: 20px;">Operational</div>
        <div class="stat-hint" style="color: #64748b;">Hostinger cPanel Cron / Webhook</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Last Execution</div>
        <div class="stat-value" style="font-size: 20px; color: #0f172a;">
            {{ $lastRun ? $lastRun->executed_at->diffForHumans() : 'No runs yet' }}
        </div>
        <div class="stat-hint" style="color: #64748b;">
            {{ $lastRun ? $lastRun->executed_at->format('d M Y, h:i A') : 'Awaiting trigger' }}
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Recorded Executions</div>
        <div class="stat-value" style="color: #2563eb;">{{ number_format($totalRuns) }}</div>
        <div class="stat-hint" style="color: #64748b;">Cumulative cron batch cycles</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Execution Success Rate</div>
        <div class="stat-value" style="color: #059669;">
            {{ $totalRuns > 0 ? round(($successfulRuns / $totalRuns) * 100) : 100 }}%
        </div>
        <div class="stat-hint" style="color: #059669;">
            {{ $successfulRuns }} of {{ $totalRuns }} succeeded
        </div>
    </div>
</div>

<!-- Cron Tasks Setup Guide Banner -->
<div style="background: #0f172a; border-radius: 12px; padding: 16px 20px; margin-bottom: 24px; color: #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
    <div>
        <div style="font-weight: 700; font-size: 13.5px; color: #ffffff; margin-bottom: 2px;">Hostinger Cron Job Command</div>
        <code style="font-family: monospace; font-size: 12px; color: #38bdf8; background: #1e293b; padding: 4px 8px; border-radius: 6px;">
            curl -s "https://aajivika.sakhicredit.com/cron/run?token=sakhisevak_cron_token_2026" > /dev/null 2>&1
        </code>
    </div>
    <span style="font-size: 12px; color: #94a3b8;">Recommended Interval: <code>* * * * *</code> (Every Minute)</span>
</div>

<!-- Cron Logs Table -->
<div class="admin-card">
    <div style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">
            Execution History ({{ $logs->total() }})
        </h2>
        <span style="font-size: 12px; color: #64748b;">Showing page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
    </div>

    @if($logs->isEmpty())
        <div style="text-align: center; padding: 48px 24px; color: #94a3b8;">
            <div style="font-size: 32px; margin-bottom: 12px;">⏱️</div>
            <div style="font-size: 15px; font-weight: 600; color: #475569; margin-bottom: 4px;">No background cron tasks executed yet</div>
            <div style="font-size: 13px; max-width: 480px; margin: 0 auto 16px auto;">The cron worker has not recorded any background executions. Click the button above to run your first scheduled cycle.</div>
            <a href="{{ route('cron.run', ['token' => config('services.cron_token', 'sakhisevak_cron_token_2026')]) }}" target="_blank" class="btn-admin btn-admin-primary">
                Trigger Manual Run
            </a>
        </div>
    @else
        <div style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Execution Timestamp</th>
                        <th>Task Name</th>
                        <th>Items Processed</th>
                        <th>Status</th>
                        <th>Execution Details / Payload</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td style="font-size: 12px; color: #64748b; white-space: nowrap;">
                                <div style="font-weight: 600; color: #1e293b;">{{ $log->executed_at->format('d M Y') }}</div>
                                <div style="font-size: 11px;">{{ $log->executed_at->format('h:i:s A') }}</div>
                            </td>
                            <td>
                                <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #f1f5f9; color: #1e293b;">
                                    {{ $log->task_name }}
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #0f172a; font-size: 13px;">{{ $log->items_processed }}</span>
                                <span style="font-size: 12px; color: #64748b;">items</span>
                            </td>
                            <td>
                                @if($log->status === 'success')
                                    <span class="status-pill status-completed">Success</span>
                                @else
                                    <span class="status-pill status-cancelled">Failed</span>
                                @endif
                            </td>
                            <td>
                                @if($log->details)
                                    <pre style="background: #f8fafc; border: 1px solid #e2e8f0; padding: 6px 10px; border-radius: 6px; font-family: monospace; font-size: 11px; color: #334155; margin: 0; max-width: 420px; max-height: 80px; overflow-y: auto;">{{ json_encode($log->details, JSON_PRETTY_PRINT) }}</pre>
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
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
