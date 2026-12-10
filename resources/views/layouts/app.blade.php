<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('page_title', 'SDAOne') - NU Laguna</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="shortcut icon" type="image/png" href="/favicon.png">

    <!-- Google Fonts: Inter & Poppins -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --nu-blue: #1b2453;
            --nu-blue-dark: #12183a;
            --nu-blue-light: #253375;
            --nu-royal: #2563eb;
            --nu-gold: #f5a623;
            --nu-gold-hover: #e0961b;
            --bg-body: #f5f7fb;
            --topbar-height: 64px;
            --rail-width: 70px;
            --rail-expanded-width: 240px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-body);
            color: #1e293b;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        /* ================= TOP NAVIGATION BAR (FIGMA THEME) ================= */
        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--topbar-height);
            background-color: var(--nu-blue);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            z-index: 1030;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px 0 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
        }

        .top-brand-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-link {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            padding-right: 14px;
        }

        .brand-logo-link img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .brand-name-main {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
            color: #ffffff;
            line-height: 1.1;
            letter-spacing: -0.2px;
        }

        .brand-name-sub {
            font-size: 0.69rem;
            font-weight: 600;
            color: var(--nu-gold);
            text-transform: uppercase;
            letter-spacing: 0.7px;
        }

        .top-utilities {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .icon-btn-utility {
            position: relative;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            border: 1px solid transparent;
            background-color: transparent;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.15s ease;
            cursor: pointer;
        }

        .icon-btn-utility:hover {
            background-color: rgba(255, 255, 255, 0.14);
            color: #ffffff;
        }

        .notif-count-badge {
            position: absolute;
            top: 4px;
            right: 4px;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 999px;
            background-color: #ef4444;
            color: #f5f7fb;
            font-size: 0.65rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--nu-blue);
            line-height: 1;
        }

        .badge-academic {
            background-color: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.76rem;
            white-space: nowrap;
        }

        .user-pill {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 4px 12px 4px 4px;
            background-color: #f5f7fb;
            border: 1px solid #d0d0d0;
            border-radius: 999px;
            text-decoration: none;
            color: #0f172a;
            font-weight: 600;
            font-size: 0.84rem;
            transition: all 0.15s;
        }

        .user-pill:hover {
            background-color: #ffffff;
            border-color: #cbd5e1;
            color: var(--nu-blue);
        }

        .user-avatar-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--nu-blue);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
        }

        /* ================= SLIM COLLAPSIBLE SIDE NAV (FIGMA THEME) ================= */
        .side-rail {
            position: fixed;
            top: var(--topbar-height);
            left: 0;
            bottom: 0;
            width: var(--rail-width);
            background-color: #f5f7fb;
            border-right: 1px solid #e2e8f0;
            z-index: 1020;
            display: flex;
            flex-direction: column;
            transition: width 0.22s cubic-bezier(0.4, 0, 0.2, 1), transform 0.22s ease;
        }

        body.sidebar-expanded .side-rail {
            width: var(--rail-expanded-width);
        }

        .side-rail-menu {
            flex-grow: 1;
            padding: 14px 10px;
            overflow-y: auto;
            overflow-x: visible;
        }

        .side-section-label {
            font-size: 0.66rem;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.9px;
            padding: 10px 12px 5px;
            white-space: nowrap;
            display: none;
        }

        body.sidebar-expanded .side-section-label {
            display: block;
        }

        .side-divider {
            height: 1px;
            background-color: #e2e8f0;
            margin: 8px 10px;
        }

        body.sidebar-expanded .side-divider {
            display: none;
        }

        .side-link {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            height: 44px;
            padding: 0 12px;
            margin-bottom: 4px;
            border-radius: 10px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.87rem;
            font-weight: 500;
            transition: all 0.16s ease;
            white-space: nowrap;
        }

        body.sidebar-expanded .side-link {
            justify-content: flex-start;
            padding: 0 14px;
        }

        .side-link i {
            font-size: 1.05rem;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
            transition: color 0.15s ease;
        }

        .side-link-text {
            display: none;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        body.sidebar-expanded .side-link-text {
            display: inline-block;
        }

        .side-link:hover {
            background-color: #e8eef6;
            color: var(--nu-blue);
        }

        .side-link.active {
            background-color: #e2e8f0;
            color: var(--nu-blue);
            font-weight: 600;
        }

        .side-link.active i {
            color: var(--nu-blue);
        }

        .side-link.active::before {
            content: "";
            position: absolute;
            left: -10px;
            top: 4px;
            bottom: 4px;
            width: 6px;
            border-radius: 0 8px 8px 0;
            background-color: var(--nu-blue);
        }

        /* Floating tooltip outside scrollable rail */
        #railTooltip {
            position: fixed;
            display: none;
            background-color: #0f172a;
            color: #ffffff;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 6px;
            white-space: nowrap;
            pointer-events: none;
            z-index: 1080;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
            transform: translateY(-50%);
        }

        .side-rail-footer {
            padding: 10px;
            border-top: 1px solid #f1f5f9;
            background-color: #ffffff;
        }

        .side-toggle-btn {
            width: 100%;
            height: 40px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            color: #475569;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .side-toggle-btn:hover {
            background-color: #eff6ff;
            border-color: #bfdbfe;
            color: var(--nu-royal);
        }

        .side-toggle-btn i {
            transition: transform 0.2s ease;
        }

        body.sidebar-expanded .side-toggle-btn i {
            transform: rotate(180deg);
        }

        .side-toggle-label {
            display: none;
        }

        body.sidebar-expanded .side-toggle-label {
            display: inline;
        }

        /* ================= MAIN CONTENT AREA ================= */
        .main-content {
            margin-top: var(--topbar-height);
            margin-left: var(--rail-width);
            min-height: calc(100vh - var(--topbar-height));
            display: flex;
            flex-direction: column;
            transition: margin-left 0.22s cubic-bezier(0.4, 0, 0.2, 1);
        }

        body.sidebar-expanded .main-content {
            margin-left: var(--rail-expanded-width);
        }

        .page-body {
            padding: 18px 24px 30px;
            flex-grow: 1;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
        }

        .page-header-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid #e2e8f0;
        }

        .page-main-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.45rem;
            color: #0f172a;
            margin: 0;
            letter-spacing: -0.3px;
        }

        .page-main-subtitle {
            font-size: 0.82rem;
            color: #64748b;
            margin: 2px 0 0;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: var(--topbar-height) 0 0 0;
            background: rgba(15, 23, 42, 0.35);
            z-index: 1015;
        }

        @media (max-width: 991.98px) {
            .side-rail {
                width: var(--rail-expanded-width);
                transform: translateX(-100%);
            }
            .side-rail.mobile-open {
                transform: translateX(0);
            }
            .side-rail.mobile-open ~ .sidebar-backdrop {
                display: block;
            }
            .side-rail .side-section-label,
            .side-rail .side-link-text {
                display: block !important;
            }
            .side-rail .side-link {
                justify-content: flex-start !important;
                padding: 0 14px !important;
            }
            .side-rail .side-divider {
                display: none;
            }
            .main-content,
            body.sidebar-expanded .main-content {
                margin-left: 0;
            }
            .page-body {
                padding: 20px 16px 36px;
            }
        }

        /* ================= CARDS, BUTTONS & PAGINATION ================= */
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
            margin-bottom: 20px;
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 14px 20px;
            font-size: 0.94rem;
            font-weight: 600;
            color: #0f172a;
            border-top-left-radius: 14px;
            border-top-right-radius: 14px;
        }

        .btn {
            font-weight: 600;
            font-size: 0.84rem;
            padding: 7px 16px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease-in-out;
            border: 1px solid transparent;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-sm {
            font-size: 0.78rem;
            padding: 5px 12px;
            border-radius: 6px;
        }

        .btn-primary, .btn-nu,
        .btn-theme-blue, .btn-theme-green, .btn-theme-amber,
        .btn-theme-purple, .btn-theme-orange, .btn-theme-rose {
            background-color: var(--nu-blue) !important;
            border-color: var(--nu-blue) !important;
            color: #ffffff !important;
            box-shadow: 0 1px 3px rgba(35, 45, 101, 0.15);
        }

        .btn-primary:hover, .btn-nu:hover,
        .btn-theme-blue:hover, .btn-theme-green:hover, .btn-theme-amber:hover,
        .btn-theme-purple:hover, .btn-theme-orange:hover, .btn-theme-rose:hover {
            background-color: var(--nu-blue-dark) !important;
            border-color: var(--nu-blue-dark) !important;
            color: #ffffff !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(35, 45, 101, 0.25);
        }

        .btn-primary:active, .btn-primary.active, .btn-primary:focus:active,
        .btn-nu:active, .btn-nu.active,
        .btn-theme-blue:active, .btn-theme-green:active, .btn-theme-amber:active,
        .btn-theme-purple:active, .btn-theme-orange:active, .btn-theme-rose:active {
            background-color: #171c42 !important;
            border-color: #171c42 !important;
            color: #ffffff !important;
            transform: translateY(0);
            box-shadow: 0 1px 3px rgba(35, 45, 101, 0.2) !important;
        }

        .btn-outline-primary, .btn-outline-nu,
        .btn-outline-theme-blue, .btn-outline-theme-green, .btn-outline-theme-amber,
        .btn-outline-theme-purple, .btn-outline-theme-orange, .btn-outline-theme-rose {
            background-color: #ffffff !important;
            border-color: #cbd5e1 !important;
            color: var(--nu-blue) !important;
        }

        .btn-outline-primary:hover, .btn-outline-nu:hover,
        .btn-outline-theme-blue:hover, .btn-outline-theme-green:hover, .btn-outline-theme-amber:hover,
        .btn-outline-theme-purple:hover, .btn-outline-theme-orange:hover, .btn-outline-theme-rose:hover {
            background-color: #f1f5f9 !important;
            border-color: var(--nu-blue) !important;
            color: var(--nu-blue) !important;
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
        }

        .btn-outline-secondary {
            color: #64748b;
            border-color: #cbd5e1;
            background-color: #ffffff;
        }

        .btn-outline-secondary:hover {
            color: var(--nu-blue);
            border-color: #94a3b8;
            background-color: #f8fafc;
        }

        /* Dropdown polish */
        .dropdown-menu {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 28px rgba(15, 23, 42, 0.1);
            padding: 6px;
        }

        .dropdown-item {
            border-radius: 8px;
            font-size: 0.85rem;
            padding: 8px 12px;
            font-weight: 500;
            color: #334155;
        }

        .dropdown-item:hover {
            background-color: #f1f5f9;
            color: var(--nu-blue);
        }

        .dropdown-item.active-item {
            background-color: #eff6ff;
            color: var(--nu-royal);
            font-weight: 600;
        }

        /* Pagination Styling */
        .pagination {
            gap: 4px;
            margin-bottom: 0;
            justify-content: center;
        }

        .page-item .page-link {
            border-radius: 8px !important;
            border: 1px solid #e2e8f0;
            color: var(--nu-blue);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 7px 14px;
            transition: all 0.2s ease;
            background-color: #ffffff;
        }

        .page-item .page-link:hover {
            background-color: #f1f5f9;
            border-color: var(--nu-blue);
            color: var(--nu-blue);
        }

        .page-item.active .page-link {
            background-color: var(--nu-blue) !important;
            border-color: var(--nu-blue) !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(35, 45, 101, 0.25);
        }

        .page-item.disabled .page-link {
            color: #94a3b8;
            background-color: #f8fafc;
            border-color: #e2e8f0;
        }

        nav.pagination-nav svg, .pagination svg {
            max-height: 1.15rem;
            max-width: 1.15rem;
            vertical-align: middle;
            display: inline-block;
        }

        /* ================= SHARED SDAONE DESIGN SYSTEM ================= */
        .sdao-filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.02);
        }

        .sdao-filter-bar .sdao-filter-search {
            flex: 1 1 260px;
            min-width: 220px;
        }

        .sdao-filter-bar .sdao-filter-select {
            width: auto;
            min-width: 150px;
            height: 38px;
        }

        .sdao-filter-bar .form-control,
        .sdao-filter-bar .form-select,
        .sdao-filter-bar .input-group-text,
        .sdao-filter-bar .btn {
            height: 38px;
        }

        .sdao-filter-bar .input-group .form-control {
            height: 38px;
        }

        .card .table:not(.table-sm) thead th,
        .sdao-table thead th {
            background-color: #f8fafc;
            font-size: 0.71rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: #64748b;
            padding: 11px 16px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .card .table:not(.table-sm) tbody td,
        .sdao-table tbody td {
            padding: 13px 16px;
            vertical-align: middle;
            border-color: #f1f5f9;
            font-size: 0.86rem;
            color: #1e293b;
        }

        .card .table:not(.table-sm) tbody tr:hover,
        .sdao-table tbody tr:hover {
            background-color: #f8fafc;
        }

        .sdao-id-pill {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 2px 8px;
            border-radius: 6px;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .badge-soft-navy,
        .badge-soft-blue,
        .badge-soft-green,
        .badge-soft-amber,
        .badge-soft-rose,
        .badge-soft-slate {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            border-radius: 999px;
            font-size: 0.73rem;
            font-weight: 600;
            padding: 4px 10px;
            line-height: 1.2;
            white-space: nowrap;
        }

        .badge-soft-navy {
            background-color: #eef2ff;
            color: #1b2453;
            border: 1px solid #c7d2fe;
        }

        .badge-soft-blue {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .badge-soft-green {
            background-color: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .badge-soft-amber {
            background-color: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }

        .badge-soft-rose {
            background-color: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }

        .badge-soft-slate {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .sdao-privacy-bar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.8rem;
            color: #475569;
            margin-bottom: 16px;
        }

        .form-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-control,
        .form-select {
            border-color: #cbd5e1;
            border-radius: 8px;
            font-size: 0.88rem;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--nu-royal);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
    </style>
    @stack('styles')
</head>
<body>
    @php
        $alerts = $navAlerts ?? [
            'pending_scholarships' => 0,
            'pending_insurance' => 0,
            'ongoing_interventions' => 0,
            'total' => 0,
        ];
    @endphp

    <!-- ================= TOP BAR ================= -->
    <header class="top-navbar">
        <div class="top-brand-group">
            <!-- Mobile Sidebar Trigger -->
            <button type="button" class="icon-btn-utility d-lg-none" id="mobileSidebarToggle" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Brand Logo -->
            <a href="{{ route('dashboard') }}" class="brand-logo-link">
                <img src="{{ asset('images/NU_logo.png') }}" alt="NU Laguna Logo">
                <div>
                    <div class="brand-name-main">NU Laguna</div>
                    <div class="brand-name-sub">SDAOne Portal</div>
                </div>
            </a>
        </div>

        <!-- Top Right Notifications & User -->
        <div class="top-utilities">
            <!-- Notifications Dropdown -->
            <div class="dropdown">
                <button type="button" class="icon-btn-utility" data-bs-toggle="dropdown" aria-expanded="false" title="Pending Notifications">
                    <i class="far fa-bell"></i>
                    @if($alerts['total'] > 0)
                        <span class="notif-count-badge">{{ $alerts['total'] }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end mt-2 p-2" style="min-width: 280px;">
                    <div class="px-2 py-1 border-bottom mb-2 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small text-dark">Pending Attention</span>
                        <span class="badge bg-light text-secondary border">{{ $alerts['total'] }} queued</span>
                    </div>
                    <a href="{{ route('scholarships.index', ['status' => 'pending']) }}" class="dropdown-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-award text-warning me-2"></i> Pending Scholarships</span>
                        <span class="badge bg-warning text-dark">{{ $alerts['pending_scholarships'] }}</span>
                    </a>
                    <a href="{{ route('insurance.index', ['status' => 'pending']) }}" class="dropdown-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-file-shield text-danger me-2"></i> Pending Insurance</span>
                        <span class="badge bg-warning text-dark">{{ $alerts['pending_insurance'] }}</span>
                    </a>
                    <a href="{{ route('interventions.index', ['status' => 'ongoing']) }}" class="dropdown-item d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-hands-holding-child text-primary me-2"></i> Active Interventions</span>
                        <span class="badge bg-primary">{{ $alerts['ongoing_interventions'] }}</span>
                    </a>
                </div>
            </div>

            <!-- User Profile Dropdown -->
            <div class="dropdown ms-1">
                <a href="#" class="user-pill dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar-circle">
                        {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 1)) }}
                    </div>
                    <span class="d-none d-sm-inline">{{ Auth::user()->name ?? 'Staff User' }}</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end mt-2">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-semibold small text-truncate" style="max-width: 190px;">{{ Auth::user()->name ?? 'Staff' }}</div>
                        <div class="text-muted" style="font-size: 0.74rem;">{{ Auth::user()->email ?? 'staff@sdao.nu-laguna.edu.ph' }}</div>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('dashboard') }}">
                            <i class="fas fa-th-large me-2 text-primary"></i> Dashboard Home
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="{{ route('uaeb.analytics') }}">
                            <i class="fas fa-chart-pie me-2 text-warning"></i> UAEB Analytics
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fas fa-sign-out-alt me-2"></i> Log Out
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- ================= SLIM COLLAPSIBLE SIDE NAV ================= -->
    <aside class="side-rail" id="sideRail" aria-label="Module Navigation">
        <nav class="side-rail-menu">
            <div class="side-section-label">Main Menu</div>
            <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" data-tooltip="Dashboard">
                <i class="fas fa-th-large"></i>
                <span class="side-link-text">Dashboard</span>
            </a>

            <div class="side-divider"></div>
            <div class="side-section-label">Student Services</div>
            <a class="side-link {{ request()->routeIs('documents.*', 'students.*') ? 'active' : '' }}" href="{{ route('documents.index') }}" data-tooltip="Enrollment Docs">
                <i class="fas fa-folder-open"></i>
                <span class="side-link-text">Enrollment Docs</span>
            </a>
            <a class="side-link {{ request()->routeIs('lockers.*') ? 'active' : '' }}" href="{{ route('lockers.index') }}" data-tooltip="Locker Management">
                <i class="fas fa-boxes-stacked"></i>
                <span class="side-link-text">Locker Management</span>
            </a>
            <a class="side-link {{ request()->routeIs('uaeb.index', 'uaeb.create', 'uaeb.show') ? 'active' : '' }}" href="{{ route('uaeb.index') }}" data-tooltip="UAEB Scholars">
                <i class="fas fa-graduation-cap"></i>
                <span class="side-link-text">UAEB Scholars</span>
            </a>
            <a class="side-link {{ request()->routeIs('scholarships.*') ? 'active' : '' }}" href="{{ route('scholarships.index') }}" data-tooltip="External Scholarships">
                <i class="fas fa-award"></i>
                <span class="side-link-text">External Scholarships</span>
            </a>
            <a class="side-link {{ request()->routeIs('student-assistants.index', 'student-assistants.create', 'student-assistants.show') ? 'active' : '' }}" href="{{ route('student-assistants.index') }}" data-tooltip="Student Assistants">
                <i class="fas fa-user-clock"></i>
                <span class="side-link-text">Student Assistants</span>
            </a>

            <div class="side-divider"></div>
            <div class="side-section-label">Health &amp; Welfare</div>
            <a class="side-link {{ request()->routeIs('insurance.*') ? 'active' : '' }}" href="{{ route('insurance.index') }}" data-tooltip="Insurance Claims">
                <i class="fas fa-file-shield"></i>
                <span class="side-link-text">Insurance Claims</span>
            </a>
            <a class="side-link {{ request()->routeIs('drug-tests.*') ? 'active' : '' }}" href="{{ route('drug-tests.index') }}" data-tooltip="Drug Testing">
                <i class="fas fa-vial"></i>
                <span class="side-link-text">Drug Testing</span>
            </a>
            <a class="side-link {{ request()->routeIs('interventions.*') ? 'active' : '' }}" href="{{ route('interventions.index') }}" data-tooltip="Interventions">
                <i class="fas fa-hands-holding-child"></i>
                <span class="side-link-text">Interventions</span>
            </a>

            <div class="side-divider"></div>
            <div class="side-section-label">Insights</div>
            <a class="side-link {{ request()->routeIs('uaeb.analytics') ? 'active' : '' }}" href="{{ route('uaeb.analytics') }}" data-tooltip="UAEB Analytics">
                <i class="fas fa-chart-pie"></i>
                <span class="side-link-text">Analytics &amp; Charts</span>
            </a>
            <a class="side-link {{ request()->routeIs('student-assistants.analytics') ? 'active' : '' }}" href="{{ route('student-assistants.analytics') }}" data-tooltip="SA Analytics">
                <i class="fas fa-chart-column"></i>
                <span class="side-link-text">SA Analytics</span>
            </a>
        </nav>

        <!-- Expand / Collapse Sidebar Toggle -->
        <div class="side-rail-footer d-none d-lg-block">
            <button type="button" class="side-toggle-btn" id="sideRailToggle" title="Expand or collapse sidebar">
                <i class="fas fa-chevron-right"></i>
                <span class="side-toggle-label">Collapse Menu</span>
            </button>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- ================= MAIN CONTENT ================= -->
    <div class="main-content">
        <main class="page-body">
            @hasSection('hide_page_header')
            @else
                <div class="page-header-row">
                    <div>
                        <h1 class="page-main-title">@yield('page_title', 'SDAOne Dashboard')</h1>
                        @hasSection('page_subtitle')
                            <p class="page-main-subtitle">@yield('page_subtitle')</p>
                        @else
                            <p class="page-main-subtitle">Student Development and Activities Office &bull; NU Laguna</p>
                        @endif
                    </div>
                    @hasSection('page_actions')
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @yield('page_actions')
                        </div>
                    @endif
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                    <i class="fas fa-check-circle me-2 fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4 d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2 fs-5"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <div id="railTooltip" role="tooltip"></div>

    @stack('modals')

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const storageKey = 'sdao_sidebar_expanded';
            const toggleBtn = document.getElementById('sideRailToggle');
            const mobileBtn = document.getElementById('mobileSidebarToggle');
            const sideRail = document.getElementById('sideRail');
            const backdrop = document.getElementById('sidebarBackdrop');
            const railTooltip = document.getElementById('railTooltip');

            if (localStorage.getItem(storageKey) === 'true' && window.innerWidth >= 992) {
                document.body.classList.add('sidebar-expanded');
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function () {
                    const expanded = document.body.classList.toggle('sidebar-expanded');
                    localStorage.setItem(storageKey, expanded ? 'true' : 'false');
                    if (railTooltip) railTooltip.style.display = 'none';
                    setTimeout(function () {
                        window.dispatchEvent(new Event('resize'));
                    }, 240);
                });
            }

            if (mobileBtn && sideRail) {
                mobileBtn.addEventListener('click', function () {
                    sideRail.classList.toggle('mobile-open');
                });
            }

            if (backdrop && sideRail) {
                backdrop.addEventListener('click', function () {
                    sideRail.classList.remove('mobile-open');
                });
            }

            if (railTooltip) {
                document.querySelectorAll('.side-link[data-tooltip]').forEach(function (link) {
                    link.addEventListener('mouseenter', function () {
                        if (document.body.classList.contains('sidebar-expanded') || window.innerWidth < 992) {
                            return;
                        }
                        const rect = link.getBoundingClientRect();
                        railTooltip.textContent = link.getAttribute('data-tooltip');
                        railTooltip.style.left = (rect.right + 12) + 'px';
                        railTooltip.style.top = (rect.top + rect.height / 2) + 'px';
                        railTooltip.style.display = 'block';
                    });
                    link.addEventListener('mouseleave', function () {
                        railTooltip.style.display = 'none';
                    });
                });
            }

            // Shared Live Search & Filter Enhancement for GET forms with input[name="search"]
            document.querySelectorAll('form').forEach(function (form) {
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') return;

                const searchInput = form.querySelector('input[name="search"]');
                if (!searchInput) return;

                const liveContainers = document.querySelectorAll('[data-live-results]');
                if (!liveContainers.length) return;

                let debounceTimer = null;
                let activeController = null;

                function buildTargetUrl() {
                    const action = form.getAttribute('action') || window.location.pathname;
                    const url = new URL(action, window.location.origin);
                    const params = new URLSearchParams();

                    new FormData(form).forEach(function (value, key) {
                        const str = String(value).trim();
                        if (str !== '') {
                            params.append(key, str);
                        }
                    });

                    url.search = params.toString();
                    return url.toString();
                }

                function setLoadingState(loading) {
                    document.querySelectorAll('[data-live-results]').forEach(function (el) {
                        el.style.transition = 'opacity 0.15s ease';
                        el.style.opacity = loading ? '0.6' : '';
                        el.style.pointerEvents = loading ? 'none' : '';
                    });
                }

                function runLiveFetch() {
                    const targetUrl = buildTargetUrl();

                    if (activeController) {
                        activeController.abort();
                    }
                    const controller = new AbortController();
                    activeController = controller;

                    setLoadingState(true);

                    fetch(targetUrl, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html'
                        },
                        credentials: 'same-origin',
                        signal: controller.signal
                    })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Live search request failed: ' + response.status);
                            }
                            return response.text();
                        })
                        .then(function (html) {
                            if (activeController !== controller) return;

                            const doc = new DOMParser().parseFromString(html, 'text/html');
                            const nextContainers = doc.querySelectorAll('[data-live-results]');
                            const currentContainers = document.querySelectorAll('[data-live-results]');

                            if (nextContainers.length === currentContainers.length && nextContainers.length > 0) {
                                currentContainers.forEach(function (container, idx) {
                                    container.innerHTML = nextContainers[idx].innerHTML;
                                });

                                document.querySelectorAll('[data-live-sync-href]').forEach(function (link) {
                                    const key = link.getAttribute('data-live-sync-href');
                                    const replacement = key
                                        ? doc.querySelector('[data-live-sync-href="' + CSS.escape(key) + '"]')
                                        : null;
                                    if (replacement && replacement.hasAttribute('href')) {
                                        link.setAttribute('href', replacement.getAttribute('href'));
                                    }
                                });

                                window.history.replaceState({}, '', targetUrl);
                                document.dispatchEvent(new CustomEvent('sdao:live-results-updated', {
                                    detail: { url: targetUrl }
                                }));
                            }
                        })
                        .catch(function (err) {
                            if (err && err.name === 'AbortError') return;
                        })
                        .finally(function () {
                            if (activeController === controller) {
                                activeController = null;
                                setLoadingState(false);
                            }
                        });
                }

                searchInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(runLiveFetch, 260);
                });

                form.querySelectorAll('select').forEach(function (selectEl) {
                    selectEl.addEventListener('change', function () {
                        clearTimeout(debounceTimer);
                        runLiveFetch();
                    });
                });

                form.addEventListener('submit', function (e) {
                    if (typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') {
                        return;
                    }
                    e.preventDefault();
                    clearTimeout(debounceTimer);
                    runLiveFetch();
                });
            });
        })();
    </script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
