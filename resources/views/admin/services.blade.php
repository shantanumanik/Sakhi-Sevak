@extends('layouts.admin', ['title' => 'Services Catalog Management'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Services Catalog &amp; Pricing Engine</h1>
        <p>Configure individual home maintenance items, Urban Company-style transparent pricing, durations, and promo tags.</p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('admin.categories') }}" class="btn-admin-secondary">
            📁 Manage Categories &rarr;
        </a>
        <button type="button" onclick="document.getElementById('addServiceModal').style.display='flex'" class="btn-admin-primary">
            ➕ Add Service to Catalog
        </button>
    </div>
</div>

<!-- Catalog Table Card (Full Width) -->
<div class="card" style="margin-bottom: 0;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Catalog Offerings ({{ $services->total() }})
    </h3>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Service Title</th>
                        <th>Category</th>
                        <th>Standard Price</th>
                        <th>Promo Price</th>
                        <th>Duration</th>
                        <th>Tag</th>
                        <th>Booking Model</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $srv)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $srv->name }}</div>
                                <div style="font-size: 11px; color: #64748B; max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    {{ $srv->description }}
                                </div>
                            </td>
                            <td>
                                <span style="background: #F1F5F9; color: #0D5CA8; font-weight: 700; font-size: 11.5px; padding: 2px 7px; border-radius: 4px;">
                                    {{ $srv->category->name ?? 'General' }}
                                </span>
                            </td>
                            <td style="font-weight: 700; color: #334155;">
                                ₹{{ number_format($srv->price, 2) }}
                            </td>
                            <td>
                                @if($srv->discount_price)
                                    <span style="font-weight: 800; color: #10B981;">₹{{ number_format($srv->discount_price, 2) }}</span>
                                @else
                                    <span style="color: #94A3B8;">—</span>
                                @endif
                            </td>
                            <td style="font-size: 12px; color: #64748B;">
                                {{ $srv->duration_minutes }} mins
                            </td>
                            <td>
                                @if($srv->is_popular)
                                    <span style="background: #FEF3C7; color: #B45309; font-weight: 800; font-size: 10.5px; padding: 2px 6px; border-radius: 4px;">
                                        ★ Popular
                                    </span>
                                @else
                                    <span style="color: #94A3B8; font-size: 11px;">Standard</span>
                                @endif
                            </td>
                            <td>
                                <form action="{{ route('admin.services.toggle_subscription', $srv) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit"
                                            title="Click to toggle Subscription vs One-Time Only for this service"
                                            style="cursor: pointer; border: 1px solid {{ $srv->supports_subscription ? '#A7F3D0' : '#CBD5E1' }}; background: {{ $srv->supports_subscription ? '#ECFDF5' : '#F8FAFC' }}; color: {{ $srv->supports_subscription ? '#047857' : '#475569' }}; font-size: 11px; font-weight: 700; padding: 4px 9px; border-radius: 9999px; white-space: nowrap;">
                                        {{ $srv->supports_subscription ? '🔁 Subscription' : '⚡ One-Time Only' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form action="{{ route('admin.services.toggle', $srv) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $srv->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $srv->is_active ? '✓ Active' : '✕ Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button"
                                            onclick="openEditService({{ Js::from($srv) }})"
                                            style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.services.destroy', $srv) }}" method="POST" onsubmit="return confirm('Delete service {{ addslashes($srv->name) }}?');" style="display: inline;">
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

        <div style="margin-top: 18px;">
            {{ $services->links() }}
        </div>
</div>

<!-- Add Service Modal -->
<div id="addServiceModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 520px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add Service to Catalog</h3>
            <button type="button" onclick="document.getElementById('addServiceModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.services.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Parent Category *</label>
                <select name="category_id" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; background: #FFFFFF;">
                    <option value="">Select Category</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Service Title *</label>
                <input type="text" name="name" placeholder="e.g. Geyser Installation &amp; Piping" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Base Price (₹) *</label>
                    <input type="number" step="0.01" name="price" placeholder="499" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount (₹)</label>
                    <input type="number" step="0.01" name="discount_price" placeholder="399" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Duration (Mins) *</label>
                    <input type="number" name="duration_minutes" value="60" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Booking Model</label>
                    <select name="supports_subscription" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; background: #FFFFFF;">
                        <option value="">Inherit from Parent Category</option>
                        <option value="0">⚡ One-Time Only</option>
                        <option value="1">🔁 Subscription + One-Time</option>
                    </select>
                </div>
                <div style="display: flex; align-items: center; padding-top: 18px;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #334155; cursor: pointer;">
                        <input type="checkbox" name="is_popular" value="1"> ★ Featured Tag
                    </label>
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Service Scope &amp; Details</label>
                <textarea name="description" rows="3" placeholder="What is included, parts warranty, diagnostic inspection..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addServiceModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Add Service to Catalog</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div id="editServiceModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 500px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Service</h3>
            <button type="button" onclick="document.getElementById('editServiceModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editServiceForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Parent Category *</label>
                <select name="category_id" id="editSrvCategory" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Service Title *</label>
                <input type="text" name="name" id="editSrvName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Base Price (₹) *</label>
                    <input type="number" step="0.01" name="price" id="editSrvPrice" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Discount (₹)</label>
                    <input type="number" step="0.01" name="discount_price" id="editSrvDiscount" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Mins *</label>
                    <input type="number" name="duration_minutes" id="editSrvDuration" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Service Scope &amp; Details</label>
                <textarea name="description" id="editSrvDesc" rows="3" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 14px; margin-bottom: 18px; padding: 10px 12px; background: #F8FAFC; border-radius: 8px; border: 1px solid #E2E8F0;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editSrvActive" value="1"> Active
                </label>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_popular" id="editSrvPopular" value="1"> ★ Popular
                </label>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="supports_subscription" id="editSrvSub" value="1"> 🔁 Subscribable
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editServiceModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditService(srv) {
    document.getElementById('editServiceForm').action = '/admin/services/' + srv.id;
    document.getElementById('editSrvCategory').value = srv.category_id;
    document.getElementById('editSrvName').value = srv.name || '';
    document.getElementById('editSrvPrice').value = srv.price ?? '';
    document.getElementById('editSrvDiscount').value = srv.discount_price ?? '';
    document.getElementById('editSrvDuration').value = srv.duration_minutes ?? 60;
    document.getElementById('editSrvDesc').value = srv.description || '';
    document.getElementById('editSrvActive').checked = Boolean(srv.is_active);
    document.getElementById('editSrvPopular').checked = Boolean(srv.is_popular);
    document.getElementById('editSrvSub').checked = Boolean(srv.supports_subscription);
    document.getElementById('editServiceModal').style.display = 'flex';
}
</script>
@endsection
