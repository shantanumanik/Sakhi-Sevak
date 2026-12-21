@extends('layouts.admin', ['title' => 'Dynamic Surge Pricing'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>⚡ Dynamic Surge Pricing Control</h1>
        <p>Configure peak-hour, weekend, or weather surge multipliers across bookings.</p>
    </div>
    <button type="button" onclick="document.getElementById('addSurgeModal').style.display='flex'" class="btn-admin-primary">
        ➕ Add Surge Rule
    </button>
</div>

<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Configured Surge Rules ({{ $surges->count() }})
    </h3>
    @if($surges->isEmpty())
        <div style="text-align: center; padding: 36px 16px; color: #64748B; font-size: 13px;">No surge pricing rules configured yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Rule Label</th>
                        <th>Multiplier</th>
                        <th>Time Window</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($surges as $s)
                        <tr>
                            <td style="font-weight: 800; color: #0F172A;">{{ $s->surge_label }}</td>
                            <td><span style="font-weight: 800; color: #D97706; background: #FEF3C7; padding: 3px 8px; border-radius: 6px;">{{ $s->multiplier }}x</span></td>
                            <td style="font-size: 12px; color: #475569;">{{ $s->start_time && $s->end_time ? $s->start_time.' – '.$s->end_time : 'All Day' }}</td>
                            <td style="font-size: 12px; color: #64748B;">{{ $s->reason ?: '—' }}</td>
                            <td>
                                <form action="{{ route('admin.surge.toggle', $s) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $s->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $s->is_active ? '✓ Active' : '✕ Off' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <button type="button" onclick="openEditSurge({{ Js::from($s) }})" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">Edit</button>
                                    <form action="{{ route('admin.surge.destroy', $s) }}" method="POST" onsubmit="return confirm('Delete surge rule?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Add Surge Modal -->
<div id="addSurgeModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add Surge Rule</h3>
            <button type="button" onclick="document.getElementById('addSurgeModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.surge.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Rule Label *</label>
                    <input type="text" name="surge_label" placeholder="Peak Evening Surge" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Multiplier *</label>
                    <input type="number" step="0.05" min="1" max="5" name="multiplier" value="1.25" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Start Time</label>
                    <input type="text" name="start_time" placeholder="18:00" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">End Time</label>
                    <input type="text" name="end_time" placeholder="22:00" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Reason</label>
                <input type="text" name="reason" placeholder="High evening demand / Monsoon" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" value="1" checked> Activate Immediately
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addSurgeModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Surge Rule</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Surge Modal -->
<div id="editSurgeModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Surge Rule</h3>
            <button type="button" onclick="document.getElementById('editSurgeModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editSurgeForm" method="POST">
            @csrf
            @method('PUT')
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Rule Label *</label>
                    <input type="text" name="surge_label" id="editSrgLabel" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Multiplier *</label>
                    <input type="number" step="0.05" min="1" max="5" name="multiplier" id="editSrgMult" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Start Time</label>
                    <input type="text" name="start_time" id="editSrgStart" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">End Time</label>
                    <input type="text" name="end_time" id="editSrgEnd" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Reason</label>
                <input type="text" name="reason" id="editSrgReason" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editSrgActive" value="1"> Active Rule
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editSurgeModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditSurge(s) {
    document.getElementById('editSurgeForm').action = '/admin/surge/' + s.id;
    document.getElementById('editSrgLabel').value = s.surge_label || '';
    document.getElementById('editSrgMult').value = s.multiplier ?? 1.25;
    document.getElementById('editSrgStart').value = s.start_time || '';
    document.getElementById('editSrgEnd').value = s.end_time || '';
    document.getElementById('editSrgReason').value = s.reason || '';
    document.getElementById('editSrgActive').checked = Boolean(s.is_active);
    document.getElementById('editSurgeModal').style.display = 'flex';
}
</script>
@endsection
