@extends('layouts.admin', ['title' => 'Customer CRM Directory'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Customer Relationship Management (CRM)</h1>
        <p>Browse customer accounts, active Plus Club subscription tiers, lifetime service bookings, and wallet credits.</p>
    </div>
    <button type="button" onclick="document.getElementById('createCustomerModal').style.display='flex'" class="btn-admin-primary">
        ➕ Add Customer
    </button>
</div>

<!-- Search Card -->
<div class="card" style="padding: 14px 18px; margin-bottom: 20px;">
    <form action="{{ route('admin.customers') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search customer by name, email, phone number, or city..."
               style="flex: 1; min-width: 240px; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; outline: none;">
        <button type="submit" class="btn-admin-primary">Search</button>
        @if($search)
            <a href="{{ route('admin.customers') }}" class="btn-admin-secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Customers Table Card -->
<div class="card">
    @if($customers->isEmpty())
        <div style="text-align: center; padding: 48px 16px; color: #94A3B8;">
            <div style="font-size: 32px; margin-bottom: 8px;">👥</div>
            <div style="font-size: 14px; font-weight: 700; color: #334155;">No customers found matching search</div>
            <p style="font-size: 12px; margin-top: 4px;">Try searching with a different name or phone number.</p>
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Customer Profile</th>
                        <th>Contact Coordinates</th>
                        <th>City / Area</th>
                        <th>Plus Club Status</th>
                        <th>Wallet Balance</th>
                        <th>Lifetime Bookings</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $c)
                        <tr>
                            <td>
                                <div style="font-weight: 800; color: #0F172A;">{{ $c->name }}</div>
                                <div style="font-size: 11px; color: #64748B;">ID #{{ $c->id }} • {{ $c->created_at->format('d M Y') }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">📞 {{ $c->phone }}</div>
                                <div style="font-size: 11px; color: #64748B;">✉️ {{ $c->email }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #334155;">{{ $c->city ?: 'Ahmedabad' }}</div>
                                <div style="font-size: 11px; color: #94A3B8;">{{ $c->pincode ?: '380015' }}</div>
                            </td>
                            <td>
                                @if($c->hasActiveMembership())
                                    <span style="background: #FEF3C7; color: #B45309; font-weight: 800; font-size: 11px; padding: 3px 8px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;">
                                        👑 {{ $c->membershipPlan->name }}
                                    </span>
                                    <div style="font-size: 10px; color: #64748B; margin-top: 3px;">
                                        Expires {{ $c->membership_expires_at->format('d M Y') }}
                                    </div>
                                @else
                                    <span style="color: #64748B; font-size: 11.5px; font-weight: 600;">Regular User</span>
                                @endif
                            </td>
                            <td style="font-weight: 800; color: #0D5CA8;">
                                ₹{{ number_format($c->wallet_balance, 2) }}
                            </td>
                            <td>
                                <span style="font-weight: 700; color: #0F172A; background: #F1F5F9; padding: 3px 8px; border-radius: 6px; font-size: 12px;">
                                    {{ $c->customerBookings->count() }} Orders
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('admin.customers.toggle', $c) }}" method="POST" style="display: inline;">
                                    @csrf
                                    <button type="submit" class="status-badge {{ $c->is_active ? 'badge-approved' : 'badge-rejected' }}" style="border: none; cursor: pointer;">
                                        {{ $c->is_active ? '✓ Active' : '✕ Suspended' }}
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; align-items: center;">
                                    <button type="button"
                                            onclick="openEditCustomer({{ Js::from($c) }})"
                                            style="padding: 4px 10px; font-size: 11.5px; font-weight: 700; border-radius: 6px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0D5CA8; cursor: pointer;">
                                        Edit
                                    </button>
                                    <form action="{{ route('admin.customers.destroy', $c) }}" method="POST" onsubmit="return confirm('Delete customer {{ addslashes($c->name) }}?');" style="display: inline;">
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
            {{ $customers->links() }}
        </div>
    @endif
</div>

<!-- Create Customer Modal -->
<div id="createCustomerModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">➕ Add New Customer</h3>
            <button type="button" onclick="document.getElementById('createCustomerModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.customers.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Full Name *</label>
                <input type="text" name="name" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Phone *</label>
                    <input type="text" name="phone" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Email</label>
                    <input type="email" name="email" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 18px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">City</label>
                    <input type="text" name="city" value="Ahmedabad" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Pincode</label>
                    <input type="text" name="pincode" value="380015" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Wallet (₹)</label>
                    <input type="number" step="0.01" name="wallet_balance" value="0" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('createCustomerModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Create Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Customer Modal -->
<div id="editCustomerModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 460px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">✏️ Edit Customer</h3>
            <button type="button" onclick="document.getElementById('editCustomerModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form id="editCustomerForm" method="POST">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Full Name *</label>
                <input type="text" name="name" id="editCustName" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Phone *</label>
                    <input type="text" name="phone" id="editCustPhone" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Email</label>
                    <input type="email" name="email" id="editCustEmail" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">City</label>
                    <input type="text" name="city" id="editCustCity" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Pincode</label>
                    <input type="text" name="pincode" id="editCustPincode" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Wallet (₹) *</label>
                    <input type="number" step="0.01" name="wallet_balance" id="editCustWallet" required style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 18px;">
                <label style="display: flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="is_active" id="editCustActive" value="1"> Active Account
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('editCustomerModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditCustomer(c) {
    document.getElementById('editCustomerForm').action = '/admin/customers/' + c.id;
    document.getElementById('editCustName').value = c.name || '';
    document.getElementById('editCustPhone').value = c.phone || '';
    document.getElementById('editCustEmail').value = c.email || '';
    document.getElementById('editCustCity').value = c.city || '';
    document.getElementById('editCustPincode').value = c.pincode || '';
    document.getElementById('editCustWallet').value = c.wallet_balance ?? 0;
    document.getElementById('editCustActive').checked = Boolean(c.is_active);
    document.getElementById('editCustomerModal').style.display = 'flex';
}
</script>
@endsection
