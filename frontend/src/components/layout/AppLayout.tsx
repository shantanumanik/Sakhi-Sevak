import React from 'react';
import { NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { useLanguage } from '../../context/LanguageContext';
import { Bell, MapPin } from 'lucide-react';

export const AppLayout: React.FC = () => {
  const { user, demoLogin } = useAuth();
  const { language, setLanguage, t } = useLanguage();
  const location = useLocation();
  const navigate = useNavigate();

  // Hide bottom nav on specific fullscreen action flows (similar to Laravel Blade layout)
  const hideBottomNav =
    location.pathname.startsWith('/book/') ||
    location.pathname.startsWith('/checkout') ||
    location.pathname.startsWith('/login') ||
    location.pathname.startsWith('/register') ||
    location.pathname.startsWith('/partner/') ||
    location.pathname === '/splash' ||
    location.pathname === '/onboarding' ||
    location.pathname.includes('/tracking') ||
    location.pathname.includes('/review') ||
    location.pathname.includes('/confirmed') ||
    location.pathname.startsWith('/services/');

  // Hide generic top header on pages that have their own custom top navigation bar
  const hideTopHeader =
    hideBottomNav ||
    location.pathname === '/services' ||
    location.pathname === '/profile' ||
    location.pathname === '/notifications' ||
    location.pathname === '/help-support' ||
    location.pathname === '/settings' ||
    /^\/(customer\/)?bookings\/\d+$/.test(location.pathname);

  const isHomePage = location.pathname === '/';

  return (
    <div className="min-h-screen flex flex-col w-full bg-[#F6F8FD] text-[#0A2540]">
      {/* Mobile Native App Header Bar (Displayed on mobile screens, with safe area padding) */}
      {!hideTopHeader && (
        isHomePage ? (
          <header
            className="mobile-app-header-bar mobile-home-app-header"
            style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 8px)' }}
          >
            <div className="container mobile-header-inner flex items-center justify-between px-4 py-2.5">
              {user ? (
                /* Authenticated Customer Header (Matching Exact Mockup Image 1) */
                <div className="flex items-center gap-2.5">
                  <NavLink to="/profile" className="flex-shrink-0">
                    <img
                      src={user.avatar || '/images/app/user_avatar_hd.png'}
                      alt={user.name}
                      className="w-10 h-10 rounded-full border-2 border-white shadow-sm object-cover"
                    />
                  </NavLink>
                  <div className="flex flex-col">
                    <div className="flex items-center gap-1 text-[11px] font-semibold text-slate-500">
                      <MapPin size={11} className="text-[#0D5CA8]" />
                      <span>SaatKrupa, Ahmedabad</span>
                    </div>
                    <span className="text-[16px] font-extrabold text-[#0A2540] leading-tight">
                      Hello, {user.name?.split(' ')[0] || 'Amit'}
                    </span>
                  </div>
                </div>
              ) : (
                /* Guest Location Picker (Matching Mockup Screen 3) */
                <div
                  onClick={() => navigate('/settings')}
                  className="mobile-location-pill flex items-center gap-1.5 cursor-pointer"
                >
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="#0D5CA8">
                    <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" />
                  </svg>
                  <span className="text-[17px] font-bold text-[#0A2540]">Ahmedabad</span>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0A2540" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                    <polyline points="6 9 12 15 18 9"></polyline>
                  </svg>
                </div>
              )}

              {/* Right: Wallet pill (if auth) + Language + Clean Bell Notification */}
              <div className="mobile-header-actions flex items-center gap-2">
                {/* Quick Language Toggle Pill */}
                <button
                  type="button"
                  onClick={() => {
                    const next = language === 'en' ? 'hi' : language === 'hi' ? 'gu' : 'en';
                    setLanguage(next);
                  }}
                  className="flex items-center gap-1 bg-[#EFF6FF] border border-[#BFDBFE] text-[#0D5CA8] rounded-full px-2 py-1 text-[11px] font-black cursor-pointer active:scale-95 transition shadow-2xs"
                  title="Switch Language / भाषा बदलें / ભાષા બદલો"
                >
                  <span>🌐</span>
                  <span>{language === 'en' ? 'EN' : language === 'hi' ? 'हिंदी' : 'ગુજ'}</span>
                </button>

                {user ? (
                  <NavLink
                    to="/wallet"
                    style={{
                      background: '#E6F9F0',
                      border: '1px solid #A7F3D0',
                      color: '#059669',
                      borderRadius: '9999px',
                      padding: '5px 12px',
                      display: 'flex',
                      alignItems: 'center',
                      gap: '5px',
                      fontWeight: 800,
                      fontSize: '13px',
                      textDecoration: 'none',
                    }}
                  >
                    <span>👛</span> ₹{Number(user.wallet_balance || 1500).toFixed(0)}
                  </NavLink>
                ) : (
                  <NavLink
                    to="/login"
                    className="text-xs font-bold text-[#0D5CA8] bg-[#EBF5FF] px-3 py-1.5 rounded-full"
                  >
                    Login
                  </NavLink>
                )}
                <NavLink
                  to="/notifications"
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    width: '38px',
                    height: '38px',
                    borderRadius: '50%',
                    background: '#FFFFFF',
                    border: '1px solid #E2E8F0',
                    color: '#0D5CA8',
                    position: 'relative',
                    textDecoration: 'none',
                    boxShadow: '0 1px 4px rgba(0,0,0,0.03)',
                  }}
                  title="Notifications"
                >
                  <Bell size={18} strokeWidth={2} />
                  <span className="bell-red-dot absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full border border-white"></span>
                </NavLink>
              </div>
            </div>
          </header>
        ) : (
          <header
            className="mobile-app-header-bar"
            style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 8px)' }}
          >
            <div className="container mobile-header-inner flex items-center justify-between px-4 py-2.5">
              {/* Left: Sakhi Sevak Brand Logo */}
              <NavLink
                to={user?.role === 'provider' ? '/provider/dashboard' : '/'}
                className="mobile-brand-box flex items-center gap-2 no-underline"
              >
                <div className="mobile-logo-svg">
                  <svg width="34" height="34" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
                    <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                    <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                    <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" strokeWidth="4.5" strokeLinecap="round"/>
                  </svg>
                </div>
                <div className="mobile-brand-text flex items-baseline">
                  <span className="brand-name-sakhi font-extrabold text-[#0D5CA8] text-base">Sakhi</span>
                  <span className="brand-name-sevak font-extrabold text-[#F5A623] text-base">Sevak</span>
                </div>
              </NavLink>

              {/* Right: Wallet + Bell + User Avatar */}
              <div className="mobile-header-actions flex items-center gap-2.5">
                {user && (
                  <NavLink to="/wallet" className="nav-wallet-pill text-xs py-0.5 px-2">
                    <span>👛</span> ₹{Number(user.wallet_balance || 0).toFixed(0)}
                  </NavLink>
                )}
                <NavLink to="/notifications" className="mobile-bell-btn relative flex items-center justify-center w-8 h-8">
                  <Bell size={18} className="text-[#0D5CA8]" />
                  <span className="bell-red-dot absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                </NavLink>
                <NavLink to="/profile" className="mobile-user-avatar-wrap">
                  <img
                    src={user?.avatar || '/images/app/user_avatar_hd.png'}
                    alt={user?.name || 'User'}
                    className="w-8 h-8 rounded-full border border-[#0D5CA8] object-cover"
                  />
                </NavLink>
              </div>
            </div>
          </header>
        )
      )}

      {/* Top Location & Announcement Strip (Desktop / Tablet) */}
      <header className="top-announcement-bar">
        <div className="container top-bar-inner">
          <div className="top-location">
            <span className="pulse-dot"></span>
            <MapPin size={14} className="text-[#0D5CA8]" />
            <span className="location-text">
              Serving: <strong>SaatKrupa, Ahmedabad & Gandhinagar</strong>
            </span>
            <span className="badge-mini-live">Live On-Demand</span>
          </div>

          <div className="top-links flex items-center gap-3">
            {!user ? (
              <button
                onClick={() => navigate('/register?role=provider')}
                className="top-partner-link bg-transparent border-0 cursor-pointer"
              >
                <span className="top-icon">🛠️</span> Become a Service Partner (Earn up to ₹50k/mo)
              </button>
            ) : null}
            <NavLink to="/memberships" className="top-plus-link">
              <span className="top-icon">👑</span> Sakhi Sevak Plus (Save 20%)
            </NavLink>
          </div>
        </div>
      </header>

      {/* Main Top Header Navbar (Desktop / Tablet) */}
      <nav className="navbar">
        <div className="container nav-container">
          {/* Brand Logo */}
          <div className="nav-brand-group">
            <NavLink to="/" className="brand-logo flex items-center gap-2">
              <div className="brand-mark-svg">
                <svg width="36" height="36" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" strokeWidth="4.5" strokeLinecap="round" strokeLinejoin="round"/>
                  <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                  <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                  <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                  <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                  <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                  <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" strokeWidth="4.5" strokeLinecap="round"/>
                </svg>
              </div>
              <div className="brand-text-block">
                <div className="brand-row flex items-baseline">
                  <span className="brand-name-sakhi">Sakhi</span>
                  <span className="brand-name-sevak">Sevak</span>
                </div>
                <span className="brand-tagline">Trusted Home Services</span>
              </div>
            </NavLink>
          </div>

          {/* Search Bar */}
          <div className="nav-search-bar">
            <form
              onSubmit={(e) => {
                e.preventDefault();
                const form = e.currentTarget;
                const search = (form.elements.namedItem('search') as HTMLInputElement).value;
                navigate(`/services?search=${encodeURIComponent(search)}`);
              }}
              className="nav-search-form"
            >
              <svg className="search-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
              </svg>
              <input type="text" name="search" placeholder="Search for AC repair, cleaning, plumbing..." />
              <button type="submit" className="nav-search-btn">Search</button>
            </form>
          </div>

          {/* Quick Actions / Role Bar */}
          <div className="flex items-center gap-3">
            {/* Quick Demo Switcher */}
            <div className="hidden sm:flex items-center gap-1 bg-white border border-[#E2E8F0] rounded-full p-1 text-xs">
              <button
                onClick={() => demoLogin('customer')}
                className={`px-2 py-1 rounded-full font-medium transition cursor-pointer ${
                  user?.role === 'customer' ? 'bg-[#0D5CA8] text-white' : 'text-[#475569] hover:bg-slate-100'
                }`}
                title="Switch to Demo Customer"
              >
                Customer
              </button>
              <button
                onClick={() => demoLogin('provider')}
                className={`px-2 py-1 rounded-full font-medium transition cursor-pointer ${
                  user?.role === 'provider' ? 'bg-[#0D5CA8] text-white' : 'text-[#475569] hover:bg-slate-100'
                }`}
                title="Switch to Demo Provider"
              >
                Partner
              </button>
            </div>

            {/* Wallet pill for logged in users */}
            {user ? (
              <NavLink to="/wallet" className="nav-wallet-pill flex items-center gap-1">
                <span>👛</span> ₹{Number(user.wallet_balance || 0).toFixed(2)}
              </NavLink>
            ) : null}

            {/* Notifications */}
            <NavLink to="/notifications" className="nav-icon-link p-2" title="Notifications">
              <Bell size={20} className="text-[#0D5CA8]" />
            </NavLink>

            {/* Profile Avatar */}
            {user ? (
              <NavLink to="/profile" className="flex items-center gap-2">
                <img
                  src={user.avatar || '/images/user_avatar.png'}
                  alt={user.name}
                  className="w-8 h-8 rounded-full border-2 border-[#0D5CA8] object-cover"
                />
              </NavLink>
            ) : (
              <NavLink to="/login" className="btn-primary text-xs py-1.5 px-3">
                Sign In
              </NavLink>
            )}
          </div>
        </div>
      </nav>

      {/* Main Page Body with sufficient bottom clearance for fixed dock */}
      <main className="flex-1 w-full pb-28">
        <Outlet />
      </main>

      {/* Native Bottom Dock Navbar */}
      {!hideBottomNav && (
        <nav className="app-bottom-navbar" aria-label="Mobile Bottom Navigation">
          {user?.role === 'provider' ? (
            <>
              {/* 1. Partner Dashboard */}
              <NavLink
                to="/provider/dashboard"
                end
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Partner Dashboard"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                    <line x1="8" y1="21" x2="16" y2="21"></line>
                    <line x1="12" y1="17" x2="12" y2="21"></line>
                  </svg>
                </div>
                <span className="bottom-label">Dashboard</span>
              </NavLink>

              {/* 2. My Services */}
              <NavLink
                to="/provider/services"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="My Catalog"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path>
                  </svg>
                </div>
                <span className="bottom-label">Services</span>
              </NavLink>

              {/* 3. Earnings / Wallet */}
              <NavLink
                to="/wallet"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Earnings & Payouts"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"></path>
                    <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"></path>
                    <path d="M18 12a2 2 0 0 0 0 4h4v-4Z"></path>
                  </svg>
                </div>
                <span className="bottom-label">Earnings</span>
              </NavLink>

              {/* 4. Partner Profile */}
              <NavLink
                to="/profile"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Partner Profile"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                </div>
                <span className="bottom-label">Profile</span>
              </NavLink>
            </>
          ) : (
            <>
              {/* Customer Navigation */}
              <NavLink
                to="/"
                end
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Home"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M3 9.5L12 3L21 9.5V20C21 20.6 20.6 21 20 21H4C3.4 21 3 20.6 3 20V9.5Z"></path>
                    <path d="M9 21V12H15V21"></path>
                  </svg>
                </div>
                <span className="bottom-label">{t('nav.home', 'Home')}</span>
              </NavLink>

              <NavLink
                to="/customer/bookings"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Bookings"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="3" ry="3"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                  </svg>
                </div>
                <span className="bottom-label">{t('nav.bookings', 'Bookings')}</span>
              </NavLink>

              <NavLink
                to="/memberships"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Offers"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <circle cx="7" cy="7" r="1.5"></circle>
                  </svg>
                </div>
                <span className="bottom-label">Offers</span>
              </NavLink>

              <NavLink
                to="/profile"
                className={({ isActive }) => `app-bottom-nav-item ${isActive ? 'active' : ''}`}
                title="Profile"
              >
                <div className="bottom-icon-wrap">
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                  </svg>
                </div>
                <span className="bottom-label">{t('nav.profile', 'Profile')}</span>
              </NavLink>
            </>
          )}
        </nav>
      )}
    </div>
  );
};
