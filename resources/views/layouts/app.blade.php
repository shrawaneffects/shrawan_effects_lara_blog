@php
    $siteName = \App\Models\Setting::get('site_name', 'LaravelBlog');
    $siteLogo = \App\Models\Setting::getLogoUrl();
    $siteFavicon = \App\Models\Setting::getFaviconUrl();
    $contactEmail = \App\Models\Setting::get('contact_email', 'shrawaneffects@gmail.com');
    $footerText = \App\Models\Setting::get('footer_text', 'A modern, high-performance blog platform crafted with Laravel 12 and Bootstrap 5.');
    $facebookUrl = \App\Models\Setting::get('facebook_url', '');
    $twitterUrl = \App\Models\Setting::get('twitter_url', '');
    $instagramUrl = \App\Models\Setting::get('instagram_url', '');
    $linkedinUrl = \App\Models\Setting::get('linkedin_url', '');
    $youtubeUrl = \App\Models\Setting::get('youtube_url', '');
    $pinterestUrl = \App\Models\Setting::get('pinterest_url', '');
    $whatsappUrl = \App\Models\Setting::get('whatsapp_url', '');
    $githubUrl = \App\Models\Setting::get('github_url', '');
    $disableRightClick = \App\Models\Setting::get('disable_right_click', '1') === '1';
    $disableInspect = \App\Models\Setting::get('disable_inspect', '1') === '1';
    $disableScreenshot = \App\Models\Setting::get('disable_screenshot', '1') === '1';
    $rawHpDesc = \App\Models\Setting::get('homepage_meta_description');
    $defaultMetaDesc = (!empty($rawHpDesc) && !str_starts_with($rawHpDesc, 'Shrawan Effects is a website where you can always find tech-relevant content'))
        ? $rawHpDesc
        : 'Explore cutting-edge fullstack web development, Laravel & React engineering, AI automation solutions, and expert technology insights at Shrawan Effects.';
    $defaultMetaKeywords = \App\Models\Setting::get('homepage_meta_keywords', 'fullstack web development, laravel 12, react, php, ai automation, openseo suite, tech tutorials, shrawan effects');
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
    <!-- Google Tag Manager (Optimized Lazy Loading for High Performance & 0 TBT) -->
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      (function(){
        var gtmLoaded = false;
        function initGTM(){
          if (gtmLoaded) return;
          gtmLoaded = true;
          var s = document.createElement('script');
          s.async = true;
          s.src = 'https://www.googletagmanager.com/gtm.js?id=GTM-5W9N6Z6K';
          document.head.appendChild(s);
        }
        if ('requestIdleCallback' in window) {
          window.addEventListener('load', function(){ requestIdleCallback(initGTM, {timeout: 3000}); });
        } else {
          window.addEventListener('load', function(){ setTimeout(initGTM, 1500); });
        }
        ['scroll', 'keydown', 'click', 'touchstart'].forEach(function(e){
          window.addEventListener(e, initGTM, {once: true, passive: true});
        });
      })();
    </script>
    <!-- End Google Tag Manager -->

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteName)</title>
    @if($siteFavicon)
        <link rel="icon" href="{{ $siteFavicon }}">
        <link rel="shortcut icon" href="{{ $siteFavicon }}">
        <link rel="apple-touch-icon" href="{{ $siteFavicon }}">
    @endif
    <meta name="description" content="@yield('meta_description', $defaultMetaDesc)">
    <meta name="keywords" content="@yield('meta_keywords', $defaultMetaKeywords)">
    @php
        $rawRobotsMeta = trim((string) (View::getSection('robots_meta') ?: ''));
        $isFilteredBlogQuery = request()->routeIs('blog.index') && (
            request()->filled('search') || request()->filled('sort') ||
            request()->filled('category') || request()->filled('tag') || request()->filled('author')
        );
        $isNoindexSystemRoute = request()->routeIs('login', 'register', 'password.*', 'login.*', 'register.*', 'profile.*', 'openseo.*');
        if ($rawRobotsMeta === '') {
            if ($isNoindexSystemRoute) {
                $rawRobotsMeta = 'noindex, nofollow';
            } elseif ($isFilteredBlogQuery) {
                $rawRobotsMeta = 'noindex, follow';
            } else {
                $rawRobotsMeta = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
            }
        } elseif (stripos($rawRobotsMeta, 'noindex') === false && stripos($rawRobotsMeta, 'max-image-preview') === false) {
            $rawRobotsMeta = rtrim($rawRobotsMeta, ', ') . ', max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        }

        $rawCanonical = trim((string) (View::getSection('canonical_url') ?: url()->current()));
        if ($rawCanonical === '') {
            $rawCanonical = url()->current();
        }
        $cleanCanonical = preg_replace('/^http:/i', 'https:', strtok($rawCanonical, '?'));
        $parsedCanonical = parse_url($cleanCanonical);
        if (!empty($parsedCanonical['host']) && ($parsedCanonical['path'] ?? '') === '') {
            $cleanCanonical = rtrim($cleanCanonical, '/') . '/';
        } elseif (strlen($cleanCanonical) > 8) {
            $cleanCanonical = rtrim($cleanCanonical, '/');
        }
        $pageNum = (int) request()->query('page', 1);
        if ($pageNum > 1 && !$isFilteredBlogQuery && !View::hasSection('canonical_url')) {
            $cleanCanonical .= '?page=' . $pageNum;
        } elseif ($pageNum > 1 && !$isFilteredBlogQuery && request()->routeIs('blog.index', 'blog.category', 'blog.tag', 'blog.author')) {
            $cleanCanonical .= '?page=' . $pageNum;
        }
        $appTitle = View::getSection('title', $siteName);
        $appDesc = View::getSection('meta_description', $defaultMetaDesc);
    @endphp
    <meta name="robots" content="{{ $rawRobotsMeta }}" />
    <link rel="canonical" href="{{ $cleanCanonical }}" />
    @yield('pagination_links')
    @yield('lcp_preload')

    <!-- OpenGraph Social Metadata -->
    <meta property="og:title" content="@yield('og_title', $appTitle)">
    <meta property="og:description" content="@yield('og_description', $appDesc)">
    <meta property="og:image" content="@yield('og_image', asset('storage/default.jpg'))">
    <meta property="og:url" content="{{ $cleanCanonical }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="{{ $siteName }}">

    <!-- Google SERP Thumbnails & Rich Media Discovery -->
    @php
        $metaThumbImage = View::getSection('og_image') ?: asset('storage/default.jpg');
    @endphp
    <meta name="thumbnail" content="{{ $metaThumbImage }}">
    <link rel="image_src" href="{{ $metaThumbImage }}">
    <meta property="og:image:secure_url" content="{{ $metaThumbImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="675">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:alt" content="@yield('og_title', $appTitle)">

    <!-- Twitter / X Card Metadata -->
    <meta name="twitter:card" content="@yield('twitter_card', 'summary_large_image')">
    <meta name="twitter:title" content="@yield('twitter_title', View::getSection('og_title', $appTitle))">
    <meta name="twitter:description" content="@yield('twitter_description', View::getSection('og_description', $appDesc))">
    <meta name="twitter:image" content="@yield('twitter_image', View::getSection('og_image', asset('storage/default.jpg')))">
    <meta name="twitter:image:alt" content="@yield('twitter_title', View::getSection('og_title', $appTitle))">

    <!-- Schema.org JSON-LD Structured Data -->
    @stack('schema')

    @php
        $adsEnabled = \App\Models\Setting::get('ads_enabled', '1') === '1';
        $adsensePublisherId = \App\Models\Setting::get('adsense_publisher_id');
    @endphp
    @if($adsEnabled && !empty($adsensePublisherId))
        <!-- Google AdSense Auto Ads Script -->
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $adsensePublisherId }}" crossorigin="anonymous"></script>
    @endif

    <!-- Resource Hints & Preconnects for Core Web Vitals -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://www.googletagmanager.com">

    <!-- Fonts: Google Sans & Google Sans Text (Non-blocking load with swap) -->
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&family=Google+Sans+Text:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&family=Google+Sans+Text:ital,wght@0,400;0,500;0,700;1,400;1,500;1,700&display=swap" rel="stylesheet"></noscript>

    <!-- Bootstrap 5.3 CSS (CDN Guaranteed Zero 404) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons (Non-blocking Preload) -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"></noscript>

    <style>
        :root {
            --font-main: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-cyber: 'Google Sans', 'Google Sans Text', sans-serif;
            --font-mono: 'Google Sans', 'Google Sans Text', sans-serif;
            --bs-font-sans-serif: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-family: var(--font-main);
            --bs-font-monospace: 'Google Sans', 'Google Sans Text', sans-serif;
            --bs-body-font-size: 1rem;

            /* Shrawan Effects 4-Color Editorial Bento Palette: #F4F7ED (Cream), #86EE60 (Lime), #2E6E65 (Teal), #2B3752 (Slate Navy) */
            --brand-cream: #F4F7ED;
            --brand-lime: #86EE60;
            --brand-teal: #2E6E65;
            --brand-navy: #2B3752;
            --brand-navy-deep: #1E273B;
            --brand-navy-darkest: #161D2C;

            --bs-primary: #2B3752;
            --bs-primary-rgb: 43, 55, 82;
            --bs-success: #2E6E65;
            --bs-success-rgb: 46, 110, 101;

            --neon-green: #2E6E65;
            --neon-green-dim: #23574F;
            --neon-green-glow: rgba(134, 238, 96, 0.35);
            --neon-green-subtle: rgba(134, 238, 96, 0.16);

            --neon-cyan: #2B3752;
            --neon-cyan-glow: rgba(43, 55, 82, 0.24);

            --tactical-olive: #2E6E65;
            --tactical-olive-dark: #2B3752;
            --tactical-olive-border: rgba(46, 110, 101, 0.25);
            --tactical-olive-glow: rgba(43, 55, 82, 0.18);

            --cyber-dark: #1B2335;
            --cyber-dark-card: #232D44;
            --cyber-dark-elevated: #2B3752;

            --bento-bg: #F4F7ED;
            --bento-surface: #FFFFFF;
            --bento-subtle: #E7EFE0;
            --bento-border: rgba(43, 55, 82, 0.14);
            --bento-border-hover: #2E6E65;
            --bento-ink: #2B3752;
            --bento-muted: #465872;
            --bento-shadow: 0 4px 18px rgba(43, 55, 82, 0.06);
            --bento-shadow-hover: 0 14px 30px rgba(43, 55, 82, 0.12);

            --gradient-primary: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-secondary: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-sunset: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-emerald: linear-gradient(135deg, #2E6E65 0%, #86EE60 100%);
            --gradient-tactical: linear-gradient(135deg, #2B3752 0%, #1E273B 100%);

            color-scheme: light dark;
            accent-color: #2E6E65;
        }

        [data-bs-theme="dark"] {
            color-scheme: dark;
            accent-color: #86EE60;
            --neon-green: #86EE60;
            --neon-green-dim: #2E6E65;
            --neon-cyan: #A4E5DB;
            --bento-bg: #1B2335;
            --bento-surface: #232D44;
            --bento-subtle: #2B3752;
            --bento-border: rgba(244, 247, 237, 0.14);
            --bento-border-hover: #86EE60;
            --bento-ink: #F4F7ED;
            --bento-muted: #CBD6C5;
            --bento-shadow: 0 6px 22px rgba(0, 0, 0, 0.3);
            --bento-shadow-hover: 0 16px 34px rgba(134, 238, 96, 0.15);
            --bs-body-bg: #1B2335;
            --bs-body-color: #F4F7ED;
            --bs-secondary-color: #CBD6C5;
            --bs-tertiary-bg: #2B3752;
            --bs-border-color: rgba(244, 247, 237, 0.15);
            --bs-primary: #86EE60;
            --bs-primary-rgb: 134, 238, 96;
            --bs-success: #86EE60;
            --bs-success-rgb: 134, 238, 96;
            --gradient-primary: linear-gradient(135deg, #86EE60 0%, #A4E5DB 100%);
        }
        [data-bs-theme="dark"] .bg-body {
            background-color: #232D44 !important;
            color: #F4F7ED !important;
        }
        [data-bs-theme="dark"] .bg-body-tertiary {
            background-color: #2B3752 !important;
            color: #F4F7ED !important;
        }
        [data-bs-theme="dark"] .text-body {
            color: #F4F7ED !important;
        }
        [data-bs-theme="dark"] .text-body-secondary,
        [data-bs-theme="dark"] .text-muted {
            color: #CBD6C5 !important;
        }
        [data-bs-theme="dark"] .text-primary {
            color: #A4E5DB !important;
        }
        [data-bs-theme="dark"] .text-info {
            color: #86EE60 !important;
        }
        [data-bs-theme="dark"] .text-success {
            color: #86EE60 !important;
        }
        [data-bs-theme="dark"] .accordion-item,
        [data-bs-theme="dark"] .accordion-button {
            background-color: #232D44 !important;
            color: #F4F7ED !important;
            border-color: rgba(244, 247, 237, 0.14) !important;
        }
        [data-bs-theme="dark"] .form-control,
        [data-bs-theme="dark"] .form-select,
        [data-bs-theme="dark"] .input-group-text {
            background-color: #1B2335 !important;
            color: #F4F7ED !important;
            border-color: rgba(244, 247, 237, 0.22) !important;
        }
        [data-bs-theme="dark"] .form-control::placeholder {
            color: #9FB0C4 !important;
        }
        [data-bs-theme="dark"] .btn-outline-secondary {
            color: #F4F7ED !important;
            border-color: rgba(244, 247, 237, 0.35) !important;
        }
        [data-bs-theme="dark"] .btn-outline-secondary:hover {
            background-color: #2E6E65 !important;
            border-color: #86EE60 !important;
            color: #F4F7ED !important;
        }
        [data-bs-theme="dark"] .btn-outline-success {
            color: #86EE60 !important;
            border-color: #86EE60 !important;
        }
        [data-bs-theme="dark"] .btn-outline-success:hover {
            background-color: #86EE60 !important;
            color: #1B2335 !important;
        }

        [data-bs-theme="light"] {
            color-scheme: light;
            --bs-body-bg: #F4F7ED;
            --bs-body-color: #2B3752;
            --bs-secondary-color: #465872;
            --bs-tertiary-bg: #E7EFE0;
            --bs-border-color: rgba(43, 55, 82, 0.14);
        }
        [data-bs-theme="light"] .bg-body {
            background-color: #FFFFFF !important;
            color: #2B3752 !important;
        }
        [data-bs-theme="light"] .bg-body-tertiary {
            background-color: #E7EFE0 !important;
            color: #2B3752 !important;
        }
        [data-bs-theme="light"] .text-info {
            color: #2E6E65 !important;
        }
        [data-bs-theme="light"] .text-primary {
            color: #2B3752 !important;
        }
        [data-bs-theme="light"] .form-control,
        [data-bs-theme="light"] .form-select,
        [data-bs-theme="light"] .input-group-text {
            background-color: #FFFFFF !important;
            color: #2B3752 !important;
            border-color: rgba(43, 55, 82, 0.2) !important;
        }

        /* Bento Grid System */
        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 1.15rem;
            align-items: stretch;
        }
        .bento-span-12 { grid-column: span 12; }
        .bento-span-8  { grid-column: span 8; }
        .bento-span-7  { grid-column: span 7; }
        .bento-span-6  { grid-column: span 6; }
        .bento-span-5  { grid-column: span 5; }
        .bento-span-4  { grid-column: span 4; }
        .bento-span-3  { grid-column: span 3; }
        .bento-span-2  { grid-column: span 2; }
        @media (max-width: 991.98px) {
            .bento-span-8, .bento-span-7, .bento-span-5, .bento-span-4 { grid-column: span 12; }
            .bento-span-6, .bento-span-3 { grid-column: span 6; }
            .bento-span-2 { grid-column: span 4; }
        }
        @media (max-width: 767.98px) {
            .bento-span-6, .bento-span-3 { grid-column: span 12; }
            .bento-span-2 { grid-column: span 6; }
        }

        .bento-card {
            background: var(--bento-surface) !important;
            border: 1px solid var(--bento-border) !important;
            border-radius: 18px;
            box-shadow: var(--bento-shadow);
            color: var(--bento-ink);
            transition: transform 0.28s cubic-bezier(0.165, 0.84, 0.44, 1), border-color 0.28s ease, box-shadow 0.28s ease;
            overflow: hidden;
        }
        .bento-card:hover {
            transform: translateY(-4px);
            border-color: var(--bento-border-hover) !important;
            box-shadow: var(--bento-shadow-hover) !important;
        }
        .bento-card-navy {
            background: linear-gradient(145deg, #2B3752 0%, #1E273B 100%) !important;
            border: 1px solid rgba(134, 238, 96, 0.4) !important;
            border-radius: 18px;
            color: #F4F7ED !important;
            box-shadow: 0 10px 26px rgba(43, 55, 82, 0.22);
        }
        .bento-card-navy h1, .bento-card-navy h2, .bento-card-navy h3,
        .bento-card-navy h4, .bento-card-navy h5, .bento-card-navy h6,
        .bento-card-navy p, .bento-card-navy span, .bento-card-navy small {
            color: #F4F7ED !important;
        }
        .bento-card-navy .text-accent-green {
            color: #86EE60 !important;
        }
        .bento-spotlight-horizontal {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
            align-items: stretch;
        }
        @media (max-width: 767.98px) {
            .bento-spotlight-horizontal {
                grid-template-columns: minmax(0, 1fr);
            }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--bento-bg);
        }
        ::-webkit-scrollbar-thumb {
            background: #2E6E65;
            border-radius: 4px;
            border: 1px solid rgba(134, 238, 96, 0.35);
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #86EE60;
        }

        html, body {
            font-family: var(--font-main);
            line-height: 1.55;
            text-align: start;
        }

        body {
            font-family: var(--font-main);
            font-size: 1rem;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            background-color: var(--bs-body-bg);
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6,
        .navbar, .navbar-brand, .navbar-nav, .nav-link,
        .dropdown-menu, .dropdown-item, .dropdown-header,
        form, label, input, textarea, select, button,
        .form-control, .form-select, .form-label, .form-check-label, .input-group-text,
        table, thead, tbody, tfoot, tr, th, td, .table,
        .card, .card-header, .card-body, .card-footer, .card-title, .card-subtitle, .card-text,
        footer, .footer, .btn, .badge, .breadcrumb, .alert {
            font-family: var(--font-main);
        }

        .lead {
            font-size: 1.0625rem;
            line-height: 1.6;
        }

        /* Dark Mode Canvas & Surfaces (#2B3752 Navy + #2E6E65 Teal + #86EE60 Lime + #F4F7ED Cream) */
        [data-bs-theme="dark"] body {
            background-color: #1B2335;
            background-image:
                radial-gradient(circle at 12% 10%, rgba(134, 238, 96, 0.07) 0%, transparent 45%),
                radial-gradient(circle at 88% 85%, rgba(46, 110, 101, 0.25) 0%, transparent 50%);
            color: #F4F7ED;
        }

        /* Light Mode Canvas & Surfaces (#F4F7ED Cream + #2B3752 Navy + #2E6E65 Teal + #86EE60 Lime) */
        [data-bs-theme="light"] body {
            background-color: #F4F7ED;
            background-image:
                radial-gradient(circle at 10% 8%, rgba(46, 110, 101, 0.06) 0%, transparent 42%),
                radial-gradient(circle at 90% 90%, rgba(134, 238, 96, 0.09) 0%, transparent 45%);
            color: #2B3752;
        }

        /* Top Brand Accent Line */
        .top-gradient-bar {
            height: 3px;
            background: linear-gradient(90deg, #2B3752, #2E6E65, #86EE60, #2E6E65, #2B3752);
            background-size: 200% 100%;
            animation: laserScan 5s linear infinite;
            position: relative;
            z-index: 1050;
        }

        @keyframes laserScan {
            0% { background-position: 0% 0%; }
            100% { background-position: 200% 0%; }
        }

        /* Cyberpunk Font Classes */
        .font-cyber {
            font-family: var(--font-cyber);
            letter-spacing: 0.5px;
        }

        .font-mono {
            font-family: var(--font-mono);
        }

        /* Text Gradients */
        .text-gradient {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        .text-gradient-fire {
            background: var(--gradient-sunset);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        .text-gradient-cyan {
            background: var(--gradient-secondary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        .text-gradient-emerald {
            background: var(--gradient-emerald);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        /* Cyber Beacon Pulse Dot */
        .cyber-beacon {
            width: 8px;
            height: 8px;
            background-color: #86EE60;
            border-radius: 50%;
            display: inline-block;
            box-shadow: 0 0 8px rgba(134, 238, 96, 0.65);
            animation: beaconPulse 2s infinite ease-in-out;
            vertical-align: middle;
        }

        @keyframes beaconPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.8); }
        }

        /* Telemetry Chip */
        .telemetry-tag {
            font-family: var(--font-mono);
            font-size: 0.78rem;
            letter-spacing: 0.4px;
            padding: 4px 10px;
            border-radius: 8px;
            background: #2B3752;
            border: 1px solid #86EE60;
            color: #F4F7ED;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            max-width: 100%;
            line-height: 1.3;
            gap: 6px;
        }

        /* Navbar Bento Glass Bar */
        .navbar-glass {
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            background-color: rgba(35, 45, 68, 0.94) !important;
            border-bottom: 1px solid rgba(134, 238, 96, 0.25);
            transition: all 0.3s ease;
        }

        [data-bs-theme="light"] .navbar-glass {
            background-color: rgba(255, 255, 255, 0.95) !important;
            border-bottom: 2px solid rgba(43, 55, 82, 0.14);
        }

        .navbar-brand {
            font-family: var(--font-cyber);
            font-weight: 800;
            letter-spacing: 0.5px;
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover {
            transform: scale(1.02);
        }

        .brand-badge {
            background: #2B3752;
            border: 1px solid #86EE60;
            color: #F4F7ED;
            font-family: var(--font-mono);
            padding: 3px 9px;
            border-radius: 8px;
            font-size: 0.75rem;
            letter-spacing: 0.4px;
            margin-left: 8px;
            white-space: nowrap;
            transition: all 0.3s ease;
        }

        .brand-badge:hover {
            background: #86EE60;
            color: #2B3752;
        }

        /* Multi-Level Nested Dropdowns (WordPress-style Dropdown inside Dropdown) */
        .dropdown-submenu {
            position: relative;
        }
        .dropdown-submenu > .dropdown-menu {
            top: 0;
            left: 100%;
            margin-top: -6px;
            margin-left: 2px;
            border-radius: 8px;
        }
        @media (min-width: 992px) {
            .dropdown-submenu:hover > .dropdown-menu {
                display: block;
            }
            .dropdown-submenu > a.dropdown-toggle::after {
                display: inline-block;
                margin-left: auto;
                vertical-align: 0;
                content: "";
                border-top: .32em solid transparent;
                border-right: 0;
                border-bottom: .32em solid transparent;
                border-left: .32em solid;
            }
        }
        @media (max-width: 991.98px) {
            .dropdown-submenu > .dropdown-menu {
                position: static !important;
                transform: none !important;
                margin-left: 1rem;
                border-left: 2px solid rgba(0, 255, 102, 0.4) !important;
                background: rgba(9, 18, 6, 0.98) !important;
            }
        }

        /* Nav links hover cyber glow */
        .nav-link {
            position: relative;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.2px;
            padding-left: 0.55rem;
            padding-right: 0.55rem;
            transition: color 0.3s ease;
        }

        .navbar .navbar-nav {
            gap: 0.1rem;
            min-width: 0;
        }

        .navbar-nav .nav-link,
        .navbar-nav .nav-link.dropdown-toggle {
            display: inline-flex;
            align-items: center;
            white-space: nowrap;
        }

        .navbar-nav .nav-link.dropdown-toggle::after {
            position: static;
            display: inline-block;
            flex-shrink: 0;
            width: auto;
            height: auto;
            margin-left: 0.35em;
            vertical-align: middle;
            background: none;
            box-shadow: none;
            border-radius: 0;
            border-top: 0.3em solid;
            border-right: 0.3em solid transparent;
            border-bottom: 0;
            border-left: 0.3em solid transparent;
            transition: none;
        }

        .navbar-nav .nav-link.dropdown-toggle.active::after {
            color: var(--neon-green, #00ff66);
        }

        .navbar .nav-link,
        .navbar .btn {
            white-space: nowrap;
        }

        .navbar .nav-search-form {
            max-width: 175px;
            flex-shrink: 1;
        }

        .navbar .dropdown-menu {
            max-width: calc(100vw - 2rem);
        }

        @media (min-width: 992px) {
            .navbar-expand-lg .navbar-collapse {
                min-width: 0;
                flex-wrap: wrap;
                row-gap: 0.4rem;
            }
            .navbar .navbar-nav {
                flex-wrap: wrap;
            }
        }

        @media (min-width: 992px) and (max-width: 1399.98px) {
            .navbar .navbar-nav {
                margin-left: 0.75rem !important;
                gap: 0;
            }
            .navbar .nav-link {
                padding-left: 0.45rem;
                padding-right: 0.45rem;
            }
            .navbar .nav-search-form {
                max-width: 155px;
                margin-right: 0.65rem !important;
            }
            .navbar .btn-gradient,
            .navbar .btn-tactical {
                padding: 0.42rem 0.85rem;
            }
        }

        @media (max-width: 991.98px) {
            .navbar .nav-search-form {
                max-width: 100%;
                width: 100%;
            }
            .navbar .dropdown-item {
                white-space: normal;
            }
        }

        @media (max-width: 575.98px) {
            .navbar-brand {
                max-width: calc(100% - 56px);
                flex-wrap: wrap;
                gap: 0.25rem;
            }
            .brand-badge {
                margin-left: 0;
            }
        }

        .navbar-nav .nav-link:not(.dropdown-toggle)::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            box-shadow: 0 0 8px #00ff66;
            transition: width 0.3s ease, left 0.3s ease;
            border-radius: 2px;
        }

        .navbar-nav .nav-link:not(.dropdown-toggle):hover::after,
        .navbar-nav .nav-link:not(.dropdown-toggle).active::after {
            width: 100%;
            left: 0;
        }

        /* Hero & Bento Cards */
        .hero-banner {
            position: relative;
            padding: 1.75rem 0;
            overflow: hidden;
            border-bottom: 1px solid var(--bento-border);
        }

        .hero-banner::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 20% 20%, rgba(22, 58, 89, 0.14) 0%, transparent 55%),
                        radial-gradient(circle at 80% 70%, rgba(29, 191, 4, 0.08) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .card-post {
            border: 1px solid var(--bento-border) !important;
            border-radius: 18px;
            overflow: hidden;
            background: var(--bento-surface);
            box-shadow: var(--bento-shadow);
            transition: transform 0.28s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.28s ease, border-color 0.28s ease;
            position: relative;
            z-index: 1;
        }

        [data-bs-theme="light"] .card-post {
            background: #FFFFFF;
            border: 1px solid rgba(22, 58, 89, 0.14) !important;
        }

        .card-post:hover {
            transform: translateY(-4px);
            box-shadow: var(--bento-shadow-hover);
            border-color: #86EE60 !important;
        }

        .card-post .post-thumb-container {
            overflow: hidden;
            position: relative;
        }

        .card-post .post-thumb {
            width: 100%;
            height: auto;
            max-height: none;
            object-fit: contain;
            display: block;
            transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1), filter 0.5s ease;
        }

        .card-post:hover .post-thumb {
            transform: scale(1.03);
            filter: brightness(1.06) contrast(1.03);
        }

        .featured-thumb {
            width: 100%;
            height: auto;
            max-height: none;
            object-fit: contain;
            border-radius: 16px;
            display: block;
            transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1), filter 0.5s ease;
        }

        .card-post:hover .featured-thumb {
            transform: scale(1.04);
            filter: brightness(1.08);
        }

        .card-post .card-title a {
            transition: color 0.3s ease, text-shadow 0.3s ease;
        }

        .card-post:hover .card-title a {
            color: #86EE60 !important;
        }

        /* Brand Buttons (#86EE60 Lime + #2E6E65 Teal + #2B3752 Navy) */
        .btn-gradient {
            background: #86EE60;
            color: #1B2335 !important;
            font-family: var(--font-cyber);
            font-weight: 700;
            font-size: 0.9rem;
            border: 1px solid #86EE60;
            border-radius: 10px;
            padding: 0.5rem 1.2rem;
            transition: all 0.25s ease;
            box-shadow: 0 4px 14px rgba(134, 238, 96, 0.28);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-gradient:hover {
            background: #2E6E65;
            border-color: #86EE60;
            box-shadow: 0 6px 20px rgba(46, 110, 101, 0.38);
            transform: translateY(-2px);
            color: #F4F7ED !important;
        }

        .btn-gradient:active {
            transform: translateY(0) scale(0.98);
        }

        .btn-tactical {
            background: #2E6E65;
            color: #F4F7ED !important;
            border: 1px solid #2E6E65;
            font-family: var(--font-cyber);
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 10px;
            padding: 0.5rem 1.2rem;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-tactical:hover {
            background: #2B3752;
            border-color: #86EE60;
            box-shadow: 0 6px 18px rgba(43, 55, 82, 0.28);
            color: #86EE60 !important;
            transform: translateY(-2px);
        }

        .btn-gradient-sunset {
            background: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            color: #F4F7ED !important;
            border: 1px solid #86EE60;
            border-radius: 10px;
            font-family: var(--font-cyber);
            font-weight: 700;
            padding: 0.5rem 1.2rem;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-gradient-sunset:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(43, 55, 82, 0.35);
            color: #F4F7ED !important;
        }

        .btn-gradient-cyan {
            background: #2B3752;
            color: #F4F7ED !important;
            border: 1px solid #2E6E65;
            border-radius: 10px;
            font-family: var(--font-cyber);
            font-weight: 700;
            padding: 0.5rem 1.2rem;
            transition: all 0.25s ease;
            box-shadow: 0 4px 14px rgba(43, 55, 82, 0.22);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-gradient-cyan:hover {
            transform: translateY(-2px);
            background: #86EE60;
            color: #1B2335 !important;
            border-color: #86EE60;
        }

        /* Hover Lift Utility */
        .hover-lift {
            transition: transform 0.28s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.28s ease, border-color 0.28s ease;
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: var(--bento-shadow-hover) !important;
        }

        /* Category Bento Cards */
        .category-card {
            border: 1px solid var(--bento-border);
            border-radius: 16px;
            background: var(--bento-surface);
            box-shadow: var(--bento-shadow);
            transition: all 0.28s ease;
            position: relative;
            overflow: hidden;
        }

        .category-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--bento-shadow-hover);
            border-color: #86EE60;
        }

        .category-card .category-icon {
            transition: transform 0.35s ease;
        }

        .category-card:hover .category-icon {
            transform: scale(1.1);
        }

        /* Trending Bento Cards */
        .trending-card {
            padding: 1.15rem;
            border-radius: 16px;
            transition: all 0.28s ease;
            border: 1px solid var(--bento-border);
            background: var(--bento-surface);
            box-shadow: var(--bento-shadow);
        }

        .trending-card:hover {
            border-color: #86EE60;
            transform: translateY(-4px);
            box-shadow: var(--bento-shadow-hover);
        }

        .trending-card .trend-number {
            font-family: var(--font-cyber);
            color: #86EE60;
            transition: transform 0.25s ease;
            display: inline-block;
        }

        /* Tag Pills */
        .tag-pill {
            font-family: var(--font-mono);
            font-size: 0.82rem;
            padding: 0.32rem 0.78rem;
            border-radius: 8px;
            text-decoration: none;
            background-color: #2B3752;
            color: #F4F7ED;
            border: 1px solid rgba(134, 238, 96, 0.35);
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            margin: 3px;
        }

        .tag-pill:hover {
            background: #86EE60;
            color: #1B2335 !important;
            border-color: #86EE60;
            transform: translateY(-2px);
        }

        .tag-pill:hover .badge {
            background-color: rgba(43, 55, 82, 0.2) !important;
            color: #1B2335 !important;
        }

        /* Avatars */
        .author-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 1.5px solid #2E6E65;
            transition: transform 0.25s ease;
        }

        .author-avatar-lg {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 0 0 3px #86EE60;
        }

        /* Newsletter Navy Bento Card (#2B3752) */
        .card-newsletter-gradient {
            background: linear-gradient(145deg, #2B3752 0%, #1E273B 100%);
            border: 1px solid #2E6E65 !important;
            color: #F4F7ED !important;
            position: relative;
            overflow: hidden;
            border-radius: 18px;
            box-shadow: 0 12px 28px rgba(43, 55, 82, 0.25);
        }

        .card-newsletter-gradient h4,
        .card-newsletter-gradient h3,
        .card-newsletter-gradient h2,
        .card-newsletter-gradient p,
        .card-newsletter-gradient label,
        .card-newsletter-gradient span {
            color: #F4F7ED !important;
        }

        .card-newsletter-gradient::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 255, 102, 0.15) 0%, transparent 70%);
            animation: pulseAura 8s infinite alternate;
        }

        /* Badges */
        .badge-category {
            font-family: var(--font-cyber);
            text-transform: uppercase;
            font-size: 1rem;
            letter-spacing: 0.4px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .badge-category:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 0 14px rgba(0, 255, 102, 0.4);
            color: #fff !important;
        }

        /* Post Content Typography */
        .post-content {
            font-size: 1.15rem;
            line-height: 1.85;
        }

        .post-content img {
            max-width: 100%;
            height: auto;
            border-radius: 14px;
            margin: 1.75rem 0;
            border: 1px solid rgba(0, 255, 102, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
            transition: transform 0.3s ease;
        }

        .post-content img:hover {
            transform: scale(1.01);
        }

        .post-content pre {
            position: relative;
            background: #1B2335;
            color: #86EE60;
            font-family: var(--font-mono);
            padding: 1.4rem;
            padding-top: 2.3rem;
            border-radius: 12px;
            overflow-x: auto;
            border: 1px solid rgba(134, 238, 96, 0.25);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        }
        .code-copy-btn {
            position: absolute;
            top: 0.55rem;
            right: 0.65rem;
            font-size: 0.75rem;
            padding: 0.2rem 0.6rem;
            border-radius: 999px;
            border: 1px solid rgba(134, 238, 96, 0.45);
            background: rgba(43, 55, 82, 0.85);
            color: #F4F7ED;
            cursor: pointer;
            line-height: 1.3;
        }
        .code-copy-btn:hover {
            background: #2E6E65;
            border-color: #86EE60;
        }
        #readingProgressBar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0%;
            background: linear-gradient(90deg, #2E6E65, #86EE60);
            z-index: 1055;
            pointer-events: none;
            transition: width 0.08s linear;
        }

        .post-content blockquote {
            border-left: 4px solid #86EE60;
            padding: 1.2rem 1.8rem;
            background: rgba(46, 110, 101, 0.12);
            border-radius: 0 12px 12px 0;
            font-style: italic;
            position: relative;
        }

        /* Responsive Article / Guide / Page Data Tables */
        .content-table-wrapper {
            overflow: auto;
            max-inline-size: 100%;
            max-block-size: min(560px, 78vh);
            margin: 1.5rem 0;
            border-radius: 14px;
            border: 1px solid rgba(43, 55, 82, 0.16);
            background: #FFFFFF;
            box-shadow: 0 6px 20px rgba(43, 55, 82, 0.06);
            container-type: inline-size;
            scrollbar-width: thin;
        }

        .content-table-wrapper:focus-visible {
            outline: 2px solid #2E6E65;
            outline-offset: 2px;
        }

        [data-bs-theme="dark"] .content-table-wrapper {
            border-color: rgba(134, 238, 96, 0.24);
            background: #1B2335;
            box-shadow: 0 10px 26px rgba(0, 0, 0, 0.35);
        }

        .post-content table,
        .tool-guide-content table,
        .page-content table {
            width: 100% !important;
            min-width: 100% !important;
            margin: 0 !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            font-size: 0.92rem;
            line-height: 1.5;
            color: #2B3752;
            background: #FFFFFF;
        }

        [data-bs-theme="dark"] .post-content table,
        [data-bs-theme="dark"] .tool-guide-content table,
        [data-bs-theme="dark"] .page-content table {
            color: #F4F7ED;
            background: #1B2335;
        }

        /* Fallback border radius if table appears without wrapper */
        .post-content > table,
        .tool-guide-content > table,
        .page-content > table {
            display: block;
            overflow-x: auto;
            margin: 1.5rem 0 !important;
            border: 1px solid rgba(43, 55, 82, 0.16);
            border-radius: 14px;
        }

        .post-content table caption,
        .tool-guide-content table caption,
        .page-content table caption {
            caption-side: top;
            padding: 0.65rem 1rem;
            font-weight: 700;
            color: #2B3752;
            background: rgba(244, 247, 237, 0.7);
            border-bottom: 1px solid rgba(43, 55, 82, 0.14);
        }

        [data-bs-theme="dark"] .post-content table caption,
        [data-bs-theme="dark"] .tool-guide-content table caption,
        [data-bs-theme="dark"] .page-content table caption {
            color: #F4F7ED;
            background: rgba(43, 55, 82, 0.6);
            border-bottom-color: rgba(134, 238, 96, 0.22);
        }

        .post-content table thead,
        .tool-guide-content table thead,
        .page-content table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 2;
        }

        .post-content table thead th,
        .post-content table thead td,
        .post-content table tbody > tr:first-child:has(> th:only-child),
        .post-content table tbody > tr:first-child > th,
        .tool-guide-content table thead th,
        .tool-guide-content table tbody > tr:first-child > th,
        .page-content table thead th,
        .page-content table tbody > tr:first-child > th {
            background: #2B3752 !important;
            color: #F4F7ED !important;
            font-weight: 700;
            text-align: left;
            border-bottom: 2px solid #86EE60 !important;
            border-right: 1px solid rgba(244, 247, 237, 0.16);
        }

        [data-bs-theme="dark"] .post-content table thead th,
        [data-bs-theme="dark"] .post-content table thead td,
        [data-bs-theme="dark"] .post-content table tbody > tr:first-child > th,
        [data-bs-theme="dark"] .tool-guide-content table thead th,
        [data-bs-theme="dark"] .tool-guide-content table tbody > tr:first-child > th,
        [data-bs-theme="dark"] .page-content table thead th,
        [data-bs-theme="dark"] .page-content table tbody > tr:first-child > th {
            background: #141B29 !important;
            color: #86EE60 !important;
            border-bottom: 2px solid #86EE60 !important;
            border-right: 1px solid rgba(134, 238, 96, 0.2);
        }

        .post-content table th,
        .post-content table td,
        .tool-guide-content table th,
        .tool-guide-content table td,
        .page-content table th,
        .page-content table td {
            padding: 0.78rem 1rem !important;
            vertical-align: top;
            border-bottom: 1px solid rgba(43, 55, 82, 0.14);
            border-right: 1px solid rgba(43, 55, 82, 0.12);
            min-width: 110px;
        }

        [data-bs-theme="dark"] .post-content table th,
        [data-bs-theme="dark"] .post-content table td,
        [data-bs-theme="dark"] .tool-guide-content table th,
        [data-bs-theme="dark"] .tool-guide-content table td,
        [data-bs-theme="dark"] .page-content table th,
        [data-bs-theme="dark"] .page-content table td {
            border-bottom-color: rgba(244, 247, 237, 0.14);
            border-right-color: rgba(244, 247, 237, 0.12);
        }

        .post-content table th:last-child,
        .post-content table td:last-child,
        .tool-guide-content table th:last-child,
        .tool-guide-content table td:last-child,
        .page-content table th:last-child,
        .page-content table td:last-child {
            border-right: none;
        }

        .post-content table tbody tr:last-child th,
        .post-content table tbody tr:last-child td,
        .tool-guide-content table tbody tr:last-child th,
        .tool-guide-content table tbody tr:last-child td,
        .page-content table tbody tr:last-child th,
        .page-content table tbody tr:last-child td {
            border-bottom: none;
        }

        .post-content table tbody tr:nth-child(even) td,
        .tool-guide-content table tbody tr:nth-child(even) td,
        .page-content table tbody tr:nth-child(even) td {
            background-color: rgba(244, 247, 237, 0.65);
        }

        [data-bs-theme="dark"] .post-content table tbody tr:nth-child(even) td,
        [data-bs-theme="dark"] .tool-guide-content table tbody tr:nth-child(even) td,
        [data-bs-theme="dark"] .page-content table tbody tr:nth-child(even) td {
            background-color: rgba(43, 55, 82, 0.35);
        }

        .post-content table tbody tr:hover td,
        .tool-guide-content table tbody tr:hover td,
        .page-content table tbody tr:hover td {
            background-color: rgba(134, 238, 96, 0.12);
        }

        [data-bs-theme="dark"] .post-content table tbody tr:hover td,
        [data-bs-theme="dark"] .tool-guide-content table tbody tr:hover td,
        [data-bs-theme="dark"] .page-content table tbody tr:hover td {
            background-color: rgba(46, 110, 101, 0.28);
        }

        .post-content table tbody th,
        .tool-guide-content table tbody th,
        .page-content table tbody th {
            font-weight: 600;
            background: rgba(244, 247, 237, 0.85);
            color: #2B3752;
        }

        [data-bs-theme="dark"] .post-content table tbody th,
        [data-bs-theme="dark"] .tool-guide-content table tbody th,
        [data-bs-theme="dark"] .page-content table tbody th {
            background: rgba(43, 55, 82, 0.55);
            color: #F4F7ED;
        }

        .post-content table th p,
        .post-content table td p,
        .tool-guide-content table th p,
        .tool-guide-content table td p,
        .page-content table th p,
        .page-content table td p {
            margin: 0 !important;
            line-height: 1.5 !important;
            color: inherit !important;
        }

        .post-content table th p + p,
        .post-content table td p + p,
        .tool-guide-content table th p + p,
        .tool-guide-content table td p + p,
        .page-content table th p + p,
        .page-content table td p + p {
            margin-top: 0.4rem !important;
        }

        @container (width < 520px) {
            .post-content table th,
            .post-content table td,
            .tool-guide-content table th,
            .tool-guide-content table td,
            .page-content table th,
            .page-content table td {
                padding: 0.62rem 0.72rem !important;
                font-size: 0.86rem;
                min-width: 120px;
            }
        }

        .footer {
            margin-top: auto;
            border-top: 2px solid #86EE60;
            background: linear-gradient(180deg, #2B3752 0%, #1E273B 100%);
            color: #F4F7ED;
        }
        [data-bs-theme="dark"] .footer {
            background: linear-gradient(180deg, #1E273B 0%, #151C2B 100%);
        }
        .footer h6, .footer p, .footer .link-secondary {
            color: #F4F7ED !important;
        }
        .footer .link-secondary:hover {
            color: #86EE60 !important;
        }

        .btn-theme-toggle {
            width: 40px;
            height: 40px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 1px solid #86EE60;
            background: #2B3752;
            color: #F4F7ED;
            transition: all 0.25s ease;
        }

        .btn-theme-toggle:hover {
            transform: scale(1.08);
            background: #2E6E65;
            border-color: #86EE60;
        }

        .sticky-top-widget {
            position: sticky;
            top: 5.5rem;
        }

        .spotlight-card {
            position: relative;
            overflow: hidden;
        }

        .nav-search-addon {
            background: #2B3752;
            border-color: rgba(134, 238, 96, 0.35);
            color: #86EE60;
        }

        .nav-search-input {
            background: rgba(27, 35, 53, 0.85);
            border-color: rgba(134, 238, 96, 0.35);
            font-family: var(--font-main);
            font-size: 1rem;
            color: #F4F7ED;
        }

        .captcha-question-badge {
            background: #2E6E65;
            border: 1px solid #86EE60;
            color: #F4F7ED;
        }

        .newsletter-input {
            background: rgba(27, 35, 53, 0.9);
            color: #F4F7ED;
            border: 1px solid rgba(134, 238, 96, 0.4) !important;
        }

        .empty-state-box {
            background: var(--bento-surface);
            border: 1px dashed var(--bento-border);
        }

        .bi-spin {
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            100% { transform: rotate(360deg); }
        }

        /* =========================================================
           LIGHT MODE OVERRIDES (#F4F7ED + #86EE60 + #2E6E65 + #2B3752)
           ========================================================= */
        [data-bs-theme="light"] {
            --neon-green: #2E6E65;
            --neon-green-glow: rgba(46, 110, 101, 0.16);
            --neon-cyan: #2B3752;
            --neon-cyan-glow: rgba(43, 55, 82, 0.14);

            --gradient-primary: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-secondary: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-sunset: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%);
            --gradient-emerald: linear-gradient(135deg, #2E6E65 0%, #86EE60 100%);
        }

        [data-bs-theme="light"] h1,
        [data-bs-theme="light"] h2,
        [data-bs-theme="light"] h3,
        [data-bs-theme="light"] h4,
        [data-bs-theme="light"] h5,
        [data-bs-theme="light"] h6,
        [data-bs-theme="light"] p,
        [data-bs-theme="light"] span,
        [data-bs-theme="light"] a,
        [data-bs-theme="light"] div,
        [data-bs-theme="light"] label,
        [data-bs-theme="light"] input,
        [data-bs-theme="light"] button,
        [data-bs-theme="light"] .font-cyber,
        [data-bs-theme="light"] .font-mono,
        [data-bs-theme="light"] .trend-number {
            text-shadow: none !important;
            filter: none !important;
        }

        [data-bs-theme="light"] body {
            background-color: #F4F7ED;
            color: #2B3752 !important;
        }

        [data-bs-theme="light"] h1,
        [data-bs-theme="light"] h2,
        [data-bs-theme="light"] h3,
        [data-bs-theme="light"] h4,
        [data-bs-theme="light"] h5,
        [data-bs-theme="light"] h6 {
            color: #2B3752 !important;
            font-weight: 700;
        }

        [data-bs-theme="light"] .text-body {
            color: #2B3752 !important;
        }

        [data-bs-theme="light"] .text-body-secondary {
            color: #465872 !important;
        }

        [data-bs-theme="light"] .text-muted {
            color: #54667E !important;
        }

        [data-bs-theme="light"] .text-success {
            color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .text-gradient {
            background: linear-gradient(135deg, #2B3752 0%, #2E6E65 100%) !important;
            -webkit-background-clip: text !important;
            -webkit-text-fill-color: transparent !important;
            font-weight: 800;
        }

        [data-bs-theme="light"] .telemetry-tag {
            background: #2B3752 !important;
            border: 1px solid #86EE60 !important;
            color: #F4F7ED !important;
            font-weight: 700;
        }

        [data-bs-theme="light"] .brand-badge {
            background: #2B3752 !important;
            border: 1px solid #86EE60 !important;
            color: #F4F7ED !important;
        }

        [data-bs-theme="light"] .cyber-beacon {
            background-color: #86EE60 !important;
        }

        [data-bs-theme="light"] .top-gradient-bar {
            background: linear-gradient(90deg, #2B3752, #2E6E65, #86EE60) !important;
        }

        .priority-intel-badge {
            background: rgba(27, 35, 53, 0.94);
            border: 1px solid #86EE60;
            color: #F4F7ED;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
        }

        [data-bs-theme="light"] .priority-intel-badge {
            background: #FFFFFF !important;
            border: 1px solid #2E6E65 !important;
            color: #2B3752 !important;
            font-weight: 700 !important;
        }

        [data-bs-theme="light"] .category-docs-count {
            background: #E7EFE0 !important;
            border: 1px solid rgba(46, 110, 101, 0.25) !important;
            color: #2B3752 !important;
            font-weight: 600;
        }

        [data-bs-theme="light"] .card-post {
            background: #FFFFFF !important;
            border: 1px solid rgba(43, 55, 82, 0.14) !important;
            box-shadow: 0 4px 16px rgba(43, 55, 82, 0.05) !important;
        }

        [data-bs-theme="light"] .card-post:hover {
            border-color: #2E6E65 !important;
            box-shadow: 0 12px 26px rgba(43, 55, 82, 0.11) !important;
        }

        [data-bs-theme="light"] .card-post:hover .card-title a {
            color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .category-card,
        [data-bs-theme="light"] .trending-card {
            background: #FFFFFF !important;
            border: 1px solid rgba(43, 55, 82, 0.14) !important;
        }

        [data-bs-theme="light"] .category-card:hover,
        [data-bs-theme="light"] .trending-card:hover {
            border-color: #2E6E65 !important;
            box-shadow: 0 10px 24px rgba(43, 55, 82, 0.1) !important;
        }

        [data-bs-theme="light"] .trending-card .trend-number {
            color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .tag-pill {
            background-color: #E7EFE0 !important;
            color: #2B3752 !important;
            border: 1px solid rgba(46, 110, 101, 0.25) !important;
        }

        [data-bs-theme="light"] .tag-pill:hover {
            background: #86EE60 !important;
            color: #2B3752 !important;
            border-color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .btn-gradient {
            background: #86EE60 !important;
            color: #2B3752 !important;
            border-color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .btn-gradient:hover {
            background: #2E6E65 !important;
            color: #F4F7ED !important;
            border-color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .btn-tactical {
            background: #2B3752 !important;
            color: #F4F7ED !important;
            border: 1px solid #2B3752 !important;
        }

        [data-bs-theme="light"] .btn-tactical:hover {
            background: #2E6E65 !important;
            color: #F4F7ED !important;
            border-color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .btn-theme-toggle {
            background: #E7EFE0;
            border-color: rgba(46, 110, 101, 0.35);
            color: #2B3752;
        }

        [data-bs-theme="light"] .nav-search-addon {
            background: #E7EFE0 !important;
            border-color: rgba(43, 55, 82, 0.22) !important;
            color: #2E6E65 !important;
        }

        [data-bs-theme="light"] .nav-search-input {
            background: #FFFFFF !important;
            border-color: rgba(43, 55, 82, 0.22) !important;
            color: #2B3752 !important;
        }

        [data-bs-theme="light"] .captcha-question-badge {
            background: #E7EFE0 !important;
            border: 1px solid rgba(46, 110, 101, 0.3) !important;
            color: #2B3752 !important;
            font-weight: 700 !important;
        }

        [data-bs-theme="light"] .card-newsletter-gradient {
            background: linear-gradient(145deg, #2B3752 0%, #1E273B 100%) !important;
            border: 1px solid #2E6E65 !important;
            color: #F4F7ED !important;
        }

        [data-bs-theme="light"] .card-newsletter-gradient h4,
        [data-bs-theme="light"] .card-newsletter-gradient h3,
        [data-bs-theme="light"] .card-newsletter-gradient h2,
        [data-bs-theme="light"] .card-newsletter-gradient p,
        [data-bs-theme="light"] .card-newsletter-gradient label,
        [data-bs-theme="light"] .card-newsletter-gradient span {
            color: #F4F7ED !important;
        }

        [data-bs-theme="light"] .card-newsletter-gradient input {
            background: #F4F7ED !important;
            color: #2B3752 !important;
            border: 1px solid rgba(244, 247, 237, 0.6) !important;
        }

        [data-bs-theme="light"] footer.footer h6,
        [data-bs-theme="light"] footer.footer p,
        [data-bs-theme="light"] footer.footer a,
        [data-bs-theme="light"] footer.footer span {
            color: #F4F7ED !important;
        }

        [data-bs-theme="light"] footer.footer a:hover {
            color: #86EE60 !important;
        }

        [data-bs-theme="light"] .newsletter-input {
            background: #FFFFFF !important;
            color: #2B3752 !important;
            border: 1px solid rgba(43, 55, 82, 0.25) !important;
        }

        [data-bs-theme="light"] .empty-state-box {
            background: #FFFFFF !important;
            border: 1px dashed rgba(43, 55, 82, 0.25) !important;
        }

        [data-bs-theme="light"] .post-content pre {
            background: #2B3752 !important;
            color: #F4F7ED !important;
            border: 1px solid #2E6E65 !important;
        }

        [data-bs-theme="light"] .post-content blockquote {
            border-left: 4px solid #2E6E65 !important;
            background: #E7EFE0 !important;
            color: #2B3752 !important;
        }

        @if($disableScreenshot)
        /* Anti-Screenshot & Screen Capture Protection CSS */
        @media print {
            html, body {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                overflow: hidden !important;
            }
        }
        body.screenshot-blur-shield {
            filter: blur(40px) brightness(0.2) !important;
            user-select: none !important;
            -webkit-user-select: none !important;
            pointer-events: none !important;
            transition: filter 0.15s ease !important;
        }
        #screenshotPrivacyOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.96);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            z-index: 999999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s cubic-bezier(0.165, 0.84, 0.44, 1);
        }
        #screenshotPrivacyOverlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        @endif

        /* Article Image Figure & Figcaption SEO Styling */
        figure.post-image-figure {
            margin: 1.75rem 0;
            display: block;
            text-align: center;
        }
        figure.post-image-figure.align-center {
            margin-left: auto;
            margin-right: auto;
            text-align: center;
        }
        figure.post-image-figure.align-full {
            width: 100%;
            text-align: center;
        }
        figure.post-image-figure.align-left {
            float: left;
            margin-right: 1.75rem;
            margin-bottom: 1.25rem;
            max-width: 50%;
        }
        figure.post-image-figure.align-right {
            float: right;
            margin-left: 1.75rem;
            margin-bottom: 1.25rem;
            max-width: 50%;
        }
        figure.post-image-figure img {
            max-width: 100%;
            height: auto;
            border-radius: 0.75rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        figure.post-image-figure img:hover {
            transform: scale(1.008);
            box-shadow: 0 8px 30px rgba(0, 255, 102, 0.15);
        }
        figcaption.post-image-caption {
            margin-top: 0.65rem;
            font-size: 1rem;
            color: var(--bs-secondary-color, #94a3b8);
            font-style: italic;
            line-height: 1.45;
            padding: 0 0.5rem;
        }
        [data-bs-theme="dark"] figcaption.post-image-caption {
            color: #94a3b8;
        }
        [data-bs-theme="light"] figcaption.post-image-caption {
            color: #64748b;
        }
        .post-doc-card, .post-audio-card, .post-video-card {
            margin: 1.75rem 0;
            border-radius: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .post-doc-card:hover, .post-audio-card:hover, .post-video-card:hover {
            transform: translateY(-2px);
        }

        /* Single Post & Tool Sidebar Styles - never squish children inside flex column */
        .blog-sidebar .sticky-sidebar > *,
        .blog-left-sidebar .sticky-sidebar > *,
        .tool-sidebar .sticky-sidebar > *,
        .sticky-top-widget > * {
            flex-shrink: 0;
        }
        @media (min-width: 992px) {
            .blog-sidebar .sticky-sidebar,
            .blog-left-sidebar .sticky-sidebar,
            .tool-sidebar .sticky-sidebar {
                position: sticky;
                top: 88px;
                height: auto;
                max-height: none;
                overflow: visible;
            }
        }
        .sidebar-widget {
            border: 1px solid var(--bento-border) !important;
            transition: border-color 0.25s ease, box-shadow 0.25s ease;
        }
        .sidebar-widget:hover {
            border-color: var(--bento-border-hover) !important;
            box-shadow: var(--bento-shadow-hover) !important;
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .hover-scale {
            transition: transform 0.25s ease;
        }
        .hover-scale:hover {
            transform: scale(1.06);
        }
    </style>
    @stack('styles')
    <style id="frontend-typography-enforcer">
        :root {
            --font-main: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-cyber: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-mono: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-font-sans-serif: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-family: var(--font-main);
            --bs-font-monospace: 'Google Sans', 'Google Sans Text', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --bs-body-font-size: 1rem;
        }
        *,
        *::before,
        *::after {
            font-family: var(--font-main);
        }
        .bi,
        [class^="bi-"],
        [class*=" bi-"] {
            font-family: "bootstrap-icons" !important;
        }
        body {
            font-size: 1rem;
            line-height: 1.55;
            text-align: start;
        }

        /* Google-Recommended Fluid Typography & Hierarchy */
        h1, .h1 {
            font-size: clamp(1.5rem, 1.25rem + 0.9vw, 2rem);
            line-height: 1.25;
            text-wrap: balance;
        }
        .display-4 {
            font-size: clamp(1.65rem, 1.35rem + 1.1vw, 2.2rem);
            line-height: 1.22;
            text-wrap: balance;
        }
        .display-5 {
            font-size: clamp(1.4rem, 1.18rem + 0.85vw, 1.85rem);
            line-height: 1.25;
            text-wrap: balance;
        }
        h2, .h2 {
            font-size: clamp(1.25rem, 1.1rem + 0.55vw, 1.55rem);
            line-height: 1.28;
            text-wrap: balance;
        }
        h3, .h3 {
            font-size: clamp(1.1rem, 1.02rem + 0.35vw, 1.3rem);
            line-height: 1.32;
            text-wrap: balance;
        }
        h4, .h4 {
            font-size: 1.125rem;
            line-height: 1.35;
        }
        h5, .h5 {
            font-size: 1rem;
            line-height: 1.35;
        }
        h6, .h6 {
            font-size: 0.9375rem;
            line-height: 1.35;
        }
        .fs-5 {
            font-size: 1rem !important;
            line-height: 1.6;
        }

        /* Crisp Navigation, Captions, Badges, Forms & Buttons */
        small, .small, .text-small,
        .form-text, figcaption, .figure-caption, .blockquote-footer {
            font-size: 0.8125rem !important;
            line-height: 1.45;
        }
        .badge {
            font-size: 0.72rem !important;
            font-weight: 600;
            padding: 0.3em 0.62em;
            line-height: 1.2;
            white-space: normal;
            max-width: 100%;
        }
        .telemetry-tag,
        .brand-badge {
            font-size: 0.75rem !important;
            padding: 0.22rem 0.6rem;
            line-height: 1.25;
        }
        .tag-pill,
        .badge-category {
            font-size: 0.78rem !important;
            padding: 0.26rem 0.62rem;
            line-height: 1.25;
        }
        .nav-link {
            font-size: 0.9rem !important;
            padding: 0.4rem 0.6rem;
        }
        .dropdown-item,
        .dropdown-header {
            font-size: 0.875rem !important;
        }
        .breadcrumb,
        .breadcrumb-item {
            font-size: 0.8125rem !important;
        }
        .btn {
            --bs-btn-font-size: 0.875rem;
            font-size: 0.875rem;
            padding: 0.46rem 1rem;
            border-radius: 8px;
        }
        .btn-sm,
        .btn-group-sm > .btn {
            --bs-btn-font-size: 0.8125rem;
            font-size: 0.8125rem !important;
            padding: 0.3rem 0.72rem;
        }
        .btn-lg,
        .btn-group-lg > .btn {
            --bs-btn-font-size: 0.95rem;
            font-size: 0.95rem !important;
            padding: 0.58rem 1.3rem;
        }
        .form-control {
            font-size: 0.9rem !important;
            padding: 0.48rem 0.85rem;
        }
        .form-select {
            font-size: 0.9rem !important;
            padding: 0.48rem 2.25rem 0.48rem 0.85rem !important;
            line-height: 1.4;
            white-space: nowrap;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
        }
        .form-select::picker-icon {
            display: none !important;
        }
        .form-control-sm,
        .input-group-sm > .form-control,
        .input-group-sm > .input-group-text,
        .input-group-sm > .btn {
            font-size: 0.8125rem !important;
        }
        .form-select-sm,
        .input-group-sm > .form-select {
            font-size: 0.8125rem !important;
            padding: 0.32rem 2rem 0.32rem 0.7rem !important;
            line-height: 1.35;
            white-space: nowrap;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
        }
        .form-label {
            font-size: 0.875rem !important;
            margin-bottom: 0.35rem;
        }
        .card-text {
            font-size: 0.925rem !important;
            line-height: 1.55;
            text-wrap: pretty;
        }
        .post-content {
            font-size: 1rem;
            line-height: 1.7;
            overflow-wrap: break-word;
        }
        .post-content p,
        .post-content li {
            text-wrap: pretty;
        }
        table, thead, tbody, tr, th, td, .table, footer, .footer {
            font-size: 0.875rem;
        }
        .page-link,
        .pagination-sm .page-link {
            font-size: 0.85rem !important;
        }

        /* Compact Header, Hero & Images */
        .navbar-glass {
            padding-top: 0.55rem !important;
            padding-bottom: 0.55rem !important;
        }
        .hero-banner {
            padding: 1.75rem 0 !important;
        }
        .featured-thumb,
        .card-post .post-thumb {
            height: auto !important;
            max-height: none !important;
            object-fit: contain;
        }
        .author-avatar {
            width: 34px;
            height: 34px;
        }
        .author-avatar-lg {
            width: 64px;
            height: 64px;
        }
        .card-post {
            border-radius: 14px;
        }

        /* Google-Recommended Centered Responsive Container Scale */
        .container,
        .container-sm,
        .container-md,
        .container-lg,
        .container-xl,
        .container-xxl {
            max-width: min(100%, 1240px) !important;
            width: 100%;
            margin-inline: auto;
            padding-inline: clamp(1rem, 2.5vw, 1.75rem) !important;
        }

        @media (max-width: 767.98px) {
            .hero-banner {
                padding: 1.25rem 0 !important;
            }
            .container,
            .container-sm,
            .container-md,
            .container-lg,
            .container-xl,
            .container-xxl {
                padding-inline: 0.85rem !important;
            }
        }
    </style>
</head>
<body>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-5W9N6Z6K"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <!-- Skip to main content for Accessibility -->
    <a href="#main-content" class="visually-hidden-focusable btn btn-success position-absolute top-0 start-0 m-2 px-3 py-2" style="z-index: 9999;">Skip to main content</a>

    <!-- Top Animated Rainbow Line & Header Landmark -->
    <div id="readingProgressBar" aria-hidden="true"></div>
    <header class="site-header sticky-top">
    <div class="top-gradient-bar"></div>

    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-glass py-2" role="navigation" aria-label="Main Navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
                @if($siteLogo)
                    <img src="{{ $siteLogo }}" alt="{{ $siteName }}" width="144" height="36" class="me-2" style="max-height: 36px; width: auto; max-width: 150px; object-fit: contain;" fetchpriority="high">
                @else
                    <i class="bi bi-cpu fs-3 me-2 text-gradient"></i>
                    <span class="text-gradient font-cyber">{{ $siteName }}</span>
                    <span class="brand-badge"><span class="cyber-beacon me-1"></span>SYS ONLINE</span>
                @endif
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list fs-2 text-success"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                    @php
                        $headerMenuItems = \App\Models\MenuItem::getMenuTree('header');
                        $toolsIndexUrl = \Illuminate\Support\Facades\Route::has('tools.index')
                            ? route('tools.index')
                            : url('/tools');
                        $bulkIpCheckerUrl = \Illuminate\Support\Facades\Route::has('tools.bulk-ip-checker')
                            ? route('tools.bulk-ip-checker')
                            : url('/tools/bulk-website-ip-checker');
                        $isBulkIpCheckerActive = request()->routeIs('tools.bulk-ip-checker', 'services.bulk-ip-checker')
                            || request()->is('tools/bulk-website-ip-checker', 'services/bulk-website-ip-checker');
                        $convertCaseUrl = \Illuminate\Support\Facades\Route::has('tools.convertcase')
                            ? route('tools.convertcase')
                            : url('/tools/convertcase');
                        $isConvertCaseActive = request()->routeIs('tools.convertcase', 'services.convertcase')
                            || request()->is('tools/convertcase', 'services/convertcase');
                        $sitemapGeneratorUrl = \Illuminate\Support\Facades\Route::has('tools.sitemap-generator')
                            ? route('tools.sitemap-generator')
                            : url('/tools/sitemap-generator');
                        $isSitemapGeneratorActive = request()->routeIs('tools.sitemap-generator')
                            || request()->is('tools/sitemap-generator');
                        $shrawanozAuditUrl = \Illuminate\Support\Facades\Route::has('shrawanoz.audit')
                            ? route('shrawanoz.audit')
                            : url('/shrawanoz-audit-seo');
                        $isShrawanozAuditActive = request()->routeIs('shrawanoz.*')
                            || request()->is('shrawanoz-audit-seo*');
                    @endphp
                    @if($headerMenuItems->count() > 0)
                        @php
                            $hasTopShrawanozAudit = $headerMenuItems->contains(function ($item) {
                                return str_contains(strtolower($item->url ?? ''), 'shrawanoz-audit-seo');
                            });
                        @endphp
                        @foreach($headerMenuItems as $mItem)
                            @php
                                $mItemUrlLower = strtolower(trim($mItem->url ?? ''));
                                $mItemTitleLower = strtolower(trim($mItem->title ?? ''));
                                $isServicesMenuItem = str_contains($mItemUrlLower, '/services')
                                    || str_contains($mItemUrlLower, '/tools')
                                    || $mItemTitleLower === 'services'
                                    || $mItemTitleLower === 'tools';
                                $displayTitle = $isServicesMenuItem ? 'Tools' : $mItem->title;
                                $displayUrl = $isServicesMenuItem ? $toolsIndexUrl : $mItem->url;
                                $displayIcon = $isServicesMenuItem ? 'bi bi-tools' : $mItem->icon;
                                $hasAllServicesChild = $mItem->children->contains(function ($c) {
                                    $u = rtrim(strtolower(trim($c->url ?? '')), '/');
                                    return $u === '/tools' || str_ends_with($u, '/tools');
                                });
                                $hasBulkIpChild = $mItem->children->contains(function ($c) {
                                    return str_contains(strtolower($c->url ?? ''), 'bulk-website-ip-checker');
                                });
                                $hasConvertCaseChild = $mItem->children->contains(function ($c) {
                                    return str_contains(strtolower($c->url ?? ''), 'convertcase');
                                });
                                $hasSitemapGenChild = $mItem->children->contains(function ($c) {
                                    return str_contains(strtolower($c->url ?? ''), 'sitemap-generator');
                                });
                                $hasShrawanozAuditChild = $mItem->children->contains(function ($c) {
                                    return str_contains(strtolower($c->url ?? ''), 'shrawanoz-audit-seo');
                                });
                            @endphp
                            @if($mItem->children->count() > 0 || $isServicesMenuItem)
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle {{ (request()->is(ltrim($displayUrl, '/')) || ($isServicesMenuItem && (request()->routeIs('tools.*', 'services.*') || $isBulkIpCheckerActive || $isConvertCaseActive || $isSitemapGeneratorActive))) ? 'active text-gradient fw-bold' : '' }}" href="{{ $displayUrl }}" role="button" data-bs-toggle="dropdown" aria-expanded="false" target="{{ $mItem->target }}">
                                        @if($displayIcon) <i class="{{ $displayIcon }} me-1"></i> @endif {{ $displayTitle }}
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-dark shadow border border-success border-opacity-25 rounded-3 py-2">
                                        @if($isServicesMenuItem)
                                            @if(!$hasAllServicesChild)
                                                <li>
                                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('tools.index') ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $toolsIndexUrl }}" @if(request()->routeIs('tools.index')) aria-current="page" @endif>
                                                        <i class="bi bi-grid-3x3-gap-fill text-success me-2"></i> All Tools
                                                    </a>
                                                </li>
                                            @endif
                                            @if(!$hasSitemapGenChild)
                                                <li>
                                                    <a class="dropdown-item font-mono py-2 {{ $isSitemapGeneratorActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $sitemapGeneratorUrl }}" @if($isSitemapGeneratorActive) aria-current="page" @endif>
                                                        <i class="bi bi-diagram-3 text-success me-2"></i> XML Sitemap Generator
                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">NEW</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if(!$hasBulkIpChild)
                                                <li>
                                                    <a class="dropdown-item font-mono py-2 {{ $isBulkIpCheckerActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $bulkIpCheckerUrl }}" @if($isBulkIpCheckerActive) aria-current="page" @endif>
                                                        <i class="bi bi-hdd-network text-info me-2"></i> Bulk Website IP Checker
                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">TOOL</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if(!$hasConvertCaseChild)
                                                <li>
                                                    <a class="dropdown-item font-mono py-2 {{ $isConvertCaseActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $convertCaseUrl }}" @if($isConvertCaseActive) aria-current="page" @endif>
                                                        <i class="bi bi-type text-warning me-2"></i> Convert Case
                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">TOOL</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @if(!$hasShrawanozAuditChild)
                                                <li>
                                                    <a class="dropdown-item font-mono py-2 {{ $isShrawanozAuditActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $shrawanozAuditUrl }}" @if($isShrawanozAuditActive) aria-current="page" @endif>
                                                        <i class="bi bi-radar text-success me-2"></i> SHRAWANOZ AUDIT SEO
                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">SEO</span>
                                                    </a>
                                                </li>
                                            @endif
                                            @php
                                                $extraChildren = $mItem->children->filter(function ($c) {
                                                    $cu = strtolower(trim($c->url ?? ''));
                                                    return !str_contains($cu, '/services');
                                                });
                                            @endphp
                                            @if($extraChildren->count() > 0)
                                                <li><hr class="dropdown-divider border-secondary border-opacity-50"></li>
                                            @endif
                                        @endif
                                        @foreach(($isServicesMenuItem ? ($extraChildren ?? collect()) : $mItem->children) as $child)
                                            @if($child->children->count() > 0)
                                                <li class="dropdown-submenu dropend">
                                                    <a class="dropdown-item dropdown-toggle d-flex align-items-center justify-content-between {{ request()->is(ltrim($child->url, '/')) ? 'active text-success fw-bold' : '' }}" href="{{ $child->url }}" data-bs-toggle="dropdown" aria-expanded="false" target="{{ $child->target }}">
                                                        <span>@if($child->icon) <i class="{{ $child->icon }} me-2"></i> @endif {{ $child->title }}</span>
                                                    </a>
                                                    <ul class="dropdown-menu dropdown-menu-dark shadow border border-success border-opacity-25 rounded-3 py-2">
                                                        @foreach($child->children as $subChild)
                                                            @if($subChild->children->count() > 0)
                                                                <li class="dropdown-submenu dropend">
                                                                    <a class="dropdown-item dropdown-toggle d-flex align-items-center justify-content-between {{ request()->is(ltrim($subChild->url, '/')) ? 'active text-success fw-bold' : '' }}" href="{{ $subChild->url }}" data-bs-toggle="dropdown" aria-expanded="false" target="{{ $subChild->target }}">
                                                                        <span>@if($subChild->icon) <i class="{{ $subChild->icon }} me-2"></i> @endif {{ $subChild->title }}</span>
                                                                    </a>
                                                                    <ul class="dropdown-menu dropdown-menu-dark shadow border border-success border-opacity-25 rounded-3 py-2">
                                                                        @foreach($subChild->children as $tier3)
                                                                            <li>
                                                                                <a class="dropdown-item {{ request()->is(ltrim($tier3->url, '/')) ? 'active text-success fw-bold' : '' }}" href="{{ $tier3->url }}" target="{{ $tier3->target }}">
                                                                                    @if($tier3->icon) <i class="{{ $tier3->icon }} me-2"></i> @endif {{ $tier3->title }}
                                                                                </a>
                                                                            </li>
                                                                        @endforeach
                                                                    </ul>
                                                                </li>
                                                            @else
                                                                <li>
                                                                    <a class="dropdown-item {{ request()->is(ltrim($subChild->url, '/')) ? 'active text-success fw-bold' : '' }}" href="{{ $subChild->url }}" target="{{ $subChild->target }}">
                                                                        @if($subChild->icon) <i class="{{ $subChild->icon }} me-2"></i> @endif {{ $subChild->title }}
                                                                    </a>
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </li>
                                            @else
                                                <li>
                                                    <a class="dropdown-item {{ request()->is(ltrim($child->url, '/')) ? 'active text-success fw-bold' : '' }}" href="{{ $child->url }}" target="{{ $child->target }}">
                                                        @if($child->icon) <i class="{{ $child->icon }} me-2"></i> @endif {{ $child->title }}
                                                    </a>
                                                </li>
                                            @endif
                                        @endforeach
                                    </ul>
                                </li>
                            @else
                                <li class="nav-item">
                                    <a class="nav-link {{ (request()->is(ltrim($mItem->url, '/')) || (request()->routeIs('home') && $mItem->url === '/')) ? 'active text-gradient fw-bold' : '' }}" href="{{ $mItem->url }}" target="{{ $mItem->target }}">
                                        @if($mItem->icon) <i class="{{ $mItem->icon }} me-1"></i> @endif {{ $mItem->title }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                        @if(!$hasTopShrawanozAudit)
                            <li class="nav-item">
                                <a class="nav-link {{ $isShrawanozAuditActive ? 'active text-gradient fw-bold' : '' }}" href="{{ $shrawanozAuditUrl }}">
                                    <i class="bi bi-radar me-1 text-success"></i> SHRAWANOZ AUDIT SEO
                                </a>
                            </li>
                        @endif
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('home') ? 'active text-gradient fw-bold' : '' }}" href="{{ route('home') }}">
                                <i class="bi bi-house-door me-1"></i> Home
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('blog.*') ? 'active text-gradient fw-bold' : '' }}" href="{{ route('blog.index') }}">
                                <i class="bi bi-grid me-1"></i> Articles
                            </a>
                        </li>
                        <!-- Tools Dropdown -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ (request()->routeIs('tools.*') || $isBulkIpCheckerActive || $isConvertCaseActive || $isSitemapGeneratorActive) ? 'active text-gradient fw-bold' : '' }}" href="{{ $toolsIndexUrl }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-tools me-1"></i> Tools
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark shadow border border-success border-opacity-25 rounded-3 py-2">
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('tools.index') ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $toolsIndexUrl }}" @if(request()->routeIs('tools.index')) aria-current="page" @endif>
                                        <i class="bi bi-grid-3x3-gap-fill text-success me-2"></i> All Tools
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ $isSitemapGeneratorActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $sitemapGeneratorUrl }}" @if($isSitemapGeneratorActive) aria-current="page" @endif>
                                        <i class="bi bi-diagram-3 text-success me-2"></i> XML Sitemap Generator
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">NEW</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ $isBulkIpCheckerActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $bulkIpCheckerUrl }}" @if($isBulkIpCheckerActive) aria-current="page" @endif>
                                        <i class="bi bi-hdd-network text-info me-2"></i> Bulk Website IP Checker
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">TOOL</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ $isConvertCaseActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $convertCaseUrl }}" @if($isConvertCaseActive) aria-current="page" @endif>
                                        <i class="bi bi-type text-warning me-2"></i> Convert Case
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">TOOL</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ $isShrawanozAuditActive ? 'bg-success bg-opacity-10 text-success fw-bold' : '' }}" href="{{ $shrawanozAuditUrl }}" @if($isShrawanozAuditActive) aria-current="page" @endif>
                                        <i class="bi bi-radar text-success me-2"></i> SHRAWANOZ AUDIT SEO
                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">SEO</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <!-- OpenSEO Suite Dropdown -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('openseo.*') ? 'active text-gradient fw-bold' : '' }}" href="{{ route('openseo.domain') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-radar me-1 text-success"></i> OpenSEO <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono ms-1">SUITE</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark shadow border border-success border-opacity-25 rounded-3 py-2">
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.domain') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.domain') }}">
                                        <i class="bi bi-speedometer2 text-success me-2"></i> Domain Overview
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.keywords') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.keywords') }}">
                                        <i class="bi bi-key text-info me-2"></i> Keyword Research
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.rank-tracking') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.rank-tracking') }}">
                                        <i class="bi bi-graph-up-arrow text-success me-2"></i> Rank Tracker
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.competitors') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.competitors') }}">
                                        <i class="bi bi-crosshair text-warning me-2"></i> Competitor Insights
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.backlinks') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.backlinks') }}">
                                        <i class="bi bi-link-45deg text-primary me-2"></i> Backlinks Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.audit') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.audit') }}">
                                        <i class="bi bi-shield-check text-success me-2"></i> Technical Site Audit
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.ai-visibility') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.ai-visibility') }}">
                                        <i class="bi bi-robot text-info me-2"></i> AI Visibility (LLMs)
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.local-seo') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.local-seo') }}">
                                        <i class="bi bi-geo-alt text-danger me-2"></i> Google Maps Geo-Grid
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.search-performance') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.search-performance') }}">
                                        <i class="bi bi-google text-white me-2"></i> Search Console
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider border-secondary border-opacity-50"></li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.reports') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.reports') }}">
                                        <i class="bi bi-file-earmark-bar-graph text-info me-2"></i> Reports & Exports
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item font-mono py-2 {{ request()->routeIs('openseo.settings') ? 'active text-success fw-bold' : '' }}" href="{{ route('openseo.settings') }}">
                                        <i class="bi bi-sliders text-secondary me-2"></i> Settings & API Keys
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $isShrawanozAuditActive ? 'active text-gradient fw-bold' : '' }}" href="{{ $shrawanozAuditUrl }}">
                                <i class="bi bi-radar me-1 text-success"></i> SHRAWANOZ AUDIT SEO
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('contact.*') ? 'active text-gradient fw-bold' : '' }}" href="{{ route('contact.index') }}">
                                <i class="bi bi-envelope me-1"></i> Contact
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('faq') ? 'active text-gradient fw-bold' : '' }}" href="{{ route('faq') }}">
                                <i class="bi bi-question-circle me-1"></i> FAQ
                            </a>
                        </li>
                    @endif
                </ul>

                <!-- Search form in navbar with telemetry styling -->
                <form class="d-flex nav-search-form me-3 mb-2 mb-lg-0" action="{{ route('blog.index') }}" method="GET" role="search">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text border-end-0 nav-search-addon"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input class="form-control border-start-0 nav-search-input" type="search" name="search" placeholder="John 3:16" value="{{ request('search') }}" aria-label="Search">
                    </div>
                </form>

                <!-- Action items -->
                <div class="d-flex align-items-center gap-2">
                    <!-- Dark/Light Theme Toggle -->
                    <button class="btn btn-outline-secondary btn-theme-toggle" id="themeToggleBtn" type="button" title="Toggle theme" aria-label="Toggle dark/light theme">
                        <i class="bi bi-moon-stars-fill" id="themeIcon" aria-hidden="true"></i>
                    </button>

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-tactical btn-sm px-3 rounded-pill">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                        <a href="{{ route('register') }}" class="btn btn-gradient btn-sm px-3 rounded-pill">
                            <i class="bi bi-shield-lock me-1"></i> Register
                        </a>
                    @else
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="rounded-circle" width="24" height="24">
                                <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                                @if(auth()->user()->isAdmin())
                                    <span class="badge bg-danger ms-1">Admin</span>
                                @elseif(auth()->user()->isAuthor())
                                    <span class="badge bg-info text-dark ms-1">Author</span>
                                @endif
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                @if(auth()->user()->isAdmin() || auth()->user()->isAuthor())
                                    <li>
                                        <a class="dropdown-item fw-semibold text-primary" href="{{ route('admin.dashboard') }}">
                                            <i class="bi bi-speedometer2 me-2"></i> Admin Dashboard
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('admin.posts.create') }}">
                                            <i class="bi bi-pencil-square me-2"></i> Write Article
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                @endif
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <i class="bi bi-person-gear me-2"></i> Profile Settings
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
                    @endguest
                </div>
            </div>
        </div>
    </nav>
    </header>

    <!-- Header Leaderboard Ad Banner -->
    <div class="container my-2">
        @include('components.ad-slot', ['slotName' => 'header', 'label' => 'Header Leaderboard (728x90 / Responsive)', 'minHeight' => '90px', 'class' => 'my-2'])
    </div>

    <!-- Global Toast/Alert Notifications -->
    <div class="container mt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center shadow-sm rounded-4 border-0" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2 text-success"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center shadow-sm rounded-4 border-0" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm rounded-4 border-0" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Please check the following errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    </div>

    <!-- Main Content Slot -->
    <main id="main-content" role="main" tabindex="-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="footer py-5 mt-5" role="contentinfo">
        <div class="container">
            <div class="row g-4">
                <!-- Section 1: Brand & Telemetry -->
                <div class="col-lg-6 col-md-12">
                    <a class="d-flex align-items-center text-decoration-none mb-3" href="{{ route('home') }}">
                        @if($siteLogo)
                            <img src="{{ $siteLogo }}" alt="{{ $siteName }}" width="160" height="38" class="me-2" style="max-height: 38px; width: 160px; object-fit: contain; aspect-ratio: 160 / 38;">
                        @else
                            <i class="bi bi-cpu fs-3 me-2 text-gradient"></i>
                            <span class="fs-4 fw-bold text-gradient font-cyber">{{ $siteName }}</span>
                        @endif
                    </a>
                    <p class="text-body-secondary small mb-3">
                        {{ $footerText }}
                    </p>
                    <div class="mb-3 small text-body-secondary font-mono">
                        <div class="d-flex align-items-start gap-2 mb-1">
                            <i class="bi bi-geo-alt-fill text-success flex-shrink-0 mt-1" aria-hidden="true"></i>
                            <span>House No. 1049, Jeevan Nagar, Gounchhi, FARIDABAD, Haryana 121004</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 fs-5 mt-2">
                        @if(!empty($facebookUrl))
                            <a href="{{ $facebookUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="Facebook" aria-label="Visit Shrawan Effects on Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($twitterUrl))
                            <a href="{{ $twitterUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="X (Twitter)" aria-label="Visit Shrawan Effects on X (Twitter)"><i class="bi bi-twitter-x" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($instagramUrl))
                            <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="Instagram" aria-label="Visit Shrawan Effects on Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($linkedinUrl))
                            <a href="{{ $linkedinUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="LinkedIn" aria-label="Visit Shrawan Effects on LinkedIn"><i class="bi bi-linkedin" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($youtubeUrl))
                            <a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="YouTube" aria-label="Visit Shrawan Effects on YouTube"><i class="bi bi-youtube" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($pinterestUrl))
                            <a href="{{ $pinterestUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="Pinterest" aria-label="Visit Shrawan Effects on Pinterest"><i class="bi bi-pinterest" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($whatsappUrl))
                            @php
                                $waCleanNumber = preg_replace('/[^0-9]/', '', $whatsappUrl);
                                $waLink = str_starts_with($whatsappUrl, 'http') ? $whatsappUrl : 'https://wa.me/' . $waCleanNumber;
                            @endphp
                            <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift text-success-hover" title="WhatsApp" aria-label="Chat with Shrawan Effects on WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
                        @endif
                        @if(!empty($githubUrl))
                            <a href="{{ $githubUrl }}" target="_blank" rel="noopener noreferrer" class="text-body-secondary hover-lift" title="GitHub" aria-label="Visit Shrawan Effects on GitHub"><i class="bi bi-github" aria-hidden="true"></i></a>
                        @endif
                    </div>
                </div>

                <!-- Section 2: Quick Protocols & Sectors -->
                <div class="col-lg-6 col-md-12">
                    <h6 class="fw-bold mb-3 text-gradient font-cyber">Useful Links</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <ul class="list-unstyled text-small small mb-0">
                                @php
                                    $footerMenuItems = \App\Models\MenuItem::getMenuTree('footer');
                                @endphp
                                @if($footerMenuItems->count() > 0)
                                    @foreach($footerMenuItems as $fItem)
                                        <li class="mb-2">
                                            <a class="link-secondary text-decoration-none" href="{{ $fItem->url }}" target="{{ $fItem->target }}">
                                                @if($fItem->icon) <i class="{{ $fItem->icon }} me-1"></i> @endif {{ $fItem->title }}
                                            </a>
                                        </li>
                                    @endforeach
                                @else
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('home') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>Home</a></li>
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('tools.index') ? route('tools.index') : url('/tools') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>Web Tools</a></li>
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('blog.index') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>All Articles</a></li>
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('faq') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>FAQ</a></li>
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('contact.index') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>Contact Us</a></li>
                                    <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('login') }}"><i class="bi bi-chevron-right me-1 text-success small"></i>Author Portal</a></li>
                                @endif
                            </ul>
                        </div>
                        <div class="col-6">
                            <ul class="list-unstyled text-small small mb-0">
                                <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('blog.category', 'laravel-php') }}"><i class="bi bi-terminal me-1 text-success small"></i>Laravel & PHP</a></li>
                                <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('blog.category', 'web-development') }}"><i class="bi bi-code-slash me-1 text-success small"></i>Web Dev</a></li>
                                <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('blog.category', 'ui-ux-design') }}"><i class="bi bi-palette me-1 text-success small"></i>UI/UX Design</a></li>
                                <li class="mb-2"><a class="link-secondary text-decoration-none" href="{{ route('blog.category', 'ai-machine-learning') }}"><i class="bi bi-robot me-1 text-success small"></i>AI & Agents</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Google Maps Embed (90% width, deferred on scroll to preserve CWV) -->
            <div class="row justify-content-center my-4">
                <div class="col-12 d-flex justify-content-center">
                    <div class="rounded-4 overflow-hidden shadow-lg border border-success border-opacity-25 bg-body-tertiary position-relative" style="width: 90%; max-width: 90%; height: 450px;">
                        <iframe id="footerLocationMap" title="Shrawan Effects Office Location in Faridabad, Haryana" data-lazy-src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3511.456520206179!2d77.2891763!3d28.3450445!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390cdbc8703fd121%3A0xd46ef6dd5d57375e!2sShrawan%20Effects%20-%20New%20Age%20of%20Web%20Development%20Service%20in%20Faridabad%20City!5e0!3m2!1sen!2sin!4v1795723586532!5m2!1sen!2sin" width="100%" height="450" style="border:0; width: 100%; height: 100%; display: block;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        <noscript><iframe title="Shrawan Effects Location Map" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3511.456520206179!2d77.2891763!3d28.3450445!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390cdbc8703fd121%3A0xd46ef6dd5d57375e!2sShrawan%20Effects%20-%20New%20Age%20of%20Web%20Development%20Service%20in%20Faridabad%20City!5e0!3m2!1sen!2sin!4v1795723586532!5m2!1sen!2sin" width="100%" height="450" style="border:0; width: 100%; height: 100%; display: block;" loading="lazy"></iframe></noscript>
                    </div>
                </div>
            </div>

            <hr class="my-4 border-secondary opacity-25">

            <div class="d-flex flex-wrap justify-content-between align-items-center small text-body-secondary font-mono">
                <p class="mb-0">&copy; {{ date('Y') }} Shrawan Effects - All Rights Reserved.</p>
                <p class="mb-0 text-success"><i class="bi bi-shield-check me-1"></i> Colossians 1:16</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap Bundle JS (Deferred for PageSpeed) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>

    <!-- Theme Switcher & Interactive Mouse Spotlight Script -->
    <script>
        (function() {
            const htmlElement = document.documentElement;
            const themeBtn = document.getElementById('themeToggleBtn');
            const themeIcon = document.getElementById('themeIcon');

            function getPreferredTheme() {
                const stored = localStorage.getItem('theme');
                if (stored) return stored;
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            function setTheme(theme, persist = false) {
                htmlElement.setAttribute('data-bs-theme', theme);
                htmlElement.style.colorScheme = theme;
                if (persist) {
                    try { localStorage.setItem('theme', theme); } catch (e) {}
                }
                if (themeIcon) {
                    if (theme === 'dark') {
                        themeIcon.className = 'bi bi-sun-fill text-warning';
                    } else {
                        themeIcon.className = 'bi bi-moon-stars-fill';
                    }
                }
            }

            setTheme(getPreferredTheme(), false);

            if (themeBtn) {
                themeBtn.addEventListener('click', () => {
                    const currentTheme = htmlElement.getAttribute('data-bs-theme');
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                    setTheme(newTheme, true);
                });
            }

            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                    let stored = null;
                    try { stored = localStorage.getItem('theme'); } catch (err) {}
                    if (!stored) {
                        setTheme(e.matches ? 'dark' : 'light', false);
                    }
                });
            }

            // Interactive Spotlight Mouse Follower on Cards
            document.querySelectorAll('.card-post, .spotlight-card').forEach(card => {
                card.classList.add('spotlight-card');
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                });
            });
        })();
    </script>

    <!-- Multi-level Nested Submenus Mobile/Touch Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Enhance raw tables inside articles, tool guides, and custom pages
            document.querySelectorAll('.post-content table, .tool-guide-content table, .page-content table').forEach(function(tbl) {
                // Promote first header-only row into <thead> when imported without <thead>
                if (!tbl.tHead && tbl.tBodies.length > 0 && tbl.tBodies[0].rows.length > 0) {
                    const firstRow = tbl.tBodies[0].rows[0];
                    const cells = Array.from(firstRow.cells || []);
                    if (cells.length > 0 && cells.every(function(c) { return c.tagName === 'TH'; })) {
                        const thead = tbl.createTHead();
                        thead.appendChild(firstRow);
                    }
                }

                // Clear cramped inline table/col min-widths that squeeze cell columns
                if (tbl.style && tbl.style.minWidth) {
                    tbl.style.minWidth = '100%';
                }
                tbl.querySelectorAll('col').forEach(function(col) {
                    if (col.style && col.style.minWidth) {
                        col.style.minWidth = '';
                    }
                });

                // Wrap in accessible focusable responsive table region
                if (!tbl.closest('.content-table-wrapper')) {
                    const wrapper = document.createElement('div');
                    wrapper.className = 'content-table-wrapper';
                    wrapper.setAttribute('tabindex', '0');
                    wrapper.setAttribute('role', 'region');
                    wrapper.setAttribute('aria-label', 'Comparison data table');
                    tbl.parentNode.insertBefore(wrapper, tbl);
                    wrapper.appendChild(tbl);
                }
            });

            // Lazy-load footer map iframe when approaching viewport
            const mapFrame = document.getElementById('footerLocationMap');
            if (mapFrame && mapFrame.dataset.lazySrc) {
                const loadMap = () => {
                    if (!mapFrame.src) mapFrame.src = mapFrame.dataset.lazySrc;
                };
                if ('IntersectionObserver' in window) {
                    const io = new IntersectionObserver((entries) => {
                        if (entries.some(e => e.isIntersecting)) {
                            loadMap();
                            io.disconnect();
                        }
                    }, { rootMargin: '300px 0px' });
                    io.observe(mapFrame);
                } else {
                    loadMap();
                }
            }

            // Copy Code buttons inside article/guide code blocks
            document.querySelectorAll('.post-content pre').forEach(function(pre) {
                if (pre.querySelector('.code-copy-btn')) return;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'code-copy-btn';
                btn.setAttribute('aria-label', 'Copy code snippet');
                btn.innerHTML = '<i class="bi bi-clipboard me-1" aria-hidden="true"></i>Copy';
                btn.addEventListener('click', function() {
                    const codeEl = pre.querySelector('code');
                    const txt = (codeEl ? codeEl.innerText : pre.innerText.replace(/^Copy\s*/, '')).trim();
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(txt).then(function() {
                            btn.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Copied';
                            setTimeout(function() {
                                btn.innerHTML = '<i class="bi bi-clipboard me-1" aria-hidden="true"></i>Copy';
                            }, 1800);
                        });
                    }
                });
                pre.appendChild(btn);
            });

            // Reading Progress Indicator + Article Scroll Depth & GTM dataLayer Events
            const progressBar = document.getElementById('readingProgressBar');
            const articleContent = document.querySelector('article .post-content');
            const trackedMilestones = {};
            let ticking = false;
            function updateReadingProgress() {
                ticking = false;
                if (!articleContent || !progressBar) return;
                const rect = articleContent.getBoundingClientRect();
                const total = Math.max(1, articleContent.offsetHeight - window.innerHeight * 0.6);
                const passed = Math.min(total, Math.max(0, -rect.top + window.innerHeight * 0.25));
                const pct = Math.round((passed / total) * 100);
                progressBar.style.width = pct + '%';

                [25, 50, 75, 90].forEach(function(m) {
                    if (pct >= m && !trackedMilestones[m]) {
                        trackedMilestones[m] = true;
                        window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({
                            event: 'article_scroll_depth',
                            scroll_percent: m,
                            page_path: window.location.pathname
                        });
                    }
                });
            }
            if (articleContent && progressBar) {
                window.addEventListener('scroll', function() {
                    if (!ticking) {
                        ticking = true;
                        requestAnimationFrame(updateReadingProgress);
                    }
                }, { passive: true });
            }

            // Track meaningful UX/CRO interactions via dataLayer (GTM-5W9N6Z6K compatible)
            document.addEventListener('submit', function(e) {
                const form = e.target;
                if (!form || !form.tagName) return;
                window.dataLayer = window.dataLayer || [];
                const action = (form.getAttribute('action') || '').toLowerCase();
                if (form.getAttribute('role') === 'search') {
                    const q = form.querySelector('input[name="search"]');
                    window.dataLayer.push({ event: 'site_search', search_term: q ? q.value.trim() : '' });
                } else if (action.includes('newsletter')) {
                    window.dataLayer.push({ event: 'newsletter_signup_attempt', page_path: window.location.pathname });
                } else if (action.includes('contact')) {
                    window.dataLayer.push({ event: 'contact_form_submit', page_path: window.location.pathname });
                }
            });

            document.addEventListener('click', function(e) {
                const link = e.target.closest('a[href]');
                if (!link) return;
                const href = link.getAttribute('href') || '';
                if (href.startsWith('http') && !href.includes(window.location.hostname)) {
                    window.dataLayer = window.dataLayer || [];
                    window.dataLayer.push({
                        event: 'outbound_click',
                        link_url: href,
                        link_text: (link.textContent || '').trim().slice(0, 80)
                    });
                }
            });

            document.querySelectorAll('.dropdown-submenu > a.dropdown-toggle').forEach(function(toggleLink) {
                toggleLink.addEventListener('click', function(e) {
                    if (window.innerWidth < 992 || ('ontouchstart' in window)) {
                        e.preventDefault();
                        e.stopPropagation();
                        const currentSubmenu = this.nextElementSibling;
                        if (currentSubmenu && currentSubmenu.classList.contains('dropdown-menu')) {
                            const parentUl = this.closest('.dropdown-menu');
                            if (parentUl) {
                                parentUl.querySelectorAll('.dropdown-menu.show').forEach(function(openMenu) {
                                    if (openMenu !== currentSubmenu && !currentSubmenu.contains(openMenu)) {
                                        openMenu.classList.remove('show');
                                    }
                                });
                            }
                            currentSubmenu.classList.toggle('show');
                        }
                    }
                });
            });
        });
    </script>

    <!-- Floating Anti-Inspect & Content Protection Alert Toast -->
    <div id="securityShieldToast" class="position-fixed bottom-0 start-50 translate-middle-x mb-4 px-4 py-3 bg-dark text-white rounded-pill shadow-lg border border-secondary border-opacity-50 d-none" style="z-index: 99999; backdrop-filter: blur(12px); font-size: 1rem;">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-slash-fill text-warning fs-5"></i>
            <span id="securityShieldToastMsg" class="fw-semibold">Action disabled to protect website content.</span>
        </div>
    </div>

    @if($disableScreenshot)
    <!-- Anti-Screenshot Privacy Overlay -->
    <div id="screenshotPrivacyOverlay" class="d-none">
        <div class="text-center p-4 p-md-5" style="max-width: 550px;">
            <div class="d-inline-flex p-3 rounded-circle bg-danger-subtle text-danger mb-3 shadow-lg border border-danger-subtle">
                <i class="bi bi-camera-video-off-fill fs-1"></i>
            </div>
            <h3 class="fw-bold text-white mb-2">Screen Capture Restricted</h3>
            <p class="text-white-50 mb-0 small">Screenshots, screen recording, and snippet tools are restricted on this website to protect intellectual property.</p>
        </div>
    </div>
    @endif

    <!-- Cyber Security & Anti-Inspect / Anti-Screenshot Script -->
    <script>
        (function() {
            const disableRightClick = {{ $disableRightClick ? 'true' : 'false' }};
            const disableInspect = {{ $disableInspect ? 'true' : 'false' }};
            const disableScreenshot = {{ $disableScreenshot ? 'true' : 'false' }};

            const toast = document.getElementById('securityShieldToast');
            const toastMsg = document.getElementById('securityShieldToastMsg');
            const overlay = document.getElementById('screenshotPrivacyOverlay');
            let toastTimer = null;

            function showSecurityWarning(message) {
                if (!toast) return;
                if (toastMsg) toastMsg.textContent = message;
                toast.classList.remove('d-none');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => {
                    toast.classList.add('d-none');
                }, 3000);
            }

            // 1. Block Context Menu (Right Click)
            if (disableRightClick) {
                document.addEventListener('contextmenu', function(e) {
                    const tag = e.target.tagName;
                    // Allow right click inside interactive text inputs so user can paste/edit
                    if (['INPUT', 'TEXTAREA'].includes(tag) || e.target.isContentEditable) {
                        return;
                    }
                    e.preventDefault();
                    showSecurityWarning('Right-click is disabled to protect website content.');
                    return false;
                }, false);
            }

            // 2. Block Inspect Element, DevTools, View-Source, and Save Hotkeys
            if (disableInspect) {
                document.addEventListener('keydown', function(e) {
                    const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
                    const ctrlOrCmd = isMac ? e.metaKey : e.ctrlKey;

                    // F12 -> DevTools
                    if (e.key === 'F12' || e.keyCode === 123) {
                        e.preventDefault();
                        e.stopPropagation();
                        showSecurityWarning('Developer Tools (F12) are disabled.');
                        return false;
                    }

                    // Ctrl+U / Cmd+Option+U -> View Source
                    if ((ctrlOrCmd && (e.key === 'u' || e.key === 'U' || e.keyCode === 85)) ||
                        (e.altKey && ctrlOrCmd && (e.key === 'u' || e.key === 'U'))) {
                        e.preventDefault();
                        e.stopPropagation();
                        showSecurityWarning('Viewing page source code is disabled.');
                        return false;
                    }

                    // Ctrl+Shift+I / Cmd+Option+I -> Inspect Element
                    // Ctrl+Shift+J / Cmd+Option+J -> Console
                    // Ctrl+Shift+C / Cmd+Option+C -> Element Selector
                    // Ctrl+Shift+K -> Firefox Console
                    if (ctrlOrCmd && e.shiftKey && (
                        ['I', 'i', 'J', 'j', 'C', 'c', 'K', 'k'].includes(e.key) ||
                        [73, 74, 67, 75].includes(e.keyCode)
                    )) {
                        e.preventDefault();
                        e.stopPropagation();
                        showSecurityWarning('Inspect Element and Developer Console are disabled.');
                        return false;
                    }

                    // Ctrl+S / Cmd+S -> Save Webpage
                    if (ctrlOrCmd && (e.key === 's' || e.key === 'S' || e.keyCode === 83)) {
                        if (!['INPUT', 'TEXTAREA'].includes(e.target.tagName)) {
                            e.preventDefault();
                            e.stopPropagation();
                            showSecurityWarning('Saving web page is disabled.');
                            return false;
                        }
                    }
                }, true);

                // Disable Image Dragging
                document.addEventListener('dragstart', function(e) {
                    if (e.target.tagName === 'IMG') {
                        e.preventDefault();
                        return false;
                    }
                });

                // Console Warning Shield
                try {
                    console.log('%cSTOP!', 'color: #ef4444; font-family: sans-serif; font-size: 38px; font-weight: 900; -webkit-text-stroke: 1px black;');
                    console.log('%cThis website is protected. Inspecting source code, scraping, or reverse-engineering is prohibited.', 'font-size: 14px; color: #6366f1; font-weight: 600;');
                } catch(err) {}
            }

            // 3. Anti-Screenshot & Screen Capture Protection Suite
            if (disableScreenshot) {
                let obfuscateTimeout = null;

                function triggerScreenshotObfuscation(reason) {
                    document.body.classList.add('screenshot-blur-shield');
                    if (overlay) {
                        overlay.classList.remove('d-none');
                        overlay.classList.add('active');
                    }
                    showSecurityWarning(reason || 'Screenshots and screen capture are disabled.');

                    // Clear clipboard if possible to prevent paste
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        try {
                            navigator.clipboard.writeText('Screenshots & screen recordings are restricted on this website.');
                        } catch(err) {}
                    }

                    clearTimeout(obfuscateTimeout);
                    obfuscateTimeout = setTimeout(() => {
                        document.body.classList.remove('screenshot-blur-shield');
                        if (overlay) {
                            overlay.classList.remove('active');
                            overlay.classList.add('d-none');
                        }
                    }, 2500);
                }

                // Intercept PrintScreen and Snipping Shortcuts
                window.addEventListener('keydown', function(e) {
                    const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
                    const ctrlOrCmd = isMac ? e.metaKey : e.ctrlKey;

                    // PrintScreen Key
                    if (e.key === 'PrintScreen' || e.keyCode === 44 || e.code === 'PrintScreen') {
                        e.preventDefault();
                        e.stopPropagation();
                        triggerScreenshotObfuscation('PrintScreen is disabled on this website.');
                        return false;
                    }

                    // Windows Snipping Tool (Win+Shift+S) / Mac (Cmd+Shift+3/4/5) / Ctrl+Shift+S
                    if (e.shiftKey && (
                        e.key === 's' || e.key === 'S' || e.keyCode === 83 ||
                        e.key === '3' || e.key === '4' || e.key === '5' ||
                        e.keyCode === 51 || e.keyCode === 52 || e.keyCode === 53
                    ) && (ctrlOrCmd || e.metaKey || e.altKey)) {
                        e.preventDefault();
                        e.stopPropagation();
                        triggerScreenshotObfuscation('Screen capture shortcut is disabled.');
                        return false;
                    }

                    // Ctrl+P / Cmd+P (Print to PDF / Print Dialog)
                    if (ctrlOrCmd && (e.key === 'p' || e.key === 'P' || e.keyCode === 80)) {
                        e.preventDefault();
                        e.stopPropagation();
                        triggerScreenshotObfuscation('Printing and PDF export are disabled.');
                        return false;
                    }
                }, true);

                // Keyup listener for PrintScreen (OS capture)
                window.addEventListener('keyup', function(e) {
                    if (e.key === 'PrintScreen' || e.keyCode === 44 || e.code === 'PrintScreen') {
                        triggerScreenshotObfuscation('Screen capture restricted.');
                    }
                }, true);

                // Anti-Snip Window Blur Protection: When Snipping Tool/Lightshot captures screen, browser window loses focus
                let blurTimer = null;
                window.addEventListener('blur', function() {
                    blurTimer = setTimeout(() => {
                        document.body.classList.add('screenshot-blur-shield');
                    }, 80);
                });

                window.addEventListener('focus', function() {
                    clearTimeout(blurTimer);
                    document.body.classList.remove('screenshot-blur-shield');
                    if (overlay) {
                        overlay.classList.remove('active');
                        overlay.classList.add('d-none');
                    }
                });

                // Tab/Window Visibility Change
                document.addEventListener('visibilitychange', function() {
                    if (document.hidden) {
                        document.body.classList.add('screenshot-blur-shield');
                    } else {
                        document.body.classList.remove('screenshot-blur-shield');
                    }
                });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
