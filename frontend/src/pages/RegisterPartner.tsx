import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { apiClient } from '../api/client';
import { Category } from '../types';
import { optimizeImageFile } from '../utils/image';
import {
  ArrowLeft,
  ArrowRight,
  Award,
  Briefcase,
  Building,
  CheckCircle2,
  FileCheck,
  FileText,
  GraduationCap,
  Lock,
  MapPin,
  Phone,
  ShieldAlert,
  Upload,
  User as UserIcon,
} from 'lucide-react';

const DEFAULT_CATEGORIES: Category[] = [
  { id: 1, name: 'Electrical & Wiring', slug: 'electrical', is_active: true },
  { id: 2, name: 'Plumbing & Pipework', slug: 'plumbing', is_active: true },
  { id: 3, name: 'Home Cleaning & Hygiene', slug: 'cleaning', is_active: true },
  { id: 4, name: 'Appliance Repair & AC Service', slug: 'appliance-repair', is_active: true },
  { id: 5, name: 'Carpentry & Woodwork', slug: 'carpentry', is_active: true },
  { id: 6, name: 'Painting & Wall Treatment', slug: 'painting', is_active: true },
  { id: 7, name: 'Pest Control Services', slug: 'pest-control', is_active: true },
  { id: 8, name: 'Beauty & Wellness', slug: 'beauty-wellness', is_active: true },
];

export const RegisterPartner: React.FC<{ onSwitchToCustomer?: () => void }> = ({ onSwitchToCustomer }) => {
  const { registerPartner } = useAuth();
  const navigate = useNavigate();

  const [categories, setCategories] = useState<Category[]>(DEFAULT_CATEGORIES);
  const [step, setStep] = useState<number>(1);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [errorTargetStep, setErrorTargetStep] = useState<number | null>(null);

  // Stage 1 Fields
  const [name, setName] = useState<string>('');
  const [phone, setPhone] = useState<string>('');
  const [dateOfBirth, setDateOfBirth] = useState<string>('');
  const [email, setEmail] = useState<string>('');
  const [address, setAddress] = useState<string>('');
  const [city, setCity] = useState<string>('Ahmedabad');
  const [state, setState] = useState<string>('Gujarat');
  const [pincode, setPincode] = useState<string>('380015');
  const [password, setPassword] = useState<string>('');
  const [passwordConfirmation, setPasswordConfirmation] = useState<string>('');
  const [panNumber, setPanNumber] = useState<string>('');
  const [panCardFile, setPanCardFile] = useState<File | null>(null);
  const [aadhaarNumber, setAadhaarNumber] = useState<string>('');
  const [aadhaarCardFile, setAadhaarCardFile] = useState<File | null>(null);

  // Stage 2 Fields
  const [businessName, setBusinessName] = useState<string>('');
  const [experienceYears, setExperienceYears] = useState<number>(3);
  const [primaryCategoryId, setPrimaryCategoryId] = useState<string>('1');
  const [businessAddress, setBusinessAddress] = useState<string>('');
  const [businessCity, setBusinessCity] = useState<string>('Ahmedabad');
  const [businessTimings, setBusinessTimings] = useState<string>('09:00 AM - 07:00 PM');
  const [businessWorkingDays, setBusinessWorkingDays] = useState<string>('Monday to Saturday');
  const [businessDocFile, setBusinessDocFile] = useState<File | null>(null);

  // Stage 3 Fields
  const [skillVerificationType, setSkillVerificationType] = useState<'certificate' | 'training'>('certificate');
  const [experienceCertificateFile, setExperienceCertificateFile] = useState<File | null>(null);

  useEffect(() => {
    let isMounted = true;
    const fetchCategories = async () => {
      try {
        const res = await apiClient.get('/categories');
        if (isMounted && res.data?.categories?.length > 0) {
          setCategories(res.data.categories);
        }
      } catch (err) {
        console.warn('Using default categories fallback:', err);
      }
    };
    fetchCategories();
    return () => {
      isMounted = false;
    };
  }, []);

  const validateStage1 = (): boolean => {
    if (!name.trim() || !phone.trim() || !dateOfBirth || !address.trim() || !city.trim() || !pincode.trim() || !password) {
      setError('Please fill in all mandatory personal details.');
      return false;
    }
    if (phone.trim().length < 10) {
      setError('Please enter a valid 10-digit mobile number.');
      return false;
    }
    if (password.length < 6) {
      setError('Password must be at least 6 characters.');
      return false;
    }
    if (password !== passwordConfirmation) {
      setError('Passwords do not match.');
      return false;
    }
    if (!panCardFile) {
      setError('Please upload your PAN Card document.');
      return false;
    }
    if (!aadhaarCardFile) {
      setError('Please upload your Aadhaar Card document.');
      return false;
    }
    setError(null);
    return true;
  };

  const validateStage2 = (): boolean => {
    if (!businessName.trim() || !experienceYears || !primaryCategoryId || !businessAddress.trim() || !businessCity.trim() || !businessTimings.trim() || !businessWorkingDays.trim()) {
      setError('Please fill in all mandatory business details.');
      return false;
    }
    setError(null);
    return true;
  };

  const handleNext = () => {
    if (step === 1) {
      if (validateStage1()) {
        setStep(2);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    } else if (step === 2) {
      if (validateStage2()) {
        setStep(3);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    setErrorTargetStep(null);

    // Ensure Stage 1 prerequisites are satisfied
    if (!validateStage1()) {
      setErrorTargetStep(1);
      setStep(1);
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }

    // Ensure Stage 2 prerequisites are satisfied
    if (!validateStage2()) {
      setErrorTargetStep(2);
      setStep(2);
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }

    // Ensure Stage 3 certificate requirement is met
    if (skillVerificationType === 'certificate' && !experienceCertificateFile) {
      setError('Please upload your experience certificate or select the skill training course option.');
      setErrorTargetStep(3);
      return;
    }

    setSubmitting(true);
    const formData = new FormData();

    // Clean Phone number (strip leading 91 or +91 if length > 10)
    const rawPhone = phone.trim().replace(/\D/g, '');
    const cleanPhone = rawPhone.length > 10 && rawPhone.startsWith('91') ? rawPhone.slice(2) : rawPhone;

    // Stage 1 Fields
    formData.append('name', name.trim());
    formData.append('phone', cleanPhone);
    formData.append('date_of_birth', dateOfBirth);
    if (email.trim()) formData.append('email', email.trim());
    formData.append('address', address.trim());
    formData.append('city', city.trim());
    formData.append('state', state.trim());
    formData.append('pincode', pincode.trim());
    formData.append('password', password);
    formData.append('password_confirmation', passwordConfirmation);

    if (panNumber.trim()) formData.append('pan_number', panNumber.trim().toUpperCase());
    if (panCardFile) {
      try {
        const optimizedPan = await optimizeImageFile(panCardFile);
        formData.append('pan_card', optimizedPan);
      } catch (e) {
        formData.append('pan_card', panCardFile);
      }
    }

    if (aadhaarNumber.trim()) formData.append('aadhaar_number', aadhaarNumber.trim());
    if (aadhaarCardFile) {
      try {
        const optimizedAadhaar = await optimizeImageFile(aadhaarCardFile);
        formData.append('aadhaar_card', optimizedAadhaar);
      } catch (e) {
        formData.append('aadhaar_card', aadhaarCardFile);
      }
    }

    // Stage 2 Fields
    formData.append('business_name', businessName.trim());
    formData.append('experience_years', String(experienceYears));
    formData.append('primary_category_id', primaryCategoryId);
    formData.append('business_address', businessAddress.trim());
    formData.append('business_city', businessCity.trim());
    formData.append('business_timings', businessTimings.trim());
    formData.append('business_working_days', businessWorkingDays.trim());

    if (businessDocFile) {
      try {
        const optimizedBiz = await optimizeImageFile(businessDocFile);
        formData.append('business_registration_document', optimizedBiz);
      } catch (e) {
        formData.append('business_registration_document', businessDocFile);
      }
    }

    // Stage 3 Fields
    if (skillVerificationType === 'training') {
      formData.append('enroll_training', '1');
    } else if (experienceCertificateFile) {
      try {
        const optimizedExp = await optimizeImageFile(experienceCertificateFile);
        formData.append('experience_certificate', optimizedExp);
      } catch (e) {
        formData.append('experience_certificate', experienceCertificateFile);
      }
      formData.append('enroll_training', '0');
    }

    try {
      await registerPartner(formData);
      navigate('/partner/pending');
    } catch (err: any) {
      console.error('Partner registration error:', err);
      let msg = 'Registration failed. Please check your inputs.';
      let targetStep: number | null = null;

      if (err.response?.data?.errors && typeof err.response.data.errors === 'object') {
        const errorEntries = Object.entries(err.response.data.errors) as [string, string[]][];
        const flatErrors = errorEntries.map(([field, errs]) => {
          const fieldLabel = field.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
          const messages = Array.isArray(errs) ? errs.join(', ') : String(errs);
          return `${fieldLabel}: ${messages}`;
        });

        if (flatErrors.length > 0) {
          msg = flatErrors.join(' • ');
        } else if (err.response.data.message) {
          msg = err.response.data.message;
        }

        // Map which step needs correction
        const fieldNames = Object.keys(err.response.data.errors);
        const stage1Fields = ['name', 'phone', 'email', 'date_of_birth', 'address', 'city', 'state', 'pincode', 'password', 'pan_number', 'pan_card', 'aadhaar_number', 'aadhaar_card'];
        const stage2Fields = ['business_name', 'experience_years', 'primary_category_id', 'business_registration_document', 'business_address', 'business_city', 'business_timings', 'business_working_days'];
        const stage3Fields = ['experience_certificate', 'enroll_training'];

        if (fieldNames.some((f) => stage1Fields.includes(f))) {
          targetStep = 1;
        } else if (fieldNames.some((f) => stage2Fields.includes(f))) {
          targetStep = 2;
        } else if (fieldNames.some((f) => stage3Fields.includes(f))) {
          targetStep = 3;
        }
      } else if (err.response?.status === 413) {
        msg = 'Uploaded documents exceed the maximum file size limit. Please upload photos under 5MB.';
      } else if (err.response?.data?.message) {
        msg = err.response.data.message;
      } else if (err.response?.data?.error) {
        msg = err.response.data.error;
      } else if (err.message) {
        msg = `Connection error: ${err.message}. Please check your internet connection.`;
      }

      setError(msg);
      setErrorTargetStep(targetStep);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-[#F6F8FD] text-[#0A2540]">
      {/* Mobile Top App Header Bar */}
      <header
        style={{
          background: '#FFFFFF',
          borderBottom: '1px solid #E2E8F0',
          position: 'sticky',
          top: 0,
          zIndex: 40,
          paddingTop: 'calc(env(safe-area-inset-top, 36px) + 12px)',
          paddingBottom: '12px',
          boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
        }}
      >
        <div className="container max-w-md mx-auto px-4 flex items-center justify-between">
          {/* Back Button */}
          <button
            type="button"
            onClick={() => {
              if (step > 1) {
                setStep(step - 1);
              } else if (onSwitchToCustomer) {
                onSwitchToCustomer();
              } else {
                navigate('/register');
              }
            }}
            style={{
              width: '32px',
              height: '32px',
              borderRadius: '50%',
              background: '#F1F5F9',
              border: 'none',
              color: '#475569',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              cursor: 'pointer',
            }}
            title="Back"
          >
            <ArrowLeft size={16} />
          </button>

          {/* Title */}
          <div className="text-center">
            <span
              style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: '4px',
                background: '#E0F2FE',
                color: '#0284C7',
                padding: '2px 10px',
                borderRadius: '9999px',
                fontSize: '10.5px',
                fontWeight: 800,
                letterSpacing: '0.4px',
              }}
            >
              ⭐ PARTNER PORTAL
            </span>
            <div style={{ fontSize: '14.5px', fontWeight: 800, color: '#0A2540', marginTop: '1px' }}>
              Service Partner Onboarding
            </div>
          </div>

          {/* Close Button */}
          <NavLink
            to="/"
            style={{
              width: '32px',
              height: '32px',
              borderRadius: '50%',
              background: '#F1F5F9',
              color: '#475569',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              textDecoration: 'none',
              fontSize: '14px',
              fontWeight: 800,
            }}
            title="Close"
          >
            &#x2715;
          </NavLink>
        </div>
      </header>

      {/* Main Body */}
      <main className="flex-1 px-4 py-4 max-w-md w-full mx-auto" style={{ paddingBottom: 'calc(80px + env(safe-area-inset-bottom, 28px))' }}>
        {/* Role Switcher Tabs */}
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: '1fr 1fr',
            gap: '6px',
            background: '#E2E8F0',
            padding: '4px',
            borderRadius: '16px',
            marginBottom: '16px',
          }}
        >
          <button
            type="button"
            onClick={onSwitchToCustomer || (() => navigate('/register'))}
            style={{
              padding: '8px',
              fontSize: '12px',
              fontWeight: 700,
              borderRadius: '12px',
              border: 'none',
              background: 'transparent',
              color: '#475569',
              cursor: 'pointer',
            }}
          >
            👤 Customer Account
          </button>
          <button
            type="button"
            style={{
              padding: '8px',
              fontSize: '12px',
              fontWeight: 700,
              borderRadius: '12px',
              border: 'none',
              background: '#0D5CA8',
              color: '#FFFFFF',
              boxShadow: '0 2px 6px rgba(13, 92, 168, 0.25)',
              cursor: 'default',
            }}
          >
            🛠️ Partner (3-Stage)
          </button>
        </div>

        {/* 3-Stage Stepper Wizard */}
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '20px',
            border: '1px solid #E2E8F0',
            padding: '16px 14px',
            marginBottom: '16px',
            boxShadow: '0 2px 8px rgba(0,0,0,0.02)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', position: 'relative' }}>
            {/* Background connecting bar */}
            <div
              style={{
                position: 'absolute',
                top: '18px',
                left: '18%',
                right: '18%',
                height: '3px',
                background: '#E2E8F0',
                zIndex: 1,
              }}
            >
              <div
                style={{
                  height: '100%',
                  width: `${(step - 1) * 50}%`,
                  background: '#0D5CA8',
                  transition: 'width 0.3s ease',
                }}
              />
            </div>

            {/* Step 1 Node */}
            <div
              onClick={() => step > 1 && setStep(1)}
              style={{ textAlign: 'center', position: 'relative', zIndex: 2, flex: 1, cursor: step > 1 ? 'pointer' : 'default' }}
            >
              <div
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '50%',
                  background: step >= 1 ? '#0D5CA8' : '#F1F5F9',
                  color: step >= 1 ? '#FFFFFF' : '#64748B',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontWeight: 800,
                  fontSize: '13px',
                  margin: '0 auto 4px',
                  border: '3px solid #FFFFFF',
                  boxShadow: step === 1 ? '0 0 0 2px #0D5CA8' : '0 1px 4px rgba(0,0,0,0.1)',
                }}
              >
                {step > 1 ? '✓' : '1'}
              </div>
              <span style={{ fontSize: '11px', fontWeight: step === 1 ? 800 : 600, color: step === 1 ? '#0D5CA8' : '#64748B' }}>
                Basic &amp; KYC
              </span>
            </div>

            {/* Step 2 Node */}
            <div
              onClick={() => step > 2 && setStep(2)}
              style={{ textAlign: 'center', position: 'relative', zIndex: 2, flex: 1, cursor: step > 2 ? 'pointer' : 'default' }}
            >
              <div
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '50%',
                  background: step >= 2 ? '#0D5CA8' : '#F1F5F9',
                  color: step >= 2 ? '#FFFFFF' : '#64748B',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontWeight: 800,
                  fontSize: '13px',
                  margin: '0 auto 4px',
                  border: '3px solid #FFFFFF',
                  boxShadow: step === 2 ? '0 0 0 2px #0D5CA8' : '0 1px 4px rgba(0,0,0,0.1)',
                }}
              >
                {step > 2 ? '✓' : '2'}
              </div>
              <span style={{ fontSize: '11px', fontWeight: step === 2 ? 800 : 600, color: step === 2 ? '#0D5CA8' : '#64748B' }}>
                Business
              </span>
            </div>

            {/* Step 3 Node */}
            <div style={{ textAlign: 'center', position: 'relative', zIndex: 2, flex: 1 }}>
              <div
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '50%',
                  background: step >= 3 ? '#0D5CA8' : '#F1F5F9',
                  color: step >= 3 ? '#FFFFFF' : '#64748B',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontWeight: 800,
                  fontSize: '13px',
                  margin: '0 auto 4px',
                  border: '3px solid #FFFFFF',
                  boxShadow: step === 3 ? '0 0 0 2px #0D5CA8' : '0 1px 4px rgba(0,0,0,0.1)',
                }}
              >
                3
              </div>
              <span style={{ fontSize: '11px', fontWeight: step === 3 ? 800 : 600, color: step === 3 ? '#0D5CA8' : '#64748B' }}>
                Skill &amp; Training
              </span>
            </div>
          </div>
        </div>

        {error && (
          <div
            style={{
              background: '#FEF2F2',
              border: '1.5px solid #FECACA',
              color: '#991B1B',
              borderRadius: '14px',
              padding: '14px 16px',
              fontSize: '13px',
              fontWeight: 600,
              marginBottom: '18px',
              boxShadow: '0 2px 8px rgba(239, 68, 68, 0.08)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'flex-start', gap: '10px' }}>
              <ShieldAlert size={18} style={{ flexShrink: 0, marginTop: '2px', color: '#DC2626' }} />
              <div style={{ flex: 1 }}>
                <div style={{ lineHeight: 1.45 }}>{error}</div>
                {errorTargetStep && errorTargetStep !== step && (
                  <button
                    type="button"
                    onClick={() => {
                      setStep(errorTargetStep);
                      window.scrollTo({ top: 0, behavior: 'smooth' });
                    }}
                    style={{
                      marginTop: '10px',
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: '6px',
                      padding: '7px 14px',
                      background: '#DC2626',
                      color: '#FFFFFF',
                      border: 'none',
                      borderRadius: '8px',
                      fontSize: '11.5px',
                      fontWeight: 700,
                      cursor: 'pointer',
                      boxShadow: '0 2px 4px rgba(220, 38, 38, 0.2)',
                    }}
                  >
                    ✏️ Go to Step {errorTargetStep} ({errorTargetStep === 1 ? 'Basic & KYC' : 'Business Details'}) to Fix
                  </button>
                )}
              </div>
            </div>
          </div>
        )}

        <form onSubmit={handleSubmit}>
          {/* ================= STEP 1: PERSONAL & GOVERNMENT KYC ================= */}
          {step === 1 && (
            <div
              style={{
                background: '#FFFFFF',
                borderRadius: '24px',
                border: '1.5px solid #E2E8F0',
                padding: '22px 18px',
                boxShadow: '0 8px 24px rgba(13, 92, 168, 0.05)',
                display: 'flex',
                flexDirection: 'column',
                gap: '14px',
              }}
            >
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px solid #E2E8F0',
                  borderRadius: '14px',
                  padding: '12px 14px',
                }}
              >
                <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540', marginBottom: '2px' }}>
                  👤 Stage 1: Personal &amp; Government KYC
                </div>
                <p style={{ fontSize: '11.5px', color: '#64748B', margin: 0 }}>
                  Please provide details as they appear on your ID documents.
                </p>
              </div>

              {/* Full Legal Name */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Full Legal Name <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="text"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder="e.g. Ramesh Patel"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Mobile Number */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Mobile Number <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="tel"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="10-digit mobile number"
                  maxLength={10}
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
                <small style={{ color: '#64748B', fontSize: '11px', marginTop: '2px', display: 'block' }}>
                  Used for dispatch notifications and security start OTPs
                </small>
              </div>

              {/* Date of Birth */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Date of Birth <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="date"
                  value={dateOfBirth}
                  onChange={(e) => setDateOfBirth(e.target.value)}
                  max={new Date(Date.now() - 18 * 365.25 * 24 * 3600 * 1000).toISOString().split('T')[0]}
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
                <small style={{ color: '#64748B', fontSize: '11px', marginTop: '2px', display: 'block' }}>
                  Must be at least 18 years of age
                </small>
              </div>

              {/* Email Address */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Email Address <span style={{ color: '#64748B', fontWeight: 400 }}>(Optional)</span>
                </label>
                <input
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="partner@domain.com"
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Residential Street Address */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Residential Street Address <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="text"
                  value={address}
                  onChange={(e) => setAddress(e.target.value)}
                  placeholder="House / Flat No., Society, Landmark"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* City & Pincode (2 columns) */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    City <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="text"
                    value={city}
                    onChange={(e) => setCity(e.target.value)}
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Pincode <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="text"
                    value={pincode}
                    onChange={(e) => setPincode(e.target.value)}
                    maxLength={6}
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
              </div>

              {/* Password & Confirm (2 columns) */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Password <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Min 6 chars"
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Confirm <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="password"
                    value={passwordConfirmation}
                    onChange={(e) => setPasswordConfirmation(e.target.value)}
                    placeholder="Repeat"
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
              </div>

              {/* Mandatory Identity Document Uploads (Matching partner_register.blade.php) */}
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px dashed #CBD5E1',
                  borderRadius: '16px',
                  padding: '16px 14px',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '12px',
                  marginTop: '6px',
                }}
              >
                <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <span>🪪</span> Mandatory Identity Document Uploads
                </div>

                {/* PAN Card Upload */}
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Upload PAN Card Photo / PDF <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <label
                    style={{
                      display: 'block',
                      border: '2px dashed #93C5FD',
                      background: '#EFF6FF',
                      borderRadius: '12px',
                      padding: '14px',
                      textAlign: 'center',
                      cursor: 'pointer',
                    }}
                  >
                    <input
                      type="file"
                      accept="image/*,.pdf"
                      onChange={(e) => e.target.files?.[0] && setPanCardFile(e.target.files[0])}
                      style={{ display: 'none' }}
                    />
                    <div style={{ fontSize: '24px' }}>📄</div>
                    <div style={{ fontSize: '12.5px', fontWeight: 700, color: panCardFile ? '#059669' : '#1D4ED8', marginTop: '2px' }}>
                      {panCardFile ? `✓ ${panCardFile.name} (Ready)` : 'Click to upload PAN Card'}
                    </div>
                    <div style={{ fontSize: '11px', color: '#64748B' }}>
                      JPG, PNG, WebP or PDF (Max 5MB)
                    </div>
                  </label>
                </div>

                {/* Aadhaar Card Upload */}
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Upload Aadhaar Card (Front/Back) <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <label
                    style={{
                      display: 'block',
                      border: '2px dashed #93C5FD',
                      background: '#EFF6FF',
                      borderRadius: '12px',
                      padding: '14px',
                      textAlign: 'center',
                      cursor: 'pointer',
                    }}
                  >
                    <input
                      type="file"
                      accept="image/*,.pdf"
                      onChange={(e) => e.target.files?.[0] && setAadhaarCardFile(e.target.files[0])}
                      style={{ display: 'none' }}
                    />
                    <div style={{ fontSize: '24px' }}>🪪</div>
                    <div style={{ fontSize: '12.5px', fontWeight: 700, color: aadhaarCardFile ? '#059669' : '#1D4ED8', marginTop: '2px' }}>
                      {aadhaarCardFile ? `✓ ${aadhaarCardFile.name} (Ready)` : 'Click to upload Aadhaar Card'}
                    </div>
                    <div style={{ fontSize: '11px', color: '#64748B' }}>
                      JPG, PNG, WebP or PDF (Max 5MB)
                    </div>
                  </label>
                </div>
              </div>

              {/* Next Button */}
              <button
                type="button"
                onClick={handleNext}
                style={{
                  width: '100%',
                  padding: '13px',
                  background: '#0D5CA8',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '12px',
                  fontSize: '14px',
                  fontWeight: 800,
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: '6px',
                  boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                  marginTop: '8px',
                }}
              >
                <span>Next: Business Details</span>
                <ArrowRight size={16} />
              </button>
            </div>
          )}

          {/* ================= STEP 2: BUSINESS & TRADE DETAILS ================= */}
          {step === 2 && (
            <div
              style={{
                background: '#FFFFFF',
                borderRadius: '24px',
                border: '1.5px solid #E2E8F0',
                padding: '22px 18px',
                boxShadow: '0 8px 24px rgba(13, 92, 168, 0.05)',
                display: 'flex',
                flexDirection: 'column',
                gap: '14px',
              }}
            >
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px solid #E2E8F0',
                  borderRadius: '14px',
                  padding: '12px 14px',
                }}
              >
                <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540', marginBottom: '2px' }}>
                  💼 Stage 2: Trade &amp; Business Operations
                </div>
                <p style={{ fontSize: '11.5px', color: '#64748B', margin: 0 }}>
                  Enter your business enterprise, category specialization, and operational hours.
                </p>
              </div>

              {/* Business Name */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Business / Shop / Trade Name <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="text"
                  value={businessName}
                  onChange={(e) => setBusinessName(e.target.value)}
                  placeholder="e.g. Patel Electricals & Air Conditioner Services"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Primary Service Category (Populated with default fallback + API categories) */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Primary Service Category <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <select
                  value={primaryCategoryId}
                  onChange={(e) => setPrimaryCategoryId(e.target.value)}
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    fontWeight: 700,
                    outline: 'none',
                  }}
                >
                  {categories.map((c) => (
                    <option key={c.id} value={String(c.id)}>
                      {c.name}
                    </option>
                  ))}
                </select>
                <small style={{ color: '#64748B', fontSize: '11px', marginTop: '2px', display: 'block' }}>
                  You will be dispatched jobs matching this primary skill domain
                </small>
              </div>

              {/* Years of Experience */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Years of Practical Experience <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="number"
                  value={experienceYears}
                  onChange={(e) => setExperienceYears(parseInt(e.target.value) || 0)}
                  min={0}
                  max={50}
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Business / Workshop Address */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Workshop / Shop Address <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="text"
                  value={businessAddress}
                  onChange={(e) => setBusinessAddress(e.target.value)}
                  placeholder="e.g. Shop 14, Galaxy Commercial Complex, Satellite"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Business City */}
              <div>
                <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                  Business City / Hub <span style={{ color: '#EF4444' }}>*</span>
                </label>
                <input
                  type="text"
                  value={businessCity}
                  onChange={(e) => setBusinessCity(e.target.value)}
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>

              {/* Timings & Days (2 columns) */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Daily Timings <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="text"
                    value={businessTimings}
                    onChange={(e) => setBusinessTimings(e.target.value)}
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, color: '#0A2540', marginBottom: '4px', display: 'block' }}>
                    Working Days <span style={{ color: '#EF4444' }}>*</span>
                  </label>
                  <input
                    type="text"
                    value={businessWorkingDays}
                    onChange={(e) => setBusinessWorkingDays(e.target.value)}
                    required
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '10px 12px',
                      background: '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
              </div>

              {/* Optional Business Document Upload */}
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px dashed #CBD5E1',
                  borderRadius: '16px',
                  padding: '16px 14px',
                  marginTop: '4px',
                }}
              >
                <div style={{ fontWeight: 800, fontSize: '12.5px', color: '#0A2540', marginBottom: '4px', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  <span>🏢</span> Business Registration Document <span style={{ fontWeight: 400, color: '#64748B', fontSize: '11px' }}>(Optional)</span>
                </div>
                <p style={{ fontSize: '11px', color: '#64748B', margin: '0 0 10px 0' }}>
                  Shop Act License, GST, MSME Udyam, or Trade License.
                </p>

                <label
                  style={{
                    display: 'block',
                    border: '2px dashed #93C5FD',
                    background: '#EFF6FF',
                    borderRadius: '12px',
                    padding: '14px',
                    textAlign: 'center',
                    cursor: 'pointer',
                  }}
                >
                  <input
                    type="file"
                    accept="image/*,.pdf"
                    onChange={(e) => e.target.files?.[0] && setBusinessDocFile(e.target.files[0])}
                    style={{ display: 'none' }}
                  />
                  <div style={{ fontSize: '24px' }}>📋</div>
                  <div style={{ fontSize: '12.5px', fontWeight: 700, color: businessDocFile ? '#059669' : '#1D4ED8', marginTop: '2px' }}>
                    {businessDocFile ? `✓ ${businessDocFile.name} (Ready)` : 'Click to upload Business Document'}
                  </div>
                  <div style={{ fontSize: '11px', color: '#64748B' }}>
                    PDF, JPG, PNG (Max 5MB)
                  </div>
                </label>
              </div>

              {/* Stage 2 Buttons */}
              <div style={{ display: 'flex', gap: '10px', marginTop: '8px' }}>
                <button
                  type="button"
                  onClick={() => setStep(1)}
                  style={{
                    flex: 1,
                    padding: '13px',
                    background: '#F1F5F9',
                    color: '#475569',
                    border: 'none',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    fontWeight: 700,
                    cursor: 'pointer',
                  }}
                >
                  &larr; Back
                </button>
                <button
                  type="button"
                  onClick={handleNext}
                  style={{
                    flex: 1.5,
                    padding: '13px',
                    background: '#0D5CA8',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    fontWeight: 800,
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '6px',
                    boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                  }}
                >
                  <span>Next: Skill &amp; Training</span>
                  <ArrowRight size={16} />
                </button>
              </div>
            </div>
          )}

          {/* ================= STEP 3: SKILL VERIFICATION & TRAINING ================= */}
          {step === 3 && (
            <div
              style={{
                background: '#FFFFFF',
                borderRadius: '24px',
                border: '1.5px solid #E2E8F0',
                padding: '22px 18px',
                boxShadow: '0 8px 24px rgba(13, 92, 168, 0.05)',
                display: 'flex',
                flexDirection: 'column',
                gap: '14px',
              }}
            >
              <div
                style={{
                  background: '#F8FAFC',
                  border: '1px solid #E2E8F0',
                  borderRadius: '14px',
                  padding: '12px 14px',
                }}
              >
                <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540', marginBottom: '2px' }}>
                  🎓 Stage 3: Skill Verification &amp; Training
                </div>
                <p style={{ fontSize: '11.5px', color: '#64748B', margin: 0 }}>
                  Choose how you wish to verify your technical capabilities.
                </p>
              </div>

              {/* Option A: Experience Certificate */}
              <div
                onClick={() => setSkillVerificationType('certificate')}
                style={{
                  border: skillVerificationType === 'certificate' ? '2px solid #0D5CA8' : '1.5px solid #E2E8F0',
                  background: skillVerificationType === 'certificate' ? '#F0F7FF' : '#FFFFFF',
                  borderRadius: '16px',
                  padding: '16px',
                  cursor: 'pointer',
                  transition: 'all 0.2s',
                }}
              >
                <label style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', cursor: 'pointer' }}>
                  <input
                    type="radio"
                    name="skill_type"
                    checked={skillVerificationType === 'certificate'}
                    onChange={() => setSkillVerificationType('certificate')}
                    style={{ accentColor: '#0D5CA8', width: '18px', height: '18px', marginTop: '2px' }}
                  />
                  <div>
                    <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540' }}>
                      Option A: I have an Experience Certificate / Trade Diploma
                    </div>
                    <div style={{ fontSize: '11.5px', color: '#64748B', marginTop: '3px', lineHeight: 1.4 }}>
                      Upload an ITI certificate, employer experience letter, or certified trade diploma.
                    </div>
                  </div>
                </label>

                {skillVerificationType === 'certificate' && (
                  <div style={{ marginTop: '12px', marginLeft: '28px' }}>
                    <label
                      style={{
                        display: 'block',
                        border: '2px dashed #93C5FD',
                        background: '#FFFFFF',
                        borderRadius: '12px',
                        padding: '14px',
                        textAlign: 'center',
                        cursor: 'pointer',
                      }}
                    >
                      <input
                        type="file"
                        accept="image/*,.pdf"
                        onChange={(e) => e.target.files?.[0] && setExperienceCertificateFile(e.target.files[0])}
                        style={{ display: 'none' }}
                      />
                      <div style={{ fontSize: '24px' }}>📜</div>
                      <div style={{ fontSize: '12.5px', fontWeight: 700, color: experienceCertificateFile ? '#059669' : '#1D4ED8', marginTop: '2px' }}>
                        {experienceCertificateFile ? `✓ ${experienceCertificateFile.name} (Ready)` : 'Click to upload Experience Certificate'}
                      </div>
                      <div style={{ fontSize: '11px', color: '#64748B' }}>
                        PDF or Photo (Max 5MB)
                      </div>
                    </label>
                  </div>
                )}
              </div>

              {/* Option B: Enroll in Training */}
              <div
                onClick={() => setSkillVerificationType('training')}
                style={{
                  border: skillVerificationType === 'training' ? '2px solid #10B981' : '1.5px solid #E2E8F0',
                  background: skillVerificationType === 'training' ? '#F0FDF4' : '#FFFFFF',
                  borderRadius: '16px',
                  padding: '16px',
                  cursor: 'pointer',
                  transition: 'all 0.2s',
                }}
              >
                <label style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', cursor: 'pointer' }}>
                  <input
                    type="radio"
                    name="skill_type"
                    checked={skillVerificationType === 'training'}
                    onChange={() => setSkillVerificationType('training')}
                    style={{ accentColor: '#10B981', width: '18px', height: '18px', marginTop: '2px' }}
                  />
                  <div>
                    <div style={{ fontWeight: 800, fontSize: '13px', color: '#0A2540' }}>
                      Option B: I don't have a certificate — Enroll me in the Skill Training Course
                    </div>
                    <div style={{ fontSize: '11.5px', color: '#64748B', marginTop: '3px', lineHeight: 1.4 }}>
                      No certificate? No problem! Sakhi Sevak will enroll you in our verified professional trade training program.
                    </div>
                  </div>
                </label>

                {skillVerificationType === 'training' && (
                  <div
                    style={{
                      marginTop: '12px',
                      marginLeft: '28px',
                      background: '#ECFDF5',
                      border: '1px solid #A7F3D0',
                      borderRadius: '12px',
                      padding: '12px',
                    }}
                  >
                    <div style={{ fontSize: '12.5px', fontWeight: 800, color: '#065F46', display: 'flex', alignItems: 'center', gap: '6px' }}>
                      <span>✨</span> Sakhi Sevak Professional Certification Course
                    </div>
                    <p style={{ fontSize: '11px', color: '#047857', margin: '4px 0 0', lineHeight: 1.4 }}>
                      Our training module covers standard safety procedures, customer etiquette, transparent billing, and trade proficiency. Upon completion, your account will be activated by our team.
                    </p>
                  </div>
                )}
              </div>

              {/* System Access Policy Alert (Matching partner_register.blade.php) */}
              <div
                style={{
                  background: '#FFFBEB',
                  border: '1px solid #FDE68A',
                  borderRadius: '14px',
                  padding: '14px',
                  display: 'flex',
                  gap: '10px',
                  alignItems: 'flex-start',
                }}
              >
                <Lock size={18} style={{ color: '#D97706', flexShrink: 0, marginTop: '2px' }} />
                <div>
                  <div style={{ fontWeight: 800, fontSize: '12.5px', color: '#92400E' }}>
                    Account Access &amp; Approval Policy
                  </div>
                  <div style={{ fontSize: '11px', color: '#B45309', marginTop: '2px', lineHeight: 1.4 }}>
                    In accordance with Sakhi Sevak security compliance, <strong>all partner profiles remain locked</strong> until our administration team examines and approves your KYC and skill verification in the admin console. You can track your real-time approval status at any time.
                  </div>
                </div>
              </div>

              {/* Stage 3 Buttons */}
              <div style={{ display: 'flex', gap: '10px', marginTop: '8px' }}>
                <button
                  type="button"
                  onClick={() => setStep(2)}
                  style={{
                    flex: 1,
                    padding: '13px',
                    background: '#F1F5F9',
                    color: '#475569',
                    border: 'none',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    fontWeight: 700,
                    cursor: 'pointer',
                  }}
                >
                  &larr; Back
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  style={{
                    flex: 1.5,
                    padding: '13px',
                    background: '#10B981',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    fontWeight: 800,
                    cursor: 'pointer',
                    boxShadow: '0 4px 14px rgba(16, 185, 129, 0.25)',
                    opacity: submitting ? 0.7 : 1,
                  }}
                >
                  {submitting ? 'Submitting Application...' : '✓ Submit Application'}
                </button>
              </div>
            </div>
          )}
        </form>

        <div style={{ textAlign: 'center', marginTop: '18px', fontSize: '13px', color: '#64748B' }}>
          Already registered?{' '}
          <NavLink to="/login" style={{ color: '#0D5CA8', fontWeight: 700, textDecoration: 'none' }}>
            Sign In
          </NavLink>
        </div>
      </main>
    </div>
  );
};
