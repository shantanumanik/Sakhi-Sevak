import React, { useState } from 'react';
import { NavLink, useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Lock, Mail, MapPin, Phone, User, Wrench, ArrowRight } from 'lucide-react';
import { RegisterPartner } from './RegisterPartner';

export const Register: React.FC = () => {
  const [searchParams] = useSearchParams();
  const initialRole = searchParams.get('role') === 'provider' ? 'provider' : 'customer';

  const { register } = useAuth();
  const navigate = useNavigate();

  const [role, setRole] = useState<'customer' | 'provider'>(initialRole);
  const [name, setName] = useState<string>('');
  const [email, setEmail] = useState<string>('');
  const [phone, setPhone] = useState<string>('');
  const [address, setAddress] = useState<string>('');
  const [city, setCity] = useState<string>('Ahmedabad');
  const [state, setState] = useState<string>('Gujarat');
  const [pincode, setPincode] = useState<string>('380015');
  const [password, setPassword] = useState<string>('');
  const [passwordConfirmation, setPasswordConfirmation] = useState<string>('');
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);

  // If partner is selected, render the dedicated 3-Stage Partner Onboarding Portal!
  if (role === 'provider') {
    return <RegisterPartner onSwitchToCustomer={() => setRole('customer')} />;
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);

    if (password !== passwordConfirmation) {
      setError('Passwords do not match.');
      setSubmitting(false);
      return;
    }

    try {
      const newUser = await register({
        name,
        email,
        phone,
        role: 'customer',
        address,
        city,
        state,
        pincode,
        password,
      });

      navigate('/');
    } catch (err: any) {
      let msg = 'Registration failed. Please check your inputs.';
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
      } else if (err.response?.data?.message) {
        msg = err.response.data.message;
      } else if (err.message) {
        msg = `Connection error: ${err.message}.`;
      }
      setError(msg);
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex flex-col bg-[#F6F8FD] text-[#0A2540]">
      {/* Mobile Top App Header Bar (Matching Reference Layout & Blade Layout) */}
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
          {/* Brand Logo */}
          <NavLink to="/" className="flex items-center gap-2.5 text-decoration-none">
            <svg width="34" height="34" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
              <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
              <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" strokeWidth="4.5" strokeLinecap="round"/>
            </svg>
            <div className="flex items-center text-[19px] font-black tracking-tight">
              <span style={{ color: '#0D5CA8' }}>Sakhi</span>
              <span style={{ color: '#F5A623' }}>Sevak</span>
            </div>
          </NavLink>

          {/* Close / Back to Home Button */}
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
            title="Back to Home"
          >
            &#x2715;
          </NavLink>
        </div>
      </header>

      {/* Main Register Body */}
      <main className="flex-1 px-4 py-6 max-w-md w-full mx-auto" style={{ paddingBottom: 'calc(60px + env(safe-area-inset-bottom, 24px))' }}>
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '24px',
            border: '1.5px solid #E2E8F0',
            boxShadow: '0 8px 24px rgba(13, 92, 168, 0.05)',
            padding: '24px 20px',
          }}
        >
          {/* Card Header */}
          <div className="text-center mb-5">
            <h1 style={{ fontSize: '22px', fontWeight: 800, color: '#0A2540', margin: '0 0 4px 0' }}>
              Join Sakhi Sevak
            </h1>
            <p style={{ fontSize: '13px', color: '#64748B', margin: 0 }}>
              Sign up as a Customer to book verified home services
            </p>
          </div>

          {/* Partner Portal Callout Banner (Matching register.blade.php) */}
          <div
            onClick={() => setRole('provider')}
            style={{
              background: '#EFF6FF',
              border: '1.5px solid #BFDBFE',
              borderRadius: '16px',
              padding: '12px 14px',
              marginBottom: '18px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '10px',
              cursor: 'pointer',
            }}
          >
            <div>
              <div style={{ fontWeight: 800, color: '#1E40AF', fontSize: '12.5px' }}>
                🛠️ Service Technician / Partner?
              </div>
              <div style={{ fontSize: '11px', color: '#3B82F6', marginTop: '2px' }}>
                Apply via official 3-Stage Partner Portal (KYC &amp; Skill Verification).
              </div>
            </div>
            <span
              style={{
                whiteSpace: 'nowrap',
                fontSize: '11.5px',
                fontWeight: 800,
                color: '#FFFFFF',
                background: '#0D5CA8',
                padding: '6px 12px',
                borderRadius: '8px',
                flexShrink: 0,
              }}
            >
              Partner Portal &rarr;
            </span>
          </div>

          {error && (
            <div
              style={{
                background: '#FEF2F2',
                border: '1px solid #FECACA',
                color: '#991B1B',
                borderRadius: '12px',
                padding: '12px 14px',
                fontSize: '12.5px',
                fontWeight: 600,
                marginBottom: '16px',
              }}
            >
              &#x26A0; {error}
            </div>
          )}

          <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
            {/* Full Name */}
            <div>
              <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '5px', display: 'block' }}>
                Full Name <span style={{ color: '#EF4444' }}>*</span>
              </label>
              <div style={{ position: 'relative' }}>
                <span style={{ position: 'absolute', left: '14px', top: '50%', transform: 'translateY(-50%)', color: '#64748B', display: 'flex' }}>
                  <User size={16} />
                </span>
                <input
                  type="text"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  placeholder="e.g. Ramesh Patel"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px 11px 40px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>
            </div>

            {/* Phone Number */}
            <div>
              <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '5px', display: 'block' }}>
                Phone Number <span style={{ color: '#EF4444' }}>*</span>
              </label>
              <div style={{ position: 'relative' }}>
                <span style={{ position: 'absolute', left: '14px', top: '50%', transform: 'translateY(-50%)', color: '#64748B', display: 'flex' }}>
                  <Phone size={16} />
                </span>
                <input
                  type="tel"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  placeholder="e.g. 9876543210"
                  required
                  pattern="[0-9]{10}"
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px 11px 40px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>
              <small style={{ color: '#64748B', fontSize: '11px', marginTop: '2px', display: 'block' }}>
                10-digit mobile number for order updates &amp; start OTPs
              </small>
            </div>

            {/* Email Address */}
            <div>
              <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '5px', display: 'block' }}>
                Email Address <span style={{ color: '#EF4444' }}>*</span>
              </label>
              <div style={{ position: 'relative' }}>
                <span style={{ position: 'absolute', left: '14px', top: '50%', transform: 'translateY(-50%)', color: '#64748B', display: 'flex' }}>
                  <Mail size={16} />
                </span>
                <input
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  placeholder="name@domain.com"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px 11px 40px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>
            </div>

            {/* Street Address */}
            <div>
              <label style={{ fontSize: '12.5px', fontWeight: 700, color: '#0A2540', marginBottom: '5px', display: 'block' }}>
                Street Address <span style={{ color: '#EF4444' }}>*</span>
              </label>
              <div style={{ position: 'relative' }}>
                <span style={{ position: 'absolute', left: '14px', top: '50%', transform: 'translateY(-50%)', color: '#64748B', display: 'flex' }}>
                  <MapPin size={16} />
                </span>
                <input
                  type="text"
                  value={address}
                  onChange={(e) => setAddress(e.target.value)}
                  placeholder="Flat / House No., Society, Landmark"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '11px 14px 11px 40px',
                    background: '#FFFFFF',
                    border: '1.5px solid #CBD5E1',
                    borderRadius: '12px',
                    fontSize: '13.5px',
                    color: '#0A2540',
                    outline: 'none',
                  }}
                />
              </div>
            </div>

            {/* City & State (2 columns) */}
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
                  required
                  pattern="[0-9]{6}"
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

            {/* Password & Confirm Password (2 columns) */}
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

            {/* Create Account Button */}
            <button
              type="submit"
              disabled={submitting}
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
                marginTop: '6px',
                boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                opacity: submitting ? 0.7 : 1,
              }}
            >
              {submitting ? 'Creating Account...' : 'Complete Registration'}
            </button>
          </form>

          {/* Already have an account */}
          <div
            style={{
              marginTop: '20px',
              paddingTop: '16px',
              borderTop: '1px solid #E2E8F0',
              textAlign: 'center',
              fontSize: '13px',
              color: '#64748B',
            }}
          >
            Already have an account?{' '}
            <NavLink to="/login" style={{ color: '#0D5CA8', fontWeight: 700, textDecoration: 'none' }}>
              Sign In
            </NavLink>
          </div>
        </div>
      </main>
    </div>
  );
};
