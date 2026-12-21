@extends('layouts.admin', ['title' => 'Service Categories'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Service Categories Engine</h1>
        <p>Configure primary service trade domains, visual icons, ordering, and catalog groupings.</p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <a href="{{ route('admin.services') }}" class="btn-admin-secondary">
            🛠️ View Services Catalog &rarr;
        </a>
        <button type="button" onclick="document.getElementById('addCategoryModal').style.display='flex'" class="btn-admin-primary">
            ➕ Add Service Category
        </button>
    </div>
</div>

<!-- Existing Categories List Card (Full Width) -->
<div class="card" style="margin-bottom: 0;">
    <h3 style="font-size: 15px; font-weight: 800; color: #0F172A; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
        Active Categories ({{ $categories->count() }})
    </h3>

        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Category Name &amp; Slug</th>
                        <th>Icon</th>
                        <th>Catalog Services</th>
                        <th>Booking Model</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $cat)
                        <tr>
                            <td style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: #64748B;">
                                {{ $cat->sort_order }}
                            </td>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $cat->name }}</div>
                                <div style="font-family: 'JetBrains Mono', monospace; font-size: 11px; color: #94A3B8;">/category/{{ $cat->slug }}</div>
                            </td>
                            <td>
                                <span style="background: #F1F5F9; color: #0D5CA8; font-weight: 700; font-size: 11.5px; padding: 3px 8px; border-radius: 6px;">
                                    {{ $cat->icon ?? 'sparkles' }}
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #0F172A;">{{ $cat->all_services_count }} services</span>
                            </td>
                            <td>
                                <form action="{{ route('admin.categories.toggle_subscription', $cat) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit"
                                            title="Click to toggle subscription support for this category"
                                            style="cursor: pointer; border: 1px solid {{ $cat->supports_subscription ? '#A7F3D0' : '#CBD5E1' }}; background: {{ $cat->supports_subscription ? '#ECFDF5' : '#F8FAFC' }}; color: {{ $cat->supports_subscription ? '#047857' : '#475569' }}; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 9999px;">
                                        {{ $cat->supports_subscription ? '🔁 Subscription Enabled' : '⚡ One-Time Only' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <form action="{{ route('admin.categories.toggle', $cat) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $cat->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $cat->is_active ? '✓ Active' : '✕ Inactive' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button"
                                            onclick="openEditCategory({{ Js::from($cat) }})"
                                            style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Delete category {{ addslashes($cat->name) }}?');" style="display: inline;">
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

<!-- Add Category Modal -->
<div id="addCategoryModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add Service Category</h3>
            <button type="button" onclick="document.getElementById('addCategoryModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Category Name *</label>
                <input type="text" name="name" placeholder="e.g. Pest Control Services" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Icon Keyword</label>
                    <input type="text" name="icon" placeholder="e.g. bug, bolt, wrench" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Display Order</label>
                    <input type="number" name="sort_order" value="0" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description</label>
                <textarea name="description" rows="3" placeholder="Brief summary for customers..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="margin-bottom: 18px; padding: 10px 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="supports_subscription" value="1" style="width: 16px; height: 16px; accent-color: #0D5CA8;">
                    <span>🔁 Subscription-Based Category</span>
                </label>
                <p style="font-size: 11px; color: #64748B; margin: 4px 0 0 24px;">
                    Allow customers to book recurring Weekly, Bi-weekly, Monthly, or Custom schedules for services in this category.
                </p>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('addCategoryModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Create Category</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editCategoryModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Service Category</h3>
            <button type="button" onclick="document.getElementById('editCategoryModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editCategoryForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Category Name *</label>
                <input type="text" name="name" id="editCatName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Icon Keyword</label>
                    <input type="text" name="icon" id="editCatIcon" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Display Order</label>
                    <input type="number" name="sort_order" id="editCatOrder" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Description</label>
                <textarea name="description" id="editCatDesc" rows="3" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;"></textarea>
            </div>
            <div style="display: flex; gap: 16px; margin-bottom: 18px; padding: 10px 12px; background: #F8FAFC; border-radius: 8px; border: 1px solid #E2E8F0;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editCatActive" value="1"> Active
                </label>
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="supports_subscription" id="editCatSub" value="1"> 🔁 Subscription-Based
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editCategoryModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCategory(cat) {
    document.getElementById('editCategoryForm').action = '/admin/categories/' + cat.id;
    document.getElementById('editCatName').value = cat.name || '';
    document.getElementById('editCatIcon').value = cat.icon || '';
    document.getElementById('editCatOrder').value = cat.sort_order ?? 0;
    document.getElementById('editCatDesc').value = cat.description || '';
    document.getElementById('editCatActive').checked = Boolean(cat.is_active);
    document.getElementById('editCatSub').checked = Boolean(cat.supports_subscription);
    document.getElementById('editCategoryModal').style.display = 'flex';
}
</script>
@endsection
