@php
    $siteName = \App\Models\Setting::get('site_name', 'LaravelBlog');
    $siteLogo = \App\Models\Setting::getLogoUrl();
    $siteFavicon = \App\Models\Setting::getFaviconUrl();
@endphp
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="text-scale" content="scale">
    <script>
      (function () {
        var t = null;
        try { t = localStorage.getItem('theme'); } catch (e) {}
        if (t !== 'light' && t !== 'dark') {
          t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-bs-theme', t);
        document.documentElement.style.colorScheme = t;
      })();
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - Admin Panel</title>
    @if($siteFavicon)
        <link rel="icon" href="{{ $siteFavicon }}">
        <link rel="shortcut icon" href="{{ $siteFavicon }}">
        <link rel="apple-touch-icon" href="{{ $siteFavicon }}">
    @endif

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&family=Google+Sans+Text:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/trending-seo.css') }}">

    <style>
        :root {
            --font-main: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-cyber: 'Google Sans', 'Google Sans Text', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
            --bs-font-sans-serif: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-family: var(--font-main);
            --bs-font-monospace: 'JetBrains Mono', monospace;
            --bs-body-font-size: 0.875rem;
            --color-primary: #a3e635;
            --color-dark: #12210e;
            --color-surface: #f5faee;
            --color-accent: #65a30d;
            --color-highlight: #ffffff;
            --bs-primary: #65a30d;
            --bs-primary-rgb: 101, 163, 13;
            --bs-secondary: #12210e;
            --bs-secondary-rgb: 18, 33, 14;
            --bs-success: #65a30d;
            --bs-success-rgb: 101, 163, 13;
            --bs-info: #a3e635;
            --bs-info-rgb: 163, 230, 53;
            --bs-warning: #65a30d;
            --bs-warning-rgb: 101, 163, 13;
            --bs-danger: #12210e;
            --bs-danger-rgb: 18, 33, 14;
            --bs-link-color: #12210e;
            --bs-link-hover-color: #65a30d;
            --sidebar-width: 248px;
            --gradient-primary: linear-gradient(135deg, #12210e 0%, #65a30d 100%);
            --gradient-sunset: linear-gradient(135deg, #12210e 0%, #65a30d 100%);
            --gradient-emerald: linear-gradient(135deg, #65a30d 0%, #a3e635 100%);
            color-scheme: light dark;
            accent-color: #65a30d;
        }
        [data-bs-theme="light"] {
            --bs-body-bg: #ffffff;
            --bs-body-bg-rgb: 255, 255, 255;
            --bs-secondary-bg: #f5faee;
            --bs-tertiary-bg: #f5faee;
            --bs-tertiary-bg-rgb: 245, 250, 238;
            --bs-body-color: #12210e;
            --bs-emphasis-color: #12210e;
            --bs-secondary-color: rgba(18, 33, 14, 0.72);
            --bs-border-color: rgba(18, 33, 14, 0.16);
            --bs-border-color-rgb: 18, 33, 14;
            --bs-link-color: #12210e;
            --bs-link-hover-color: #65a30d;
        }
        [data-bs-theme="dark"] {
            --bs-body-bg: #12210e;
            --bs-body-bg-rgb: 18, 33, 14;
            --bs-secondary-bg: rgba(163, 230, 53, 0.10);
            --bs-tertiary-bg: #12210e;
            --bs-tertiary-bg-rgb: 18, 33, 14;
            --bs-body-color: #ffffff;
            --bs-emphasis-color: #ffffff;
            --bs-secondary-color: #f5faee;
            --bs-border-color: rgba(163, 230, 53, 0.28);
            --bs-border-color-rgb: 163, 230, 53;
            --bs-link-color: #a3e635;
            --bs-link-hover-color: #ffffff;
            accent-color: #a3e635;
        }
        html, body {
            font-family: var(--font-main);
            background-color: var(--bs-tertiary-bg);
            min-height: 100dvh;
            overflow-x: hidden;
        }
        body {
            font-size: 0.875rem;
            line-height: 1.5;
        }
        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6,
        .navbar, .navbar-brand, .nav-link, .dropdown-menu, .dropdown-item, .dropdown-header,
        form, label, input, textarea, select, button,
        .form-control, .form-select, .form-label, .form-check-label, .input-group-text,
        table, thead, tbody, tfoot, tr, th, td, .table,
        .card, .card-header, .card-body, .card-footer, .card-title, .card-subtitle, .card-text,
        footer, .footer,
        #sidebar, .sidebar-brand, .sidebar-nav, .nav-item-header, .sidebar-link,
        .stat-card, .admin-topbar, .btn, .badge, .breadcrumb, .alert {
            font-family: var(--font-main);
        }
        .font-cyber {
            font-family: var(--font-cyber);
        }
        .font-mono, .font-monospace, code, pre, kbd, samp {
            font-family: var(--font-mono) !important;
        }
        p, .nav-link, .dropdown-item, .card-text, .form-control, .form-select, .sidebar-link, table, th, td, footer, .footer {
            font-size: 1rem;
        }
        .top-gradient-bar {
            height: 3px;
            background: linear-gradient(90deg, #12210e, #65a30d, #a3e635, #f5faee, #65a30d, #12210e);
            background-size: 200% 100%;
            animation: gradientMove 6s linear infinite;
        }
        @keyframes gradientMove {
            0% { background-position: 0% 0%; }
            100% { background-position: 200% 0%; }
        }
        .text-gradient {
            color: #12210e;
            background: linear-gradient(135deg, #12210e 0%, #65a30d 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }
        [data-bs-theme="dark"] .text-gradient {
            color: #a3e635;
            background: linear-gradient(135deg, #a3e635 0%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .btn-gradient {
            background: #65a30d;
            color: #ffffff !important;
            border: 1px solid #65a30d;
            border-radius: 10px;
            font-weight: 600;
            padding: 0.5rem 1.25rem;
            transition: all 0.25s ease;
            box-shadow: 0 4px 12px rgba(18, 33, 14, 0.16);
        }
        .btn-gradient:hover {
            background: #12210e;
            border-color: #a3e635;
            color: #a3e635 !important;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(18, 33, 14, 0.25);
        }
        #sidebar {
            width: var(--sidebar-width);
            max-width: 100vw;
            height: 100vh;
            max-height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            background-color: #12210e;
            color: #f5faee;
            border-right: 2px solid #65a30d;
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            scrollbar-width: thin;
            scrollbar-color: #65a30d #12210e;
        }
        #sidebar::-webkit-scrollbar {
            width: 4px;
        }
        #sidebar::-webkit-scrollbar-thumb {
            background: #65a30d;
            border-radius: 4px;
        }
        #sidebar::-webkit-scrollbar-thumb:hover {
            background: #a3e635;
        }
        #main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background-color: var(--bs-tertiary-bg);
            color: var(--bs-body-color);
            position: relative;
            z-index: 1;
        }
        .sidebar-brand {
            padding: 1.15rem 1.25rem;
            font-size: 1.2rem;
            font-weight: 800;
            border-bottom: 1px solid rgba(163, 230, 53, 0.25);
            display: flex;
            align-items: center;
            text-decoration: none;
            position: sticky;
            top: 0;
            background-color: #12210e;
            color: #ffffff !important;
            z-index: 10;
        }
        .sidebar-brand .text-gradient,
        .sidebar-brand .text-body {
            color: #ffffff !important;
            background: none !important;
            -webkit-text-fill-color: #ffffff !important;
        }
        .sidebar-nav {
            padding: 0.5rem 0 3.5rem 0;
            list-style: none;
            margin: 0;
        }
        .nav-item-header {
            padding: 0.85rem 1.25rem 0.3rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            color: #a3e635 !important;
        }
        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 0.55rem 1.15rem;
            color: #f5faee !important;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s ease;
            position: relative;
        }
        .sidebar-link i {
            font-size: 1.1rem;
            margin-right: 0.75rem;
            width: 22px;
            flex-shrink: 0;
            text-align: center;
            color: #a3e635 !important;
            background: none !important;
            -webkit-text-fill-color: #a3e635 !important;
            transition: transform 0.2s ease, color 0.2s ease;
        }
        .sidebar-link:hover {
            color: #ffffff !important;
            background-color: #65a30d !important;
            transform: translateX(3px);
        }
        .sidebar-link:hover i {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
            transform: scale(1.1);
        }
        .sidebar-link.active {
            color: #12210e !important;
            font-weight: 700;
            background-color: #a3e635 !important;
            border-right: 4px solid #ffffff;
        }
        .sidebar-link.active i {
            color: #12210e !important;
            -webkit-text-fill-color: #12210e !important;
        }
        #sidebar .badge {
            background-color: #65a30d !important;
            color: #ffffff !important;
            border-color: #a3e635 !important;
        }
        .sidebar-profile-card {
            background-color: rgba(163, 230, 53, 0.10) !important;
            border: 1px solid rgba(163, 230, 53, 0.30) !important;
            color: #ffffff !important;
        }
        .sidebar-profile-card .text-body {
            color: #ffffff !important;
        }
        .admin-topbar {
            background-color: #ffffff;
            color: #12210e;
            border-bottom: 2px solid rgba(101, 163, 13, 0.35);
            padding: 0.7rem 1.35rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        [data-bs-theme="dark"] .admin-topbar {
            background-color: #12210e;
            color: #ffffff;
            border-bottom: 2px solid #65a30d;
        }
        .stat-card {
            border: 1.5px solid rgba(101, 163, 13, 0.28) !important;
            border-radius: 14px;
            background-color: #ffffff;
            color: #12210e;
            padding: 1.125rem;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        [data-bs-theme="dark"] .stat-card {
            background-color: rgba(163, 230, 53, 0.08);
            border-color: rgba(163, 230, 53, 0.28) !important;
            color: #ffffff;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            border-color: #65a30d !important;
            box-shadow: 0 10px 24px rgba(18, 33, 14, 0.12);
        }
        .stat-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background-color: #a3e635 !important;
            color: #12210e !important;
            transition: transform 0.25s ease;
        }
        .stat-card:hover .stat-icon-box {
            transform: scale(1.1) rotate(5deg);
        }
        @media (max-width: 991.98px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            #sidebar.show {
                margin-left: 0;
                box-shadow: 0 0 30px rgba(0, 0, 0, 0.35);
            }
            #main-content {
                margin-left: 0;
            }
            .admin-topbar {
                padding: 0.75rem 1rem;
            }
        }
        @media (max-width: 575.98px) {
            .admin-topbar h5 {
                max-width: 165px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
        }
    </style>
    @stack('styles')
    <style id="admin-typography-enforcer">
        :root {
            --font-main: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-cyber: 'Google Sans', 'Google Sans Text', sans-serif;
            --font-mono: 'JetBrains Mono', monospace;
            --bs-font-sans-serif: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-family: var(--font-main);
            --bs-font-monospace: 'JetBrains Mono', monospace;
        }
        body {
            font-family: var(--font-main);
            font-size: 0.875rem;
            line-height: 1.5;
        }
        .bi,
        [class^="bi-"],
        [class*=" bi-"] {
            font-family: "bootstrap-icons" !important;
        }
        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6,
        .navbar, .navbar-brand, .nav-link, .dropdown-menu, .dropdown-item, .dropdown-header,
        form, label, input, textarea, select, button,
        .form-control, .form-select, .form-label, .form-check-label, .input-group-text,
        table, thead, tbody, tfoot, tr, th, td, .table,
        .card, .card-header, .card-body, .card-footer, .card-title, .card-subtitle, .card-text,
        footer, .footer,
        #sidebar, .sidebar-brand, .sidebar-nav, .nav-item-header, .sidebar-link,
        .stat-card, .admin-topbar, .btn, .badge, .breadcrumb, .alert {
            font-family: var(--font-main);
        }
        .nav-item-header {
            font-size: 0.72rem;
            padding: 0.75rem 1.15rem 0.25rem;
        }
        .sidebar-link {
            font-size: 0.875rem;
            padding: 0.52rem 1.15rem;
        }
        .stat-card {
            padding: 1.125rem;
            border-radius: 12px;
        }
        .stat-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            font-size: 1.25rem;
        }
        .admin-topbar {
            padding: 0.7rem 1.35rem;
        }
        small, .small {
            font-size: 0.8125rem;
        }
        .font-cyber {
            font-family: var(--font-cyber);
        }
        .font-mono, .font-monospace, code, pre, kbd, samp, .code-editor-area {
            font-family: var(--font-mono) !important;
        }
        .badge {
            font-size: 0.72rem;
            white-space: normal;
            max-width: 100%;
            line-height: 1.25;
        }
        .btn {
            font-size: 0.875rem;
        }
        .btn-sm {
            font-size: 0.8125rem;
        }
        .form-control, .form-select {
            font-size: 0.875rem;
        }
        .form-control-sm, .form-select-sm {
            font-size: 0.8125rem;
        }

        /* Admin Theme (#a3e635, #12210e, #f5faee, #65a30d, #ffffff) */
        .bg-body {
            background-color: #ffffff !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .bg-body {
            background-color: rgba(163, 230, 53, 0.07) !important;
            color: #ffffff !important;
        }
        .bg-body-tertiary, .bg-light {
            background-color: #f5faee !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .bg-body-tertiary,
        [data-bs-theme="dark"] .bg-light {
            background-color: rgba(163, 230, 53, 0.12) !important;
            color: #f5faee !important;
        }
        .card {
            background-color: #ffffff !important;
            border: 1.5px solid rgba(101, 163, 13, 0.26) !important;
            color: #12210e !important;
            box-shadow: 0 6px 18px rgba(18, 33, 14, 0.06) !important;
        }
        [data-bs-theme="dark"] .card {
            background-color: rgba(163, 230, 53, 0.07) !important;
            border: 1.5px solid rgba(163, 230, 53, 0.24) !important;
            color: #ffffff !important;
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.28) !important;
        }
        /* Always crisp Pure White background for Google SERP Preview boxes in both Light & Dark mode */
        .serp-preview-white,
        [data-bs-theme="dark"] .serp-preview-white {
            background-color: #ffffff !important;
            color: #202124 !important;
            border: 1px solid #dadce0 !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
        }
        .serp-preview-white .serp-url-host {
            color: #202124 !important;
        }
        .serp-preview-white .serp-url-prefix {
            color: #4d5156 !important;
        }
        .serp-preview-white .serp-title-link {
            color: #1a0dab !important;
        }
        .serp-preview-white .serp-desc-text {
            color: #4d5156 !important;
        }
        .card-header, .card-footer {
            background-color: #f5faee !important;
            border-color: rgba(101, 163, 13, 0.24) !important;
        }
        [data-bs-theme="dark"] .card-header,
        [data-bs-theme="dark"] .card-footer {
            background-color: rgba(163, 230, 53, 0.12) !important;
            border-color: rgba(163, 230, 53, 0.24) !important;
        }
        .text-primary, .text-success, .text-info {
            color: #65a30d !important;
        }
        [data-bs-theme="dark"] .text-primary,
        [data-bs-theme="dark"] .text-success,
        [data-bs-theme="dark"] .text-info {
            color: #a3e635 !important;
        }
        .text-warning, .text-danger, .text-purple, .text-secondary, .text-muted, .text-body-secondary {
            color: rgba(18, 33, 14, 0.72) !important;
        }
        [data-bs-theme="dark"] .text-warning,
        [data-bs-theme="dark"] .text-danger,
        [data-bs-theme="dark"] .text-purple,
        [data-bs-theme="dark"] .text-secondary,
        [data-bs-theme="dark"] .text-muted,
        [data-bs-theme="dark"] .text-body-secondary {
            color: #f5faee !important;
        }
        .btn-primary, .btn-success, .btn-dark {
            background-color: #12210e !important;
            border-color: #12210e !important;
            color: #ffffff !important;
        }
        .btn-primary:hover, .btn-success:hover, .btn-dark:hover,
        .btn-primary:focus, .btn-success:focus, .btn-dark:focus {
            background-color: #65a30d !important;
            border-color: #65a30d !important;
            color: #ffffff !important;
        }
        [data-bs-theme="dark"] .btn-primary,
        [data-bs-theme="dark"] .btn-success {
            background-color: #a3e635 !important;
            border-color: #a3e635 !important;
            color: #12210e !important;
            font-weight: 600;
        }
        [data-bs-theme="dark"] .btn-primary:hover,
        [data-bs-theme="dark"] .btn-success:hover {
            background-color: #65a30d !important;
            border-color: #a3e635 !important;
            color: #ffffff !important;
        }
        .btn-secondary, .btn-info, .btn-warning, .btn-danger, .btn-light {
            background-color: #65a30d !important;
            border-color: #65a30d !important;
            color: #ffffff !important;
        }
        .btn-secondary:hover, .btn-info:hover, .btn-warning:hover, .btn-danger:hover, .btn-light:hover {
            background-color: #12210e !important;
            border-color: #12210e !important;
            color: #a3e635 !important;
        }
        .btn-outline-primary, .btn-outline-secondary, .btn-outline-success,
        .btn-outline-info, .btn-outline-warning, .btn-outline-danger {
            background-color: #ffffff !important;
            border: 1.5px solid #65a30d !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .btn-outline-primary,
        [data-bs-theme="dark"] .btn-outline-secondary,
        [data-bs-theme="dark"] .btn-outline-success,
        [data-bs-theme="dark"] .btn-outline-info,
        [data-bs-theme="dark"] .btn-outline-warning,
        [data-bs-theme="dark"] .btn-outline-danger {
            background-color: transparent !important;
            border-color: #a3e635 !important;
            color: #f5faee !important;
        }
        .btn-outline-primary:hover, .btn-outline-secondary:hover, .btn-outline-success:hover,
        .btn-outline-info:hover, .btn-outline-warning:hover, .btn-outline-danger:hover,
        .btn-outline-primary.active, .filter-btn.active {
            background-color: #65a30d !important;
            border-color: #65a30d !important;
            color: #ffffff !important;
        }
        .bg-primary, .bg-success, .bg-info, .bg-warning, .bg-danger, .bg-secondary {
            background-color: #65a30d !important;
            color: #ffffff !important;
        }
        .bg-primary-subtle, .bg-success-subtle, .bg-info-subtle,
        .bg-warning-subtle, .bg-danger-subtle, .bg-secondary-subtle, .bg-purple-subtle {
            background-color: #f5faee !important;
            color: #12210e !important;
            border-color: #a3e635 !important;
        }
        [data-bs-theme="dark"] .bg-primary-subtle,
        [data-bs-theme="dark"] .bg-success-subtle,
        [data-bs-theme="dark"] .bg-info-subtle,
        [data-bs-theme="dark"] .bg-warning-subtle,
        [data-bs-theme="dark"] .bg-danger-subtle,
        [data-bs-theme="dark"] .bg-secondary-subtle,
        [data-bs-theme="dark"] .bg-purple-subtle {
            background-color: rgba(163, 230, 53, 0.16) !important;
            color: #a3e635 !important;
            border-color: #65a30d !important;
        }
        .progress {
            background-color: #f5faee !important;
            border: 1px solid rgba(101, 163, 13, 0.25);
        }
        .progress-bar {
            background-color: #65a30d !important;
        }
        [data-bs-theme="dark"] .progress-bar {
            background-color: #a3e635 !important;
        }
        .form-control, .form-select, .input-group-text {
            background-color: #ffffff !important;
            border: 1.5px solid rgba(101, 163, 13, 0.35) !important;
            color: #12210e !important;
        }
        .form-control:focus, .form-select:focus {
            border-color: #65a30d !important;
            box-shadow: 0 0 0 0.2rem rgba(163, 230, 53, 0.35) !important;
        }
        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select,
        [data-bs-theme="dark"] .input-group-text {
            background-color: #12210e !important;
            border-color: rgba(163, 230, 53, 0.38) !important;
            color: #ffffff !important;
        }
        [data-bs-theme="dark"] .form-control::placeholder {
            color: rgba(245, 250, 238, 0.55) !important;
        }
        [data-bs-theme="dark"] .form-control:focus,
        [data-bs-theme="dark"] .form-select:focus {
            border-color: #a3e635 !important;
            box-shadow: 0 0 0 0.2rem rgba(163, 230, 53, 0.28) !important;
        }
        .form-check-input:checked {
            background-color: #65a30d !important;
            border-color: #12210e !important;
        }
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: #12210e;
            --bs-table-border-color: rgba(101, 163, 13, 0.25);
            --bs-table-striped-bg: #f5faee;
            --bs-table-hover-bg: rgba(163, 230, 53, 0.16);
        }
        [data-bs-theme="dark"] .table {
            --bs-table-color: #ffffff;
            --bs-table-border-color: rgba(163, 230, 53, 0.22);
            --bs-table-striped-bg: rgba(163, 230, 53, 0.06);
            --bs-table-hover-bg: rgba(163, 230, 53, 0.14);
        }
        .table thead th {
            background-color: #12210e !important;
            color: #ffffff !important;
            border-bottom: 2px solid #a3e635 !important;
        }
        [data-bs-theme="dark"] .table thead th {
            background-color: rgba(163, 230, 53, 0.18) !important;
            color: #a3e635 !important;
            border-bottom: 2px solid #65a30d !important;
        }
        .alert {
            background-color: #f5faee !important;
            border: 1.5px solid #65a30d !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .alert {
            background-color: rgba(163, 230, 53, 0.14) !important;
            border-color: #a3e635 !important;
            color: #ffffff !important;
        }
        .dropdown-menu, .modal-content {
            background-color: #ffffff !important;
            border: 1.5px solid rgba(101, 163, 13, 0.35) !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .dropdown-menu,
        [data-bs-theme="dark"] .modal-content {
            background-color: #12210e !important;
            border-color: #65a30d !important;
            color: #ffffff !important;
        }
        .dropdown-item {
            color: #12210e !important;
        }
        .dropdown-item:hover, .dropdown-item:focus {
            background-color: #a3e635 !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .dropdown-item {
            color: #f5faee !important;
        }
        [data-bs-theme="dark"] .dropdown-item:hover,
        [data-bs-theme="dark"] .dropdown-item:focus {
            background-color: #65a30d !important;
            color: #ffffff !important;
        }
        .page-link {
            background-color: #ffffff !important;
            border-color: rgba(101, 163, 13, 0.35) !important;
            color: #12210e !important;
        }
        .page-item.active .page-link {
            background-color: #12210e !important;
            border-color: #12210e !important;
            color: #a3e635 !important;
        }
        [data-bs-theme="dark"] .page-link {
            background-color: #12210e !important;
            border-color: #65a30d !important;
            color: #f5faee !important;
        }
        [data-bs-theme="dark"] .page-item.active .page-link {
            background-color: #a3e635 !important;
            border-color: #a3e635 !important;
            color: #12210e !important;
        }
        .nav-tabs .nav-link.active, .nav-pills .nav-link.active {
            background-color: #65a30d !important;
            border-color: #65a30d !important;
            color: #ffffff !important;
        }
        footer.bg-body {
            background-color: #ffffff !important;
            border-top: 2px solid rgba(101, 163, 13, 0.30) !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] footer.bg-body {
            background-color: #12210e !important;
            border-top: 2px solid #65a30d !important;
            color: #f5faee !important;
        }

        /* Summernote Rich Editor + Visible Tables + Light/Dark Theme Consistency */
        .note-editor [class^="note-icon-"],
        .note-editor [class*=" note-icon-"] {
            font-family: "summernote" !important;
        }
        .note-editor.note-frame {
            border: 1.5px solid rgba(101, 163, 13, 0.35) !important;
            border-radius: 14px !important;
            overflow: hidden;
            background-color: #ffffff !important;
            box-shadow: 0 4px 16px rgba(18, 33, 14, 0.08);
        }
        [data-bs-theme="dark"] .note-editor.note-frame {
            background-color: #12210e !important;
            border-color: #65a30d !important;
        }
        .note-editor .note-toolbar {
            background-color: #f5faee !important;
            border-bottom: 1.5px solid rgba(101, 163, 13, 0.25) !important;
            padding: 0.45rem 0.65rem !important;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.25rem;
        }
        [data-bs-theme="dark"] .note-editor .note-toolbar {
            background-color: rgba(163, 230, 53, 0.12) !important;
            border-bottom-color: #65a30d !important;
        }
        .note-editor .note-btn-group {
            margin-right: 0.2rem !important;
        }
        .note-editor .note-btn {
            background-color: #ffffff !important;
            color: #12210e !important;
            border: 1px solid rgba(101, 163, 13, 0.35) !important;
            font-size: 0.82rem !important;
            padding: 0.28rem 0.55rem !important;
            border-radius: 6px !important;
        }
        [data-bs-theme="dark"] .note-editor .note-btn {
            background-color: #12210e !important;
            color: #f5faee !important;
            border-color: #65a30d !important;
        }
        .note-editor .note-btn:hover,
        .note-editor .note-btn:focus,
        .note-editor .note-btn.active {
            background-color: #a3e635 !important;
            border-color: #65a30d !important;
            color: #12210e !important;
        }
        .note-editor .note-editable {
            background-color: #ffffff !important;
            color: #12210e !important;
            padding: 1.15rem 1.25rem !important;
            font-family: var(--font-main) !important;
            font-size: 0.98rem !important;
            line-height: 1.7 !important;
        }
        [data-bs-theme="dark"] .note-editor .note-editable {
            background-color: #12210e !important;
            color: #ffffff !important;
        }
        .note-editor .note-placeholder {
            color: rgba(18, 33, 14, 0.55) !important;
            padding: 1.15rem 1.25rem !important;
        }
        [data-bs-theme="dark"] .note-editor .note-placeholder {
            color: rgba(245, 250, 238, 0.55) !important;
        }
        .note-editor .note-statusbar {
            background-color: #f5faee !important;
            border-top: 1px solid rgba(101, 163, 13, 0.25) !important;
        }
        [data-bs-theme="dark"] .note-editor .note-statusbar {
            background-color: rgba(163, 230, 53, 0.10) !important;
            border-top-color: #65a30d !important;
        }
        .note-editor .note-dropdown-menu {
            background-color: #ffffff !important;
            color: #12210e !important;
            border: 1.5px solid #65a30d !important;
            box-shadow: 0 10px 28px rgba(18, 33, 14, 0.16) !important;
        }
        [data-bs-theme="dark"] .note-editor .note-dropdown-menu {
            background-color: #12210e !important;
            color: #ffffff !important;
            border-color: #a3e635 !important;
        }
        .note-editor .note-dropdown-item,
        .note-editor .dropdown-item {
            color: inherit !important;
        }
        .note-editor .note-dropdown-item:hover,
        .note-editor .dropdown-item:hover {
            background-color: #a3e635 !important;
            color: #12210e !important;
        }
        .note-modal .modal-content {
            background-color: var(--bs-body-bg) !important;
            color: var(--bs-body-color) !important;
            border: 1.5px solid var(--bs-border-color) !important;
            border-radius: 14px !important;
        }
        .note-modal .modal-header,
        .note-modal .modal-footer {
            border-color: var(--bs-border-color) !important;
        }
        .note-popover .popover-content,
        .note-popover.popover {
            background-color: #ffffff !important;
            border: 1.5px solid #65a30d !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .note-popover .popover-content,
        [data-bs-theme="dark"] .note-popover.popover {
            background-color: #12210e !important;
            border-color: #a3e635 !important;
            color: #ffffff !important;
        }

        /* Always render visible gridlines, headers, and cell padding for tables inside Rich Editor */
        .note-editable table {
            width: 100% !important;
            min-width: 100% !important;
            margin: 1rem 0 !important;
            border-collapse: collapse !important;
            border: 1.5px solid #65a30d !important;
            background-color: #ffffff !important;
            color: #12210e !important;
        }
        [data-bs-theme="dark"] .note-editable table {
            border-color: #a3e635 !important;
            background-color: #12210e !important;
            color: #ffffff !important;
        }
        .note-editable table caption {
            caption-side: top;
            font-weight: 700;
            padding: 0.45rem 0.75rem;
            color: inherit;
        }
        .note-editable table thead th,
        .note-editable table thead td,
        .note-editable table tbody > tr:first-child > th {
            background-color: #12210e !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            border: 1px solid #65a30d !important;
            border-bottom: 2px solid #a3e635 !important;
        }
        [data-bs-theme="dark"] .note-editable table thead th,
        [data-bs-theme="dark"] .note-editable table thead td,
        [data-bs-theme="dark"] .note-editable table tbody > tr:first-child > th {
            background-color: rgba(163, 230, 53, 0.22) !important;
            color: #a3e635 !important;
            border-color: #65a30d !important;
        }
        .note-editable table th,
        .note-editable table td {
            border: 1px solid rgba(101, 163, 13, 0.35) !important;
            padding: 0.65rem 0.85rem !important;
            min-width: 72px;
            vertical-align: top;
        }
        [data-bs-theme="dark"] .note-editable table th,
        [data-bs-theme="dark"] .note-editable table td {
            border-color: rgba(163, 230, 53, 0.28) !important;
        }
        .note-editable table tbody tr:nth-child(even) td {
            background-color: #f5faee;
        }
        [data-bs-theme="dark"] .note-editable table tbody tr:nth-child(even) td {
            background-color: rgba(163, 230, 53, 0.08);
        }
        .note-editable table td:focus,
        .note-editable table th:focus {
            outline: 2px solid #65a30d !important;
            outline-offset: -2px;
        }
        .note-editable table th p,
        .note-editable table td p {
            margin: 0 !important;
            line-height: 1.5 !important;
        }
        .note-editable table th p + p,
        .note-editable table td p + p {
            margin-top: 0.35rem !important;
        }
        .note-editable blockquote {
            border-left: 4px solid #65a30d;
            padding: 0.75rem 1.15rem;
            margin: 1rem 0;
            background: #f5faee;
            border-radius: 0 10px 10px 0;
        }
        .note-editable pre {
            background: #12210e;
            color: #a3e635;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            border: 1px solid #65a30d;
            font-family: var(--font-mono) !important;
        }
    </style>
</head>
<body>

    <!-- Top Animated Rainbow Line -->
    <div class="top-gradient-bar"></div>

    <!-- Admin Sidebar -->
    <nav id="sidebar">
        <a href="{{ route('admin.dashboard') }}" class="sidebar-brand d-flex align-items-center">
            @if($siteLogo)
                <img src="{{ $siteLogo }}" alt="{{ $siteName }}" style="max-height: 34px; width: auto; object-fit: contain;" class="me-2">
                <span class="text-gradient fw-bold">{{ $siteName }}</span>
            @else
                <i class="bi bi-shield-lock-fill fs-4 me-2 text-gradient"></i>
                <span class="text-gradient fw-bold">Admin<span class="text-body">Panel</span></span>
            @endif
        </a>

        <!-- Admin User Profile Box in Sidebar -->
        <div class="px-3 py-2.5 mx-2.5 my-2.5 rounded-4 border d-flex align-items-center gap-2.5 shadow-sm sidebar-profile-card">
            <div class="position-relative flex-shrink-0">
                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="rounded-circle border" width="40" height="40" style="object-fit: cover; border-color: #a3e635 !important;">
                <span class="position-absolute bottom-0 end-0 rounded-circle" style="width: 10px; height: 10px; background-color: #a3e635; border: 2px solid #12210e;" title="Online"></span>
            </div>
            <div class="overflow-hidden flex-grow-1">
                <div class="fw-bold text-truncate text-body" title="{{ auth()->user()->name }}">
                    {{ auth()->user()->name }}
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1">
                    <i class="bi bi-shield-check me-1"></i> {{ ucfirst(auth()->user()->role) }}
                </span>
            </div>
        </div>

        <ul class="sidebar-nav">
            <li class="nav-item-header">Overview</li>
            <li>
                <a href="{{ route('admin.dashboard') }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            @if(auth()->user()->isAdmin())
                <li>
                    <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                        <i class="bi bi-gear-wide-connected text-primary"></i>
                        <span class="d-flex align-items-center justify-content-between flex-wrap gap-1 w-100">
                            <span>Website Settings</span>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1">Homepage & Logo</span>
                        </span>
                    </a>
                </li>
            @endif

            <li class="nav-item-header">Content Management</li>
            <li>
                <a href="{{ route('admin.media.index') }}" class="sidebar-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}">
                    <i class="bi bi-collection-play-fill text-gradient"></i> Media Library
                </a>
            </li>
            <li>
                <a href="{{ route('admin.posts.index') }}" class="sidebar-link {{ request()->routeIs('admin.posts.index') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-text"></i> Articles / Posts
                </a>
            </li>
            <li>
                <a href="{{ route('admin.posts.create') }}" class="sidebar-link {{ request()->routeIs('admin.posts.create') ? 'active' : '' }}">
                    <i class="bi bi-pencil-square"></i> New Article
                </a>
            </li>
            <li>
                <a href="{{ route('admin.categories.index') }}" class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    <i class="bi bi-folder2"></i> Categories
                </a>
            </li>
            <li>
                <a href="{{ route('admin.tags.index') }}" class="sidebar-link {{ request()->routeIs('admin.tags.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i> Tags
                </a>
            </li>
            <li>
                <a href="{{ route('admin.pages.index') }}" class="sidebar-link {{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-richtext"></i> Custom Pages
                </a>
            </li>
            <li>
                <a href="{{ route('admin.services.index') }}" class="sidebar-link {{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                    <i class="bi bi-briefcase-fill text-warning"></i> Services & Offerings
                </a>
            </li>
            <li>
                <a href="{{ route('admin.tools.index') }}" class="sidebar-link {{ request()->routeIs('admin.tools.*') ? 'active' : '' }}">
                    <i class="bi bi-tools text-info"></i> Tools
                </a>
            </li>
            <li>
                <a href="{{ route('admin.comments.index') }}" class="sidebar-link {{ request()->routeIs('admin.comments.*') ? 'active' : '' }}">
                    <i class="bi bi-chat-left-dots"></i> Comments Moderation
                </a>
            </li>

            <li class="nav-item-header">SEO & Performance</li>
            <li>
                <a href="{{ route('shrawanoz.audit') }}" target="_blank" class="sidebar-link {{ request()->routeIs('shrawanoz.*') ? 'active' : '' }}">
                    <i class="bi bi-radar text-success"></i> SHRAWANOZ AUDIT SEO
                </a>
            </li>
            <li>
                <a href="{{ route('admin.seo.index') }}" class="sidebar-link {{ request()->routeIs('admin.seo.index') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow text-primary"></i> SEO Health Suite
                </a>
            </li>
            <li>
                <a href="{{ route('admin.seo.grader') }}" class="sidebar-link {{ request()->routeIs('admin.seo.grader') ? 'active' : '' }}">
                    <i class="bi bi-award-fill text-warning"></i> On-Page SEO Grader
                </a>
            </li>
            <li>
                <a href="{{ route('admin.seo.redirects') }}" class="sidebar-link {{ request()->routeIs('admin.seo.redirects') ? 'active' : '' }}">
                    <i class="bi bi-signpost-split"></i> 301 Redirects
                </a>
            </li>
            <li>
                <a href="{{ route('admin.seo.server-config') }}" class="sidebar-link {{ request()->routeIs('admin.seo.server-config*') ? 'active' : '' }}">
                    <i class="bi bi-hdd-network text-info"></i> Robots.txt & .htaccess
                </a>
            </li>
            <li>
                <a href="{{ route('admin.seo.clear-cache') }}" onclick="return confirm('Clear all system, route, views, and SEO caches?');" class="sidebar-link text-danger-emphasis">
                    <i class="bi bi-trash3-fill text-danger"></i> Clear Cache
                </a>
            </li>

            @if(auth()->user()->isAdmin())
                <li class="nav-item-header">Administration</li>
                <li>
                    <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i> Users & Roles
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.contacts.index') }}" class="sidebar-link {{ request()->routeIs('admin.contacts.*') ? 'active' : '' }}">
                        <i class="bi bi-inbox"></i> Contact Messages
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                        <i class="bi bi-gear-wide-connected"></i> Website Settings & Logo
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.menus.index') }}" class="sidebar-link {{ request()->routeIs('admin.menus.*') ? 'active' : '' }}">
                        <i class="bi bi-menu-button-wide"></i> Navigation Menus
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.security.index') }}" class="sidebar-link {{ request()->routeIs('admin.security.index') ? 'active' : '' }}">
                        <i class="bi bi-shield-lock-fill text-warning"></i> Cyber Security
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.security.audit-logs') }}" class="sidebar-link {{ request()->routeIs('admin.security.audit-logs') ? 'active' : '' }}">
                        <i class="bi bi-clock-history"></i> Audit Logs
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.security.backups') }}" class="sidebar-link {{ request()->routeIs('admin.security.backups') ? 'active' : '' }}">
                        <i class="bi bi-database-check"></i> Disaster Recovery
                    </a>
                </li>
            @endif

            <li class="nav-item-header">External</li>
            <li>
                <a href="{{ route('home') }}" target="_blank" class="sidebar-link text-primary">
                    <i class="bi bi-box-arrow-up-right"></i> View Public Blog
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Content Area -->
    <div id="main-content">
        <!-- Top Navbar -->
        <header class="admin-topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-secondary btn-sm d-lg-none me-2" id="sidebarToggleBtn" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold">@yield('page_title', 'Dashboard')</h5>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.settings.index') }}" class="btn btn-outline-secondary btn-sm px-2.5 rounded-pill d-inline-flex align-items-center shadow-xs" title="Website Settings & Homepage Router">
                        <i class="bi bi-gear-wide-connected text-primary me-1"></i> <span class="d-none d-md-inline small fw-semibold">Settings</span>
                    </a>
                @endif

                <a href="{{ route('admin.posts.create') }}" class="btn btn-primary btn-sm px-3 d-none d-sm-inline-flex align-items-center">
                    <i class="bi bi-plus-lg me-1"></i> New Article
                </a>

                <!-- Theme Toggle -->
                <button class="btn btn-outline-secondary btn-sm" id="themeToggleBtn" type="button" title="Toggle theme">
                    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
                </button>

                <!-- Admin User Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3 py-1 shadow-sm" type="button" data-bs-toggle="dropdown">
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="rounded-circle border" width="28" height="28" style="object-fit: cover;">
                        <span class="fw-semibold text-body text-truncate" style="max-width: 140px;">{{ auth()->user()->name }}</span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill d-none d-lg-inline-block">{{ ucfirst(auth()->user()->role) }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm rounded-3">
                        <li class="px-3 py-2 border-bottom mb-1 bg-body-tertiary">
                            <div class="fw-bold small">{{ auth()->user()->name }}</div>
                            <small class="text-muted text-truncate d-block">{{ auth()->user()->email }}</small>
                        </li>
                        <li>
                            <a class="dropdown-item py-1.5" href="{{ route('profile.edit') }}">
                                <i class="bi bi-person-gear me-2 text-primary"></i> Profile Settings
                            </a>
                        </li>
                        @if(auth()->user()->isAdmin())
                            <li>
                                <a class="dropdown-item py-1.5" href="{{ route('admin.settings.index') }}">
                                    <i class="bi bi-gear-wide-connected me-2 text-primary"></i> Website & Homepage Settings
                                </a>
                            </li>
                        @endif
                        <li>
                            <a class="dropdown-item" href="{{ route('home') }}" target="_blank">
                                <i class="bi bi-globe me-2"></i> Visit Website
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Flash messages -->
        <div class="container-fluid px-4 mt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                    <div>{{ session('warning') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
                    <i class="bi bi-info-circle-fill fs-5 me-2"></i>
                    <div>{{ session('info') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Please check errors:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>

        <!-- Page Body Content -->
        <main class="flex-grow-1 p-4">
            @yield('content')
        </main>

        <!-- Admin Footer -->
        <footer class="bg-body py-3 px-4 border-top text-center text-muted small">
            &copy; {{ date('Y') }} Copyright by Shrawan Effects
        </footer>
    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Theme & Sidebar Toggle Script -->
    <script>
        (function() {
            const htmlElement = document.documentElement;
            const themeBtn = document.getElementById('themeToggleBtn');
            const themeIcon = document.getElementById('themeIcon');
            const sidebar = document.getElementById('sidebar');
            const sidebarBtn = document.getElementById('sidebarToggleBtn');

            function getPreferredTheme() {
                const stored = localStorage.getItem('theme');
                if (stored) return stored;
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            function setTheme(theme) {
                htmlElement.setAttribute('data-bs-theme', theme);
                htmlElement.style.colorScheme = theme;
                localStorage.setItem('theme', theme);
                if (theme === 'dark') {
                    themeIcon.className = 'bi bi-sun-fill text-warning';
                } else {
                    themeIcon.className = 'bi bi-moon-stars-fill';
                }
            }

            setTheme(getPreferredTheme());

            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const currentTheme = htmlElement.getAttribute('data-bs-theme');
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    setTheme(newTheme);
                });
            }

            if (sidebarBtn && sidebar) {
                sidebarBtn.addEventListener('click', () => {
                    sidebar.classList.toggle('show');
                });
            }
        })();
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/trending-background.js') }}"></script>
    @stack('scripts')
</body>
</html>
