<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Command Center' }} - Sakhi Sevak Administration</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --admin-sidebar-bg: #0B1120;
            --admin-sidebar-border: #1E293B;
            --admin-sidebar-hover: #1E293B;
            --admin-sidebar-active: #1D4ED8;
            --admin-body-bg: #F4F6FB;
            --admin-card-bg: #FFFFFF;
            --admin-border: #E2E8F0;
            --admin-text-main: #0F172A;
            --admin-text-muted: #64748B;
            --admin-primary: #0D5CA8;
            --admin-primary-hover: #094782;
            --admin-success: #10B981;
            --admin-warning: #F59E0B;
            --admin-danger: #EF4444;
            --admin-sidebar-width: 260px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        }

        body {
            background: var(--admin-body-bg);
            color: var(--admin-text-main);
            min-height: 100vh;
            display: flex;
        }

        /* Fixed Left Sidebar */
        .admin-sidebar {
            width: var(--admin-sidebar-width);
            background: var(--admin-sidebar-bg);
            border-right: 1px solid var(--admin-sidebar-border);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 50;
            transition: transform 0.25s ease;
        }

        .admin-brand {
            padding: 20px 22px;
            border-bottom: 1px solid var(--admin-sidebar-border);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon-wrap {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #0D5CA8, #3B82F6);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(13, 92, 168, 0.4);
        }

        .brand-text h2 {
            font-size: 15px;
            font-weight: 800;
            color: #FFFFFF;
            letter-spacing: -0.3px;
            line-height: 1.2;
        }

        .brand-tag {
            font-size: 10px;
            font-weight: 700;
            color: #93C5FD;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
        }

        .nav-section-title {
            font-size: 10.5px;
            font-weight: 700;
            color: #64748B;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 10px 12px 6px;
            margin-top: 6px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 9px 12px;
            border-radius: 8px;
            color: #94A3B8;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 2px;
            transition: all 0.15s ease;
        }

        .nav-item-content {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-icon {
            font-size: 16px;
            width: 20px;
            text-align: center;
        }

        .nav-item:hover {
            background: var(--admin-sidebar-hover);
            color: #F8FAFC;
        }

        .nav-item.active {
            background: var(--admin-sidebar-active);
            color: #FFFFFF;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.35);
        }

        .nav-badge {
            font-size: 10.5px;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 9999px;
            line-height: 1.2;
        }

        .badge-warning {
            background: #F59E0B;
            color: #FFFFFF;
        }

        .badge-info {
            background: #2563EB;
            color: #FFFFFF;
        }

        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid var(--admin-sidebar-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #080D1A;
        }

        .admin-user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #1E293B;
            border: 1.5px solid #3B82F6;
            color: #60A5FA;
            font-weight: 800;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .admin-info-name {
            font-size: 12.5px;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.2;
        }

        .admin-info-role {
            font-size: 11px;
            color: #94A3B8;
        }

        .btn-logout {
            background: none;
            border: none;
            color: #94A3B8;
            cursor: pointer;
            padding: 6px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s;
        }

        .btn-logout:hover {
            color: #EF4444;
        }

        /* Main Admin Content Wrapper */
        .admin-main-wrap {
            margin-left: var(--admin-sidebar-width);
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Sticky Topbar */
        .admin-topbar {
            height: 64px;
            background: #FFFFFF;
            border-bottom: 1px solid var(--admin-border);
            position: sticky;
            top: 0;
            z-index: 40;
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .mobile-drawer-btn {
            display: none;
            background: none;
            border: none;
            color: #0F172A;
            font-size: 20px;
            cursor: pointer;
            padding: 4px;
        }

        .topbar-search {
            position: relative;
            width: 320px;
        }

        .topbar-search input {
            width: 100%;
            padding: 8px 12px 8px 36px;
            border-radius: 9999px;
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            font-size: 12.5px;
            outline: none;
            transition: border-color 0.15s, background 0.15s;
        }

        .topbar-search input:focus {
            border-color: var(--admin-primary);
            background: #FFFFFF;
        }

        .topbar-search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 13px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .pulse-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            background: #ECFDF5;
            color: #059669;
            border: 1px solid #A7F3D0;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .pulse-dot-green {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
            animation: pulse-ring 2s infinite;
        }

        @keyframes pulse-ring {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.6); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .btn-topbar-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-topbar-cron {
            background: #EFF6FF;
            color: #1D4ED8;
            border: 1px solid #BFDBFE;
        }

        .btn-topbar-cron:hover {
            background: #DBEAFE;
        }

        .btn-topbar-view {
            background: #F1F5F9;
            color: #334155;
            border: 1px solid #E2E8F0;
        }

        .btn-topbar-view:hover {
            background: #E2E8F0;
        }

        /* Main Workspace Container */
        .admin-content {
            padding: 28px;
            flex: 1;
        }

        /* Shared Dashboard Components */
        .page-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 14px;
        }

        .page-title-group h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0F172A;
            letter-spacing: -0.4px;
        }

        .page-title-group p {
            font-size: 13px;
            color: #64748B;
            margin-top: 3px;
        }

        .card {
            background: #FFFFFF;
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            margin-bottom: 22px;
        }

        /* Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }

        .alert-error {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        /* Buttons & Forms */
        .btn-admin-primary {
            background: #0D5CA8;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.15s;
        }

        .btn-admin-primary:hover {
            background: #094782;
        }

        .btn-admin-secondary {
            background: #FFFFFF;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-admin-secondary:hover {
            background: #F8FAFC;
        }

        /* Tables */
        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table.admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }

        table.admin-table th {
            background: #F8FAFC;
            padding: 12px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748B;
            border-bottom: 1px solid var(--admin-border);
        }

        table.admin-table td {
            padding: 13px 14px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: middle;
        }

        table.admin-table tr:hover td {
            background: #F8FAFC;
        }

        /* Status Badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .badge-pending { background: #FEF3C7; color: #B45309; }
        .badge-accepted { background: #E0E7FF; color: #4338CA; }
        .badge-in_progress { background: #DBEAFE; color: #1D4ED8; }
        .badge-completed { background: #DCFCE7; color: #15803D; }
        .badge-cancelled { background: #FEE2E2; color: #B91C1C; }
        .badge-approved { background: #DCFCE7; color: #15803D; }
        .badge-rejected { background: #FEE2E2; color: #B91C1C; }

        /* Stat Cards, Admin Cards, Inputs & Action Badges (used by Payments, Cron Logs, Partner Plans) */
        .admin-card {
            background: var(--admin-card-bg);
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            margin-bottom: 22px;
            overflow: hidden;
        }

        .stat-card {
            background: var(--admin-card-bg);
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .stat-label {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748B;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 800;
            color: #0F172A;
            line-height: 1.2;
        }

        .stat-hint {
            font-size: 12px;
            font-weight: 600;
            color: #64748B;
            margin-top: 2px;
        }

        .admin-input {
            width: 100%;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #0F172A;
            font-size: 13px;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .admin-input:focus {
            border-color: var(--admin-primary);
            box-shadow: 0 0 0 3px rgba(13, 92, 168, 0.1);
        }

        .btn-admin {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-action {
            background: #F8FAFC;
            color: #334155;
            border: 1px solid #CBD5E1;
            border-radius: 6px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-action:hover {
            background: #E2E8F0;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 9999px;
            font-size: 11.5px;
            font-weight: 700;
        }

        .badge-success {
            background: #DCFCE7;
            color: #15803D;
        }

        .badge-danger {
            background: #FEE2E2;
            color: #B91C1C;
        }

        /* Responsive Breakpoints */
        @media (max-width: 992px) {
            :root {
                --admin-sidebar-width: 0px;
            }
            .admin-sidebar {
                transform: translateX(-100%);
                width: 260px;
            }
            .admin-sidebar.open {
                transform: translateX(0);
            }
            .mobile-drawer-btn {
                display: block;
            }
            .topbar-search {
                width: 200px;
            }
            .admin-topbar {
                padding: 0 16px;
            }
            .admin-content {
                padding: 18px 16px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Mobile Drawer Overlay -->
    <div id="sidebar-overlay" onclick="toggleAdminSidebar()" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 45;"></div>

    <!-- 1. Dedicated Fixed Left Sidebar -->
    <aside class="admin-sidebar" id="admin-sidebar">
        <!-- Brand Header -->
        <div class="admin-brand">
            <div class="brand-icon-wrap">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                    <path d="M2 17l10 5 10-5"></path>
                    <path d="M2 12l10 5 10-5"></path>
                </svg>
            </div>
            <div class="brand-text">
                <h2>Sakhi Sevak</h2>
                <span class="brand-tag">Command Center</span>
            </div>
        </div>

        <!-- Navigation Groups -->
        <div class="sidebar-scroll">
            <!-- Group 1: Operations -->
            <div class="nav-section-title">Operations Desk</div>
            
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">📊</span>
                    <span>Dashboard Overview</span>
                </div>
            </a>

            <a href="{{ route('admin.bookings') }}" class="nav-item {{ request()->routeIs('admin.bookings*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">📦</span>
                    <span>Bookings &amp; Dispatch</span>
                </div>
                @php
                    $pendingCount = \App\Models\Booking::where('status', 'pending')->count();
                @endphp
                @if($pendingCount > 0)
                    <span class="nav-badge badge-warning">{{ $pendingCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.providers') }}" class="nav-item {{ request()->routeIs('admin.providers*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">👷</span>
                    <span>Technicians &amp; KYC</span>
                </div>
                @php
                    $kycPending = \App\Models\User::where('role', 'provider')->where('kyc_status', 'pending')->count();
                @endphp
                @if($kycPending > 0)
                    <span class="nav-badge badge-warning">{{ $kycPending }}</span>
                @endif
            </a>

            <!-- Group 2: Catalog & CRM -->
            <div class="nav-section-title">Catalog &amp; Customers</div>

            <a href="{{ route('admin.categories') }}" class="nav-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">📁</span>
                    <span>Service Categories</span>
                </div>
            </a>

            <a href="{{ route('admin.services') }}" class="nav-item {{ request()->routeIs('admin.services*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🛠️</span>
                    <span>Services Catalog</span>
                </div>
            </a>

            <a href="{{ route('admin.service_requests') }}" class="nav-item {{ request()->routeIs('admin.service_requests*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">📝</span>
                    <span>Partner Service Requests</span>
                </div>
                @php
                    $pendingCustomReqCount = \Illuminate\Support\Facades\Schema::hasTable('custom_service_requests')
                        ? \App\Models\CustomServiceRequest::where('status', 'pending')->count()
                        : 0;
                @endphp
                @if($pendingCustomReqCount > 0)
                    <span class="nav-badge badge-warning">{{ $pendingCustomReqCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.memberships') }}" class="nav-item {{ request()->routeIs('admin.memberships*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">💎</span>
                    <span>Plus Club Plans</span>
                </div>
            </a>

            <a href="{{ route('admin.partner_plans') }}" class="nav-item {{ request()->routeIs('admin.partner_plans*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">⭐</span>
                    <span>Partner Subscriptions</span>
                </div>
            </a>

            <a href="{{ route('admin.customers') }}" class="nav-item {{ request()->routeIs('admin.customers*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">👥</span>
                    <span>Customer CRM</span>
                </div>
            </a>

            <a href="{{ route('admin.subscriptions') }}" class="nav-item {{ request()->routeIs('admin.subscriptions*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🔁</span>
                    <span>Recurring Plans</span>
                </div>
            </a>

            <a href="{{ route('admin.coupons') }}" class="nav-item {{ request()->routeIs('admin.coupons*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🎟️</span>
                    <span>Promo Coupons</span>
                </div>
            </a>

            <a href="{{ route('admin.rate_cards') }}" class="nav-item {{ request()->routeIs('admin.rate_cards*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🔧</span>
                    <span>Standard Rate Cards</span>
                </div>
            </a>

            <a href="{{ route('admin.surge') }}" class="nav-item {{ request()->routeIs('admin.surge*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">⚡</span>
                    <span>Dynamic Surge Pricing</span>
                </div>
            </a>

            <a href="{{ route('admin.training') }}" class="nav-item {{ request()->routeIs('admin.training*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🎓</span>
                    <span>Partner Academy LMS</span>
                </div>
            </a>

            <a href="{{ route('admin.reviews') }}" class="nav-item {{ request()->routeIs('admin.reviews*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">⭐</span>
                    <span>Reviews &amp; Referrals</span>
                </div>
            </a>

            <a href="{{ route('admin.broadcasts') }}" class="nav-item {{ request()->routeIs('admin.broadcasts*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">📢</span>
                    <span>Broadcasts &amp; Wallet</span>
                </div>
            </a>

            <a href="/admin/fleet-map" target="_blank" class="nav-item">
                <div class="nav-item-content">
                    <span class="nav-icon">🗺️</span>
                    <span>Live Fleet GPS Map</span>
                </div>
            </a>

            <!-- Group 3: Finance & System -->
            <div class="nav-section-title">Finance, Safety &amp; Audit</div>

            <a href="{{ route('admin.payments') }}" class="nav-item {{ request()->routeIs('admin.payments*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">💳</span>
                    <span>Payments &amp; Ledger</span>
                </div>
            </a>

            <a href="{{ route('admin.payouts') }}" class="nav-item {{ request()->routeIs('admin.payouts*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">💸</span>
                    <span>Partner Payouts &amp; TDS</span>
                </div>
                @php
                    $pendingPayoutsCount = \Illuminate\Support\Facades\Schema::hasTable('payout_transactions')
                        ? \App\Models\PayoutTransaction::whereIn('status', ['pending', 'processing'])->count()
                        : 0;
                @endphp
                @if($pendingPayoutsCount > 0)
                    <span class="nav-badge badge-warning">{{ $pendingPayoutsCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.support') }}" class="nav-item {{ request()->routeIs('admin.support*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">🚨</span>
                    <span>SOS &amp; Support Desk</span>
                </div>
                @php
                    $openSupportCount = (\Illuminate\Support\Facades\Schema::hasTable('booking_sos_alerts')
                        ? \App\Models\BookingSosAlert::whereIn('status', ['active', 'acknowledged'])->count()
                        : 0)
                        + (\Illuminate\Support\Facades\Schema::hasTable('support_tickets')
                        ? \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress'])->count()
                        : 0);
                @endphp
                @if($openSupportCount > 0)
                    <span class="nav-badge badge-danger" style="background: #EF4444; color: #FFFFFF;">{{ $openSupportCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.cron.logs') }}" class="nav-item {{ request()->routeIs('admin.cron.logs*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <span class="nav-icon">⚡</span>
                    <span>Background Cron Logs</span>
                </div>
            </a>

            <a href="/fix.php" target="_blank" class="nav-item">
                <div class="nav-item-content">
                    <span class="nav-icon">🔧</span>
                    <span>System Diagnostic</span>
                </div>
            </a>
        </div>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="admin-user-pill">
                <div class="admin-avatar">
                    SA
                </div>
                <div>
                    <div class="admin-info-name">{{ Auth::user()->name ?? 'Administrator' }}</div>
                    <div class="admin-info-role">Super Admin</div>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" class="btn-logout" title="Sign Out">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </button>
            </form>
        </div>
    </aside>

    <!-- 2. Main Administration Area -->
    <div class="admin-main-wrap">
        <!-- Sticky Topbar -->
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-drawer-btn" onclick="toggleAdminSidebar()" title="Toggle Menu">
                    ☰
                </button>

                <form action="{{ route('admin.bookings') }}" method="GET" class="topbar-search">
                    <span class="topbar-search-icon">🔍</span>
                    <input type="text" name="search" placeholder="Search Booking #, Customer, Phone..." value="{{ request('search') }}">
                </form>
            </div>

            <div class="topbar-right">
                <div class="pulse-status-badge">
                    <span class="pulse-dot-green"></span>
                    <span>System Operational</span>
                </div>

                <a href="{{ route('cron.run', ['token' => config('services.cron_token', 'sakhisevak_cron_token_2026')]) }}" target="_blank" class="btn-topbar-action btn-topbar-cron" title="Trigger Automated Offer Timeouts &amp; Notifications">
                    ⚡ Trigger Cron
                </a>

                <a href="{{ route('home') }}" target="_blank" class="btn-topbar-action btn-topbar-view" title="Open Customer Web View">
                    🚀 Customer Portal &rarr;
                </a>
            </div>
        </header>

        <!-- Main Content Body -->
        <main class="admin-content">
            <!-- Flash Session Alerts -->
            @if(session('success'))
                <div class="alert alert-success">
                    <span>✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-error">
                    <span>⚠️</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error">
                    <span>⚠️</span>
                    <div>
                        <ul style="margin-left: 16px; margin-top: 4px;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            if (sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                overlay.style.display = 'none';
            } else {
                sidebar.classList.add('open');
                overlay.style.display = 'block';
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
