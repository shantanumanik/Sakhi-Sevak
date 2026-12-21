import React, { useEffect, useState } from 'react';
import { NavLink, useNavigate, useSearchParams } from 'react-router-dom';
import { apiClient } from '../api/client';
import { useAuth } from '../context/AuthContext';
import { EditProfileModal } from '../components/modals/EditProfileModal';
import { AddressesModal } from '../components/modals/AddressesModal';
import { useBodyScrollLock } from '../hooks/useBodyScrollLock';
import {
  Briefcase,
  Copy,
  CreditCard,
  Gift,
  Headphones,
  Info,
  LogIn,
  LogOut,
  MapPin,
  Phone,
  Mail,
  Settings,
  Share2,
  User,
  UserPlus,
  Wrench,
} from 'lucide-react';

export const Profile: React.FC = () => {
  const { user, logout, demoLogin } = useAuth();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();

  const [showEditModal, setShowEditModal] = useState<boolean>(false);
  const [showAddressesModal, setShowAddressesModal] = useState<boolean>(false);
  const [showReferralModal, setShowReferralModal] = useState<boolean>(false);
  const [referralData, setReferralData] = useState<any | null>(null);
  const [loadingReferral, setLoadingReferral] = useState<boolean>(false);
  const [copiedCode, setCopiedCode] = useState<boolean>(false);

  useBodyScrollLock(showReferralModal);

  useEffect(() => {
    if (showReferralModal && user) {
      setLoadingReferral(true);
      apiClient.get('/user/referral')
        .then((res) => setReferralData(res.data))
        .catch((err) => console.error('Failed to load referral data:', err))
        .finally(() => setLoadingReferral(false));
    }
  }, [showReferralModal, user]);

  useEffect(() => {
    const action = searchParams.get('action');
    if (action === 'edit') {
      setShowEditModal(true);
    } else if (action === 'addresses' || action === 'address') {
      setShowAddressesModal(true);
    }
  }, [searchParams]);

  const handleLogout = async () => {
    await logout();
    navigate('/profile');
  };

  // If user is not signed in: hide personal profile content and display dedicated sign-in card
  if (!user) {
    return (
      <div
        className="w-full max-w-full m-0 p-0 bg-[#F6F8FD]"
        style={{ paddingBottom: 'calc(140px + env(safe-area-inset-bottom, 32px))' }}
      >
        {/* Guest Header */}
        <div
          style={{
            width: '100%',
            background: 'linear-gradient(180deg, #0D5CA8 0%, #0A4B82 100%)',
            padding: 'calc(env(safe-area-inset-top, 16px) + 24px) 18px 28px 18px',
            borderBottomLeftRadius: '30px',
            borderBottomRightRadius: '30px',
            textAlign: 'center',
            color: '#FFFFFF',
            boxShadow: '0 6px 20px rgba(13, 91, 158, 0.18)',
            boxSizing: 'border-box',
          }}
        >
          {/* Neutral Guest Avatar */}
          <div
            style={{
              width: '84px',
              height: '84px',
              borderRadius: '50%',
              background: 'rgba(255, 255, 255, 0.16)',
              border: '3px solid rgba(255, 255, 255, 0.35)',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              margin: '0 auto 12px auto',
              color: '#FFFFFF',
              boxShadow: '0 4px 14px rgba(0,0,0,0.15)',
            }}
          >
            <User size={44} strokeWidth={1.8} />
          </div>

          <h1 style={{ fontSize: '22px', fontWeight: 800, color: '#FFFFFF', margin: '0 0 6px 0', letterSpacing: '-0.3px' }}>
            Welcome to Sakhi Sevak
          </h1>
          <p style={{ fontSize: '13px', color: 'rgba(255, 255, 255, 0.88)', margin: '0 auto', maxWidth: '320px', lineHeight: 1.45 }}>
            Sign in to access your profile, active bookings, wallet balance, and saved addresses.
          </p>
        </div>

        {/* Guest Login Container */}
        <div style={{ width: '100%', padding: '20px 16px', boxSizing: 'border-box' }} className="max-w-md mx-auto">
          {/* Main Sign-In Card */}
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '24px',
              border: '1.5px solid #E2E8F0',
              padding: '24px 20px',
              boxShadow: '0 4px 18px rgba(13, 92, 168, 0.05)',
              marginBottom: '16px',
            }}
          >
            <h2 style={{ fontSize: '17px', fontWeight: 800, color: '#0A2540', margin: '0 0 6px 0' }}>
              Account Access
            </h2>
            <p style={{ fontSize: '12.5px', color: '#64748B', margin: '0 0 18px 0', lineHeight: 1.45 }}>
              Please sign in with your email or mobile number to view and manage your profile details.
            </p>

            {/* Primary Sign In Button */}
            <button
              onClick={() => navigate('/login')}
              style={{
                width: '100%',
                padding: '13px',
                background: '#0D5CA8',
                color: '#FFFFFF',
                border: 'none',
                borderRadius: '14px',
                fontSize: '14px',
                fontWeight: 800,
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '8px',
                boxShadow: '0 4px 14px rgba(13, 92, 168, 0.25)',
                marginBottom: '10px',
              }}
            >
              <LogIn size={17} /> Sign In to Your Account
            </button>

            {/* Create Account Button */}
            <button
              onClick={() => navigate('/register')}
              style={{
                width: '100%',
                padding: '12px',
                background: '#FFFFFF',
                color: '#0D5CA8',
                border: '1.5px solid #0D5CA8',
                borderRadius: '14px',
                fontSize: '13.5px',
                fontWeight: 700,
                cursor: 'pointer',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '8px',
                marginBottom: '18px',
              }}
            >
              <UserPlus size={17} /> New User? Create Account
            </button>

            {/* Quick 1-Click Demo Login Box */}
            <div
              style={{
                background: '#F8FAFC',
                border: '1px solid #E2E8F0',
                borderRadius: '14px',
                padding: '12px',
              }}
            >
              <div
                style={{
                  fontSize: '11px',
                  fontWeight: 700,
                  color: '#64748B',
                  textTransform: 'uppercase',
                  letterSpacing: '0.5px',
                  marginBottom: '8px',
                  textAlign: 'center',
                }}
              >
                Quick 1-Click Demo Login:
              </div>
              <div style={{ display: 'flex', gap: '8px' }}>
                <button
                  type="button"
                  onClick={async () => {
                    await demoLogin('customer');
                  }}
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
                  onClick={async () => {
                    await demoLogin('provider');
                  }}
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
              </div>
            </div>
          </div>

          {/* Become a Partner Callout */}
          <div
            onClick={() => navigate('/partner/register')}
            style={{
              background: '#EFF6FF',
              border: '1.5px solid #BFDBFE',
              borderRadius: '20px',
              padding: '14px 16px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              gap: '12px',
              cursor: 'pointer',
              marginBottom: '16px',
              boxShadow: '0 2px 8px rgba(13, 92, 168, 0.04)',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: '10px',
                  background: '#DBEAFE',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  color: '#1D4ED8',
                }}
              >
                <Briefcase size={18} />
              </div>
              <div>
                <span style={{ fontSize: '13.5px', fontWeight: 800, color: '#1E40AF', display: 'block' }}>
                  Become a Service Partner
                </span>
                <span style={{ fontSize: '11.5px', color: '#3B82F6', fontWeight: 500 }}>
                  Join our verified blue-collar technician network
                </span>
              </div>
            </div>
            <span style={{ color: '#1D4ED8', fontSize: '18px', fontWeight: 700 }}>&rsaquo;</span>
          </div>

          {/* Public Menu (Help & About) */}
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '20px',
              border: '1px solid #E2E8F0',
              overflow: 'hidden',
              boxShadow: '0 2px 8px rgba(0,0,0,0.03)',
            }}
          >
            <NavLink
              to="/help-support"
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: '14px 16px',
                textDecoration: 'none',
                borderBottom: '1px solid #F1F5F9',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <Headphones size={18} className="text-[#0D5CA8]" />
                <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Help &amp; Support</span>
              </div>
              <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
            </NavLink>

            <div
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: '14px 16px',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <Info size={18} className="text-[#0D5CA8]" />
                <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>About SakhiSevak</span>
              </div>
              <span style={{ fontSize: '11px', color: '#94A3B8', fontWeight: 600 }}>v1.0.0</span>
            </div>
          </div>

          {/* Bottom dock clearance */}
          <div style={{ height: 'calc(115px + env(safe-area-inset-bottom, 24px))' }} />
        </div>
      </div>
    );
  }

  // ================= Authenticated User Profile =================
  return (
    <div
      className="w-full max-w-full m-0 p-0 bg-[#F6F8FD]"
      style={{ paddingBottom: 'calc(140px + env(safe-area-inset-bottom, 32px))' }}
    >
      {/* Top Curved Royal Blue Profile Header */}
      <div
        style={{
          width: '100%',
          background: 'linear-gradient(180deg, #0D5CA8 0%, #0A4B82 100%)',
          padding: 'calc(env(safe-area-inset-top, 16px) + 20px) 18px 24px 18px',
          borderBottomLeftRadius: '30px',
          borderBottomRightRadius: '30px',
          textAlign: 'center',
          color: '#FFFFFF',
          boxShadow: '0 6px 20px rgba(13, 91, 158, 0.18)',
          boxSizing: 'border-box',
        }}
      >
        <div style={{ position: 'relative', width: '86px', height: '86px', margin: '0 auto 12px auto' }}>
          <div
            style={{
              width: '100%',
              height: '100%',
              borderRadius: '50%',
              overflow: 'hidden',
              border: '3.5px solid #FFFFFF',
              boxShadow: '0 6px 16px rgba(0,0,0,0.22)',
              background: '#E2E8F0',
            }}
          >
            <img
              src={user.avatar || '/images/app/user_avatar_hd.png'}
              alt={user.name}
              style={{ width: '100%', height: '100%', objectFit: 'cover', display: 'block' }}
            />
          </div>
          {/* Verified Status Badge */}
          <div
            style={{
              position: 'absolute',
              bottom: 0,
              right: 0,
              width: '26px',
              height: '26px',
              background: '#10B981',
              border: '2.5px solid #FFFFFF',
              borderRadius: '50%',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              boxShadow: '0 2px 6px rgba(0,0,0,0.2)',
            }}
            title="KYC Verified"
          >
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round">
              <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
          </div>
        </div>

        <h1 style={{ fontSize: '20px', fontWeight: 800, color: '#FFFFFF', margin: '0 0 4px 0', letterSpacing: '-0.3px' }}>
          {user.name}
        </h1>

        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', fontSize: '12.5px', color: 'rgba(255, 255, 255, 0.9)', marginBottom: '3px' }}>
          <Phone size={13} className="text-white/80" />
          <span>{user.phone || 'Phone not set'}</span>
        </div>

        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', fontSize: '12.5px', color: 'rgba(255, 255, 255, 0.8)' }}>
          <Mail size={13} className="text-white/80" />
          <span>{user.email || 'Email not set'}</span>
        </div>

        {/* Active Role Badge (Displaying logged-in active role only) */}
        <div className="mt-3 pt-2 flex items-center justify-center">
          <span
            style={{
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              background: 'rgba(255, 255, 255, 0.18)',
              border: '1px solid rgba(255, 255, 255, 0.3)',
              borderRadius: '9999px',
              padding: '4px 14px',
              fontSize: '11.5px',
              fontWeight: 700,
              color: '#FFFFFF',
              letterSpacing: '0.3px',
            }}
          >
            <span
              style={{
                width: '7px',
                height: '7px',
                borderRadius: '50%',
                background: user.role === 'admin' ? '#A78BFA' : user.role === 'provider' ? '#F5A623' : '#34D399',
              }}
            />
            {user.role === 'admin' ? 'Administrator' : user.role === 'provider' ? 'Service Partner' : 'Customer'}
          </span>
        </div>
      </div>

      {/* Menu List Container */}
      <div style={{ width: '100%', padding: '16px 16px 20px 16px', boxSizing: 'border-box' }} className="max-w-md mx-auto">
        {/* Administrator Quick Launch Banner */}
        {user.role === 'admin' && (
          <a
            href="/admin/dashboard"
            style={{
              background: 'linear-gradient(135deg, #1E1B4B 0%, #312E81 100%)',
              borderRadius: '20px',
              border: '1.5px solid #6366F1',
              padding: '16px',
              marginBottom: '16px',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              boxShadow: '0 4px 14px rgba(99, 102, 241, 0.25)',
              textDecoration: 'none',
              color: '#FFFFFF',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <div
                style={{
                  width: '42px',
                  height: '42px',
                  borderRadius: '12px',
                  background: '#4F46E5',
                  color: '#FFFFFF',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  fontSize: '20px',
                }}
              >
                ⚡
              </div>
              <div>
                <span style={{ fontSize: '14px', fontWeight: 800, color: '#FFFFFF', display: 'block' }}>
                  Admin Control Center
                </span>
                <span style={{ fontSize: '11.5px', color: '#C7D2FE', fontWeight: 600 }}>
                  Manage Bookings, Providers, KYC & Ledgers
                </span>
              </div>
            </div>
            <span style={{ color: '#A5B4FC', fontSize: '20px', fontWeight: 700 }}>&rsaquo;</span>
          </a>
        )}

        {/* Viral Referral Banner: Refer Friends & Earn ₹100 */}
        <div
          onClick={() => setShowReferralModal(true)}
          style={{
            background: 'linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%)',
            borderRadius: '20px',
            border: '1.5px solid #FCD34D',
            padding: '16px',
            marginBottom: '16px',
            cursor: 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            boxShadow: '0 4px 12px rgba(245, 158, 11, 0.12)',
          }}
        >
          <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
            <div
              style={{
                width: '42px',
                height: '42px',
                borderRadius: '12px',
                background: '#F59E0B',
                color: '#FFFFFF',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: '20px',
                boxShadow: '0 2px 6px rgba(245, 158, 11, 0.3)',
              }}
            >
              🎁
            </div>
            <div>
              <span style={{ fontSize: '14px', fontWeight: 800, color: '#92400E', display: 'block' }}>
                Refer Friends &amp; Earn ₹100
              </span>
              <span style={{ fontSize: '11.5px', color: '#B45309', fontWeight: 600 }}>
                Give ₹100, Get ₹100 in Sakhi Wallet on first service
              </span>
            </div>
          </div>
          <span style={{ color: '#D97706', fontSize: '20px', fontWeight: 700 }}>&rsaquo;</span>
        </div>

        <div style={{ background: '#FFFFFF', borderRadius: '20px', border: '1px solid #E2E8F0', overflow: 'hidden', boxShadow: '0 3px 12px rgba(13, 92, 168, 0.04)' }}>
          {/* If Provider: Manage Service Listings */}
          {user.role === 'provider' && (
            <NavLink
              to="/provider/services"
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: '14px 16px',
                textDecoration: 'none',
                borderBottom: '1.5px solid #EFF6FF',
                background: '#F8FAFC',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <div style={{ width: '32px', height: '32px', borderRadius: '8px', background: '#EFF6FF', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#0D5CA8' }}>
                  <Wrench size={18} />
                </div>
                <div>
                  <span style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', display: 'block' }}>Manage Service Listings</span>
                  <span style={{ fontSize: '11.5px', color: '#0D5CA8', fontWeight: 600 }}>Configure services, custom pricing & skills</span>
                </div>
              </div>
              <span style={{ color: '#0D5CA8', fontSize: '18px', fontWeight: 700 }}>&rsaquo;</span>
            </NavLink>
          )}

          {/* If Customer: Become a Service Partner */}
          {user.role !== 'provider' && (
            <NavLink
              to="/partner/register"
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: '14px 16px',
                textDecoration: 'none',
                borderBottom: '1.5px solid #EFF6FF',
                background: '#F0F9FF',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <div style={{ width: '32px', height: '32px', borderRadius: '8px', background: '#E0F2FE', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#0284C7' }}>
                  <Briefcase size={18} />
                </div>
                <div>
                  <span style={{ fontSize: '14px', fontWeight: 700, color: '#0A2540', display: 'block' }}>Become a Service Partner</span>
                  <span style={{ fontSize: '11.5px', color: '#0284C7', fontWeight: 600 }}>Apply via 3-Stage Partner Onboarding Portal</span>
                </div>
              </div>
              <span style={{ color: '#0284C7', fontSize: '18px', fontWeight: 700 }}>&rsaquo;</span>
            </NavLink>
          )}

          {/* 1. Edit Profile */}
          <div
            onClick={() => setShowEditModal(true)}
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              cursor: 'pointer',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <User size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Edit Profile</span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </div>

          {/* 2. My Addresses */}
          <div
            onClick={() => setShowAddressesModal(true)}
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              cursor: 'pointer',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <MapPin size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>My Addresses</span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </div>

          {/* 3. My Bookings */}
          <NavLink
            to={user.role === 'provider' ? '/provider/dashboard' : '/customer/bookings'}
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              textDecoration: 'none',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <CreditCard size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>
                {user.role === 'provider' ? 'My Jobs' : 'My Bookings'}
              </span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </NavLink>

          {/* 4. Saved Cards & Wallet */}
          <NavLink
            to="/wallet"
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              textDecoration: 'none',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                <line x1="2" y1="10" x2="22" y2="10"></line>
              </svg>
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>
                Saved Cards &amp; Wallet (₹{Number(user.wallet_balance || 0).toFixed(0)})
              </span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </NavLink>

          {/* 5. Help & Support */}
          <NavLink
            to="/help-support"
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              textDecoration: 'none',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <Headphones size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Help &amp; Support</span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </NavLink>

          {/* 6. Settings */}
          <NavLink
            to="/settings"
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              textDecoration: 'none',
              borderBottom: '1px solid #F1F5F9',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <Settings size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>Settings</span>
            </div>
            <span style={{ color: '#94A3B8', fontSize: '18px', fontWeight: 600 }}>&rsaquo;</span>
          </NavLink>

          {/* 7. About SakhiSevak */}
          <div
            style={{
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'space-between',
              padding: '14px 16px',
              textDecoration: 'none',
            }}
          >
            <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
              <Info size={19} className="text-[#0D5CA8]" />
              <span style={{ fontSize: '14px', fontWeight: 600, color: '#0A2540' }}>About SakhiSevak</span>
            </div>
            <span style={{ fontSize: '11px', color: '#94A3B8', fontWeight: 600 }}>v1.0.0</span>
          </div>
        </div>

        {/* Log Out Button */}
        <button
          onClick={handleLogout}
          style={{
            marginTop: '16px',
            width: '100%',
            padding: '14px',
            background: '#FFFFFF',
            border: '1.5px solid #FEE2E2',
            borderRadius: '16px',
            color: '#EF4444',
            fontSize: '14px',
            fontWeight: 700,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '8px',
            cursor: 'pointer',
            boxShadow: '0 2px 8px rgba(239, 68, 68, 0.06)',
          }}
        >
          <LogOut size={16} /> Log Out
        </button>

        {/* Generous bottom clearance so Log Out button is 100% visible above bottom nav bar */}
        <div style={{ height: 'calc(115px + env(safe-area-inset-bottom, 24px))' }} />
      </div>

      {/* Edit Profile Modal */}
      <EditProfileModal
        isOpen={showEditModal}
        onClose={() => {
          setShowEditModal(false);
          setSearchParams({});
        }}
      />

      {/* Addresses Modal */}
      <AddressesModal
        isOpen={showAddressesModal}
        onClose={() => {
          setShowAddressesModal(false);
          setSearchParams({});
        }}
      />

      {/* Referral Modal */}
      {showReferralModal && (
        <div
          style={{
            position: 'fixed',
            inset: 0,
            background: 'rgba(10, 37, 64, 0.6)',
            zIndex: 9999,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            padding: '16px',
          }}
        >
          <div
            style={{
              background: '#FFFFFF',
              borderRadius: '24px',
              maxWidth: '420px',
              width: '100%',
              padding: '24px',
              boxShadow: '0 20px 40px rgba(0, 0, 0, 0.2)',
            }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <span style={{ fontSize: '24px' }}>🎁</span>
                <h3 style={{ fontSize: '18px', fontWeight: 800, color: '#0A2540', margin: 0 }}>
                  Refer &amp; Earn ₹100
                </h3>
              </div>
              <button
                onClick={() => setShowReferralModal(false)}
                style={{ background: 'none', border: 'none', fontSize: '18px', cursor: 'pointer', color: '#64748B' }}
              >
                ✕
              </button>
            </div>

            {loadingReferral ? (
              <div style={{ textAlign: 'center', padding: '24px', color: '#64748B' }}>
                Loading your referral code...
              </div>
            ) : referralData ? (
              <div>
                <p style={{ fontSize: '13px', color: '#475569', lineHeight: 1.45, margin: '0 0 16px 0' }}>
                  Invite friends to Sakhi Sevak! When they complete their first doorstep service, you both receive <strong>₹100</strong> instantly in your Sakhi Wallets.
                </p>

                {/* Referral Code Box */}
                <div
                  style={{
                    background: '#F8FAFC',
                    border: '1.5px dashed #CBD5E1',
                    borderRadius: '16px',
                    padding: '14px',
                    textAlign: 'center',
                    marginBottom: '16px',
                  }}
                >
                  <span style={{ fontSize: '11px', color: '#64748B', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.5px' }}>
                    Your Exclusive Referral Code
                  </span>
                  <div style={{ fontSize: '24px', fontWeight: 900, color: '#0D5CA8', letterSpacing: '2px', margin: '4px 0 10px 0' }}>
                    {referralData.referral_code}
                  </div>
                  <button
                    onClick={() => {
                      navigator.clipboard.writeText(referralData.referral_code);
                      setCopiedCode(true);
                      setTimeout(() => setCopiedCode(false), 2000);
                    }}
                    style={{
                      background: copiedCode ? '#22C55E' : '#0D5CA8',
                      color: '#FFFFFF',
                      border: 'none',
                      borderRadius: '10px',
                      padding: '8px 16px',
                      fontSize: '12px',
                      fontWeight: 700,
                      cursor: 'pointer',
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: '6px',
                    }}
                  >
                    <Copy size={14} /> {copiedCode ? 'Copied!' : 'Copy Code'}
                  </button>
                </div>

                {/* WhatsApp Share Button */}
                <button
                  onClick={() => {
                    const text = `Hey! Book trusted home cleaning, AC repair & plumbing on Sakhi Sevak. Use my referral code ${referralData.referral_code} to get ₹100 cashback in your wallet! ${referralData.share_url}`;
                    window.open(`https://api.whatsapp.com/send?text=${encodeURIComponent(text)}`, '_blank');
                  }}
                  style={{
                    width: '100%',
                    background: '#25D366',
                    color: '#FFFFFF',
                    border: 'none',
                    borderRadius: '14px',
                    padding: '12px',
                    fontSize: '14px',
                    fontWeight: 800,
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '8px',
                    marginBottom: '16px',
                  }}
                >
                  <Share2 size={16} /> Share via WhatsApp
                </button>

                {/* Earnings Summary Grid */}
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
                  <div style={{ background: '#ECFDF5', padding: '12px', borderRadius: '14px', textAlign: 'center' }}>
                    <span style={{ fontSize: '11px', color: '#065F46', fontWeight: 600 }}>Total Earned</span>
                    <div style={{ fontSize: '18px', fontWeight: 800, color: '#047857', marginTop: '2px' }}>
                      ₹{referralData.total_earned}
                    </div>
                  </div>
                  <div style={{ background: '#EFF6FF', padding: '12px', borderRadius: '14px', textAlign: 'center' }}>
                    <span style={{ fontSize: '11px', color: '#1E40AF', fontWeight: 600 }}>Friends Joined</span>
                    <div style={{ fontSize: '18px', fontWeight: 800, color: '#1D4ED8', marginTop: '2px' }}>
                      {referralData.total_referrals_count}
                    </div>
                  </div>
                </div>
              </div>
            ) : null}
          </div>
        </div>
      )}
    </div>
  );
};
