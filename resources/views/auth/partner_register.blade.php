@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 780px; margin: 30px auto; box-sizing: border-box;">
    <div class="card" style="padding: 32px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);">
        
        <!-- Header -->
        <div style="text-align: center; margin-bottom: 28px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: #e0f2fe; color: #0284c7; padding: 6px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                ⭐ Partner Onboarding Portal
            </div>
            <h1 style="font-size: 26px; font-weight: 800; color: #0f172a; margin: 0;">Join Sakhi Sevak as a Service Partner</h1>
            <p style="font-size: 14px; color: #64748b; margin-top: 6px; line-height: 1.5;">Complete the 3-stage onboarding to start receiving high-paying local bookings.</p>
        </div>

        @if ($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 14px 18px; margin-bottom: 24px; color: #991b1b; font-size: 13px;">
                <div style="font-weight: 700; margin-bottom: 4px;">Please correct the errors below:</div>
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 3-Stage Progress Stepper -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 32px; position: relative;">
            <div style="position: absolute; top: 18px; left: 12%; right: 12%; height: 3px; background: #e2e8f0; z-index: 1;">
                <div id="progress-bar-fill" style="height: 100%; width: 0%; background: #2563eb; transition: width 0.3s ease;"></div>
            </div>

            <!-- Step 1 Indicator -->
            <div id="step-node-1" class="step-node active" onclick="goToStep(1)" style="position: relative; z-index: 2; text-align: center; cursor: pointer; flex: 1;">
                <div class="step-circle" style="width: 38px; height: 38px; border-radius: 50%; background: #2563eb; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; margin: 0 auto 6px; border: 3px solid #fff; box-shadow: 0 0 0 2px #2563eb;">1</div>
                <div class="step-title" style="font-size: 12px; font-weight: 700; color: #2563eb;">Basic & KYC</div>
            </div>

            <!-- Step 2 Indicator -->
            <div id="step-node-2" class="step-node" onclick="goToStep(2)" style="position: relative; z-index: 2; text-align: center; cursor: pointer; flex: 1;">
                <div class="step-circle" style="width: 38px; height: 38px; border-radius: 50%; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; font-weight: 700; margin: 0 auto 6px; border: 3px solid #fff; box-shadow: 0 0 0 2px #cbd5e1;">2</div>
                <div class="step-title" style="font-size: 12px; font-weight: 600; color: #64748b;">Business Details</div>
            </div>

            <!-- Step 3 Indicator -->
            <div id="step-node-3" class="step-node" onclick="goToStep(3)" style="position: relative; z-index: 2; text-align: center; cursor: pointer; flex: 1;">
                <div class="step-circle" style="width: 38px; height: 38px; border-radius: 50%; background: #f1f5f9; color: #64748b; display: flex; align-items: center; justify-content: center; font-weight: 700; margin: 0 auto 6px; border: 3px solid #fff; box-shadow: 0 0 0 2px #cbd5e1;">3</div>
                <div class="step-title" style="font-size: 12px; font-weight: 600; color: #64748b;">Skill & Training</div>
            </div>
        </div>

        <form id="partner-form" action="{{ route('partner.register.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <!-- ================= STAGE 1: BASIC & IDENTITY KYC ================= -->
            <div id="step-pane-1" class="step-pane">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                    <div style="font-weight: 700; font-size: 15px; color: #0f172a; margin-bottom: 4px;">👤 Personal & Identity Details</div>
                    <p style="font-size: 12px; color: #64748b; margin: 0;">Please provide your legal name and contact details as they appear on your government identification documents.</p>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Full Legal Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="name" id="field-name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. Ramesh Patel">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number <span style="color: #ef4444;">*</span></label>
                        <input type="tel" name="phone" id="field-phone" class="form-control" value="{{ old('phone') }}" required placeholder="e.g. 9876543210" pattern="[0-9]{10}">
                        <small style="color: #64748b; font-size: 11px;">10-digit mobile number for dispatch alerts & OTPs</small>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Date of Birth <span style="color: #ef4444;">*</span></label>
                        <input type="date" name="date_of_birth" id="field-dob" class="form-control" value="{{ old('date_of_birth') }}" required max="{{ date('Y-m-d', strtotime('-18 years')) }}">
                        <small style="color: #64748b; font-size: 11px;">Must be at least 18 years of age</small>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email Address <span style="color: #64748b; font-weight: 400;">(Optional)</span></label>
                        <input type="email" name="email" id="field-email" class="form-control" value="{{ old('email') }}" placeholder="e.g. partner@gmail.com">
                        <small style="color: #64748b; font-size: 11px;">Optional - mobile phone will be used if omitted</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Residential Address <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="address" id="field-address" class="form-control" value="{{ old('address') }}" required placeholder="House / Flat No., Society / Street Name, Landmark">
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">City <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="city" id="field-city" class="form-control" value="{{ old('city', 'Ahmedabad') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">State <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="state" id="field-state" class="form-control" value="{{ old('state', 'Gujarat') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pincode <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="pincode" id="field-pincode" class="form-control" value="{{ old('pincode', '380015') }}" required pattern="[0-9]{6}">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Account Password <span style="color: #ef4444;">*</span></label>
                        <input type="password" name="password" id="field-password" class="form-control" required placeholder="Minimum 6 characters">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password <span style="color: #ef4444;">*</span></label>
                        <input type="password" name="password_confirmation" id="field-password-confirmation" class="form-control" required placeholder="Repeat password">
                    </div>
                </div>

                <!-- Document Uploads for Identity KYC -->
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 20px; margin-top: 16px;">
                    <div style="font-weight: 700; font-size: 14px; color: #0f172a; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <span>🪪</span> Mandatory KYC Documents Upload
                    </div>

                    <div class="grid-2">
                        <!-- PAN Card -->
                        <div class="form-group">
                            <label class="form-label">PAN Card Number <span style="color: #64748b; font-weight: 400;">(Optional)</span></label>
                            <input type="text" name="pan_number" class="form-control" value="{{ old('pan_number') }}" placeholder="e.g. ABCDE1234F" style="text-transform: uppercase;">
                            
                            <label class="form-label" style="margin-top: 10px;">Upload PAN Card Photo / PDF <span style="color: #ef4444;">*</span></label>
                            <div style="border: 2px dashed #93c5fd; background: #eff6ff; border-radius: 8px; padding: 14px; text-align: center; cursor: pointer;" onclick="document.getElementById('field-pan-card').click()">
                                <input type="file" name="pan_card" id="field-pan-card" accept="image/*,.pdf" style="display: none;" onchange="updateFileLabel(this, 'pan-file-name')">
                                <div style="font-size: 22px;">📄</div>
                                <div id="pan-file-name" style="font-size: 12px; font-weight: 600; color: #1d4ed8; margin-top: 4px;">Click to upload PAN Card</div>
                                <div style="font-size: 11px; color: #64748b;">JPG, PNG, WebP or PDF (Max 5MB)</div>
                            </div>
                        </div>

                        <!-- Aadhaar Card -->
                        <div class="form-group">
                            <label class="form-label">Aadhaar Card Number <span style="color: #64748b; font-weight: 400;">(Optional)</span></label>
                            <input type="text" name="aadhaar_number" class="form-control" value="{{ old('aadhaar_number') }}" placeholder="e.g. 1234 5678 9012">

                            <label class="form-label" style="margin-top: 10px;">Upload Aadhaar Card (Front/Back) <span style="color: #ef4444;">*</span></label>
                            <div style="border: 2px dashed #93c5fd; background: #eff6ff; border-radius: 8px; padding: 14px; text-align: center; cursor: pointer;" onclick="document.getElementById('field-aadhaar-card').click()">
                                <input type="file" name="aadhaar_card" id="field-aadhaar-card" accept="image/*,.pdf" style="display: none;" onchange="updateFileLabel(this, 'aadhaar-file-name')">
                                <div style="font-size: 22px;">🪪</div>
                                <div id="aadhaar-file-name" style="font-size: 12px; font-weight: 600; color: #1d4ed8; margin-top: 4px;">Click to upload Aadhaar Card</div>
                                <div style="font-size: 11px; color: #64748b;">JPG, PNG, WebP or PDF (Max 5MB)</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; margin-top: 28px;">
                    <button type="button" class="btn btn-primary" onclick="validateAndNext(1)" style="padding: 10px 24px; font-size: 14px; font-weight: 700;">
                        Next: Business Details →
                    </button>
                </div>
            </div>

            <!-- ================= STAGE 2: BUSINESS DETAILS ================= -->
            <div id="step-pane-2" class="step-pane" style="display: none;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                    <div style="font-weight: 700; font-size: 15px; color: #0f172a; margin-bottom: 4px;">💼 Trade & Business Operations</div>
                    <p style="font-size: 12px; color: #64748b; margin: 0;">Tell us about your business name, primary specialization, workshop/shop location, and operational hours.</p>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Business / Shop / Trade Name <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="business_name" id="field-biz-name" class="form-control" value="{{ old('business_name') }}" placeholder="e.g. Patel Electricals & Air Conditioner Services">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Years of Practical Experience <span style="color: #ef4444;">*</span></label>
                        <input type="number" name="experience_years" id="field-biz-exp" class="form-control" value="{{ old('experience_years', 3) }}" min="0" max="50" placeholder="e.g. 5">
                        <small style="color: #64748b; font-size: 11px;">Total working experience in your chosen trade</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Primary Service Category <span style="color: #ef4444;">*</span></label>
                    <select name="primary_category_id" id="field-biz-category" class="form-control" required style="font-weight: 600;">
                        <option value="">-- Select Primary Trade Category --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('primary_category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->icon ?? '🛠️' }} {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    <small style="color: #64748b; font-size: 11px;">You will be dispatched jobs matching this primary skill domain</small>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Business / Workshop Address <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="business_address" id="field-biz-address" class="form-control" value="{{ old('business_address') }}" placeholder="e.g. Shop 14, Galaxy Commercial Complex, Satellite">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Business City / Hub <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="business_city" id="field-biz-city" class="form-control" value="{{ old('business_city', 'Ahmedabad') }}">
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Daily Working Timings <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="business_timings" id="field-biz-timings" class="form-control" value="{{ old('business_timings', '09:00 AM - 07:00 PM') }}" placeholder="e.g. 09:00 AM - 07:00 PM">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Working Days <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="business_working_days" id="field-biz-days" class="form-control" value="{{ old('business_working_days', 'Monday to Saturday') }}" placeholder="e.g. Monday to Saturday">
                    </div>
                </div>

                <!-- Business Registration Document Upload -->
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 20px; margin-top: 16px;">
                    <div style="font-weight: 700; font-size: 14px; color: #0f172a; margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">
                        <span>📋</span> Business Registration Documents <span style="font-weight: 400; font-size: 12px; color: #64748b;">(Optional but accelerates approval)</span>
                    </div>
                    <p style="font-size: 12px; color: #64748b; margin-bottom: 12px;">Upload your Shop Act License, GST Certificate, Udyam MSME, or Municipal Trade License.</p>

                    <div style="border: 2px dashed #93c5fd; background: #eff6ff; border-radius: 8px; padding: 16px; text-align: center; cursor: pointer;" onclick="document.getElementById('field-biz-doc').click()">
                        <input type="file" name="business_registration_document" id="field-biz-doc" accept="image/*,.pdf" style="display: none;" onchange="updateFileLabel(this, 'biz-file-name')">
                        <div style="font-size: 22px;">🏢</div>
                        <div id="biz-file-name" style="font-size: 12px; font-weight: 600; color: #1d4ed8; margin-top: 4px;">Click to upload Business Registration Document</div>
                        <div style="font-size: 11px; color: #64748b;">Shop Act / GST / MSME / Trade License (PDF, JPG, PNG up to 5MB)</div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; margin-top: 28px;">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(1)" style="padding: 10px 20px;">
                        ← Back to Basic & KYC
                    </button>
                    <button type="button" class="btn btn-primary" onclick="validateAndNext(2)" style="padding: 10px 24px; font-weight: 700;">
                        Next: Skill & Training →
                    </button>
                </div>
            </div>

            <!-- ================= STAGE 3: SKILL & TRAINING ENROLLMENT ================= -->
            <div id="step-pane-3" class="step-pane" style="display: none;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px;">
                    <div style="font-weight: 700; font-size: 15px; color: #0f172a; margin-bottom: 4px;">🎓 Skill Verification & Certification</div>
                    <p style="font-size: 12px; color: #64748b; margin: 0;">To uphold our highest service guarantee, every Sakhi Sevak partner must either furnish an experience certificate or enroll in our certified training course.</p>
                </div>

                <!-- Option A: Upload Experience Certificate -->
                <div id="option-cert-box" style="border: 2px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 20px; background: #ffffff; transition: border-color 0.2s;">
                    <label style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer; margin-bottom: 12px;">
                        <input type="radio" name="skill_verification_type" value="certificate" id="radio-has-cert" checked onchange="toggleSkillOption('certificate')" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 700; color: #0f172a; font-size: 14px;">Option A: I have an Experience Certificate / Trade Diploma</div>
                            <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Upload an ITI certificate, apprenticeship letter, vendor training pass, or previous employer experience letter.</div>
                        </div>
                    </label>

                    <div id="cert-upload-container" style="margin-left: 28px; border: 2px dashed #93c5fd; background: #eff6ff; border-radius: 8px; padding: 16px; text-align: center; cursor: pointer;" onclick="document.getElementById('field-exp-cert').click()">
                        <input type="file" name="experience_certificate" id="field-exp-cert" accept="image/*,.pdf" style="display: none;" onchange="updateFileLabel(this, 'cert-file-name')">
                        <div style="font-size: 22px;">📜</div>
                        <div id="cert-file-name" style="font-size: 12px; font-weight: 600; color: #1d4ed8; margin-top: 4px;">Click to upload Experience Certificate</div>
                        <div style="font-size: 11px; color: #64748b;">PDF or High-Resolution Photo (Max 5MB)</div>
                    </div>
                </div>

                <!-- Option B: Enroll in Training Course -->
                <div id="option-training-box" style="border: 2px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 24px; background: #ffffff; transition: border-color 0.2s;">
                    <label style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer;">
                        <input type="radio" name="skill_verification_type" value="training" id="radio-no-cert" onchange="toggleSkillOption('training')" style="margin-top: 3px;">
                        <div>
                            <div style="font-weight: 700; color: #0f172a; font-size: 14px;">Option B: I don't have a certificate — Enroll me in the Skill Training Course</div>
                            <div style="font-size: 12px; color: #64748b; margin-top: 2px;">No certificate? No problem! Sakhi Sevak will enroll you in our verified professional skill development and safety training course.</div>
                        </div>
                    </label>

                    <div id="training-details-container" style="margin-left: 28px; margin-top: 14px; display: none; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px;">
                        <div style="font-size: 13px; font-weight: 700; color: #166534; display: flex; align-items: center; gap: 6px;">
                            <span>✨</span> Sakhi Sevak Professional Certification Course
                        </div>
                        <p style="font-size: 12px; color: #15803d; margin: 6px 0 0;">
                            Our local training module covers standard safety procedures, customer etiquette, transparent billing, and trade proficiency. Upon completion, your account will be activated by the admin team.
                        </p>
                        <input type="hidden" name="enroll_training" id="field-enroll-training" value="0">
                    </div>
                </div>

                <!-- Approval Notice / Access Policy -->
                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 16px; margin-bottom: 24px; display: flex; gap: 12px; align-items: flex-start;">
                    <div style="font-size: 22px;">🔒</div>
                    <div>
                        <div style="font-weight: 700; font-size: 13px; color: #92400e;">Account Access & Approval Policy</div>
                        <div style="font-size: 12px; color: #b45309; margin-top: 2px; line-height: 1.4;">
                            In accordance with Sakhi Sevak security compliance, <strong>all partner profiles remain locked</strong> until our administration team examines and approves your KYC and skill verification in the admin console. You can track your real-time approval status at any time.
                        </div>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; margin-top: 28px;">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(2)" style="padding: 10px 20px;">
                        ← Back to Business Details
                    </button>
                    <button type="submit" class="btn btn-success" style="padding: 12px 30px; font-size: 15px; font-weight: 800; background: #16a34a; border-color: #16a34a; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.25);">
                        ✓ Submit Partner Application
                    </button>
                </div>
            </div>

        </form>

        <div style="text-align: center; margin-top: 24px; padding-top: 16px; border-top: 1px solid #f1f5f9; font-size: 13px; color: #64748b;">
            Already an approved partner or customer? <a href="{{ route('login') }}" style="color: #2563eb; font-weight: 700; text-decoration: none;">Sign In Here</a>
        </div>
    </div>
</div>

<script>
    let currentStep = 1;

    function goToStep(step) {
        if (step > currentStep && !validateStep(currentStep)) {
            return;
        }

        document.querySelectorAll('.step-pane').forEach(el => el.style.display = 'none');
        document.getElementById('step-pane-' + step).style.display = 'block';

        // Update Stepper Indicators
        for (let i = 1; i <= 3; i++) {
            const node = document.getElementById('step-node-' + i);
            const circle = node.querySelector('.step-circle');
            const title = node.querySelector('.step-title');

            if (i < step) {
                circle.style.background = '#16a34a';
                circle.style.color = '#fff';
                circle.style.boxShadow = '0 0 0 2px #16a34a';
                circle.innerHTML = '✓';
                title.style.color = '#16a34a';
            } else if (i === step) {
                circle.style.background = '#2563eb';
                circle.style.color = '#fff';
                circle.style.boxShadow = '0 0 0 2px #2563eb';
                circle.innerHTML = i;
                title.style.color = '#2563eb';
                title.style.fontWeight = '700';
            } else {
                circle.style.background = '#f1f5f9';
                circle.style.color = '#64748b';
                circle.style.boxShadow = '0 0 0 2px #cbd5e1';
                circle.innerHTML = i;
                title.style.color = '#64748b';
                title.style.fontWeight = '600';
            }
        }

        const fillPct = (step - 1) * 50;
        document.getElementById('progress-bar-fill').style.width = fillPct + '%';

        currentStep = step;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function validateStep(step) {
        if (step === 1) {
            const name = document.getElementById('field-name').value.trim();
            const phone = document.getElementById('field-phone').value.trim();
            const dob = document.getElementById('field-dob').value;
            const address = document.getElementById('field-address').value.trim();
            const city = document.getElementById('field-city').value.trim();
            const state = document.getElementById('field-state').value.trim();
            const pincode = document.getElementById('field-pincode').value.trim();
            const pwd = document.getElementById('field-password').value;
            const pwdConf = document.getElementById('field-password-confirmation').value;
            const pan = document.getElementById('field-pan-card').files.length;
            const aadhaar = document.getElementById('field-aadhaar-card').files.length;

            if (!name || !phone || !dob || !address || !city || !state || !pincode || !pwd) {
                alert('Please fill out all mandatory fields in Stage 1.');
                return false;
            }
            if (phone.length < 10) {
                alert('Please enter a valid 10-digit mobile phone number.');
                return false;
            }
            if (pwd.length < 6) {
                alert('Password must be at least 6 characters.');
                return false;
            }
            if (pwd !== pwdConf) {
                alert('Passwords do not match.');
                return false;
            }
            if (!pan) {
                alert('Please upload your PAN card document.');
                return false;
            }
            if (!aadhaar) {
                alert('Please upload your Aadhaar card document.');
                return false;
            }
            return true;
        }

        if (step === 2) {
            const bizName = document.getElementById('field-biz-name').value.trim();
            const exp = document.getElementById('field-biz-exp').value.trim();
            const cat = document.getElementById('field-biz-category').value;
            const addr = document.getElementById('field-biz-address').value.trim();
            const city = document.getElementById('field-biz-city').value.trim();
            const timings = document.getElementById('field-biz-timings').value.trim();
            const days = document.getElementById('field-biz-days').value.trim();

            if (!bizName || !exp || !cat || !addr || !city || !timings || !days) {
                alert('Please fill out all mandatory business details in Stage 2.');
                return false;
            }
            return true;
        }

        return true;
    }

    function validateAndNext(step) {
        if (validateStep(step)) {
            goToStep(step + 1);
        }
    }

    function updateFileLabel(input, targetId) {
        if (input.files && input.files[0]) {
            document.getElementById(targetId).textContent = '✓ ' + input.files[0].name;
            document.getElementById(targetId).style.color = '#16a34a';
        }
    }

    function toggleSkillOption(type) {
        const certBox = document.getElementById('option-cert-box');
        const trainingBox = document.getElementById('option-training-box');
        const certContainer = document.getElementById('cert-upload-container');
        const trainingContainer = document.getElementById('training-details-container');
        const enrollInput = document.getElementById('field-enroll-training');

        if (type === 'certificate') {
            certBox.style.borderColor = '#2563eb';
            trainingBox.style.borderColor = '#e2e8f0';
            certContainer.style.display = 'block';
            trainingContainer.style.display = 'none';
            enrollInput.value = '0';
        } else {
            certBox.style.borderColor = '#e2e8f0';
            trainingBox.style.borderColor = '#16a34a';
            certContainer.style.display = 'none';
            trainingContainer.style.display = 'block';
            enrollInput.value = '1';
        }
    }
</script>
@endsection
