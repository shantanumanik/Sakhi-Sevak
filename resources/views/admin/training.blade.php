@extends('layouts.admin', ['title' => 'Partner Academy LMS'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>🎓 Partner Training &amp; Academy LMS</h1>
        <p>Manage technician training video modules, passing scores, and monitor partner skill certifications.</p>
    </div>
    <button type="button" onclick="document.getElementById('addTrainingModal').style.display='flex'" class="btn-admin-primary">
        ➕ Add Training Module
    </button>
</div>

<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Training Modules ({{ $modules->count() }})
    </h3>
    @if($modules->isEmpty())
        <div style="text-align: center; padding: 36px 16px; color: #64748B; font-size: 13px;">No training modules configured yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Module Title &amp; Category</th>
                        <th>Duration</th>
                        <th>Pass Score</th>
                        <th>Completions</th>
                        <th>Mandatory</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($modules as $m)
                        <tr>
                            <td style="font-weight: 700; color: #64748B;">#{{ $m->order }}</td>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $m->title }}</div>
                                <div style="font-size: 11px; color: #0D5CA8;">{{ $m->category->name ?? 'All Trades' }}</div>
                            </td>
                            <td style="font-size: 12px;">{{ $m->duration_minutes }} mins</td>
                            <td style="font-weight: 700; color: #059669;">{{ $m->passing_score }}%</td>
                            <td style="font-weight: 700;">{{ $m->progress_count }} partners</td>
                            <td>
                                <span class="status-badge {{ $m->is_mandatory ? 'badge-pending' : 'badge-approved' }}">
                                    {{ $m->is_mandatory ? 'Mandatory' : 'Optional' }}
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <button type="button" onclick="openEditTraining({{ Js::from($m) }})" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">Edit</button>
                                    <form action="{{ route('admin.training.destroy', $m) }}" method="POST" onsubmit="return confirm('Delete module?');" style="display: inline;">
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

<!-- Recent Partner Progress -->
<div class="card">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Recent Partner Quiz Completions
    </h3>
    @if($recentProgress->isEmpty())
        <div style="text-align: center; padding: 24px; color: #94A3B8; font-size: 12.5px;">No partner quiz completions recorded yet.</div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Partner</th>
                        <th>Module</th>
                        <th>Quiz Score</th>
                        <th>Status</th>
                        <th>Completed At</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentProgress as $prog)
                        <tr>
                            <td style="font-weight: 700;">{{ $prog->provider->name ?? 'Partner' }}</td>
                            <td>{{ $prog->module->title ?? 'Module' }}</td>
                            <td style="font-weight: 800;">{{ $prog->quiz_score ?? 0 }}%</td>
                            <td><span class="status-badge {{ $prog->quiz_passed ? 'badge-approved' : 'badge-pending' }}">{{ $prog->quiz_passed ? 'Passed' : 'In Progress' }}</span></td>
                            <td style="font-size: 12px; color: #64748B;">{{ $prog->completed_at?->format('d M Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Add Training Modal -->
<div id="addTrainingModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add Training Module</h3>
            <button type="button" onclick="document.getElementById('addTrainingModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.training.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Module Title *</label>
                <input type="text" name="title" required placeholder="e.g. AC Gas Charging Safety SOP" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Video URL *</label>
                <input type="text" name="video_url" required placeholder="https://..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Duration (Min)</label>
                    <input type="number" name="duration_minutes" value="10" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Pass %</label>
                    <input type="number" name="passing_score" value="70" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Order</label>
                    <input type="number" name="order" value="1" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Trade Category</label>
                <select name="category_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    <option value="">All Trades (General)</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_mandatory" value="1" checked> Mandatory for Partner Certification
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addTrainingModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Module</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Training Modal -->
<div id="editTrainingModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Training Module</h3>
            <button type="button" onclick="document.getElementById('editTrainingModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editTrainingForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Module Title *</label>
                <input type="text" name="title" id="editTrnTitle" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Video URL *</label>
                <input type="text" name="video_url" id="editTrnVideo" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Duration</label>
                    <input type="number" name="duration_minutes" id="editTrnDur" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Pass %</label>
                    <input type="number" name="passing_score" id="editTrnPass" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Order</label>
                    <input type="number" name="order" id="editTrnOrder" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_mandatory" id="editTrnMandatory" value="1"> Mandatory Module
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editTrainingModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditTraining(m) {
    document.getElementById('editTrainingForm').action = '/admin/training/' + m.id;
    document.getElementById('editTrnTitle').value = m.title || '';
    document.getElementById('editTrnVideo').value = m.video_url || '';
    document.getElementById('editTrnDur').value = m.duration_minutes ?? 10;
    document.getElementById('editTrnPass').value = m.passing_score ?? 70;
    document.getElementById('editTrnOrder').value = m.order ?? 1;
    document.getElementById('editTrnMandatory').checked = Boolean(m.is_mandatory);
    document.getElementById('editTrainingModal').style.display = 'flex';
}
</script>
@endsection
