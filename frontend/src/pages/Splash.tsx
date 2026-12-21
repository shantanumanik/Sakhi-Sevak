import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

export interface SplashProps {
  onDismiss?: () => void;
  autoDismissMs?: number;
}

export const Splash: React.FC<SplashProps> = ({ onDismiss, autoDismissMs = 2000 }) => {
  const navigate = useNavigate();
  const [fading, setFading] = useState<boolean>(false);

  useEffect(() => {
    const timer = setTimeout(() => {
      setFading(true);
      setTimeout(() => {
        if (onDismiss) {
          onDismiss();
        } else {
          navigate('/');
        }
      }, 400);
    }, autoDismissMs);

    return () => clearTimeout(timer);
  }, [autoDismissMs, onDismiss, navigate]);

  const handleTapDismiss = () => {
    setFading(true);
    setTimeout(() => {
      if (onDismiss) {
        onDismiss();
      } else {
        navigate('/');
      }
    }, 250);
  };

  return (
    <div
      onClick={handleTapDismiss}
      style={{
        position: 'fixed',
        inset: 0,
        zIndex: 99999,
        background: '#FAF8F3',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'space-between',
        padding: 'calc(env(safe-area-inset-top, 24px) + 30px) 24px calc(env(safe-area-inset-bottom, 20px) + 24px) 24px',
        overflow: 'hidden',
        userSelect: 'none',
        opacity: fading ? 0 : 1,
        transition: 'opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1)',
        cursor: 'pointer',
      }}
    >
      {/* Decorative Top-Left Wave */}
      <div
        style={{
          position: 'absolute',
          top: '-60px',
          left: '-60px',
          width: '200px',
          height: '200px',
          background: 'radial-gradient(circle, rgba(13, 92, 168, 0.12) 0%, rgba(13, 92, 168, 0) 70%)',
          borderRadius: '50%',
          pointerEvents: 'none',
        }}
      />

      {/* Center Brand Block (Matching 1_splash.png & splash.blade.php) */}
      <div
        style={{
          display: 'flex',
          flexDirection: 'column',
          alignItems: 'center',
          justifyContent: 'center',
          textAlign: 'center',
          margin: 'auto 0',
        }}
      >
        {/* House Logo with drop shadow */}
        <div
          style={{
            position: 'relative',
            width: '104px',
            height: '104px',
            marginBottom: '20px',
            filter: 'drop-shadow(0 10px 24px rgba(13, 92, 168, 0.16))',
          }}
          className="animate-pulse"
        >
          <svg width="104" height="104" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
            <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
            <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
            <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
            <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
            <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
            <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" strokeWidth="4.5" strokeLinecap="round"/>
          </svg>
        </div>

        {/* Brand Name */}
        <h1 style={{ fontSize: '36px', fontWeight: 800, letterSpacing: '-0.5px', marginBottom: '8px' }}>
          <span style={{ color: '#0D5CA8' }}>Sakhi</span>
          <span style={{ color: '#F5A623' }}>Sevak</span>
        </h1>

        {/* Tagline */}
        <p style={{ fontSize: '15px', fontWeight: 600, color: '#0A3B65', marginBottom: '16px', opacity: 0.9 }}>
          Trusted Home Services At Your Fingertips
        </p>

        {/* Priority Badge */}
        <div
          style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: '6px',
            padding: '6px 20px',
            background: 'rgba(13, 92, 168, 0.08)',
            border: '1px solid rgba(13, 92, 168, 0.15)',
            borderRadius: '9999px',
            color: '#0D5CA8',
            fontSize: '13px',
            fontWeight: 700,
            marginBottom: '32px',
          }}
        >
          Your Home &bull; Our Priority
        </div>

        {/* Pulsing Dots Loader */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
          <div className="w-2.5 h-2.5 rounded-full bg-[#0D5CA8] animate-bounce" style={{ animationDelay: '0ms' }}></div>
          <div className="w-2.5 h-2.5 rounded-full bg-[#F5A623] animate-bounce" style={{ animationDelay: '150ms' }}></div>
          <div className="w-2.5 h-2.5 rounded-full bg-[#10B981] animate-bounce" style={{ animationDelay: '300ms' }}></div>
        </div>
      </div>

      {/* Footer Branding */}
      <div style={{ fontSize: '12px', color: '#64748B', fontWeight: 600, letterSpacing: '0.5px' }}>
        POWERED BY SAATKRUPA SERVICES
      </div>
    </div>
  );
};
