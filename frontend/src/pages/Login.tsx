import React, { useState } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { apiClient } from '../api/client';
import { ArrowRight, Lock, Mail, MessageSquare, Phone, ShieldCheck, User } from 'lucide-react';

export const Login: React.FC = () => {
  const { login, sendOtp, resendOtp, verifyOtp, demoLogin } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();

  const searchParams = new URLSearchParams(location.search);
  const redirectUrl = searchParams.get('redirect') || '/';

  const [authMode, setAuthMode] = useState<'email' | 'otp'>('otp');
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [phone, setPhone] = useState<string>('');
  const [otp, setOtp] = useState<string>('');
  const [otpName, setOtpName] = useState<string>('');
  const [otpSent, setOtpSent] = useState<boolean>(false);
  const [otpInfo, setOtpInfo] = useState<string | null>(null);
  const [remember, setRemember] = useState<boolean>(true);
  const [submitting, setSubmitting] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);

  const handleSendOtp = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);
    setOtpInfo(null);
    try {
      const res = await sendOtp(phone);
      setOtpSent(true);
      setOtpInfo(res.message || 'OTP sent to your mobile number.');
    } catch (err: any) {
      setError(err.response?.data?.message || 'Could not send OTP. Check mobile number.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleResendOtp = async (retryType: 'text' | 'voice') => {
    setSubmitting(true);
    setError(null);
    try {
      const res = await resendOtp(phone, retryType);
      setOtpInfo(res.message || `OTP resent via ${retryType}.`);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Could not resend OTP.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleVerifyOtp = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      const loggedUser = await verifyOtp(phone, otp, otpName);
      handlePostLoginRedirect(loggedUser);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Invalid or expired OTP.');
      setSubmitting(false);
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);

    try {
      const loggedUser = await login(email, password);
      handlePostLoginRedirect(loggedUser);
    } catch (err: any) {
      setError(err.response?.data?.message || 'Invalid email or password.');
      setSubmitting(false);
    }
  };

  const handleDemoSignIn = async (role: 'customer' | 'provider' | 'admin') => {
    setSubmitting(true);
    setError(null);
    try {
      const loggedUser = await demoLogin(role);
      handlePostLoginRedirect(loggedUser);
    } catch (err: any) {
      setError(err.response?.data?.message || (err.message ? `Demo sign-in failed: ${err.message}` : 'Demo sign-in failed. Please check network.'));
      setSubmitting(false);
    }
  };

  const handlePostLoginRedirect = async (user: any) => {
    const savedDraft = sessionStorage.getItem('booking_draft');
    if (savedDraft) {
      try {
        const draft = JSON.parse(savedDraft);
        sessionStorage.removeItem('booking_draft');
        const res = await apiClient.post('/bookings', draft);
        if (res.data?.booking?.id) {
          navigate(`/checkout/${res.data.booking.id}`);
          return;
        }
      } catch (err) {
        console.error('Failed to auto-create draft booking after login:', err);
      }
    }

    if (redirectUrl && redirectUrl !== '/login') {
      navigate(redirectUrl);
      return;
    }

    if (user.role === 'provider') {
      if (user.kyc_status === 'pending' && !user.is_approved) {
        navigate('/partner/pending');
      } else {
        navigate('/provider/dashboard');
      }
    } else {
      navigate('/');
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

      {/* Main Login Card Body */}
      <main className="flex-1 flex flex-col justify-center px-4 py-6 max-w-md w-full mx-auto">
        <div
          style={{
            background: '#FFFFFF',
            borderRadius: '24px',
            border: '1.5px solid #E2E8F0',
            boxShadow: '0 8px 24px rgba(13, 92, 168, 0.05)',
            padding: '26px 20px',
          }}
        >
          {/* Card Header */}
          <div className="text-center mb-6">
            <h1 style={{ fontSize: '22px', fontWeight: 800, color: '#0A2540', margin: '0 0 4px 0' }}>
              Welcome to Sakhi Sevak
            </h1>
            <p style={{ fontSize: '13.5px', color: '#64748B', margin: 0 }}>
              Sign in to your account
            </p>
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

          {otpInfo && !error && (
            <div
              style={{
                background: '#ECFDF5',
                border: '1px solid #A7F3D0',
                color: '#065F46',
                borderRadius: '12px',
                padding: '12px 14px',
                fontSize: '12.5px',
                fontWeight: 600,
                marginBottom: '16px',
              }}
            >
              &#x2713; {otpInfo}
            </div>
          )}

          {/* Auth Mode Switcher: Phone OTP vs Email & Password */}
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: '1fr 1fr',
              gap: '6px',
              background: '#F1F5F9',
              padding: '4px',
              borderRadius: '12px',
              marginBottom: '18px',
            }}
          >
            <button
              type="button"
              onClick={() => {
                setAuthMode('otp');
                setError(null);
              }}
              style={{
                padding: '9px 10px',
                borderRadius: '9px',
                border: 'none',
                fontSize: '12.5px',
                fontWeight: 700,
                cursor: 'pointer',
                background: authMode === 'otp' ? '#FFFFFF' : 'transparent',
                color: authMode === 'otp' ? '#0D5CA8' : '#64748B',
                boxShadow: authMode === 'otp' ? '0 1px 4px rgba(15, 23, 42, 0.08)' : 'none',
              }}
            >
              Phone OTP
            </button>
            <button
              type="button"
              onClick={() => {
                setAuthMode('email');
                setError(null);
              }}
              style={{
                padding: '9px 10px',
                borderRadius: '9px',
                border: 'none',
                fontSize: '12.5px',
                fontWeight: 700,
                cursor: 'pointer',
                background: authMode === 'email' ? '#FFFFFF' : 'transparent',
                color: authMode === 'email' ? '#0D5CA8' : '#64748B',
                boxShadow: authMode === 'email' ? '0 1px 4px rgba(15, 23, 42, 0.08)' : 'none',
              }}
            >
              Email & Password
            </button>
          </div>

          {authMode === 'otp' ? (
            <form onSubmit={otpSent ? handleVerifyOtp : handleSendOtp} style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
              <div>
                <label
                  style={{
                    fontSize: '13px',
                    fontWeight: 700,
                    color: '#0A2540',
                    marginBottom: '6px',
                    display: 'block',
                  }}
                >
                  Mobile Number
                </label>
                <div style={{ position: 'relative' }}>
                  <span
                    style={{
                      position: 'absolute',
                      left: '14px',
                      top: '50%',
                      transform: 'translateY(-50%)',
                      color: '#64748B',
                      display: 'flex',
                      alignItems: 'center',
                    }}
                  >
                    <Phone size={16} />
                  </span>
                  <input
                    type="tel"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    placeholder="10-digit mobile number"
                    required
                    disabled={otpSent}
                    style={{
                      width: '100%',
                      boxSizing: 'border-box',
                      padding: '12px 14px 12px 40px',
                      background: otpSent ? '#F8FAFC' : '#FFFFFF',
                      border: '1.5px solid #CBD5E1',
                      borderRadius: '12px',
                      fontSize: '13.5px',
                      color: '#0A2540',
                      outline: 'none',
                    }}
                  />
                </div>
              </div>

              {otpSent && (
                <>
                  <div>
                    <label
                      style={{
                        fontSize: '13px',
                        fontWeight: 700,
                        color: '#0A2540',
                        marginBottom: '6px',
                        display: 'block',
                      }}
                    >
                      Enter OTP
                    </label>
                    <div style={{ position: 'relative' }}>
                      <span
                        style={{
                          position: 'absolute',
                          left: '14px',
                          top: '50%',
                          transform: 'translateY(-50%)',
                          color: '#64748B',
                          display: 'flex',
                          alignItems: 'center',
                        }}
                      >
                        <MessageSquare size={16} />
                      </span>
                      <input
                        type="text"
                        inputMode="numeric"
                        value={otp}
                        onChange={(e) => setOtp(e.target.value)}
                        placeholder="Enter 4-6 digit OTP"
                        required
                        style={{
                          width: '100%',
                          boxSizing: 'border-box',
                          padding: '12px 14px 12px 40px',
                          background: '#FFFFFF',
                          border: '1.5px solid #CBD5E1',
                          borderRadius: '12px',
                          fontSize: '13.5px',
                          letterSpacing: '2px',
                          color: '#0A2540',
                          outline: 'none',
                        }}
                      />
                    </div>
                  </div>

                  <div>
                    <label
                      style={{
                        fontSize: '12.5px',
                        fontWeight: 600,
                        color: '#475569',
                        marginBottom: '6px',
                        display: 'block',
                      }}
                    >
                      Your Name (optional, for new accounts)
                    </label>
                    <input
                      type="text"
                      value={otpName}
                      onChange={(e) => setOtpName(e.target.value)}
                      placeholder="Full name"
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

                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '12px' }}>
                    <button
                      type="button"
                      onClick={() => {
                        setOtpSent(false);
                        setOtp('');
                        setOtpInfo(null);
                      }}
                      style={{ background: 'none', border: 'none', color: '#64748B', fontWeight: 600, cursor: 'pointer', padding: 0 }}
                    >
                      Change number
                    </button>
                    <div style={{ display: 'flex', gap: '12px' }}>
                      <button
                        type="button"
                        disabled={submitting}
                        onClick={() => handleResendOtp('text')}
                        style={{ background: 'none', border: 'none', color: '#0D5CA8', fontWeight: 700, cursor: 'pointer', padding: 0 }}
                      >
                        Resend SMS
                      </button>
                      <button
                        type="button"
                        disabled={submitting}
                        onClick={() => handleResendOtp('voice')}
                        style={{ background: 'none', border: 'none', color: '#0D5CA8', fontWeight: 700, cursor: 'pointer', padding: 0 }}
                      >
                        Call OTP
                      </button>
                    </div>
                  </div>
                </>
              )}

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
                  boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                  opacity: submitting ? 0.7 : 1,
                }}
              >
                {submitting ? 'Please wait...' : otpSent ? 'Verify & Sign In' : 'Send OTP'}
              </button>
            </form>
          ) : (
            <form onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            {/* Email Address */}
            <div>
              <label
                style={{
                  fontSize: '13px',
                  fontWeight: 700,
                  color: '#0A2540',
                  marginBottom: '6px',
                  display: 'block',
                }}
              >
                Email Address
              </label>
              <div style={{ position: 'relative' }}>
                <span
                  style={{
                    position: 'absolute',
                    left: '14px',
                    top: '50%',
                    transform: 'translateY(-50%)',
                    color: '#64748B',
                    display: 'flex',
                    alignItems: 'center',
                  }}
                >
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
                    padding: '12px 14px 12px 40px',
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

            {/* Password */}
            <div>
              <label
                style={{
                  fontSize: '13px',
                  fontWeight: 700,
                  color: '#0A2540',
                  marginBottom: '6px',
                  display: 'block',
                }}
              >
                Password
              </label>
              <div style={{ position: 'relative' }}>
                <span
                  style={{
                    position: 'absolute',
                    left: '14px',
                    top: '50%',
                    transform: 'translateY(-50%)',
                    color: '#64748B',
                    display: 'flex',
                    alignItems: 'center',
                  }}
                >
                  <Lock size={16} />
                </span>
                <input
                  type="password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  placeholder="••••••••"
                  required
                  style={{
                    width: '100%',
                    boxSizing: 'border-box',
                    padding: '12px 14px 12px 40px',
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

            {/* Remember Me */}
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between' }}>
              <label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', color: '#64748B', cursor: 'pointer' }}>
                <input
                  type="checkbox"
                  checked={remember}
                  onChange={(e) => setRemember(e.target.checked)}
                  style={{ accentColor: '#0D5CA8', width: '16px', height: '16px' }}
                />
                <span>Remember me</span>
              </label>
            </div>

            {/* Submit Button */}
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
                boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                opacity: submitting ? 0.7 : 1,
              }}
            >
              {submitting ? 'Authenticating...' : 'Sign In'}
            </button>
          </form>
          )}

          {/* Quick One-Tap Demo Sign In (Exact Matching login.blade.php) */}
          <div
            style={{
              marginTop: '20px',
              background: '#F8FAFC',
              border: '1px solid #E2E8F0',
              padding: '14px',
              borderRadius: '12px',
              fontSize: '12px',
            }}
          >
            <strong style={{ color: '#64748B', display: 'block', marginBottom: '8px', fontSize: '11.5px' }}>
              Quick One-Tap Demo Sign In:
            </strong>
            <div style={{ display: 'flex', gap: '8px' }}>
              <button
                type="button"
                onClick={() => handleDemoSignIn('customer')}
                style={{
                  flex: 1,
                  padding: '10px 4px',
                  background: '#0D5CA8',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '8px',
                  fontWeight: 700,
                  fontSize: '12px',
                  cursor: 'pointer',
                }}
              >
                Customer
              </button>
              <button
                type="button"
                onClick={() => handleDemoSignIn('provider')}
                style={{
                  flex: 1,
                  padding: '10px 4px',
                  background: '#10B981',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '8px',
                  fontWeight: 700,
                  fontSize: '12px',
                  cursor: 'pointer',
                }}
              >
                Provider
              </button>
              <button
                type="button"
                onClick={() => handleDemoSignIn('admin')}
                style={{
                  flex: 1,
                  padding: '10px 4px',
                  background: '#64748B',
                  color: '#FFFFFF',
                  border: 'none',
                  borderRadius: '8px',
                  fontWeight: 700,
                  fontSize: '12px',
                  cursor: 'pointer',
                }}
              >
                Admin
              </button>
            </div>
          </div>

          {/* Register Link */}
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
            Don't have an account?{' '}
            <NavLink to="/register" style={{ color: '#0D5CA8', fontWeight: 700, textDecoration: 'none' }}>
              Create one now
            </NavLink>
          </div>
        </div>

        {/* Partner Portal Promotion Link */}
        <div style={{ textAlign: 'center', marginTop: '16px' }}>
          <NavLink
            to="/register?role=provider"
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              fontSize: '12.5px',
              fontWeight: 700,
              color: '#059669',
              textDecoration: 'none',
              background: '#ECFDF5',
              border: '1px solid #A7F3D0',
              padding: '8px 16px',
              borderRadius: '9999px',
            }}
          >
            <span>🛠️ Want to offer services? Partner Portal</span>
            <ArrowRight size={14} />
          </NavLink>
        </div>
      </main>
    </div>
  );
};
