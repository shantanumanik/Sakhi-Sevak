@extends('layouts.app')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Notifications</h1>
        <p class="page-subtitle">Updates on your bookings, assignments, refunds, and messages</p>
    </div>
</div>

<div class="card">
    @if($notifications->isEmpty())
        <div style="text-align: center; padding: 40px; color: var(--text-muted);">
            <div style="font-size: 32px; margin-bottom: 8px;">🔔</div>
            <p>You have no notifications at this time.</p>
        </div>
    @else
        <div style="display: flex; flex-direction: column; gap: 12px;">
            @foreach($notifications as $notif)
                <div style="display: flex; justify-content: space-between; align-items: flex-start; padding: 14px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: #ffffff;">
                    <div style="display: flex; gap: 12px;">
                        <div style="font-size: 20px;">
                            @if($notif->icon === 'check-circle' || $notif->icon === 'check') ✅
                            @elseif($notif->icon === 'truck') 🚚
                            @elseif($notif->icon === 'x-circle') ❌
                            @elseif($notif->icon === 'arrow-uturn-left') 💸
                            @elseif($notif->icon === 'clock') ⏰
                            @else 🔔
                            @endif
                        </div>
                        <div>
                            <div style="font-weight: 700; font-size: 15px; color: var(--text-main);">{{ $notif->title }}</div>
                            <div style="font-size: 13px; color: var(--text-muted); margin: 3px 0 6px;">{{ $notif->message }}</div>
                            <div style="font-size: 11px; color: var(--text-muted);">{{ $notif->created_at->diffForHumans() }}</div>
                        </div>
                    </div>

                    @if($notif->action_url)
                        <a href="{{ url($notif->action_url) }}" class="btn btn-secondary btn-sm" style="white-space: nowrap;">View</a>
                    @endif
                </div>
            @endforeach
        </div>

        <div style="margin-top: 20px;">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
