@extends('layouts.admin', ['title' => 'Plus Club Membership Plans'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Plus Club Membership Plans &amp; Subscriptions</h1>
        <p>Configure customer membership tiers, duration periods, flat discount percentages, and priority booking benefits.</p>
    </div>
    <button type="button" onclick="document.getElementById('addMembershipModal').style.display='flex'" class="btn-admin-primary">
        ➕ Create Subscription Plan
    </button>
</div>

<!-- Active Plans List Card (Full Width) -->
<div class="card" style="margin-bottom: 0;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Active Plus Tiers ({{ $plans->count() }})
    </h3>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Tier Name</th>
                        <th>Price</th>
                        <th>Validity</th>
                        <th>Discount Rate</th>
                        <th>Active Subscribers</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($plans as $plan)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $plan->name }}</div>
                                <span style="background: #FEF3C7; color: #B45309; font-weight: 800; font-size: 10.5px; padding: 2px 6px; border-radius: 4px;">
                                    {{ $plan->badge ?: 'Club' }}
                                </span>
                            </td>
                            <td style="font-weight: 800; color: #0D5CA8;">
                                ₹{{ number_format($plan->price, 2) }}
                            </td>
                            <td style="font-size: 12.5px; color: #475569;">
                                {{ $plan->duration_days }} days
                            </td>
                            <td>
                                <span style="font-weight: 800; color: #10B981; background: #DCFCE7; padding: 3px 8px; border-radius: 6px; font-size: 12px;">
                                    {{ number_format($plan->discount_percentage, 0) }}% OFF
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #0F172A;">{{ $plan->subscribers_count }} customers</span>
                            </td>
                            <td>
                                <form action="{{ route('admin.memberships.toggle', $plan) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $plan->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $plan->is_active ? '✓ Active' : '✕ Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button"
                                            onclick="openEditMembership({{ Js::from($plan) }})"
                                            style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.memberships.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete membership plan {{ addslashes($plan->name) }}?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
</div>

<!-- Add Membership Plan Modal -->
<div id="addMembershipModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Create Subscription Plan</h3>
            <button type="button" onclick="document.getElementById('addMembershipModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.memberships.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Plan Name *</label>
                    <input type="text" name="name" placeholder="e.g. Aajivika Diamond Plus" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Badge Label</label>
                    <input type="text" name="badge" placeholder="VIP / Gold" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Price (₹) *</label>
                    <input type="number" step="0.01" name="price" placeholder="499" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Validity (Days) *</label>
                    <input type="number" name="duration_days" value="90" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount % *</label>
                    <input type="number" step="0.01" name="discount_percentage" value="15" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Perks &amp; Highlights</label>
                <textarea name="description" rows="3" placeholder="Summary of perks, priority dispatch, zero cancellation fees..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addMembershipModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Membership Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Membership Modal -->
<div id="editMembershipModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Plus Club Plan</h3>
            <button type="button" onclick="document.getElementById('editMembershipModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editMembershipForm" method="POST">
            @csrf
            @method('PUT')
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Plan Name *</label>
                    <input type="text" name="name" id="editMemName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Badge</label>
                    <input type="text" name="badge" id="editMemBadge" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Price (₹) *</label>
                    <input type="number" step="0.01" name="price" id="editMemPrice" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Days *</label>
                    <input type="number" name="duration_days" id="editMemDays" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount % *</label>
                    <input type="number" step="0.01" name="discount_percentage" id="editMemDiscount" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Perks &amp; Highlights</label>
                <textarea name="description" id="editMemDesc" rows="3" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editMemActive" value="1"> Active Plan
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editMembershipModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditMembership(plan) {
    document.getElementById('editMembershipForm').action = '/admin/memberships/' + plan.id;
    document.getElementById('editMemName').value = plan.name || '';
    document.getElementById('editMemBadge').value = plan.badge || '';
    document.getElementById('editMemPrice').value = plan.price ?? 0;
    document.getElementById('editMemDays').value = plan.duration_days ?? 90;
    document.getElementById('editMemDiscount').value = plan.discount_percentage ?? 15;
    document.getElementById('editMemDesc').value = plan.description || '';
    document.getElementById('editMemActive').checked = Boolean(plan.is_active);
    document.getElementById('editMembershipModal').style.display = 'flex';
}
</script>
@endsection
