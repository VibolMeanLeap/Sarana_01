<!doctype html>
<html lang="{{ app()->getLocale() === 'km' ? 'km' : 'en' }}">

<head>

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.locale-bootstrap')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="{{ asset('assets/js/cc-theme-boot.js') }}"></script>
    <script>
        /* Apply the saved desktop navigation state before the page paints. */
        (function () {
            try {
                var compact = window.localStorage.getItem('cc-admin-sidebar-mode') === 'compact';
                document.documentElement.setAttribute('data-admin-sidebar', compact ? 'compact' : 'expanded');
            } catch (error) {
                document.documentElement.setAttribute('data-admin-sidebar', 'expanded');
            }
        })();
    </script>
    <title>@yield('page_title', 'Overview') · {{ $shopSettings?->shop_name ?: config('app.name', 'SK Coffee') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --cc-ink: #202a25;
            --cc-muted: #77827b;
            --cc-green: #176b4b;
            --cc-green-dark: #104d38;
            --cc-green-soft: #e9f4ee;
            --cc-bg: #f5f7f5;
            --cc-line: #e8ede9;
            --cc-card: #fff;
            --cc-sidebar: 258px
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: var(--cc-bg);
            color: var(--cc-ink);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        .brand-name {
            font-family: 'Manrope', 'DM Sans', sans-serif
        }

        .app-shell {
            min-height: 100vh
        }

        .d-grid.place-items-center {
            place-items: center
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: var(--cc-sidebar);
            background: #fff;
            border-right: 1px solid var(--cc-line);
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            z-index: 1030;
            overflow-y: auto
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 2px 10px 26px;
            text-decoration: none;
            color: var(--cc-ink)
        }

        .brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: var(--cc-green);
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 20px;
            box-shadow: 0 8px 18px #176b4b25
        }

        .brand-name {
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -.4px
        }

        .brand-caption {
            font-size: 11px;
            color: var(--cc-muted);
            margin-top: 2px
        }

        .nav-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.15px;
            font-weight: 700;
            color: #9aa49e;
            padding: 15px 12px 7px
        }

        .app-nav {
            display: flex;
            flex-direction: column;
            gap: 3px
        }

        .app-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 10px;
            text-decoration: none;
            color: #59655e;
            font-weight: 600;
            transition: .18s
        }

        .app-nav a i {
            font-size: 17px;
            width: 20px;
            text-align: center;
            color: #849088
        }

        .app-nav a:hover {
            background: #f4f7f5;
            color: var(--cc-green)
        }

        .app-nav a.active {
            background: var(--cc-green-soft);
            color: var(--cc-green)
        }

        .app-nav a.active i {
            color: var(--cc-green)
        }

        .nav-action-count {
            margin-left: auto;
            min-width: 21px;
            height: 21px;
            padding: 0 6px;
            border-radius: 999px;
            background: var(--cc-green-soft);
            color: var(--cc-green);
            font-size: 10px;
            font-weight: 900;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1
        }

        .nav-action-count[hidden] {
            display: none !important
        }

        .orders-live-indicator {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #718078;
            font-size: 10px;
            font-weight: 700
        }

        .orders-live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #2c9b63;
            box-shadow: 0 0 0 3px #2c9b631b;
            display: inline-block
        }

        .admin-live-notice-stack {
            position: fixed;
            top: 88px;
            right: 22px;
            z-index: 2000;
            display: flex;
            flex-direction: column;
            gap: 9px;
            width: min(360px, calc(100vw - 28px));
            pointer-events: none
        }

        .admin-live-notice {
            pointer-events: auto;
            background: #fff;
            border: 1px solid #dfeae2;
            border-left: 4px solid #258354;
            border-radius: 13px;
            padding: 13px 14px;
            box-shadow: 0 12px 32px rgba(24, 55, 37, .16);
            display: flex;
            gap: 11px;
            align-items: flex-start;
            animation: adminNoticeIn .2s ease-out
        }

        .admin-live-notice-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: #eaf5ee;
            color: #1b754b;
            display: grid;
            place-items: center;
            flex: 0 0 32px
        }

        .admin-live-notice strong {
            display: block;
            color: #23392d;
            font-size: 12px
        }

        .admin-live-notice span {
            display: block;
            color: #7b887f;
            font-size: 10px;
            margin-top: 3px
        }

        .admin-live-notice a {
            font-size: 10px;
            font-weight: 800;
            color: #176b4b;
            text-decoration: none;
            display: inline-block;
            margin-top: 6px
        }

        .admin-live-notice button {
            margin-left: auto;
            border: 0;
            background: transparent;
            color: #96a198;
            padding: 0 2px;
            font-size: 16px
        }

        @keyframes adminNoticeIn {
            from {
                opacity: 0;
                transform: translateY(-7px)
            }

            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        .sidebar-bottom {
            margin-top: auto;
            padding: 18px 10px 0
        }

        .sidebar-note {
            border-radius: 13px;
            background: #f5f8f5;
            padding: 13px;
            color: #657169;
            font-size: 11px;
            line-height: 1.55
        }

        .sidebar-note strong {
            display: block;
            color: var(--cc-ink);
            font-size: 12px;
            margin-bottom: 3px
        }

        .main-wrap {
            margin-left: var(--cc-sidebar);
            min-height: 100vh
        }

        .topbar {
            height: 76px;
            background: #fff;
            border-bottom: 1px solid var(--cc-line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 34px;
            position: sticky;
            top: 0;
            z-index: 1020
        }

        .topbar-eyebrow {
            font-size: 11px;
            color: var(--cc-muted);
            margin-bottom: 2px
        }

        .topbar-title {
            font-family: 'Manrope', sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -.3px
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            background: var(--cc-green-soft);
            color: var(--cc-green);
            display: grid;
            place-items: center;
            font-weight: 800
        }

        .user-name {
            font-size: 12px;
            font-weight: 700
        }

        .user-role {
            font-size: 11px;
            color: var(--cc-muted)
        }

        .content-area {
            padding: 30px 34px 42px;
            max-width: 1600px;
            margin: 0 auto
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 18px;
            margin-bottom: 24px
        }

        .page-heading h1 {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.8px;
            margin: 0
        }

        .page-heading p {
            color: var(--cc-muted);
            margin: 6px 0 0
        }

        .btn-cc {
            background: var(--cc-green);
            border: 1px solid var(--cc-green);
            color: #fff;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 15px
        }

        .btn-cc:hover {
            background: var(--cc-green-dark);
            border-color: var(--cc-green-dark);
            color: #fff
        }

        .btn-cc-light {
            background: #fff;
            border: 1px solid var(--cc-line);
            color: #425148;
            font-weight: 700;
            border-radius: 10px;
            padding: 10px 14px
        }

        .btn-cc-light:hover {
            background: #f5f8f6;
            color: var(--cc-green)
        }

        .card {
            border: 1px solid var(--cc-line);
            border-radius: 15px;
            box-shadow: 0 3px 12px rgba(25, 55, 38, .035)
        }

        .card-header {
            background: #fff;
            border-bottom: 1px solid var(--cc-line);
            padding: 17px 20px;
            border-radius: 15px 15px 0 0 !important
        }

        .card-body {
            padding: 20px
        }

        .table {
            --bs-table-bg: transparent
        }

        .table thead th {
            font-size: 10px;
            letter-spacing: .7px;
            text-transform: uppercase;
            color: #89948d;
            font-weight: 700;
            border-bottom-color: var(--cc-line);
            white-space: nowrap
        }

        .table td {
            color: #4f5c54;
            border-bottom-color: #eef1ef;
            vertical-align: middle
        }

        .table tbody tr:last-child td {
            border-bottom: 0
        }

        .form-control,
        .form-select {
            border-color: #dfe6e1;
            border-radius: 9px;
            padding: 9px 12px
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #65a889;
            box-shadow: 0 0 0 .2rem #176b4b15
        }

        .badge-soft-success {
            background: #e8f5ed;
            color: #20744d
        }

        .badge-soft-warning {
            background: #fff4df;
            color: #956516
        }

        .badge-soft-danger {
            background: #fdeceb;
            color: #b43b36
        }

        .text-muted {
            color: var(--cc-muted) !important
        }

        .mobile-menu {
            display: none;
            border: 0;
            background: transparent;
            font-size: 22px;
            color: var(--cc-ink)
        }

        .sidebar-backdrop {
            display: none
        }

        @media(max-width:991.98px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .2s
            }

            .sidebar.open {
                transform: translateX(0)
            }

            .sidebar-backdrop.show {
                display: block;
                position: fixed;
                inset: 0;
                background: #101a1490;
                z-index: 1025
            }

            .main-wrap {
                margin-left: 0
            }

            .mobile-menu {
                display: inline-flex
            }

            .topbar {
                padding: 0 20px
            }

            .content-area {
                padding: 24px 20px 36px
            }
        }

        @media(max-width:575.98px) {
            .content-area {
                padding: 20px 14px 30px
            }

            .topbar {
                height: 66px;
                padding: 0 14px
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column
            }

            .page-heading h1 {
                font-size: 22px
            }

            .user-meta {
                display: none
            }
        }
    </style>
    @stack('styles')
    <style id="admin-collapsible-navigation">
        .sidebar-navigation {
            min-height: 0;
            overflow-y: auto;
            padding: 0 2px 12px;
            scrollbar-width: thin;
            scrollbar-color: #d5e1d8 transparent;
        }

        .sidebar-navigation .nav-label {
            padding: 11px 12px 7px;
        }

        .nav-group {
            margin: 4px 0;
        }

        .nav-group-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 11px;
            color: #536259;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
            list-style: none;
            user-select: none;
            transition: background .18s ease, color .18s ease;
        }

        .nav-group-toggle::-webkit-details-marker {
            display: none;
        }

        .nav-group-toggle:hover {
            background: #f4f7f5;
            color: var(--cc-green);
        }

        .nav-group-toggle.group-active {
            background: #f0f6f1;
            color: var(--cc-green-dark);
        }

        .nav-group-title {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .nav-group-title > i {
            width: 20px;
            text-align: center;
            color: #829087;
            font-size: 17px;
        }

        .nav-group-toggle.group-active .nav-group-title > i {
            color: var(--cc-green);
        }

        .nav-group-end {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 9px;
            flex: 0 0 auto;
        }

        .nav-group-action-count {
            min-width: 22px;
            height: 22px;
            padding: 0 7px;
            border-radius: 999px;
            background: var(--cc-green-soft);
            color: var(--cc-green);
            font-size: 10px;
            font-weight: 900;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 7px rgba(23, 107, 75, .16);
        }

        .nav-group-action-count[hidden] {
            display: none !important;
        }

        .nav-group-chevron {
            color: #96a39a;
            font-size: 12px;
            transition: transform .18s ease;
        }

        .nav-group[open] > .nav-group-toggle .nav-group-chevron {
            transform: rotate(180deg);
        }

        .nav-group-toggle:focus-visible {
            outline: 2px solid #5da47b;
            outline-offset: 2px;
        }

        .nav-group-items {
            margin: 3px 0 8px 18px;
            padding: 3px 0 3px 9px;
            border-left: 1px solid #e1ebe4;
            gap: 2px;
        }

        .nav-group-items a {
            padding: 9px 10px;
            gap: 10px;
            font-size: 12.5px;
        }

        .nav-group-items a i {
            font-size: 15px;
            width: 18px;
        }

        @media (prefers-reduced-motion: reduce) {
            .nav-group-toggle,
            .nav-group-chevron {
                transition: none;
            }
        }
    </style>
    <style id="admin-green-filter-theme">
        :root { --cc-bg: #edf4ef; --cc-green-soft: #e4f1e8; --cc-line: #dce9df; }
        body { background: #edf4ef; }
        .content-area { background: linear-gradient(145deg, rgba(228,241,232,.48), rgba(247,251,248,.76)); border-radius: 22px; }
        .content-area .card, .content-area .orders-panel, .content-area .panel {
            background-color: #fbfefc; border-color: #dce9df;
        }
        .content-area .card-header { background: #edf6ef; border-bottom-color: #dce9df; }
        .content-area .table thead th { background: #eaf4ed; color: #315d43; border-bottom-color: #d8e7dc; }
        .content-area .table tbody tr:hover { background: #f1f8f3; }
        .content-area form[method="GET"]:not(#ordersFilterForm),
        .content-area form[method="get"]:not(#ordersFilterForm) {
            padding: 15px 16px; margin-bottom: 16px; border: 1px solid #cfe2d4;
            border-radius: 15px; background: linear-gradient(135deg, #e8f4eb 0%, #f3faf5 100%);
            box-shadow: 0 6px 18px rgba(28, 91, 55, .055);
        }
        .content-area form[method="GET"]:not(#ordersFilterForm)::before,
        .content-area form[method="get"]:not(#ordersFilterForm)::before {
            content: "FILTERS & SEARCH"; display: block; width: 100%; flex: 0 0 100%;
            grid-column: 1 / -1; margin: 0 0 2px; color: #286344; font-size: 10px;
            font-weight: 900; letter-spacing: .12em; text-transform: uppercase;
        }
        .content-area form[method="GET"]:not(#ordersFilterForm) .form-control,
        .content-area form[method="GET"]:not(#ordersFilterForm) .form-select,
        .content-area form[method="get"]:not(#ordersFilterForm) .form-control,
        .content-area form[method="get"]:not(#ordersFilterForm) .form-select {
            background-color: #fff; border-color: #cfdfd3;
        }
        .content-area form[method="GET"]:not(#ordersFilterForm) label,
        .content-area form[method="get"]:not(#ordersFilterForm) label {
            color: #315b42; font-weight: 700;
        }
        .content-area .btn-outline-secondary { border-color: #bfd4c5; color: #42644f; }
        .content-area .btn-outline-secondary:hover { background: #e2f0e6; color: #174d32; }
        .content-area .table, .content-area .table-responsive { border-color: #dce9df; }
        @media (max-width: 575.98px) {
            .content-area form[method="GET"]:not(#ordersFilterForm),
            .content-area form[method="get"]:not(#ordersFilterForm) { padding: 12px; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('assets/css/form-validation.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/password-toggle.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/cc-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/cc-theme-interactions.css') }}">
    <style id="admin-sidebar-compact-mode">
        :root {
            --cc-sidebar-expanded: 258px;
            --cc-sidebar-compact: 76px;
        }

        .sidebar-collapse-toggle {
            width: 100%;
            min-height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: flex-start;
            gap: 10px;
            margin: -12px 0 17px;
            padding: 9px 12px;
            border: 1px solid var(--cc-theme-border);
            border-radius: 11px;
            background: var(--cc-theme-surface-muted);
            color: var(--cc-theme-text);
            font: inherit;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
            transition: background .18s ease, border-color .18s ease, color .18s ease;
        }

        .sidebar-collapse-toggle:hover {
            background: var(--cc-theme-hover);
            border-color: var(--cc-theme-green);
            color: var(--cc-theme-green);
        }

        .sidebar-collapse-toggle:focus-visible {
            outline: 2px solid var(--cc-theme-green);
            outline-offset: 3px;
        }

        .sidebar-collapse-toggle i {
            width: 20px;
            flex: 0 0 20px;
            text-align: center;
            font-size: 17px;
        }

        @media (min-width: 992px) {
            html[data-admin-sidebar="compact"] {
                --cc-sidebar: var(--cc-sidebar-compact);
            }

            .sidebar,
            .main-wrap {
                transition: width .22s ease, margin-left .22s ease, box-shadow .22s ease;
            }

            html[data-admin-sidebar="compact"] .sidebar {
                width: var(--cc-sidebar-compact) !important;
                padding: 24px 9px;
                overflow-x: hidden;
            }

            html[data-admin-sidebar="compact"] .main-wrap {
                margin-left: var(--cc-sidebar-compact) !important;
            }

            /* Hover or keyboard focus temporarily reveals the full navigation.
               The content margin stays compact, so the sidebar overlays instead of shifting the page. */
            html[data-admin-sidebar="compact"] .sidebar:hover,
            html[data-admin-sidebar="compact"] .sidebar:focus-within {
                width: var(--cc-sidebar-expanded) !important;
                padding: 24px 16px;
                overflow-x: visible;
                box-shadow: 12px 0 36px rgba(13, 35, 23, .16);
                z-index: 1045;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .brand {
                justify-content: center;
                gap: 0;
                padding: 2px 0 22px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .brand > span:last-child,
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-label,
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav a > span:not(.nav-action-count),
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-title > span,
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .sidebar-bottom {
                display: none !important;
            }

            /* Keep action counts visible as compact notification bubbles. The parent
               group count summarizes all pending work inside each collapsed group. */
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-toggle {
                position: relative;
                overflow: visible;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-end {
                position: absolute;
                inset: 0;
                display: block !important;
                pointer-events: none;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-action-count {
                position: absolute;
                top: -3px;
                right: -1px;
                z-index: 5;
                min-width: 20px;
                height: 20px;
                padding: 0 4px;
                border: 2px solid rgba(255, 255, 255, .96);
                border-radius: 999px;
                background: #dc3545;
                color: #fff;
                font-size: 9px;
                font-weight: 900;
                line-height: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 3px 9px rgba(120, 20, 30, .28);
                pointer-events: auto;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within)
            .nav-group-end > .nav-group-chevron,
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within)
            .nav-group-toggle > .nav-group-chevron {
                display: none !important;
            }

            /* Leaf action counts remain visible too when compact icon navigation is
               opened on touch-first devices. They sit on the upper-right of each icon. */
            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav a {
                position: relative;
                overflow: visible;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav a > .nav-action-count {
                position: absolute;
                top: -3px;
                right: -1px;
                z-index: 5;
                min-width: 19px;
                height: 19px;
                padding: 0 4px;
                margin: 0;
                border: 2px solid rgba(255, 255, 255, .96);
                border-radius: 999px;
                background: #dc3545;
                color: #fff;
                font-size: 9px;
                font-weight: 900;
                line-height: 1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 3px 9px rgba(120, 20, 30, .28);
                pointer-events: none;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .sidebar-collapse-toggle {
                justify-content: center;
                width: 48px;
                min-height: 42px;
                margin: -10px auto 16px;
                padding: 9px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .sidebar-collapse-toggle span {
                display: none;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .sidebar-collapse-toggle i {
                width: auto;
                flex-basis: auto;
                font-size: 19px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav {
                align-items: center;
                gap: 5px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav > a {
                justify-content: center;
                width: 48px;
                min-height: 44px;
                margin: 0 auto;
                padding: 10px;
                gap: 0;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .app-nav > a > i {
                width: auto;
                margin: 0;
                font-size: 19px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group {
                margin: 5px 0;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-toggle {
                justify-content: center;
                min-height: 44px;
                padding: 10px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-title {
                justify-content: center;
                gap: 0;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-title > i {
                width: auto;
                font-size: 19px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:hover):not(:focus-within) .nav-group-items {
                display: none !important;
            }
        }

        @media (max-width: 991.98px) {
            .sidebar-collapse-toggle {
                display: none !important;
            }
        }

        /* Touch-first wide tablets can still open a group and use its icon-only child links. */
        @media (min-width: 992px) and (hover: none) {
            html[data-admin-sidebar="compact"] .sidebar:not(:focus-within) .nav-group[open] > .nav-group-items {
                display: flex !important;
                margin: 2px auto 7px;
                padding: 3px 0;
                border-left: 0;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:focus-within) .nav-group[open] > .nav-group-items a {
                justify-content: center;
                width: 42px;
                min-height: 40px;
                margin: 0 auto;
                padding: 8px;
            }

            html[data-admin-sidebar="compact"] .sidebar:not(:focus-within) .nav-group[open] > .nav-group-items a > i {
                width: auto;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar,
            .main-wrap,
            .sidebar-collapse-toggle {
                transition: none !important;
            }
        }
    </style>
</head>

<body data-admin-updates-url="{{ route('admin.operations.updates') }}"
    data-admin-orders-url="{{ route('admin.orders.index') }}"
    data-admin-sound-user="{{ auth()->id() }}"
    data-last-website-order-id="{{ $adminLatestWebsiteOrderId ?? 0 }}">
    <div class="app-shell">
        <aside class="sidebar" id="appSidebar">
            <a href="{{ route('admin.dashboard') }}" class="brand">
                @if ($shopSettings?->logo && file_exists(public_path('uploads/' . $shopSettings->logo)))
                    <span class="brand-mark" style="background:#fff;box-shadow:none"><img
                            src="{{ asset('uploads/' . $shopSettings->logo) }}"
                            alt="{{ $shopSettings->shop_name }} logo"
                            style="width:42px;height:42px;object-fit:contain;border-radius:10px"></span>
                @else
                    <span class="brand-mark"><i class="bi bi-cup-hot-fill"></i></span>
                @endif
                <span><span class="brand-name d-block">{{ $shopSettings?->shop_name ?: 'SK Coffee' }}</span><span
                        class="brand-caption">Management workspace</span></span>
            </a>
            <button type="button" class="sidebar-collapse-toggle" id="sidebarCollapseButton"
                aria-controls="appSidebar" aria-pressed="false" aria-label="Collapse sidebar"
                title="Collapse sidebar">
                <i class="bi bi-layout-sidebar-inset" data-sidebar-collapse-icon aria-hidden="true"></i>
                <span data-sidebar-collapse-label>Collapse sidebar</span>
            </button>
            @php
                $catalogNavActive = request()->is('admin/product', 'admin/product/*', 'products*', 'admin/category*', 'categories*', 'admin/offer*');
                $customerNavActive = request()->is('admin/user*', 'admin/customer-service*', 'admin/reviews*');
                $salesNavActive = request()->is('admin/orders*', 'admin/olders*', 'admin/product-sales*', 'admin/order-corrections*', 'admin/pos-price-discount-audit*');
                $operationsNavActive = request()->is('admin/purchases*', 'admin/inventory*', 'admin/expense-income*', 'admin/reports*', 'admin/delivery*');
                $adminNavActive = request()->is('admin/supplier*', 'admin/meanleap/setting*', 'admin/backups*');
                // Parent navigation badges summarize the actionable child queues.
                $customerGroupActionCount = (int) ($adminActionCounts['enquiries'] ?? 0)
                    + (int) ($adminActionCounts['reviews'] ?? 0);
                $salesGroupActionCount = (int) ($adminActionCounts['orders'] ?? 0);
                $operationsGroupActionCount = (int) ($adminActionCounts['inventory'] ?? 0)
                    + (int) ($adminActionCounts['delivery'] ?? 0);
            @endphp

            <div class="sidebar-navigation">
                <div class="nav-label">Workspace</div>
                <nav class="app-nav">
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->is('admin') ? 'active' : '' }}"><i
                            class="bi bi-grid-1x2-fill"></i><span>Overview</span></a>
                    <a href="{{ route('pos.dashboard') }}" class="{{ request()->is('pos*') ? 'active' : '' }}"><i
                            class="bi bi-shop-window"></i><span>Point of Sale</span></a>
                </nav>

                <details class="nav-group" {{ $catalogNavActive ? 'open' : '' }}>
                    <summary class="nav-group-toggle {{ $catalogNavActive ? 'group-active' : '' }}">
                        <span class="nav-group-title"><i class="bi bi-grid"></i><span>Catalog management</span></span>
                        <i class="bi bi-chevron-down nav-group-chevron"></i>
                    </summary>
                    <nav class="app-nav nav-group-items">
                        <a href="{{ route('admin.product') }}"
                            class="{{ request()->is('admin/product', 'admin/product/*', 'products*') ? 'active' : '' }}"><i
                                class="bi bi-cup-straw"></i><span>Products</span></a>
                        <a href="{{ route('admin.category') }}"
                            class="{{ request()->is('admin/category*') || request()->is('categories*') ? 'active' : '' }}"><i
                                class="bi bi-collection"></i><span>Categories</span></a>
                        <a href="{{ route('offer.list') }}"
                            class="{{ request()->is('admin/offer*') ? 'active' : '' }}"><i
                                class="bi bi-tags"></i><span>Offers</span></a>
                    </nav>
                </details>

                <details class="nav-group" {{ $customerNavActive ? 'open' : '' }}>
                    <summary class="nav-group-toggle {{ $customerNavActive ? 'group-active' : '' }}">
                        <span class="nav-group-title"><i class="bi bi-people"></i><span>Customers &amp; support</span></span>
                        <span class="nav-group-end">
                            <span class="nav-group-action-count" data-action-group-count="customers"
                                title="{{ $customerGroupActionCount }} actions need attention"
                                @if ($customerGroupActionCount < 1) hidden @endif>{{ min(99, $customerGroupActionCount) }}{{ $customerGroupActionCount > 99 ? '+' : '' }}</span>
                            <i class="bi bi-chevron-down nav-group-chevron"></i>
                        </span>
                    </summary>
                    <nav class="app-nav nav-group-items">
                        <a href="{{ route('auth.list') }}"
                            class="{{ request()->is('admin/user*') ? 'active' : '' }}"><i
                                class="bi bi-person-vcard"></i><span>Customer accounts</span></a>
                        <a href="{{ route('admin.customer-service.index') }}"
                            class="{{ request()->is('admin/customer-service*') ? 'active' : '' }}"><i
                                class="bi bi-chat-square-text"></i><span>Customer enquiries</span><span class="nav-action-count"
                                data-action-count="enquiries" data-action-count-value="{{ (int) ($adminActionCounts['enquiries'] ?? 0) }}" title="Unread customer enquiries or replies"
                                @if (($adminActionCounts['enquiries'] ?? 0) < 1) hidden @endif>{{ min(99, $adminActionCounts['enquiries'] ?? 0) }}{{ ($adminActionCounts['enquiries'] ?? 0) > 99 ? '+' : '' }}</span></a>
                        <a href="{{ route('reviews.index') }}"
                            class="{{ request()->is('admin/reviews*') ? 'active' : '' }}"><i
                                class="bi bi-star"></i><span>Reviews</span><span class="nav-action-count"
                                data-action-count="reviews" data-action-count-value="{{ (int) ($adminActionCounts['reviews'] ?? 0) }}" title="Reviews awaiting approval"
                                @if (($adminActionCounts['reviews'] ?? 0) < 1) hidden @endif>{{ min(99, $adminActionCounts['reviews'] ?? 0) }}{{ ($adminActionCounts['reviews'] ?? 0) > 99 ? '+' : '' }}</span></a>
                    </nav>
                </details>

                <details class="nav-group" {{ $salesNavActive ? 'open' : '' }}>
                    <summary class="nav-group-toggle {{ $salesNavActive ? 'group-active' : '' }}">
                        <span class="nav-group-title"><i class="bi bi-receipt-cutoff"></i><span>Sales &amp; audit</span></span>
                        <span class="nav-group-end">
                            <span class="nav-group-action-count" data-action-group-count="sales"
                                title="{{ $salesGroupActionCount }} actions need attention"
                                @if ($salesGroupActionCount < 1) hidden @endif>{{ min(99, $salesGroupActionCount) }}{{ $salesGroupActionCount > 99 ? '+' : '' }}</span>
                            <i class="bi bi-chevron-down nav-group-chevron"></i>
                        </span>
                    </summary>
                    <nav class="app-nav nav-group-items">
                        <a href="{{ route('admin.orders.index') }}"
                            class="{{ request()->is('admin/orders*') || request()->is('admin/olders*') ? 'active' : '' }}"><i
                                class="bi bi-receipt"></i><span>Orders</span><span class="nav-action-count"
                                data-action-count="orders" data-action-count-value="{{ (int) ($adminActionCounts['orders'] ?? 0) }}" title="Orders waiting for review"
                                @if (($adminActionCounts['orders'] ?? 0) < 1) hidden @endif>{{ min(99, $adminActionCounts['orders'] ?? 0) }}{{ ($adminActionCounts['orders'] ?? 0) > 99 ? '+' : '' }}</span></a>
                        <a href="{{ route('admin.product-sales.index') }}"
                            class="{{ request()->is('admin/product-sales*') ? 'active' : '' }}"><i
                                class="bi bi-bar-chart-line"></i><span>Product sales</span></a>
                        <a href="{{ route('admin.order-corrections.index') }}"
                            class="{{ request()->is('admin/order-corrections*') ? 'active' : '' }}"><i
                                class="bi bi-journal-check"></i><span>Receipt corrections</span></a>
                        <a href="{{ route('admin.pos-price-discount-audit.index') }}"
                            class="{{ request()->is('admin/pos-price-discount-audit*') ? 'active' : '' }}"><i
                                class="bi bi-tags"></i><span>POS price &amp; discount audit</span></a>
                    </nav>
                </details>

                <details class="nav-group" {{ $operationsNavActive ? 'open' : '' }}>
                    <summary class="nav-group-toggle {{ $operationsNavActive ? 'group-active' : '' }}">
                        <span class="nav-group-title"><i class="bi bi-boxes"></i><span>Inventory &amp; operations</span></span>
                        <span class="nav-group-end">
                            <span class="nav-group-action-count" data-action-group-count="operations"
                                title="{{ $operationsGroupActionCount }} actions need attention"
                                @if ($operationsGroupActionCount < 1) hidden @endif>{{ min(99, $operationsGroupActionCount) }}{{ $operationsGroupActionCount > 99 ? '+' : '' }}</span>
                            <i class="bi bi-chevron-down nav-group-chevron"></i>
                        </span>
                    </summary>
                    <nav class="app-nav nav-group-items">
                        <a href="{{ route('purchase.index') }}"
                            class="{{ request()->is('admin/purchases*') ? 'active' : '' }}"><i
                                class="bi bi-cart-check"></i><span>Purchases</span></a>
                        <a href="{{ route('inventory.index') }}"
                            class="{{ request()->is('admin/inventory*') ? 'active' : '' }}"><i
                                class="bi bi-box-seam"></i><span>Inventory &amp; stock</span><span class="nav-action-count"
                                data-action-count="inventory" data-action-count-value="{{ (int) ($adminActionCounts['inventory'] ?? 0) }}" title="Active stock-tracked products out of stock"
                                @if (($adminActionCounts['inventory'] ?? 0) < 1) hidden @endif>{{ min(99, $adminActionCounts['inventory'] ?? 0) }}{{ ($adminActionCounts['inventory'] ?? 0) > 99 ? '+' : '' }}</span></a>
                        <a href="{{ route('expense_income.index') }}"
                            class="{{ request()->is('admin/expense-income*') ? 'active' : '' }}"><i
                                class="bi bi-cash-stack"></i><span>Sales &amp; expenses</span></a>
                        <a href="{{ route('delivery.index') }}"
                            class="{{ request()->is('admin/delivery*') ? 'active' : '' }}"><i
                                class="bi bi-truck"></i><span>Delivery</span><span class="nav-action-count"
                                data-action-count="delivery" data-action-count-value="{{ (int) ($adminActionCounts['delivery'] ?? 0) }}" title="Active deliveries"
                                @if (($adminActionCounts['delivery'] ?? 0) < 1) hidden @endif>{{ min(99, $adminActionCounts['delivery'] ?? 0) }}{{ ($adminActionCounts['delivery'] ?? 0) > 99 ? '+' : '' }}</span></a>
                        <a href="{{ route('reports.index') }}"
                            class="{{ request()->is('admin/reports*') ? 'active' : '' }}"><i
                                class="bi bi-graph-up-arrow"></i><span>Reports &amp; analytics</span></a>
                    </nav>
                </details>

                <details class="nav-group" {{ $adminNavActive ? 'open' : '' }}>
                    <summary class="nav-group-toggle {{ $adminNavActive ? 'group-active' : '' }}">
                        <span class="nav-group-title"><i class="bi bi-gear"></i><span>Administration</span></span>
                        <i class="bi bi-chevron-down nav-group-chevron"></i>
                    </summary>
                    <nav class="app-nav nav-group-items">
                        <a href="{{ route('supplier.list') }}"
                            class="{{ request()->is('admin/supplier*') ? 'active' : '' }}"><i
                                class="bi bi-truck-front"></i><span>Suppliers</span></a>
                        <a href="{{ route('setting.list') }}"
                            class="{{ request()->is('admin/meanleap/setting*') ? 'active' : '' }}"><i
                                class="bi bi-sliders"></i><span>Settings &amp; staff management</span></a>
                        <a href="{{ route('admin.backups.index') }}"
                            class="{{ request()->is('admin/backups*') ? 'active' : '' }}"><i
                                class="bi bi-database-lock"></i><span>Backups &amp; restore</span></a>
                    </nav>
                </details>
            </div>
            <div class="sidebar-bottom">
                <div class="sidebar-note"><strong><i class="bi bi-shield-check me-1"></i>Administrator
                        workspace</strong>Signed-in staff tools are protected by role-based access.</div>
            </div>
        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <div class="main-wrap">
            <header class="topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-menu" id="mobileMenuButton" aria-label="Open navigation"><i
                            class="bi bi-list"></i></button>
                    <div>
                        <div class="topbar-eyebrow">{{ $shopSettings?->shop_name ?: 'SK Coffee' }} · Store
                            operations</div>
                        <div class="topbar-title">@yield('topbar_title', 'Management overview')</div>
                    </div>
                </div>
                <div class="user-chip">
                    <div class="dropdown admin-order-sound-control">
                        <button class="btn btn-cc-light btn-sm dropdown-toggle" type="button" id="adminOrderSoundMenu"
                            data-bs-toggle="dropdown" aria-expanded="false" title="Order sound alerts">
                            <i class="bi bi-volume-mute" data-order-sound-icon aria-hidden="true"></i>
                            <span class="d-none d-md-inline" data-order-sound-button-label>Sound off</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3 shadow border-0" aria-labelledby="adminOrderSoundMenu"
                            style="width:min(290px,calc(100vw - 28px));border-radius:14px">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <strong class="small">Order sound alerts</strong>
                                <span class="badge text-bg-light" data-order-sound-state>Muted</span>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="adminOrderSoundEnabled">
                                <label class="form-check-label small" for="adminOrderSoundEnabled">Enable sound for new website orders</label>
                            </div>
                            <label for="adminOrderSoundVolume" class="form-label small fw-semibold mb-1">Volume</label>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-volume-down text-muted" aria-hidden="true"></i>
                                <input type="range" class="form-range mb-0" min="0" max="100" step="5" value="65"
                                    id="adminOrderSoundVolume" aria-label="Order notification volume">
                                <span class="small text-muted" style="min-width:34px;text-align:right" data-order-sound-volume-label>65%</span>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success w-100" id="adminOrderSoundTest">
                                <i class="bi bi-play-fill me-1" aria-hidden="true"></i>Test sound
                            </button>
                            <div class="small text-muted mt-2" id="adminOrderSoundStatus" role="status" aria-live="polite">
                                Sound is off. Enable it to hear new website orders.
                            </div>
                        </div>
                    </div>
                    @include('partials.theme-switcher')
                    @include('partials.language-switcher')
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</div>
                    <div class="user-meta">
                        <div class="user-name">{{ auth()->user()->name ?? 'Administrator' }}</div>
                        <div class="user-role">Administrator</div>
                    </div>
                    <form method="POST" action="{{ route('process_logout') }}" class="ms-2">
                        @csrf
                        <button type="submit" class="btn btn-cc-light btn-sm" title="Sign out"><i
                                class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Sign
                                out</span></button>
                    </form>
                </div>
            </header>

            <main class="content-area">
                @unless (request()->routeIs('admin.backups.*'))
                    @if (session('success') || session('success_login') || session('update_success') || session('delete_success'))
                        <div class="alert alert-success alert-dismissible fade show border-0" role="alert">
                            <i
                                class="bi bi-check-circle-fill me-2"></i>{{ session('success') ?? (session('success_login') ?? (session('update_success') ?? session('delete_success'))) }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"
                                aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show border-0" role="alert">
                            <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"
                                aria-label="Close"></button>
                        </div>
                    @endif
                @endunless
                @yield('content')
            </main>
            <footer class="px-4 pb-4 text-center text-muted small">
                <div>{{ $shopSettings?->shop_name ?: 'SK Coffee' }} Management System <span
                        class="mx-1">·</span> Graduation Demonstration</div>
                @if ($shopSettings?->address || $shopSettings?->tel)
                    <div class="mt-1">{{ $shopSettings?->address }}@if ($shopSettings?->address && $shopSettings?->tel)
                            <span class="mx-2">·</span>
                        @endif{{ $shopSettings?->tel }}</div>
                @endif
            </footer>
        </div>
    </div>
    <div class="admin-live-notice-stack" id="adminLiveNoticeStack" aria-live="polite" aria-atomic="false"></div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script>
        if (window.jQuery) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                }
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/vendors/chart.js/Chart.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin-order-sound-alert.js') }}"></script>
    <script>
        window.confirmDelete = (url, name = 'this record') => {
            if (typeof Swal === 'undefined') {
                if (window.confirm(`Delete ${name}?`)) window.location.href = url;
                return;
            }
            Swal.fire({
                title: 'Delete this record?',
                text: `You are about to delete ${name}.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#b83d38',
                cancelButtonColor: '#7b887f',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Keep it'
            }).then(result => {
                if (result.isConfirmed) window.location.href = url;
            });
        };
    </script>
    <script>
        (() => {
            const root = document.documentElement;
            const sidebar = document.getElementById('appSidebar');
            const toggle = document.getElementById('sidebarCollapseButton');
            const toggleIcon = toggle?.querySelector('[data-sidebar-collapse-icon]');
            const toggleLabel = toggle?.querySelector('[data-sidebar-collapse-label]');
            const storageKey = 'cc-admin-sidebar-mode';

            const isCompact = () => root.getAttribute('data-admin-sidebar') === 'compact';
            const applyMode = (compact, persist = true) => {
                root.setAttribute('data-admin-sidebar', compact ? 'compact' : 'expanded');
                if (toggle) {
                    const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
                    toggle.setAttribute('aria-pressed', compact ? 'true' : 'false');
                    toggle.setAttribute('aria-label', label);
                    toggle.title = label;
                }
                if (toggleLabel) toggleLabel.textContent = compact ? 'Expand sidebar' : 'Collapse sidebar';
                if (toggleIcon) {
                    toggleIcon.classList.toggle('bi-layout-sidebar', compact);
                    toggleIcon.classList.toggle('bi-layout-sidebar-inset', !compact);
                }
                if (persist) {
                    try { window.localStorage.setItem(storageKey, compact ? 'compact' : 'expanded'); }
                    catch (error) { /* The current-page preference still works without storage. */ }
                }
            };

            let initialCompact = root.getAttribute('data-admin-sidebar') === 'compact';
            try { initialCompact = window.localStorage.getItem(storageKey) === 'compact'; }
            catch (error) { /* Keep the state applied by the head bootstrap. */ }
            applyMode(initialCompact, false);

            toggle?.addEventListener('click', () => applyMode(!isCompact()));

            /* Native tooltips remain available for icon-only navigation. */
            sidebar?.querySelectorAll('.app-nav a, .nav-group-toggle').forEach((item) => {
                const labelNode = item.matches('a')
                    ? item.querySelector(':scope > span:not(.nav-action-count)')
                    : item.querySelector('.nav-group-title > span');
                const label = (labelNode?.textContent || item.textContent || '').replace(/\s+/g, ' ').trim();
                if (label && !item.hasAttribute('title')) item.setAttribute('title', label);
            });
        })();
    </script>
    <script>
        (() => {
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const button = document.getElementById('mobileMenuButton');
            const close = () => {
                sidebar?.classList.remove('open');
                backdrop?.classList.remove('show');
            };
            button?.addEventListener('click', () => {
                sidebar?.classList.toggle('open');
                backdrop?.classList.toggle('show');
            });
            backdrop?.addEventListener('click', close);
        })();
    </script>
    <script>
        (() => {
            const body = document.body;
            const endpoint = body.dataset.adminUpdatesUrl;
            if (!endpoint) return;

            let sinceOrderId = Number(body.dataset.lastWebsiteOrderId || 0);
            let polling = false;
            const stack = document.getElementById('adminLiveNoticeStack');

            const actionGroupSources = {
                customers: ['enquiries', 'reviews'],
                sales: ['orders'],
                operations: ['inventory', 'delivery']
            };

            const refreshActionGroupBadges = () => {
                Object.entries(actionGroupSources).forEach(([group, sourceKeys]) => {
                    const total = sourceKeys.reduce((sum, key) => {
                        const sourceBadge = document.querySelector(`[data-action-count="${key}"]`);
                        return sum + Math.max(0, Number(sourceBadge?.dataset.actionCountValue || 0));
                    }, 0);
                    const groupBadge = document.querySelector(`[data-action-group-count="${group}"]`);
                    if (!groupBadge) return;

                    groupBadge.textContent = total > 99 ? '99+' : String(total);
                    groupBadge.hidden = total < 1;
                    groupBadge.title = `${total} action${total === 1 ? '' : 's'} need attention`;
                });
            };

            window.CoffeeCornerAdminApplyCounts = (counts = {}) => {
                Object.entries(counts).forEach(([key, value]) => {
                    const count = Math.max(0, Number(value || 0));
                    document.querySelectorAll(`[data-action-count="${key}"]`).forEach((badge) => {
                        badge.dataset.actionCountValue = String(count);
                        badge.textContent = count > 99 ? '99+' : String(count);
                        badge.hidden = count < 1;
                        const link = badge.closest('a');
                        if (link) link.setAttribute('aria-label',
                            `${key}: ${count} items need attention`);
                    });
                });
                refreshActionGroupBadges();
            };

            const showOrderNotice = (order) => {
                if (!stack) return;
                const notice = document.createElement('div');
                notice.className = 'admin-live-notice';

                const icon = document.createElement('div');
                icon.className = 'admin-live-notice-icon';
                icon.innerHTML = '<i class="bi bi-bag-check-fill"></i>';

                const content = document.createElement('div');
                content.className = 'flex-grow-1';
                const title = document.createElement('strong');
                title.textContent = `New website order #${order.order_id}`;
                const detail = document.createElement('span');
                detail.textContent =
                    `${order.customer || 'Website customer'} · $${Number(order.total || 0).toFixed(2)} · ${order.payment_status || 'Unpaid'}`;
                const link = document.createElement('a');
                link.href = body.dataset.adminOrdersUrl || '/admin/orders';
                link.textContent = 'Open Orders';
                content.append(title, detail, link);

                const close = document.createElement('button');
                close.type = 'button';
                close.setAttribute('aria-label', 'Dismiss notification');
                close.innerHTML = '&times;';
                close.addEventListener('click', () => notice.remove());

                notice.append(icon, content, close);
                stack.prepend(notice);
                while (stack.children.length > 4) stack.lastElementChild.remove();
                window.setTimeout(() => notice.remove(), 14000);
            };

            const poll = async () => {
                if (polling || document.visibilityState !== 'visible') return;
                polling = true;
                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('since_order_id', String(sinceOrderId));
                    url.searchParams.set('_poll', String(Date.now()));
                    const response = await fetch(url.toString(), {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    const payload = await response.json();
                    if (!payload.success) return;

                    window.CoffeeCornerAdminApplyCounts(payload.counts || {});
                    const arrivals = Array.isArray(payload.new_orders) ? payload.new_orders : [];
                    arrivals.forEach(showOrderNotice);
                    if (arrivals.length > 0) {
                        window.CoffeeCornerPlayNewOrderSound?.();
                    }
                    sinceOrderId = Number(payload.next_since_order_id ?? payload.latest_website_order_id ??
                        sinceOrderId);
                } catch (error) {
                    // The database remains the source of truth. The next poll retries automatically.
                } finally {
                    polling = false;
                }
            };

            window.setTimeout(poll, 1800);
            window.setInterval(poll, 10000);
        })();
    </script>
    @yield('scripts')
    <script>
        window.CoffeeCornerValidationErrors = @json($errors->toArray());
    </script>
    <script src="{{ asset('assets/js/form-validation.js') }}"></script>
    <script src="{{ asset('assets/js/password-toggle.js') }}"></script>
    <script src="{{ asset('assets/js/cc-theme.js') }}"></script>
</body>

</html>
