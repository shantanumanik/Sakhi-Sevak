@extends('layouts.admin', ['title' => 'Partner Subscription Plans & Monetization'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Partner Subscription Plans &amp; Monetization</h1>
        <p>Monetize your service provider network through recurring subscriptions, tiered platform commission cuts, and priority dispatch privileges.</p>
    </div>
    <button type="button" onclick="document.getElementById('addPartnerPlanModal').style.display='flex'" class="btn-admin-primary">
        ➕ Create Partner Subscription Tier
    </button>
</div>

<!-- Revenue & Subscription Stats -->
<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #10B981;">
        <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Subscription Revenue</span>
        <div style="font-size: 24px; font-weight: 900; color: #0F172A; margin-top: 6px;">₹{{ number_format($totalRevenue, 2) }}</div>
        <span style="font-size: 11px; color: #10B981; font-weight: 600;">Recurring platform access fees</span>
    </div>

    <div class="card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #3B82F6;">
        <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Active Subscribed Partners</span>
        <div style="font-size: 24px; font-weight: 900; color: #0F172A; margin-top: 6px;">{{ $activeSubscribersCount }}</div>
        <span style="font-size: 11px; color: #3B82F6; font-weight: 600;">Technicians on premium tiers</span>
    </div>

    <div class="card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #F59E0B;">
        <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Active Subscription Tiers</span>
        <div style="font-size: 24px; font-weight: 900; color: #0F172A; margin-top: 6px;">{{ $plans->where('is_active', true)->count() }}</div>
        <span style="font-size: 11px; color: #F59E0B; font-weight: 600;">Available for technicians in-app</span>
    </div>

    <div class="card" style="margin-bottom: 0; padding: 18px 20px; border-left: 4px solid #8B5CF6;">
        <span style="font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase;">Standard Commission</span>
        <div style="font-size: 24px; font-weight: 900; color: #0F172A; margin-top: 6px;">15.0%</div>
        <span style="font-size: 11px; color: #64748B; font-weight: 600;">Charged to free tier partners</span>
    </div>
</div>

<!-- Active Plans List Card (Full Width) -->
<div class="card" style="margin-bottom: 24px;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Configured Partner Tiers ({{ $plans->count() }})
    </h3>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Tier Name</th>
                        <th>Price</th>
                        <th>Validity</th>
                        <th>Commission %</th>
                        <th>Dispatch Priority</th>
                        <th>Active Partners</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                        <tr>
                            <td>
                                <div style="font-weight: 700; color: #0F172A;">{{ $plan->name }}</div>
                                @if($plan->badge)
                                    <span style="display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 800; background: #FEF3C7; color: #D97706; margin-top: 2px;">
                                        {{ $plan->badge }}
                                    </span>
                                @endif
                            </td>
                            <td style="font-weight: 700;">₹{{ number_format($plan->price, 2) }}</td>
                            <td>{{ $plan->duration_days }} Days</td>
                            <td>
                                @if((float) $plan->commission_percentage === 0.0)
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; background: #DCFCE7; color: #166534;">
                                        0% Zero Commission
                                    </span>
                                @else
                                    <span style="font-weight: 700; color: #0F172A;">{{ $plan->commission_percentage }}%</span>
                                    <span style="font-size: 10px; color: #64748B;">(Save {{ round(((15 - $plan->commission_percentage) / 15) * 100) }}%)</span>
                                @endif
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #3B82F6;">{{ $plan->priority_multiplier }}x</span>
                                @if($plan->lead_priority)
                                    <span style="font-size: 10px; color: #10B981; font-weight: 700;">⚡ 1st Priority</span>
                                @endif
                            </td>
                            <td style="font-weight: 700; text-align: center;">{{ $plan->active_subscribers_count }}</td>
                            <td>
                                @if($plan->is_active)
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-danger">Disabled</span>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button"
                                            onclick="openEditPartnerPlan({{ Js::from($plan) }})"
                                            style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.partner_plans.toggle', $plan) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn-action" style="font-size: 11px; padding: 4px 8px;">
                                            {{ $plan->is_active ? 'Disable' : 'Enable' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.partner_plans.destroy', $plan) }}" method="POST" onsubmit="return confirm('Delete partner plan {{ addslashes($plan->name) }}?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 4px 8px; font-size: 11px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94A3B8; padding: 24px;">No partner plans configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
</div>

<!-- Add Partner Plan Modal -->
<div id="addPartnerPlanModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 520px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Create Partner Subscription Tier</h3>
            <button type="button" onclick="document.getElementById('addPartnerPlanModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.partner_plans.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Plan Name *</label>
                    <input type="text" name="name" placeholder="e.g. Gold Partner Club" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Badge Label</label>
                    <input type="text" name="badge" placeholder="GOLD PRO" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Monthly Price (₹) *</label>
                    <input type="number" step="0.01" name="price" placeholder="999" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Validity (Days) *</label>
                    <input type="number" name="duration_days" value="30" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Platform Commission (%) *</label>
                    <input type="number" step="0.01" name="commission_percentage" value="5.00" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Priority Multiplier *</label>
                    <input type="number" step="0.05" name="priority_multiplier" value="1.50" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 700; color: #1E293B; cursor: pointer;">
                    <input type="checkbox" name="lead_priority" value="1" checked style="width: 16px; height: 16px;">
                    First-Look Lead Priority (Dispatch to this tier first)
                </label>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Perks (One per line)</label>
                <textarea name="perks" rows="3" placeholder="5% Super-Low Commission&#10;1.5x Instant Lead Dispatch" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description / Marketing Pitch</label>
                <textarea name="description" rows="2" placeholder="Summary for technicians..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addPartnerPlanModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Partner Plan</button>
            </div>
        </form>
    </div>
</div>

<!-- Recent Subscriptions Ledger -->
<div class="card" style="margin-bottom: 0;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        📋 Recent Partner Subscriptions Ledger
    </h3>

    <div class="table-container">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sub ID</th>
                    <th>Partner</th>
                    <th>Tier / Plan</th>
                    <th>Fee Paid</th>
                    <th>Commission Tier</th>
                    <th>Valid From</th>
                    <th>Expires At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentSubscriptions as $sub)
                    <tr>
                        <td style="font-family: monospace; font-size: 11px; font-weight: 700;">{{ $sub->subscription_number }}</td>
                        <td>
                            <div style="font-weight: 700; color: #0F172A;">{{ $sub->provider?->name ?? 'Unknown Partner' }}</div>
                            <div style="font-size: 11px; color: #64748B;">{{ $sub->provider?->phone }}</div>
                        </td>
                        <td>
                            <span style="font-weight: 700; color: #0F172A;">{{ $sub->plan?->name }}</span>
                            @if($sub->plan?->badge)
                                <span style="display: inline-block; padding: 1px 5px; border-radius: 4px; font-size: 9px; font-weight: 800; background: #FEF3C7; color: #D97706;">
                                    {{ $sub->plan->badge }}
                                </span>
                            @endif
                        </td>
                        <td style="font-weight: 700;">₹{{ number_format($sub->price_paid, 2) }}</td>
                        <td>
                            <span style="font-weight: 800; color: #10B981;">{{ $sub->commission_percentage }}%</span>
                            <span style="font-size: 11px; color: #64748B;">({{ $sub->priority_multiplier }}x lead priority)</span>
                        </td>
                        <td>{{ $sub->starts_at?->format('d M Y') }}</td>
                        <td>
                            <span style="font-weight: 600;">{{ $sub->expires_at?->format('d M Y') }}</span>
                            @if($sub->isActive())
                                <div style="font-size: 10px; color: #10B981; font-weight: 700;">{{ $sub->daysRemaining() }} days left</div>
                            @else
                                <div style="font-size: 10px; color: #EF4444; font-weight: 700;">Expired</div>
                            @endif
                        </td>
                        <td>
                            @if($sub->isActive())
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">Expired</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align: center; color: #94A3B8; padding: 24px;">No partner subscriptions recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Partner Plan Modal -->
<div id="editPartnerPlanModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 500px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Partner Plan</h3>
            <button type="button" onclick="document.getElementById('editPartnerPlanModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editPartnerPlanForm" method="POST">
            @csrf
            @method('PUT')
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Plan Name *</label>
                    <input type="text" name="name" id="editPPName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Badge</label>
                    <input type="text" name="badge" id="editPPBadge" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Price (₹) *</label>
                    <input type="number" step="0.01" name="price" id="editPPPrice" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Days *</label>
                    <input type="number" name="duration_days" id="editPPDays" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Commission (%) *</label>
                    <input type="number" step="0.01" name="commission_percentage" id="editPPComm" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Priority Multiplier *</label>
                    <input type="number" step="0.05" name="priority_multiplier" id="editPPPriority" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Perks (One per line)</label>
                <textarea name="perks" id="editPPPerks" rows="3" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description</label>
                <textarea name="description" id="editPPDesc" rows="2" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 16px; margin-bottom: 18px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="lead_priority" id="editPPLead" value="1"> First-Look Priority
                </label>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editPPActive" value="1"> Active Plan
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editPartnerPlanModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditPartnerPlan(plan) {
    document.getElementById('editPartnerPlanForm').action = '/admin/partner-plans/' + plan.id;
    document.getElementById('editPPName').value = plan.name || '';
    document.getElementById('editPPBadge').value = plan.badge || '';
    document.getElementById('editPPPrice').value = plan.price ?? 0;
    document.getElementById('editPPDays').value = plan.duration_days ?? 30;
    document.getElementById('editPPComm').value = plan.commission_percentage ?? 5;
    document.getElementById('editPPPriority').value = plan.priority_multiplier ?? 1.5;
    document.getElementById('editPPPerks').value = Array.isArray(plan.perks) ? plan.perks.join('\n') : '';
    document.getElementById('editPPDesc').value = plan.description || '';
    document.getElementById('editPPLead').checked = Boolean(plan.lead_priority);
    document.getElementById('editPPActive').checked = Boolean(plan.is_active);
    document.getElementById('editPartnerPlanModal').style.display = 'flex';
}
</script>
@endsection
