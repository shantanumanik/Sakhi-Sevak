@extends('layouts.app')

@section('content')
<div style="width: 100%; max-width: 680px; margin: 40px auto; box-sizing: border-box;">
    <div class="card" style="padding: 36px; text-align: center; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); border-radius: 16px;">
        
        <!-- Animated / Highlight Status Icon -->
        @if($user->kyc_status === 'rejected')
            <div style="width: 72px; height: 72px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 36px; margin: 0 auto 20px;">
                ✕
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #991b1b; margin: 0;">Partner Application Needs Attention</h1>
            <p style="font-size: 14px; color: #64748b; margin-top: 8px;">Your application could not be approved based on the submitted documents.</p>

            <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: 16px; margin: 24px 0; text-align: left;">
                <div style="font-weight: 700; color: #991b1b; font-size: 13px; margin-bottom: 4px;">Feedback / Rejection Reason:</div>
                <div style="font-size: 13px; color: #7f1d1d;">{{ $user->kyc_rejection_reason ?? 'The submitted identification or skill certificates did not meet platform safety and clarity guidelines.' }}</div>
            </div>
        @else
            <div style="width: 72px; height: 72px; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 36px; margin: 0 auto 20px;">
                ⏳
            </div>
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #fef3c7; color: #b45309; padding: 4px 14px; border-radius: 9999px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">
                Status: Verification In Progress
            </div>
            <h1 style="font-size: 24px; font-weight: 800; color: #0f172a; margin: 0;">Application Under Verification</h1>
            <p style="font-size: 14px; color: #64748b; margin-top: 8px;">
                Welcome, <strong>{{ $user->name }}</strong>! Your Sakhi Sevak Partner application has been received and is currently undergoing administrative review.
            </p>
        @endif

        <!-- 3-Stage Submission Breakdown Card -->
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; margin: 24px 0; text-align: left;">
            <div style="font-weight: 700; font-size: 14px; color: #0f172a; margin-bottom: 14px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
                📋 Onboarding Stages Breakdown
            </div>

            <div style="display: flex; flex-direction: column; gap: 14px;">
                <!-- Stage 1 -->
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 24px; height: 24px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; flex-shrink: 0;">✓</div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Stage 1: Basic Details & Identity KYC</div>
                        <div style="font-size: 12px; color: #64748b;">Phone: {{ $user->phone }} | DOB: {{ $user->date_of_birth ? $user->date_of_birth->format('d M Y') : 'Recorded' }} | PAN & Aadhaar uploaded</div>
                    </div>
                </div>

                <!-- Stage 2 -->
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 24px; height: 24px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; flex-shrink: 0;">✓</div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Stage 2: Business & Operational Details</div>
                        <div style="font-size: 12px; color: #64748b;">
                            {{ $user->business_name ?? 'Service Enterprise' }} ({{ $user->experience_years ?? 3 }} Years Exp) | {{ $user->primaryCategory?->name ?? 'Home Services' }} | {{ $user->business_city ?? 'Ahmedabad' }}
                        </div>
                    </div>
                </div>

                <!-- Stage 3 -->
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 24px; height: 24px; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; flex-shrink: 0;">✓</div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; font-size: 13px; color: #0f172a;">Stage 3: Skill Verification & Training</div>
                        @if($user->enrolled_in_training)
                            <div style="font-size: 12px; color: #0284c7; font-weight: 600; display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                                <span>🎓</span> Enrolled in: {{ $user->training_course_name ?? 'Sakhi Sevak Professional Training Course' }}
                            </div>
                        @else
                            <div style="font-size: 12px; color: #16a34a; font-weight: 600; display: flex; align-items: center; gap: 4px; margin-top: 2px;">
                                <span>📜</span> Experience Certificate submitted for audit
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- System Access Lockdown Explanation -->
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 16px; margin-bottom: 24px; text-align: left; display: flex; gap: 12px; align-items: flex-start;">
            <div style="font-size: 22px;">🛡️</div>
            <div>
                <div style="font-weight: 700; font-size: 13px; color: #1e40af;">System Access Restricted During Verification</div>
                <div style="font-size: 12px; color: #3b82f6; margin-top: 2px; line-height: 1.4;">
                    To protect customer safety and maintain service quality, <strong>provider job dispatch, earnings, and booking tools are temporarily locked</strong> until our admin verification team validates your documents. Most applications are approved within <strong>24 to 48 hours</strong>.
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="{{ route('provider.pending') }}" class="btn btn-primary" style="padding: 10px 24px; font-weight: 700; text-decoration: none;">
                🔄 Refresh Status
            </a>

            <a href="https://wa.me/917949200000" target="_blank" class="btn btn-secondary" style="padding: 10px 20px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 6px;">
                <span>💬</span> Partner Support
            </a>

            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="btn btn-secondary" style="padding: 10px 20px; color: #ef4444;">
                    Sign Out
                </button>
            </form>
        </div>

        <div style="font-size: 12px; color: #94a3b8; margin-top: 24px;">
            Application Reference #{{ str_pad($user->id, 6, '0', STR_PAD_LEFT) }} • Sakhi Sevak Partner Operations
        </div>

    </div>
</div>
@endsection
