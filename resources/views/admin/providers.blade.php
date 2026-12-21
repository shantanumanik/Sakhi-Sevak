@extends('layouts.admin', ['title' => 'Technicians & KYC Verification Hub'])

@section('content')
<div class="page-header-row">
    <div class="page-title-group">
        <h1>Technician Partners &amp; KYC Verification Hub</h1>
        <p>Inspect 3-stage partner onboarding applications, review government identity documents, and grant system access.</p>
    </div>
    <button type="button" onclick="document.getElementById('onboardPartnerModal').style.display='flex'" class="btn-admin-primary">
        ➕ Onboard Partner
    </button>
</div>

<!-- Status Filter Tabs Strip -->
<div style="display: flex; gap: 8px; overflow-x: auto; padding-bottom: 12px; margin-bottom: 16px;">
    @php
        $kycOptions = [
            '' => 'All Technicians',
            'pending' => 'Pending Review (Locked)',
            'approved' => 'Approved (Active)',
            'rejected' => 'Rejected / Incomplete',
        ];
    @endphp
    @foreach($kycOptions as $k => $label)
        <a href="{{ route('admin.providers', array_merge(request()->query(), ['kyc_status' => $k])) }}"
           style="padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; border: 1px solid {{ ($kycStatus === $k || ($k === '' && !$kycStatus)) ? '#0D5CA8' : '#CBD5E1' }}; background: {{ ($kycStatus === $k || ($k === '' && !$kycStatus)) ? '#0D5CA8' : '#FFFFFF' }}; color: {{ ($kycStatus === $k || ($k === '' && !$kycStatus)) ? '#FFFFFF' : '#475569' }};">
            {{ $label }}
        </a>
    @endforeach
</div>

<!-- Search & Filter Card -->
<div class="card" style="padding: 14px 18px; margin-bottom: 20px;">
    <form action="{{ route('admin.providers') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="kyc_status" value="{{ $kycStatus }}">
        <input type="text" name="search" value="{{ $search }}" placeholder="Search technician name, phone, trade category, or business..."
               style="flex: 1; min-width: 240px; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px; outline: none;">
        <button type="submit" class="btn-admin-primary">Search</button>
        @if($search || $kycStatus)
            <a href="{{ route('admin.providers') }}" class="btn-admin-secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Providers Table Card -->
<div class="card">
    @if($providers->isEmpty())
        <div style="text-align: center; padding: 48px 16px; color: #94A3B8;">
            <div style="font-size: 32px; margin-bottom: 8px;">👷</div>
            <div style="font-size: 14px; font-weight: 700; color: #334155;">No technicians found matching criteria</div>
            <p style="font-size: 12px; margin-top: 4px;">Try adjusting filters or search terms.</p>
        </div>
    @else
        <div class="table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="min-width: 180px;">Stage 1: Identity &amp; Contact</th>
                        <th style="min-width: 190px;">Stage 2: Trade &amp; Business</th>
                        <th style="min-width: 170px;">Stage 3: Training / Docs</th>
                        <th>Access Status</th>
                        <th>Oversight Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($providers as $p)
                        <tr>
                            <!-- Stage 1 -->
                            <td>
                                <div style="font-weight: 800; font-size: 13.5px; color: #0F172A;">{{ $p->name }}</div>
                                <div style="font-size: 12px; color: #334155; margin-top: 2px;">📞 {{ $p->phone }}</div>
                                <div style="font-size: 11px; color: #64748B;">{{ $p->email }}</div>
                                <div style="font-size: 11px; color: #64748B; margin-top: 2px;">📍 {{ $p->city ?? 'Ahmedabad' }}, {{ $p->pincode }}</div>

                                <!-- KYC Docs Links -->
                                <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px;">
                                    @if($p->pan_card_path)
                                        <a href="/{{ $p->pan_card_path }}" target="_blank" style="display: inline-flex; align-items: center; gap: 3px; font-size: 11px; font-weight: 700; color: #1D4ED8; background: #EFF6FF; border: 1px solid #BFDBFE; padding: 2px 6px; border-radius: 4px; text-decoration: none;">
                                            📄 PAN ({{ $p->pan_number ?? 'Attached' }})
                                        </a>
                                    @endif
                                    @if($p->aadhaar_card_path)
                                        <a href="/{{ $p->aadhaar_card_path }}" target="_blank" style="display: inline-flex; align-items: center; gap: 3px; font-size: 11px; font-weight: 700; color: #1D4ED8; background: #EFF6FF; border: 1px solid #BFDBFE; padding: 2px 6px; border-radius: 4px; text-decoration: none;">
                                            🪪 Aadhaar ({{ $p->aadhaar_number ?? 'Attached' }})
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <!-- Stage 2 -->
                            <td>
                                <div style="font-weight: 700; font-size: 13px; color: #0F172A;">
                                    {{ $p->business_name ?? 'Individual Professional' }}
                                </div>
                                <div style="display: flex; gap: 6px; align-items: center; margin-top: 4px;">
                                    <span style="background: #E0E7FF; color: #4338CA; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;">
                                        {{ $p->primaryCategory?->name ?? (is_array($p->skills) ? implode(', ', $p->skills) : 'General Service') }}
                                    </span>
                                    <span style="font-size: 11px; color: #64748B; font-weight: 600;">
                                        {{ $p->experience_years ?? 3 }}+ Yrs Exp
                                    </span>
                                </div>
                                <div style="font-size: 11px; color: #64748B; margin-top: 4px;">
                                    ⏰ {{ $p->business_timings ?? '09:00 AM - 07:00 PM' }}
                                </div>
                                @if($p->business_registration_document)
                                    <div style="margin-top: 4px;">
                                        <a href="/{{ $p->business_registration_document }}" target="_blank" style="font-size: 11px; color: #0D5CA8; text-decoration: underline; font-weight: 600;">
                                            🏢 Business Reg License
                                        </a>
                                    </div>
                                @endif
                            </td>

                            <!-- Stage 3 -->
                            <td>
                                @if($p->enrolled_in_training)
                                    <div style="background: #F0FDF4; border: 1px solid #BBF7D0; border-radius: 6px; padding: 6px 8px;">
                                        <div style="font-weight: 700; font-size: 11px; color: #15803D;">
                                            🎓 Certified Training Enrolled
                                        </div>
                                        <div style="font-size: 10px; color: #166534; margin-top: 2px;">
                                            {{ $p->training_course_name ?? 'Professional Handyman Standards' }}
                                        </div>
                                    </div>
                                @elseif($p->experience_certificate_path)
                                    <div style="background: #EFF6FF; border: 1px solid #BFDBFE; border-radius: 6px; padding: 6px 8px;">
                                        <div style="font-weight: 700; font-size: 11px; color: #1D4ED8;">
                                            📜 Trade Certificate
                                        </div>
                                        <a href="/{{ $p->experience_certificate_path }}" target="_blank" style="font-size: 10.5px; color: #2563EB; text-decoration: underline; display: inline-block; margin-top: 2px;">
                                            View Attached Certificate &rarr;
                                        </a>
                                    </div>
                                @else
                                    <span style="font-size: 11px; color: #94A3B8;">No trade certificate</span>
                                @endif
                            </td>

                            <!-- Access Status -->
                            <td>
                                @if($p->is_approved && $p->is_active)
                                    <span class="status-badge badge-approved">
                                        ✓ Approved Active
                                    </span>
                                @elseif($p->kyc_status === 'rejected')
                                    <span class="status-badge badge-rejected">
                                        ✕ KYC Rejected
                                    </span>
                                    @if($p->kyc_rejection_reason)
                                        <div style="font-size: 10.5px; color: #DC2626; margin-top: 3px; max-width: 140px;">{{ $p->kyc_rejection_reason }}</div>
                                    @endif
                                @else
                                    <span class="status-badge badge-pending">
                                        🔒 Locked Pending Review
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 6px;">
                                    @if(! $p->is_approved || $p->kyc_status !== 'approved')
                                        <form action="{{ route('admin.providers.kyc', $p) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn-admin-primary" style="font-size: 11px; padding: 5px 10px; width: 100%; justify-content: center; background: #10B981;">
                                                ✓ Grant Approval
                                            </button>
                                        </form>
                                    @endif

                                    @if($p->kyc_status !== 'rejected')
                                        <form action="{{ route('admin.providers.kyc', $p) }}" method="POST" style="margin: 0;" onsubmit="var r = prompt('Specify rejection reason to notify technician:'); if(!r) return false; this.rejection_reason.value = r;">
                                            @csrf
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="rejection_reason" value="">
                                            <button type="submit" style="background: #FEE2E2; color: #DC2626; border: 1px solid #FECACA; border-radius: 6px; font-size: 11px; font-weight: 700; padding: 4px 8px; width: 100%; cursor: pointer;">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 18px;">
            {{ $providers->links() }}
        </div>
    @endif
</div>

<!-- Onboard Partner Modal -->
<div id="onboardPartnerModal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 1000; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border-radius: 16px; max-width: 500px; width: 100%; padding: 24px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); max-height: 90vh; overflow-y: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #F1F5F9;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0F172A; margin: 0;">👷 Onboard New Service Partner</h3>
            <button type="button" onclick="document.getElementById('onboardPartnerModal').style.display='none'" style="background: none; border: none; font-size: 18px; color: #64748B; cursor: pointer;">✕</button>
        </div>
        <form action="{{ route('admin.providers.store') }}" method="POST">
            @csrf
            <div style="margin-bottom: 12px;">
                <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Partner Full Name *</label>
                <input type="text" name="name" required placeholder="e.g. Suresh Prajapati" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Phone Number *</label>
                    <input type="text" name="phone" required placeholder="9876543210" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Email</label>
                    <input type="email" name="email" placeholder="partner@example.com" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Primary Trade Category</label>
                    <select name="primary_category_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                        <option value="">Select Category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">UPI VPA (Payouts)</label>
                    <input type="text" name="upi_id" placeholder="partner@upi" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">City</label>
                    <input type="text" name="city" value="Ahmedabad" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Exp (Yrs)</label>
                    <input type="number" name="experience_years" value="3" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 4px;">Hourly Rate (₹)</label>
                    <input type="number" name="hourly_rate" value="350" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #CBD5E1; font-size: 13px;">
                </div>
            </div>
            <div style="margin-bottom: 18px; padding: 10px 12px; background: #F8FAFC; border-radius: 8px; border: 1px solid #E2E8F0;">
                <label style="display: flex; align-items: center; gap: 8px; font-size: 12.5px; font-weight: 700; color: #0F172A; cursor: pointer;">
                    <input type="checkbox" name="auto_approve" value="1" checked> ✓ Auto-Approve KYC &amp; Activate Immediately
                </label>
            </div>
            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="document.getElementById('onboardPartnerModal').style.display='none'" class="btn-admin-secondary">Cancel</button>
                <button type="submit" class="btn-admin-primary">Onboard Partner</button>
            </div>
        </form>
    </div>
</div>
@endsection
