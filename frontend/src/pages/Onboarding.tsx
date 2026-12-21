import React from 'react';
import { NavLink, useNavigate } from 'react-router-dom';

export const Onboarding: React.FC = () => {
  const navigate = useNavigate();

  return (
    <div
      style={{
        position: 'relative',
        width: '100%',
        minHeight: '100vh',
        background: '#FAF8F3',
        display: 'flex',
        flexDirection: 'column',
        justifyContent: 'space-between',
        padding: 'calc(env(safe-area-inset-top, 16px) + 12px) 20px calc(env(safe-area-inset-bottom, 16px) + 20px) 20px',
        maxWidth: '480px',
        margin: '0 auto',
        userSelect: 'none',
        boxSizing: 'border-box',
      }}
    >
      {/* Top Header: Logo on left, Skip on right */}
      <div style={{ display: 'flex', alignItems: 'center', justifySelf: 'stretch', justifyContent: 'space-between', width: '100%' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <div style={{ width: '28px', height: '28px' }}>
            <svg width="28" height="28" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
              <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
              <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
              <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" strokeWidth="4.5" strokeLinecap="round"/>
            </svg>
          </div>
          <span style={{ fontSize: '18px', fontWeight: 800 }}>
            <span style={{ color: '#0D5CA8' }}>Sakhi</span>
            <span style={{ color: '#F5A623' }}>Sevak</span>
          </span>
        </div>

        <button
          onClick={() => navigate('/')}
          style={{
            background: 'none',
            border: 'none',
            color: '#0D5CA8',
            fontSize: '14px',
            fontWeight: 700,
            cursor: 'pointer',
          }}
        >
          Skip
        </button>
      </div>

      {/* Center Illustrated Hero (Matching 2_onboarding.png) */}
      <div style={{ textAlign: 'center', margin: 'auto 0', padding: '16px 0' }}>
        <div style={{ maxWidth: '280px', margin: '0 auto 24px auto' }}>
          <img
            src="/images/app/onboarding_tech.png"
            alt="Professional Home Services"
            style={{ width: '100%', height: 'auto', maxHeight: '260px', objectFit: 'contain' }}
          />
        </div>

        <h1 style={{ fontSize: '24px', fontWeight: 800, color: '#0A2540', marginBottom: '8px', lineHeight: 1.2 }}>
          Professional<br />Home Services
        </h1>
        <p style={{ fontSize: '13px', color: '#64748B', maxWidth: '300px', margin: '0 auto 20px auto', lineHeight: 1.45 }}>
          Book trusted professionals for all your home service needs &ndash; anytime, anywhere.
        </p>

        {/* 3 Dots Indicator */}
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px' }}>
          <div style={{ width: '8px', height: '8px', borderRadius: '50%', background: '#0D5CA8' }}></div>
          <div style={{ width: '8px', height: '8px', borderRadius: '50%', background: '#CBD5E1' }}></div>
          <div style={{ width: '8px', height: '8px', borderRadius: '50%', background: '#CBD5E1' }}></div>
        </div>
      </div>

      {/* Bottom Action Buttons (Matching 2_onboarding.png) */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
        <button
          onClick={() => navigate('/')}
          style={{
            width: '100%',
            padding: '14px',
            background: '#0D5CA8',
            color: '#FFFFFF',
            fontSize: '15px',
            fontWeight: 700,
            border: 'none',
            borderRadius: '16px',
            cursor: 'pointer',
            boxShadow: '0 4px 14px rgba(13, 92, 168, 0.28)',
          }}
        >
          Get Started
        </button>

        <NavLink
          to="/login"
          style={{
            width: '100%',
            padding: '13px',
            background: '#FFFFFF',
            color: '#0D5CA8',
            fontSize: '15px',
            fontWeight: 700,
            border: '1.5px solid #0D5CA8',
            borderRadius: '16px',
            textAlign: 'center',
            textDecoration: 'none',
            boxSizing: 'border-box',
          }}
        >
          Log In
        </NavLink>

        {/* Continue with Social */}
        <div style={{ textAlign: 'center', marginTop: '6px' }}>
          <span style={{ fontSize: '11px', color: '#94A3B8', fontWeight: 600 }}>Continue with</span>
          <div style={{ display: 'flex', gap: '10px', marginTop: '8px' }}>
            <button
              onClick={() => navigate('/')}
              style={{
                flex: 1,
                padding: '10px',
                background: '#FFFFFF',
                border: '1px solid #E2E8F0',
                borderRadius: '12px',
                fontSize: '12px',
                fontWeight: 600,
                color: '#1E293B',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '6px',
                cursor: 'pointer',
              }}
            >
              <span style={{ fontSize: '14px' }}>🇬</span> Google
            </button>
            <button
              onClick={() => navigate('/')}
              style={{
                flex: 1,
                padding: '10px',
                background: '#FFFFFF',
                border: '1px solid #E2E8F0',
                borderRadius: '12px',
                fontSize: '12px',
                fontWeight: 600,
                color: '#1E293B',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '6px',
                cursor: 'pointer',
              }}
            >
              <span style={{ fontSize: '14px' }}>🍎</span> Apple
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};