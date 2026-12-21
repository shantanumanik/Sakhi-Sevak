@extends('layouts.admin', ['title' => 'Standard Rate Cards'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>🔧 Standard Spare Parts &amp; Extra Labour Rate Cards</h1>
        <p>Control approved spare-part pricing that technicians can request during doorstep scope expansion.</p>
    </div>
    <button type="button" onclick="document.getElementById('addRateCardModal').style.display='flex'" class="btn-admin-primary">
        ➕ Add Rate Card Item
    </button>
</div>

<!-- Rate Cards Table (Full Width) -->
<div class="card" style="margin-bottom: 0;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin: 0;">
                Approved Rate Cards ({{ method_exists($rateCards, 'total') ? $rateCards->total() : $rateCards->count() }})
            </h3>
            <form action="{{ route('admin.rate_cards') }}" method="GET" style="display: flex; gap: 8px;">
                <select name="category_id" onchange="this.form.submit()" style="padding: 5px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12px;">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ (string) $categoryId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Approved Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rateCards as $rc)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $rc->item_name }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $rc->item_code }} {{ $rc->unit ? '• per '.$rc->unit : '' }}</div>
                            </td>
                            <td><span style="background: #F1F5F9; color: #0D5CA8; font-weight: 700; font-size: 11px; padding: 2px 7px; border-radius: 4px;">{{ $rc->category->name ?? 'General' }}</span></td>
                            <td style="font-size: 12px; text-transform: capitalize; color: #475569;">{{ str_replace('_', ' ', $rc->type) }}</td>
                            <td style="font-weight: 800; color: #059669;">₹{{ number_format($rc->price, 2) }}</td>
                            <td>
                                <form action="{{ route('admin.rate_cards.toggle', $rc) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $rc->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $rc->is_active ? '✓ Active' : '✕ Disabled' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <button type="button" onclick="openEditRateCard({{ Js::from($rc) }})" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">Edit</button>
                                    <form action="{{ route('admin.rate_cards.destroy', $rc) }}" method="POST" onsubmit="return confirm('Delete rate card {{ addslashes($rc->item_name) }}?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #FECACA; background: #FEF2F2; color: #DC2626; cursor: pointer;">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 28px; color: #94A3B8;">No rate card items configured yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($rateCards, 'links'))
            <div style="margin-top: 16px;">{{ $rateCards->links() }}</div>
        @endif
</div>

<!-- Add Rate Card Modal -->
<div id="addRateCardModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add Rate Card Item</h3>
            <button type="button" onclick="document.getElementById('addRateCardModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.rate_cards.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Category *</label>
                <select name="category_id" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; background: #FFFFFF;">
                    <option value="">Select Category</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Item / Part Name *</label>
                <input type="text" name="item_name" placeholder="e.g. AC Capacitor (36 MFD)" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Type *</label>
                    <select name="type" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px; background: #FFFFFF;">
                        <option value="spare_part">Spare Part</option>
                        <option value="extra_labour">Extra Labour</option>
                        <option value="consumable">Consumable</option>
                        <option value="inspection_fee">Inspection Fee</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Price (₹) *</label>
                    <input type="number" step="0.01" name="price" placeholder="450" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Unit</label>
                    <input type="text" name="unit" placeholder="piece / ft" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px;">
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description</label>
                <textarea name="description" rows="2" placeholder="Warranty or installation notes..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addRateCardModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Rate Card Item</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Rate Card Modal -->
<div id="editRateCardModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Rate Card Item</h3>
            <button type="button" onclick="document.getElementById('editRateCardModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editRateCardForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Category *</label>
                <select name="category_id" id="editRcCat" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Item Name *</label>
                <input type="text" name="item_name" id="editRcName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Type *</label>
                    <select name="type" id="editRcType" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px;">
                        <option value="spare_part">Spare Part</option>
                        <option value="extra_labour">Extra Labour</option>
                        <option value="consumable">Consumable</option>
                        <option value="inspection_fee">Inspection Fee</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Price (₹) *</label>
                    <input type="number" step="0.01" name="price" id="editRcPrice" required style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Unit</label>
                    <input type="text" name="unit" id="editRcUnit" style="width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 12.5px;">
                </div>
            </div>
            <div style="margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editRcActive" value="1"> Active Item
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editRateCardModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditRateCard(rc) {
    document.getElementById('editRateCardForm').action = '/admin/rate-cards/' + rc.id;
    document.getElementById('editRcCat').value = rc.category_id;
    document.getElementById('editRcName').value = rc.item_name || '';
    document.getElementById('editRcType').value = rc.type || 'spare_part';
    document.getElementById('editRcPrice').value = rc.price ?? 0;
    document.getElementById('editRcUnit').value = rc.unit || '';
    document.getElementById('editRcActive').checked = Boolean(rc.is_active);
    document.getElementById('editRateCardModal').style.display = 'flex';
}
</script>
@endsection
