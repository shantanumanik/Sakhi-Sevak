@extends('layouts.admin', ['title' => 'Promo Coupons'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>🎟️ Promo Coupons &amp; Discount Campaigns</h1>
        <p>Create, edit, and manage promotional discount codes for customer bookings and subscriptions.</p>
    </div>
    <button type="button" onclick="document.getElementById('addCouponModal').style.display='flex'" class="btn-admin-primary">
        ➕ Create Promo Coupon
    </button>
</div>

<!-- Coupons List (Full Width) -->
<div class="card" style="margin-bottom: 0;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Configured Promo Coupons ({{ $coupons->count() }})
    </h3>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Code &amp; Title</th>
                        <th>Discount</th>
                        <th>Min Order</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($coupons as $c)
                        <tr>
                            <td>
                                <span style="font-family: 'JetBrains Mono', monospace; font-weight: 800; color: #0D5CA8; background: #EFF6FF; padding: 3px 8px; border-radius: 6px;">{{ $c->code }}</span>
                                <div style="font-weight: 700; color: #0F172A; margin-top: 4px;">{{ $c->title }}</div>
                            </td>
                            <td style="font-weight: 800; color: #059669;">
                                {{ $c->discount_type === 'percentage' ? number_format($c->discount_value, 0).'%' : '₹'.number_format($c->discount_value, 0) }} OFF
                                @if($c->max_discount)
                                    <div style="font-size: 10.5px; color: #64748B;">Max ₹{{ number_format($c->max_discount, 0) }}</div>
                                @endif
                            </td>
                            <td style="font-size: 12px; color: #475569;">₹{{ number_format($c->min_order_value, 0) }}</td>
                            <td style="font-size: 12px; font-weight: 700;">{{ $c->used_count }} / {{ $c->usage_limit ?? '∞' }}</td>
                            <td>
                                <form action="{{ route('admin.coupons.toggle', $c) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $c->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $c->is_active ? '✓ Active' : '✕ Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <button type="button" onclick="openEditCoupon({{ Js::from($c) }})" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">Edit</button>
                                    <form action="{{ route('admin.coupons.destroy', $c) }}" method="POST" onsubmit="return confirm('Delete coupon {{ $c->code }}?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: #94A3B8;">No coupons configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
</div>

<!-- Add Coupon Modal -->
<div id="addCouponModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 500px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Create Promo Coupon</h3>
            <button type="button" onclick="document.getElementById('addCouponModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.coupons.store') }}" method="POST">
            @csrf
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Coupon Code *</label>
                    <input type="text" name="code" placeholder="SAKHI100" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; text-transform: uppercase;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Campaign Title *</label>
                    <input type="text" name="title" placeholder="Flat ₹100 Off First Booking" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount Type *</label>
                    <select name="discount_type" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                        <option value="fixed">Flat Amount (₹)</option>
                        <option value="percentage">Percentage (%)</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount Value *</label>
                    <input type="number" step="0.01" name="discount_value" placeholder="100" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Min Order (₹)</label>
                    <input type="number" step="0.01" name="min_order_value" value="0" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Max Cap (₹)</label>
                    <input type="number" step="0.01" name="max_discount" placeholder="200" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Usage Limit</label>
                    <input type="number" name="usage_limit" placeholder="500" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Expiry Date</label>
                <input type="date" name="expires_at" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description</label>
                <textarea name="description" rows="2" placeholder="Terms &amp; conditions..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addCouponModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Create Promo Coupon</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Coupon Modal -->
<div id="editCouponModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Promo Coupon</h3>
            <button type="button" onclick="document.getElementById('editCouponModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editCouponForm" method="POST">
            @csrf
            @method('PUT')
            <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Code *</label>
                    <input type="text" name="code" id="editCpnCode" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Title *</label>
                    <input type="text" name="title" id="editCpnTitle" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Type *</label>
                    <select name="discount_type" id="editCpnType" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                        <option value="fixed">Flat (₹)</option>
                        <option value="percentage">Percentage (%)</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Value *</label>
                    <input type="number" step="0.01" name="discount_value" id="editCpnValue" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Min Order</label>
                    <input type="number" step="0.01" name="min_order_value" id="editCpnMin" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Max Cap</label>
                    <input type="number" step="0.01" name="max_discount" id="editCpnMax" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Limit</label>
                    <input type="number" name="usage_limit" id="editCpnLimit" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editCpnActive" value="1"> Active Coupon
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editCouponModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCoupon(c) {
    document.getElementById('editCouponForm').action = '/admin/coupons/' + c.id;
    document.getElementById('editCpnCode').value = c.code || '';
    document.getElementById('editCpnTitle').value = c.title || '';
    document.getElementById('editCpnType').value = c.discount_type || 'fixed';
    document.getElementById('editCpnValue').value = c.discount_value ?? 0;
    document.getElementById('editCpnMin').value = c.min_order_value ?? 0;
    document.getElementById('editCpnMax').value = c.max_discount ?? '';
    document.getElementById('editCpnLimit').value = c.usage_limit ?? '';
    document.getElementById('editCpnActive').checked = Boolean(c.is_active);
    document.getElementById('editCouponModal').style.display = 'flex';
}
</script>
@endsection
