@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 600px; margin: 30px auto; box-sizing: border-box;">
    <div class="card" style="padding: 30px;">
        <div style="text-align: center; margin-bottom: 24px;">
            <h1 style="font-size: 24px; font-weight: 800; color: var(--primary);">Join Sakhi Sevak</h1>
            <p style="font-size: 14px; color: var(--text-muted); margin-top: 4px;">Sign up as a Customer or Verified Technician / Service Professional</p>
        </div>

        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 14px 16px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div>
                <div style="font-weight: 700; color: #1e40af; font-size: 13px;">🛠️ Want to register as a Service Partner?</div>
                <div style="font-size: 12px; color: #3b82f6; margin-top: 2px;">Apply via our official 3-Stage Partner Verification Portal (KYC & Certification).</div>
            </div>
            <a href="{{ route('partner.register') }}" class="btn btn-primary btn-sm" style="white-space: nowrap; font-size: 12px; padding: 6px 12px; text-decoration: none;">Partner Portal →</a>
        </div>

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label">I want to register as:</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <label style="border: 2px solid var(--border); padding: 12px; border-radius: var(--radius-sm); cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: 600;" id="role-cust-label">
                        <input type="radio" name="role" value="customer" checked onchange="toggleProviderFields(false)">
                        <div>
                            <div>Customer</div>
                            <div style="font-size: 11px; color: var(--text-muted); font-weight: 400;">Book home services</div>
                        </div>
                    </label>
                    <label style="border: 2px solid var(--border); padding: 12px; border-radius: var(--radius-sm); cursor: pointer; display: flex; align-items: center; gap: 10px; font-weight: 600;" id="role-prov-label">
                        <input type="radio" name="role" value="provider" {{ old('role') === 'provider' ? 'checked' : '' }} onchange="toggleProviderFields(true)">
                        <div>
                            <div>Technician / Partner</div>
                            <div style="font-size: 11px; color: var(--text-muted); font-weight: 400;">Earn by providing services</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Ramesh Patel">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required placeholder="e.g. 9876543210">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required placeholder="name@domain.com">
            </div>

            <!-- Provider Only Fields -->
            <div id="provider-fields" style="display: {{ old('role') === 'provider' ? 'block' : 'none' }}; background: #f8fafc; padding: 16px; border-radius: var(--radius-sm); margin-bottom: 16px; border: 1px dashed var(--border);">
                <div class="form-group">
                    <label class="form-label">Primary Skills & Services (Select all that apply)</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 13px;">
                        <label><input type="checkbox" name="skills[]" value="electrical"> Electrical & Wiring</label>
                        <label><input type="checkbox" name="skills[]" value="plumbing"> Plumbing & Pipes</label>
                        <label><input type="checkbox" name="skills[]" value="cleaning"> Cleaning & Sanitization</label>
                        <label><input type="checkbox" name="skills[]" value="appliance-repair"> Appliance & AC Repair</label>
                        <label><input type="checkbox" name="skills[]" value="carpentry"> Carpentry</label>
                        <label><input type="checkbox" name="skills[]" value="painting"> Painting & Wall Care</label>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Expected Hourly Rate (₹)</label>
                    <input type="number" name="hourly_rate" class="form-control" value="{{ old('hourly_rate', 300) }}" placeholder="300">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Street Address</label>
                <input type="text" name="address" class="form-control" value="{{ old('address') }}" required placeholder="Flat / House No., Society, Landmark">
            </div>

            <div class="grid-3">
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', 'Ahmedabad') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">State</label>
                    <input type="text" name="state" class="form-control" value="{{ old('state', 'Gujarat') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Pincode</label>
                    <input type="text" name="pincode" class="form-control" value="{{ old('pincode', '380015') }}" required>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Minimum 6 characters">
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required placeholder="Repeat password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="padding: 12px; margin-top: 10px;">Create Account</button>
        </form>

        <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border); text-align: center; font-size: 13px; color: var(--text-muted);">
            Already have an account? <a href="{{ route('login') }}" style="color: var(--primary); font-weight: 600; text-decoration: none;">Log in</a>
        </div>
    </div>
</div>

<script>
function toggleProviderFields(isProvider) {
    document.getElementById('provider-fields').style.display = isProvider ? 'block' : 'none';
}
</script>
@endsection
