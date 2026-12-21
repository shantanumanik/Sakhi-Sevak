<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0D5CA8">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sakhi Sevak' }} - Trusted Home Services At Your Fingertips | SaatKrupa</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : '1.0.3' }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="{{ request()->routeIs('login*', 'register*', 'partner.register*', 'provider.pending*', 'password*') ? 'no-bottom-nav auth-page' : '' }}">
    @if(!request()->routeIs('login*', 'register*', 'partner.register*', 'provider.pending*', 'password*'))
    <!-- Top Announcement Bar -->
    <header class="top-announcement-bar">
        <div class="container top-bar-inner">
            <div class="top-location">
                <span class="pulse-dot"></span>
                <span class="location-icon">📍</span>
                <span class="location-text">Serving: <strong>SaatKrupa, Ahmedabad & Gandhinagar</strong></span>
                <span class="badge-mini-live">Live On-Demand</span>
            </div>
            <div class="top-links">
                @guest
                    <a href="{{ route('partner.register') }}" class="top-partner-link">
                        <span class="top-icon">🛠️</span> Become a Service Partner (Earn up to ₹50k/mo)
                    </a>
                @endguest
                <a href="{{ route('memberships') }}" class="top-plus-link">
                    <span class="top-icon">👑</span> Sakhi Sevak Plus (Save 20%)
                </a>
            </div>
        </div>
    </header>
    @endif

    <!-- Main Navigation Bar (Desktop & Tablet) -->
    <nav class="navbar">
        <div class="container nav-container">
            <!-- Brand Logo -->
            <div class="nav-brand-group">
                <a href="{{ route('home') }}" class="brand-logo">
                    <div class="brand-mark-svg">
                        <svg width="40" height="40" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- House outline in royal blue -->
                            <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <!-- 4-pane yellow window -->
                            <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <!-- Integrated wrench tool shape -->
                            <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                            <!-- Curved yellow ribbon swoosh underneath -->
                            <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" stroke-width="4.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="brand-text-block">
                        <div class="brand-row">
                            <span class="brand-name-sakhi">Sakhi</span><span class="brand-name-sevak">Sevak</span>
                        </div>
                        <span class="brand-tagline">Trusted Home Services At Your Fingertips</span>
                    </div>
                </a>
            </div>

            <!-- Center Search Bar (for quick discovery) -->
            <div class="nav-search-bar">
                <form action="{{ route('services') }}" method="GET" class="nav-search-form">
                    <svg class="search-svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" placeholder="Search for services, e.g. AC repair, cleaning..." value="{{ request('search') }}">
                    <button type="submit" class="nav-search-btn">Search</button>
                </form>
            </div>

            <!-- Navigation Links -->
            <ul class="nav-menu">
                <li><a href="{{ route('services') }}" class="nav-link {{ request()->routeIs('services*') ? 'active' : '' }}">Services</a></li>
                <li><a href="{{ route('memberships') }}" class="nav-link {{ request()->routeIs('memberships*') ? 'active' : '' }}">Plus Club</a></li>

                @auth
                    @if(auth()->user()->isCustomer())
                        <li><a href="{{ route('customer.dashboard') }}" class="nav-link {{ request()->routeIs('customer.dashboard') ? 'active' : '' }}">Dashboard</a></li>
                        <li><a href="{{ route('customer.bookings') }}" class="nav-link {{ request()->routeIs('customer.bookings*') ? 'active' : '' }}">My Bookings</a></li>
                        <li>
                            <a href="{{ route('customer.wallet') }}" class="nav-wallet-pill {{ request()->routeIs('customer.wallet') ? 'active' : '' }}">
                                <span class="wallet-icon">👛</span> ₹{{ number_format(auth()->user()->wallet_balance, 2) }}
                            </a>
                        </li>
                        <li><a href="{{ route('customer.notifications') }}" class="nav-icon-link" title="Notifications">🔔</a></li>
                    @elseif(auth()->user()->isProvider())
                        <li><a href="{{ route('provider.dashboard') }}" class="nav-link {{ request()->routeIs('provider.dashboard') ? 'active' : '' }}">Dashboard</a></li>
                        <li><a href="{{ route('provider.jobs') }}" class="nav-link {{ request()->routeIs('provider.jobs*') ? 'active' : '' }}">My Jobs</a></li>
                        <li><a href="{{ route('provider.services') }}" class="nav-link {{ request()->routeIs('provider.services*') ? 'active' : '' }}">My Services</a></li>
                        <li>
                            <a href="{{ route('provider.earnings') }}" class="nav-wallet-pill {{ request()->routeIs('provider.earnings') ? 'active' : '' }}">
                                <span class="wallet-icon">💰</span> ₹{{ number_format(auth()->user()->wallet_balance, 2) }}
                            </a>
                        </li>
                        <li><a href="{{ route('provider.notifications') }}" class="nav-icon-link" title="Notifications">🔔</a></li>
                    @elseif(auth()->user()->isAdmin())
                        <li><a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Admin Console</a></li>
                        <li><a href="{{ route('admin.bookings') }}" class="nav-link {{ request()->routeIs('admin.bookings*') ? 'active' : '' }}">Bookings</a></li>
                        <li><a href="{{ route('admin.payments') }}" class="nav-link {{ request()->routeIs('admin.payments') ? 'active' : '' }}">Ledger</a></li>
                    @endif

                    <li class="nav-user-item">
                        <a href="{{ route('profile') }}" class="nav-user-pill">
                            <span class="user-avatar-badge">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="user-name">{{ auth()->user()->name }}</span>
                        </a>
                    </li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="btn-logout" title="Logout">Logout</button>
                        </form>
                    </li>
                @else
                    <li><a href="{{ route('login') }}" class="nav-link-login">Login</a></li>
                    <li><a href="{{ route('register') }}" class="btn-signup">Sign Up</a></li>
                @endauth
            </ul>
        </div>
    </nav>

    <!-- Mobile Top App Header (Matching Reference Screen 3 Exact Layout) -->
    @if(request()->routeIs('home'))
        <div class="mobile-app-header-bar mobile-home-app-header">
            <div class="container mobile-header-inner" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 18px 4px 18px;">
                <!-- Left: Location Picker with Pin Icon -->
                <div class="mobile-location-pill" style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="#0D5CA8">
                        <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                    </svg>
                    <span style="font-size: 17px; font-weight: 700; color: #0A2540;">Ahmedabad</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0A2540" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>

                <!-- Right: Bell Notification with Red Dot -->
                <div class="mobile-header-actions">
                    <a href="{{ auth()->check() ? (auth()->user()->isCustomer() ? route('customer.notifications') : (auth()->user()->isProvider() ? route('provider.notifications') : route('admin.dashboard'))) : route('login') }}" class="mobile-bell-btn-clean" style="position: relative; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; text-decoration: none;" title="Notifications">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="#0D5CA8">
                            <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                        </svg>
                        <span class="bell-red-dot" style="top: 4px; right: 4px;"></span>
                    </a>
                </div>
            </div>
        </div>
    @elseif(request()->routeIs('login*', 'register*', 'password*'))
        <div class="mobile-app-header-bar mobile-auth-header-bar">
            <div class="container mobile-header-inner" style="display: flex; justify-content: space-between; align-items: center; padding: 12px 18px;">
                <!-- Left: Sakhi Sevak Logo -->
                <a href="{{ route('home') }}" class="mobile-brand-box" style="text-decoration: none;">
                    <div class="mobile-logo-svg">
                        <svg width="38" height="38" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                            <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" stroke-width="4.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="mobile-brand-text">
                        <div class="brand-row">
                            <span class="brand-name-sakhi">Sakhi</span><span class="brand-name-sevak">Sevak</span>
                        </div>
                    </div>
                </a>

                <!-- Right: Clean Close / Back to Home Button (NO notification bell, NO profile avatar) -->
                <a href="{{ route('home') }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: #F1F5F9; color: #475569; text-decoration: none; font-size: 14px; font-weight: 700;" title="Back to Home">
                    ✕
                </a>
            </div>
        </div>
    @elseif(!request()->routeIs('services*', 'book*', 'customer.book', 'customer.book.*', 'payments*', 'bookings.confirmed', 'bookings.tracking', 'profile*', 'settings*', 'login*', 'register*', 'password*'))
        <div class="mobile-app-header-bar">
            <div class="container mobile-header-inner">
                <!-- Left: Exact Sakhi Sevak Logo -->
                <a href="{{ route('home') }}" class="mobile-brand-box">
                    <div class="mobile-logo-svg">
                        <svg width="38" height="38" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#0D5CA8" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#F5A623"/>
                            <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#0D5CA8"/>
                            <path d="M12 56C24 62 42 60 54 48" stroke="#F5A623" stroke-width="4.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div class="mobile-brand-text">
                        <div class="brand-row">
                            <span class="brand-name-sakhi">Sakhi</span><span class="brand-name-sevak">Sevak</span>
                        </div>
                    </div>
                </a>

                <!-- Right: Bell Notification with Red Dot + Smiling User Avatar -->
                <div class="mobile-header-actions">
                    <a href="{{ auth()->check() ? (auth()->user()->isCustomer() ? route('customer.notifications') : (auth()->user()->isProvider() ? route('provider.notifications') : route('admin.dashboard'))) : route('login') }}" class="mobile-bell-btn" title="Notifications">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0D5CA8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                        <span class="bell-red-dot"></span>
                    </a>

                    <a href="{{ auth()->check() ? route('profile') : route('login') }}" class="mobile-user-avatar-wrap">
                        <img src="{{ asset('images/app/user_avatar_hd.png') }}" alt="User Profile" class="mobile-user-avatar">
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- Global Alerts -->
    @if(session('success') || session('status') || session('error') || session('info') || $errors->any())
        <div class="container" style="margin-top: 16px;">
            @if(session('success') || session('status'))
                <div class="alert alert-success">
                    <span>✅</span>
                    <div>{{ session('success') ?? session('status') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">
                    <span>⚠️</span>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info">
                    <span>ℹ️</span>
                    <div>{{ session('info') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <span>⚠️</span>
                    <ul style="margin-left: 20px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="main-content {{ request()->routeIs('home') ? 'main-content-home' : (request()->routeIs('services.show', 'customer.services.show', 'profile*') ? 'main-content-flush' : (request()->routeIs('services*', 'customer.services*', 'customer.bookings*') ? 'main-content-catalog' : '')) }}">
        @yield('content')
    </main>

    <!-- World-Class Enterprise Footer -->
    @if(!request()->routeIs('login*', 'register*', 'partner.register*', 'provider.pending*', 'password*'))
    <footer class="footer">
        <div class="container">
            <div class="footer-top-row">
                <div class="footer-brand-pane">
                    <div class="brand-logo" style="margin-bottom: 14px;">
                        <div class="brand-mark-svg">
                            <svg width="40" height="40" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M32 6L8 26V54C8 56.2 9.8 58 12 58H52C54.2 58 56 56.2 56 54V26L32 6Z" stroke="#60A5FA" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <rect x="22" y="24" width="7" height="7" rx="1.5" fill="#FBBF24"/>
                                <rect x="31" y="24" width="7" height="7" rx="1.5" fill="#FBBF24"/>
                                <rect x="22" y="33" width="7" height="7" rx="1.5" fill="#FBBF24"/>
                                <rect x="31" y="33" width="7" height="7" rx="1.5" fill="#FBBF24"/>
                                <path d="M19 46L27 38C26.5 36.5 27 34.5 28.5 33.5C30 32.5 32 32.8 33 34.2L31 36.2L34 39.2L36 37.2C37.4 38.2 37.7 40.2 36.7 41.7C35.7 43.2 33.7 43.7 32.2 43.2L24.5 51L19 46Z" fill="#60A5FA"/>
                                <path d="M12 56C24 62 42 60 54 48" stroke="#FBBF24" stroke-width="4.5" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="brand-text-block">
                            <div class="brand-row">
                                <span class="brand-name-sakhi" style="color: #60A5FA;">Sakhi</span><span class="brand-name-sevak" style="color: #FBBF24;">Sevak</span>
                                <span class="brand-org-tag" style="background: rgba(255,255,255,0.15); color: #93c5fd;">SaatKrupa</span>
                            </div>
                            <span class="brand-tagline" style="color: #94a3b8;">Trusted Home Services At Your Fingertips</span>
                        </div>
                    </div>
                    <p class="footer-tagline-desc">
                        SaatKrupa's premier marketplace for verified blue-collar home services. Connecting homeowners with background-checked electricians, plumbers, AC specialists, and cleaning technicians across Gujarat.
                    </p>
                    <div class="footer-safety-badge">
                        <span class="shield-icon">🛡️</span> 100% Background & Government KYC Verified
                    </div>
                </div>

                <div class="footer-column">
                    <h4 class="footer-title">Popular Services</h4>
                    <ul class="footer-menu">
                        <li><a href="{{ route('services', ['category' => 'electrical']) }}">Electrician & Wiring</a></li>
                        <li><a href="{{ route('services', ['category' => 'plumbing']) }}">Plumbing & Leak Repairs</a></li>
                        <li><a href="{{ route('services', ['category' => 'cleaning']) }}">Deep Cleaning & Sanitization</a></li>
                        <li><a href="{{ route('services', ['category' => 'appliance-repair']) }}">AC Service & Repair</a></li>
                        <li><a href="{{ route('services', ['category' => 'carpentry']) }}">Carpentry & Door Locks</a></li>
                        <li><a href="{{ route('services', ['category' => 'painting']) }}">Painting & Waterproofing</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h4 class="footer-title">For Customers</h4>
                    <ul class="footer-menu">
                        <li><a href="{{ route('services') }}">All 15+ Services</a></li>
                        <li><a href="{{ route('memberships') }}">Sakhi Sevak Plus Membership</a></li>
                        @auth
                            @if(auth()->user()->isCustomer())
                                <li><a href="{{ route('customer.bookings') }}">My Bookings & OTP</a></li>
                                <li><a href="{{ route('customer.wallet') }}">Wallet & Top-up</a></li>
                            @endif
                        @else
                            <li><a href="{{ route('login') }}">Sign In to Account</a></li>
                            <li><a href="{{ route('register') }}">Create Free Account</a></li>
                        @endauth
                        <li><a href="#how-it-works">How Booking Works</a></li>
                        <li><a href="#safety">Trust & Safety Standards</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h4 class="footer-title">For Service Partners</h4>
                    <ul class="footer-menu">
                        <li><a href="{{ route('partner.register') }}">Register as Technician</a></li>
                        <li><a href="{{ route('login') }}">Partner Portal Login</a></li>
                        <li><a href="#partner-benefits">Guaranteed 85% Payouts</a></li>
                        <li><a href="mailto:support@sakhisevak.com">Technician Helpdesk</a></li>
                    </ul>
                    <div class="footer-hosting-tag">
                        <span>⚡ Hostinger Shared Hosting Optimized</span>
                    </div>
                </div>
            </div>

            <!-- Payment & Security Partner Bar -->
            <div class="footer-payment-strip">
                <div class="payment-title">SECURE PAYMENTS & COMPLIANCE:</div>
                <div class="payment-logos">
                    <span class="pay-badge">Razorpay Secured</span>
                    <span class="pay-badge">UPI / GooglePay / PhonePe</span>
                    <span class="pay-badge">Visa / Mastercard / RuPay</span>
                    <span class="pay-badge">256-Bit SSL Encrypted</span>
                    <span class="pay-badge">4-Digit Start OTP Protected</span>
                </div>
            </div>

            <div class="footer-bottom-bar">
                <p>&copy; {{ date('Y') }} <strong>Sakhi Sevak</strong> by SaatKrupa Technologies. All rights reserved.</p>
                <div class="footer-bottom-links">
                    <span>Zero-Overhead PHP 8.2+ Architecture</span>
                    <span>•</span>
                    <span>Trusted Home Services At Your Fingertips</span>
                </div>
            </div>
        </div>
    </footer>
    @endif

    <!-- Native Bottom Navigation Bar (Matching Reference Mockups: Home, Bookings, Offers, Profile) -->
    @if(!request()->routeIs('services.show', 'customer.services.show', 'customer.book', 'customer.book.*', 'payments.checkout', 'login*', 'register*', 'password*'))
    <nav class="app-bottom-navbar" aria-label="Mobile Bottom Navigation">
        <!-- 1. Home -->
        <a href="{{ route('home') }}" class="app-bottom-nav-item {{ request()->routeIs('home') ? 'active' : '' }}" title="Home">
            <div class="bottom-icon-wrap">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="{{ request()->routeIs('home') ? '#0D5CA8' : 'none' }}" stroke="{{ request()->routeIs('home') ? '#0D5CA8' : '#64748B' }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9.5L12 3L21 9.5V20C21 20.6 20.6 21 20 21H4C3.4 21 3 20.6 3 20V9.5Z"></path>
                    <path d="M9 21V12H15V21"></path>
                </svg>
            </div>
            <span class="bottom-label">Home</span>
        </a>

        <!-- 2. Bookings -->
        <a href="{{ auth()->check() && auth()->user()->isCustomer() ? route('customer.bookings') : (auth()->check() && auth()->user()->isProvider() ? route('provider.jobs') : route('customer.bookings')) }}" class="app-bottom-nav-item {{ request()->routeIs('customer.bookings*') || request()->routeIs('provider.jobs*') || request()->routeIs('bookings.*') ? 'active' : '' }}" title="Bookings">
            <div class="bottom-icon-wrap">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="{{ request()->routeIs('customer.bookings*') || request()->routeIs('provider.jobs*') || request()->routeIs('bookings.*') ? '#0D5CA8' : '#64748B' }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="3" ry="3"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
            </div>
            <span class="bottom-label">Bookings</span>
        </a>

        <!-- 3. Offers -->
        <a href="{{ auth()->check() && auth()->user()->isProvider() ? route('provider.services') : route('memberships') }}" class="app-bottom-nav-item {{ request()->routeIs('memberships*') || request()->routeIs('provider.services*') ? 'active' : '' }}" title="{{ auth()->check() && auth()->user()->isProvider() ? 'Services' : 'Offers' }}">
            <div class="bottom-icon-wrap">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="{{ (request()->routeIs('memberships*') || request()->routeIs('provider.services*')) ? '#0D5CA8' : '#64748B' }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <circle cx="7" cy="7" r="1.5" fill="{{ (request()->routeIs('memberships*') || request()->routeIs('provider.services*')) ? '#0D5CA8' : '#64748B' }}"></circle>
                </svg>
            </div>
            <span class="bottom-label">{{ auth()->check() && auth()->user()->isProvider() ? 'Services' : 'Offers' }}</span>
        </a>

        <!-- 4. Profile -->
        <a href="{{ auth()->check() ? route('profile') : route('login') }}" class="app-bottom-nav-item {{ request()->routeIs('profile*') || request()->routeIs('settings*') ? 'active' : '' }}" title="Profile">
            <div class="bottom-icon-wrap">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="{{ request()->routeIs('profile*') || request()->routeIs('settings*') ? '#0D5CA8' : '#64748B' }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <span class="bottom-label">Profile</span>
        </a>
    </nav>
    @endif
</body>
</html>
