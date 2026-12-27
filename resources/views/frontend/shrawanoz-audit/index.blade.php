@extends('layouts.app')

@section('title', 'SHRAWANOZ AUDIT SEO - Full-Website Technical SEO Crawler & Issue Analyzer')
@section('meta_description', 'Crawl every page of your website with SHRAWANOZ AUDIT SEO to detect 25 technical SEO issues including Missing Title/Description, Duplicate Content, Redirect Chains, 4xx/5xx Errors, X-Robots, Meta Noindex, Thin Content, and Slow Load Times.')
@section('canonical_url', route('shrawanoz.audit'))

@push('styles')
<style>
    .shz-card {
        background: rgba(9, 18, 6, 0.82);
        border: 1px solid rgba(0, 255, 102, 0.22);
        border-radius: 16px;
        backdrop-filter: blur(12px);
    }
    [data-bs-theme="light"] .shz-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 6px 22px rgba(15, 23, 42, 0.05);
    }

    .shz-kpi-card {
        background: rgba(9, 18, 6, 0.78);
        border: 1px solid rgba(0, 255, 102, 0.18);
        border-radius: 14px;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }
    .shz-kpi-card:hover {
        transform: translateY(-2px);
        border-color: rgba(0, 255, 102, 0.45);
    }
    [data-bs-theme="light"] .shz-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }

    .shz-stat-num {
        font-family: var(--font-cyber);
        font-weight: 800;
        font-size: 1.95rem;
        line-height: 1.1;
    }

    .shz-issue-tile {
        background: rgba(14, 24, 10, 0.75);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 0.7rem 0.85rem;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: left;
        width: 100%;
    }
    .shz-issue-tile:hover,
    .shz-issue-tile.active {
        border-color: #00ff66;
        background: rgba(0, 255, 102, 0.1);
        transform: translateY(-1px);
    }
    [data-bs-theme="light"] .shz-issue-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    [data-bs-theme="light"] .shz-issue-tile:hover,
    [data-bs-theme="light"] .shz-issue-tile.active {
        background: #f0fdf4;
        border-color: #16a34a;
    }

    .shz-table th {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }
    .shz-table td {
        font-size: 0.92rem;
        vertical-align: middle;
    }

    .shz-chart-wrap {
        position: relative;
        height: 270px;
        width: 100%;
    }
</style>
@endpush

@section('content')
@php
    $jsVersion = file_exists(public_path('js/shrawanoz-audit.js')) ? filemtime(public_path('js/shrawanoz-audit.js')) : '1';
@endphp

<div class="py-4">
    <div class="container">
        <!-- Top Brand Header & Site Crawler Control Bar -->
        <div class="shz-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-4 bg-success bg-opacity-10 border border-success border-opacity-50 text-success fs-3 shadow-sm">
                        <i class="bi bi-radar"></i>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h1 class="h3 fw-bold mb-0 font-cyber text-gradient">SHRAWANOZ AUDIT SEO</h1>
                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono">
                                FULL-SITE CRAWLER
                            </span>
                            <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50 font-mono">
                                25 TECHNICAL CHECKS
                            </span>
                        </div>
                        <p class="text-body-secondary mb-0 mt-1">
                            Crawl every page of your entire website to inspect HTTP status codes, redirect chains, meta tags, H1s, canonicals, duplicate content, robots directives, and speed.
                        </p>
                    </div>
                </div>

                <!-- Past Audit Run Switcher & Exports -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($recentRuns->count() > 0)
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-clock-history me-1"></i> Audit History ({{ $recentRuns->count() }})
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                                @foreach($recentRuns as $r)
                                    <li>
                                        <a class="dropdown-item {{ $activeRun && $activeRun->id === $r->id ? 'active' : '' }}" href="{{ route('shrawanoz.audit', ['run' => $r->id]) }}">
                                            <div class="fw-bold">{{ $r->domain }} (Score: {{ $r->health_score }}%)</div>
                                            <small class="text-body-secondary">{{ $r->total_crawled }} pages &bull; {{ $r->total_issues }} issues &bull; {{ $r->created_at->diffForHumans() }}</small>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-success dropdown-toggle rounded-pill px-3" id="exportDropdownBtn" type="button" data-bs-toggle="dropdown" {{ !$activeRun ? 'disabled' : '' }}>
                            <i class="bi bi-download me-1"></i> Export CSV
                        </button>
                        <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                            <li><a class="dropdown-item" id="exportIssuesLink" href="{{ $activeRun ? route('shrawanoz.audit.export', ['run' => $activeRun->id, 'type' => 'issues']) : '#' }}"><i class="bi bi-bug me-2 text-danger"></i> Export All Issues (CSV)</a></li>
                            <li><a class="dropdown-item" id="exportPagesLink" href="{{ $activeRun ? route('shrawanoz.audit.export', ['run' => $activeRun->id, 'type' => 'pages']) : '#' }}"><i class="bi bi-file-earmark-spreadsheet me-2 text-info"></i> Export All Crawled Pages (CSV)</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Crawl Launcher Form -->
            <form id="shzStartForm" class="row g-2 align-items-end">
                <div class="col-lg-5">
                    <label for="shzTargetUrl" class="form-label fw-semibold mb-1">
                        <i class="bi bi-globe2 text-success me-1"></i> Target Website URL
                    </label>
                    <input type="url" id="shzTargetUrl" class="form-control font-mono" value="{{ $activeRun ? $activeRun->target_url : $defaultTargetUrl }}" placeholder="https://shrawaneffects.com" required>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <label for="shzMaxPages" class="form-label fw-semibold mb-1">Max Pages</label>
                    <select id="shzMaxPages" class="form-select font-mono">
                        <option value="50">50 Pages</option>
                        <option value="150">150 Pages</option>
                        <option value="250" selected>250 Pages</option>
                        <option value="500">500 Pages</option>
                        <option value="1000">1,000 Pages</option>
                    </select>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <label for="shzBatchSize" class="form-label fw-semibold mb-1">Crawl Concurrency</label>
                    <select id="shzBatchSize" class="form-select font-mono">
                        <option value="3">3 Pages / Batch</option>
                        <option value="5" selected>5 Pages / Batch</option>
                        <option value="8">8 Pages / Batch</option>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-3 d-flex gap-2">
                    <button type="submit" id="shzStartBtn" class="btn btn-gradient w-100 fw-bold rounded-pill py-2">
                        <i class="bi bi-play-fill me-1"></i> Start SEO Audit
                    </button>
                    <button type="button" id="shzStopBtn" class="btn btn-outline-danger fw-bold rounded-pill px-3 d-none">
                        <i class="bi bi-stop-fill"></i> Stop
                    </button>
                </div>
            </form>

            <!-- Live Crawl Progress HUD -->
            <div id="shzProgressBox" class="mt-3 p-3 rounded-3 border border-success border-opacity-25 bg-dark bg-opacity-25 d-none">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold text-success font-mono" id="shzProgressStatusText">
                        <span class="spinner-border spinner-border-sm me-2" role="status"></span> Initializing Full-Website Crawler...
                    </span>
                    <span class="font-mono text-body-secondary" id="shzProgressNumbers">0 / 0 crawled</span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div id="shzProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 5%"></div>
                </div>
            </div>

            <div id="shzAlertBox" class="alert alert-danger mt-3 mb-0 d-none"></div>
        </div>

        <!-- Overview KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Health Score</span>
                    <div class="shz-stat-num text-success" id="kpiHealthScore">{{ $activeRun->health_score ?? '--' }}%</div>
                    <small class="text-body-secondary" id="kpiRunStatus">{{ $activeRun ? strtoupper($activeRun->status) : 'READY' }}</small>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Pages Crawled</span>
                    <div class="shz-stat-num text-info" id="kpiCrawled">{{ $activeRun->total_crawled ?? 0 }}</div>
                    <small class="text-body-secondary" id="kpiDiscovered">{{ $activeRun->total_discovered ?? 0 }} discovered</small>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Critical Errors</span>
                    <div class="shz-stat-num text-danger" id="kpiErrors">{{ $activeRun->total_errors ?? 0 }}</div>
                    <small class="text-danger">High priority</small>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Warnings</span>
                    <div class="shz-stat-num text-warning" id="kpiWarnings">{{ $activeRun->total_warnings ?? 0 }}</div>
                    <small class="text-warning">Medium priority</small>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Notices</span>
                    <div class="shz-stat-num text-primary" id="kpiNotices">{{ $activeRun->total_notices ?? 0 }}</div>
                    <small class="text-body-secondary">Optimizations</small>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="shz-kpi-card p-3 h-100 text-center">
                    <span class="text-body-secondary text-uppercase small fw-semibold d-block mb-1">Avg Load Time</span>
                    <div class="shz-stat-num text-body" id="kpiAvgLoad">{{ $activeRun ? ($activeRun->avg_load_time_ms . 'ms') : '--' }}</div>
                    <small class="text-body-secondary">Server TTFB + HTML</small>
                </div>
            </div>
        </div>

        <!-- Analytics Charts Row -->
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="shz-card p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0"><i class="bi bi-bar-chart-fill text-success me-2"></i>Issues by Category</h5>
                            <small class="text-body-secondary">Distribution across technical SEO pillars</small>
                        </div>
                    </div>
                    <div class="shz-chart-wrap">
                        <canvas id="shzCategoryChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="shz-card p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-bold mb-0"><i class="bi bi-pie-chart-fill text-info me-2"></i>HTTP Status & Indexability</h5>
                            <small class="text-body-secondary">2xx vs 3xx Redirects vs 4xx/5xx Errors</small>
                        </div>
                    </div>
                    <div class="shz-chart-wrap">
                        <canvas id="shzStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- All 25 Technical SEO Checks Interactive Matrix -->
        <div class="shz-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap-fill text-success me-2"></i>All 25 SEO Audit Checks</h5>
                    <small class="text-body-secondary">Click any issue card below to filter the Discovered Issues Explorer</small>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="shzClearIssueTileFilter">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Show All Issues
                </button>
            </div>

            <div class="row g-2" id="shzIssueMatrixGrid">
                @foreach($issueCatalog as $key => $meta)
                    @php
                        $count = $activeRun && is_array($activeRun->issue_summary) ? (int) ($activeRun->issue_summary[$key] ?? 0) : 0;
                        $badgeColor = $meta['severity'] === 'critical' ? 'danger' : ($meta['severity'] === 'warning' ? 'warning' : 'info');
                    @endphp
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <button type="button" class="shz-issue-tile" data-issue-key="{{ $key }}">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="badge bg-{{ $badgeColor }} bg-opacity-25 text-{{ $badgeColor }} font-mono" style="font-size: 0.72rem;">
                                    {{ strtoupper($meta['severity']) }}
                                </span>
                                <span class="fw-bold font-mono {{ $count > 0 ? 'text-' . $badgeColor : 'text-success' }} shz-tile-count" data-count-key="{{ $key }}">
                                    {{ $count }}
                                </span>
                            </div>
                            <div class="fw-semibold text-body small text-truncate" title="{{ $meta['label'] }}">
                                {{ $meta['label'] }}
                            </div>
                            <div class="text-body-secondary text-truncate" style="font-size: 0.75rem;">
                                {{ $meta['category'] }}
                            </div>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Detailed Data Explorer Tabs -->
        <div class="shz-card p-3 p-md-4 mb-4">
            <ul class="nav nav-pills gap-2 mb-4" id="shzExplorerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill fw-semibold" id="tab-issues-btn" data-bs-toggle="pill" data-bs-target="#tab-issues" type="button" role="tab">
                        <i class="bi bi-exclamation-diamond me-1"></i> Discovered Issues (<span id="tabIssuesCount">{{ $activeRun->total_issues ?? 0 }}</span>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill fw-semibold" id="tab-pages-btn" data-bs-toggle="pill" data-bs-target="#tab-pages" type="button" role="tab">
                        <i class="bi bi-files me-1"></i> Crawled Pages (<span id="tabPagesCount">{{ $activeRun->total_crawled ?? 0 }}</span>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill fw-semibold" id="tab-redirects-btn" data-bs-toggle="pill" data-bs-target="#tab-redirects" type="button" role="tab">
                        <i class="bi bi-signpost-split me-1"></i> Redirects &amp; 4xx/5xx Matrix
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: DISCOVERED ISSUES -->
                <div class="tab-pane fade show active" id="tab-issues" role="tabpanel">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <input type="text" id="filterIssueSearch" class="form-control form-control-sm" placeholder="Search URL, issue name, or details...">
                        </div>
                        <div class="col-md-3">
                            <select id="filterIssueKey" class="form-select form-select-sm">
                                <option value="">All 25 Issue Types</option>
                                @foreach($issueCatalog as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select id="filterIssueSeverity" class="form-select form-select-sm">
                                <option value="">All Severities</option>
                                <option value="critical">Critical</option>
                                <option value="warning">Warning</option>
                                <option value="notice">Notice</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="filterIssueCategory" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                <option value="Redirects & HTTP">Redirects &amp; HTTP</option>
                                <option value="Titles">Titles</option>
                                <option value="Meta & Descriptions">Meta &amp; Descriptions</option>
                                <option value="Headings & Canonical">Headings &amp; Canonical</option>
                                <option value="Content Quality">Content Quality</option>
                                <option value="Indexability & Robots">Indexability &amp; Robots</option>
                                <option value="URL & Performance">URL &amp; Performance</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover shz-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Severity</th>
                                    <th>Issue Type</th>
                                    <th>Page URL</th>
                                    <th class="text-center">Status</th>
                                    <th>Diagnostics &amp; Recommendation</th>
                                </tr>
                            </thead>
                            <tbody id="shzIssuesTableBody">
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-body-secondary">
                                        @if($activeRun)
                                            Loading audit issues...
                                        @else
                                            Click <strong>Start SEO Audit</strong> above to crawl your website and detect SEO issues.
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-secondary border-opacity-25">
                        <small class="text-body-secondary font-mono" id="issuesPaginationInfo"></small>
                        <ul class="pagination pagination-sm mb-0" id="issuesPaginationControls"></ul>
                    </div>
                </div>

                <!-- TAB 2: ALL CRAWLED PAGES -->
                <div class="tab-pane fade" id="tab-pages" role="tabpanel">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <input type="text" id="filterPageSearch" class="form-control form-control-sm" placeholder="Filter crawled pages by URL, Title, or H1...">
                        </div>
                        <div class="col-md-3">
                            <select id="filterPageStatus" class="form-select form-select-sm">
                                <option value="">All Status Codes</option>
                                <option value="2xx">2xx OK</option>
                                <option value="3xx">3xx Redirected</option>
                                <option value="4xx">4xx Errors</option>
                                <option value="5xx">5xx Errors</option>
                                <option value="issues">Pages With Issues</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover shz-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>URL</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Load</th>
                                    <th>Title (Chars)</th>
                                    <th class="text-end">Words</th>
                                    <th class="text-center">H1s</th>
                                    <th class="text-center">Issues</th>
                                    <th>Inspect</th>
                                </tr>
                            </thead>
                            <tbody id="shzPagesTableBody">
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-body-secondary">Select a completed audit or run a crawl to inspect crawled pages.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-secondary border-opacity-25">
                        <small class="text-body-secondary font-mono" id="pagesPaginationInfo"></small>
                        <ul class="pagination pagination-sm mb-0" id="pagesPaginationControls"></ul>
                    </div>
                </div>

                <!-- TAB 3: REDIRECTS & 4XX/5XX MATRIX -->
                <div class="tab-pane fade" id="tab-redirects" role="tabpanel">
                    <div class="table-responsive">
                        <table class="table table-hover shz-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Initial URL</th>
                                    <th class="text-center">Final Status</th>
                                    <th class="text-center">Hops</th>
                                    <th>Redirect Chain Trace / Final Destination</th>
                                    <th>Found On URL</th>
                                </tr>
                            </thead>
                            <tbody id="shzRedirectsTableBody">
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-body-secondary">No redirects or 4xx/5xx URLs recorded yet.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Page Technical Inspector Modal -->
<div class="modal fade" id="shzPageInspectorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content bg-body border border-success border-opacity-25 rounded-4">
            <div class="modal-header border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-code text-success me-2"></i>Page SEO Inspection</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="shzPageInspectorBody"></div>
        </div>
    </div>
</div>

@if($tool)
    @include('frontend.services.partials.tool-guide', [
        'tool' => $tool,
        'relatedTools' => $relatedTools ?? null,
        'relatedPosts' => $relatedPosts ?? null,
    ])
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    window.SHRAWANOZ_AUDIT_CONFIG = {
        activeRunId: {{ $activeRun ? (int) $activeRun->id : 'null' }},
        activeRunStatus: @json($activeRun ? $activeRun->status : null),
        initialAnalytics: @json($initialAnalytics ?? null),
        startUrl: @json(route('shrawanoz.audit.start')),
        baseUrl: @json(url('/shrawanoz-audit-seo')),
        csrfToken: @json(csrf_token()),
    };
</script>
<script src="{{ asset('js/shrawanoz-audit.js') }}?v={{ $jsVersion }}" defer></script>
@endpush
