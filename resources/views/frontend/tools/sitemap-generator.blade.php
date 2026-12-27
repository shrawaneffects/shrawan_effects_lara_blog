@extends('layouts.app')

@section('title', $tool->meta_title ?? 'XML Sitemap Generator (Up to 10,000 Links) - Google, Yoast, AIOSEO & Rank Math Compliant | Shrawan Effects')
@section('meta_description', $tool->meta_description ?? 'Free XML Sitemap Generator supporting up to 10,000 links for Posts, Pages, Categories, Tags, Images, Videos, and Documents following Google Search Central, Yoast SEO, Rank Math, and All in One SEO standards.')
@section('canonical_url', route('tools.sitemap-generator'))

@push('styles')
<style>
    .smg-card {
        background: rgba(9, 18, 6, 0.82);
        border: 1px solid rgba(0, 255, 102, 0.22);
        border-radius: 16px;
        backdrop-filter: blur(12px);
    }
    [data-bs-theme="light"] .smg-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        box-shadow: 0 6px 22px rgba(15, 23, 42, 0.05);
    }
    .smg-kpi {
        background: rgba(9, 18, 6, 0.72);
        border: 1px solid rgba(0, 255, 102, 0.16);
        border-radius: 12px;
        padding: 0.75rem 0.6rem;
        text-align: center;
    }
    [data-bs-theme="light"] .smg-kpi {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .smg-kpi-val {
        font-family: var(--font-cyber);
        font-weight: 800;
        font-size: 1.45rem;
        line-height: 1.15;
    }
    .smg-type-pill {
        border: 1px solid rgba(0, 255, 102, 0.25);
        border-radius: 10px;
        padding: 0.45rem 0.7rem;
        background: rgba(5, 10, 6, 0.45);
        display: flex;
        align-items: center;
        gap: 0.45rem;
        cursor: pointer;
        user-select: none;
        transition: all 0.2s ease;
        font-size: 0.85rem;
    }
    .smg-type-pill:hover {
        border-color: #00ff66;
    }
    [data-bs-theme="light"] .smg-type-pill {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .smg-file-btn {
        border: 1px solid rgba(0, 255, 102, 0.22);
        background: rgba(9, 18, 6, 0.55);
        color: inherit;
        border-radius: 10px;
        padding: 0.45rem 0.75rem;
        font-size: 0.82rem;
        font-family: var(--font-mono);
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .smg-file-btn.active,
    .smg-file-btn:hover {
        background: rgba(0, 255, 102, 0.14);
        border-color: #00ff66;
        color: #00ff66;
    }
    [data-bs-theme="light"] .smg-file-btn {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    [data-bs-theme="light"] .smg-file-btn.active,
    [data-bs-theme="light"] .smg-file-btn:hover {
        background: #dcfce7;
        border-color: #16a34a;
        color: #15803d;
    }
    .smg-xml-preview {
        background: #040805;
        color: #a7f3d0;
        border: 1px solid rgba(0, 255, 102, 0.22);
        border-radius: 12px;
        padding: 1rem;
        font-family: var(--font-mono);
        font-size: 0.8rem;
        line-height: 1.5;
        max-height: 400px;
        overflow: auto;
        white-space: pre;
        tab-size: 2;
    }
    [data-bs-theme="light"] .smg-xml-preview {
        background: #0f172a;
        color: #e2e8f0;
    }
</style>
@endpush

@section('content')
@php
    $jsVersion = file_exists(public_path('js/sitemap-generator.js')) ? filemtime(public_path('js/sitemap-generator.js')) : '1';
@endphp

<div class="py-4">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb font-mono">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tools.index') }}" class="text-decoration-none">Tools</a></li>
                <li class="breadcrumb-item active" aria-current="page">XML Sitemap Generator</li>
            </ol>
        </nav>

        <!-- Tool Header & Configuration Card -->
        <div class="smg-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-3 rounded-4 bg-success bg-opacity-10 border border-success border-opacity-50 text-success fs-3 shadow-sm">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h1 class="h3 fw-bold mb-0 font-cyber text-gradient">XML Sitemap Generator</h1>
                            <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 font-mono">
                                UP TO 10,000 LINKS
                            </span>
                            <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50 font-mono">
                                GOOGLE &bull; YOAST &bull; AIOSEO &bull; RANK MATH
                            </span>
                        </div>
                        <p class="text-body-secondary mb-0 mt-1">
                            Crawl websites or paste up to 10,000 URLs to build compliant sitemaps across Posts, Pages, Categories, Tags, Images, Videos, and Documents.
                        </p>
                    </div>
                </div>

                <!-- Past Runs & Quick Downloads -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($recentRuns->count() > 0)
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill px-3" type="button" data-bs-toggle="dropdown">
                                <i class="bi bi-clock-history me-1"></i> History ({{ $recentRuns->count() }})
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow">
                                @foreach($recentRuns as $r)
                                    <li>
                                        <a class="dropdown-item {{ $activeRun && $activeRun->id === $r->id ? 'active' : '' }}" href="{{ route('tools.sitemap-generator', ['run' => $r->id]) }}">
                                            <div class="fw-bold">{{ $r->domain }} ({{ number_format($r->total_indexable) }} URLs)</div>
                                            <small class="text-body-secondary">{{ strtoupper($r->mode) }} &bull; {{ $r->created_at->diffForHumans() }}</small>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <a id="smgDownloadZipBtn" href="{{ $activeRun ? route('tools.sitemap-generator.zip', $activeRun->id) : '#' }}" class="btn btn-sm btn-gradient rounded-pill px-3 {{ !$activeRun ? 'disabled' : '' }}">
                        <i class="bi bi-file-earmark-zip me-1"></i> Download ZIP Package
                    </a>
                    <a id="smgDownloadCombinedBtn" href="{{ $activeRun ? route('tools.sitemap-generator.xml', ['run' => $activeRun->id, 'file' => 'sitemap.xml']) : '#' }}" class="btn btn-sm btn-outline-success rounded-pill px-3 {{ !$activeRun ? 'disabled' : '' }}">
                        <i class="bi bi-filetype-xml me-1"></i> sitemap.xml
                    </a>
                    <a id="smgExportCsvBtn" href="{{ $activeRun ? route('tools.sitemap-generator.csv', $activeRun->id) : '#' }}" class="btn btn-sm btn-outline-info rounded-pill px-3 {{ !$activeRun ? 'disabled' : '' }}">
                        <i class="bi bi-filetype-csv me-1"></i> CSV
                    </a>
                </div>
            </div>

            <!-- Input Mode Tabs -->
            <ul class="nav nav-pills gap-2 mb-3" id="smgModeTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill px-3" id="tab-crawl-mode" data-bs-toggle="pill" data-bs-target="#pane-crawl-mode" type="button" role="tab">
                        <i class="bi bi-globe2 me-1"></i> Crawl Website (Up to 10,000 Links)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-3" id="tab-list-mode" data-bs-toggle="pill" data-bs-target="#pane-list-mode" type="button" role="tab">
                        <i class="bi bi-list-ul me-1"></i> Bulk URL List / Import (Up to 10,000 URLs)
                    </button>
                </li>
            </ul>

            <div class="tab-content mb-3">
                <!-- Crawl Mode -->
                <div class="tab-pane fade show active" id="pane-crawl-mode" role="tabpanel">
                    <form id="smgCrawlForm" class="row g-2 align-items-end">
                        <div class="col-lg-5">
                            <label for="smgTargetUrl" class="form-label fw-semibold mb-1">Target Website URL</label>
                            <input type="url" id="smgTargetUrl" class="form-control font-mono" value="{{ $activeRun ? $activeRun->target_url : $defaultTargetUrl }}" placeholder="https://shrawaneffects.com" required>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label for="smgMaxLinks" class="form-label fw-semibold mb-1">Max Links</label>
                            <select id="smgMaxLinks" class="form-select font-mono">
                                <option value="100">100 Links</option>
                                <option value="500">500 Links</option>
                                <option value="1000">1,000 Links</option>
                                <option value="2500" selected>2,500 Links</option>
                                <option value="5000">5,000 Links</option>
                                <option value="10000">10,000 Links (Max)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 col-lg-2">
                            <label for="smgSplitLimit" class="form-label fw-semibold mb-1">Split Per XML</label>
                            <select id="smgSplitLimit" class="form-select font-mono">
                                <option value="1000" selected>1,000 (Yoast/RankMath)</option>
                                <option value="2000">2,000 (AIOSEO)</option>
                                <option value="5000">5,000 URLs</option>
                                <option value="10000">10,000 URLs</option>
                            </select>
                        </div>
                        <div class="col-md-6 col-lg-3 d-flex gap-2">
                            <button type="submit" id="smgStartBtn" class="btn btn-gradient w-100 fw-bold rounded-pill py-2">
                                <i class="bi bi-play-fill me-1"></i> Generate Sitemap
                            </button>
                            <button type="button" id="smgStopBtn" class="btn btn-outline-danger fw-bold rounded-pill px-3 d-none">
                                <i class="bi bi-stop-fill"></i> Stop
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bulk URL List Mode -->
                <div class="tab-pane fade" id="pane-list-mode" role="tabpanel">
                    <form id="smgListForm">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <label for="smgUrlList" class="form-label fw-semibold mb-0">
                                Paste up to 10,000 URLs (one per line) or upload `.txt` / `.csv`
                            </label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="file" id="smgImportFile" accept=".txt,.csv" class="d-none">
                                <button type="button" id="smgImportFileBtn" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    <i class="bi bi-upload me-1"></i> Import .TXT / .CSV
                                </button>
                                <button type="button" id="smgLoadSampleBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                    Load Sample URLs
                                </button>
                            </div>
                        </div>
                        <textarea id="smgUrlList" rows="5" class="form-control font-mono mb-2" placeholder="https://shrawaneffects.com/&#10;https://shrawaneffects.com/blog/laravel-13-update&#10;https://shrawaneffects.com/category/web-development&#10;https://shrawaneffects.com/tag/laravel&#10;https://shrawaneffects.com/docs/company-brochure.pdf"></textarea>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <small class="text-body-secondary font-mono" id="smgListCountLabel">0 URLs detected (max 10,000)</small>
                            <button type="submit" id="smgListSubmitBtn" class="btn btn-gradient rounded-pill px-4">
                                <i class="bi bi-lightning-charge-fill me-1"></i> Build Classified XML Sitemaps
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Content Types to Include -->
            <div class="pt-3 border-top border-secondary border-opacity-25">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-semibold small text-uppercase text-success font-mono">
                        <i class="bi bi-check2-square me-1"></i> Content &amp; Media Types Included
                    </span>
                    <div class="d-flex gap-2">
                        <button type="button" id="smgSelectAllTypes" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0">Select All</button>
                        <button type="button" id="smgClearAllTypes" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0">Clear</button>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    @foreach($entityTypes as $typeKey => $meta)
                        <div class="col-6 col-md-4 col-lg-3">
                            <label class="smg-type-pill">
                                <input type="checkbox" class="form-check-input mt-0 smg-type-checkbox" value="{{ $typeKey }}" checked>
                                <i class="bi {{ $meta['icon'] }} text-{{ $meta['color'] }}"></i>
                                <span class="text-truncate">{{ $meta['label'] }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>

                <!-- Google + Yoast + AIOSEO + Rank Math Recommendations -->
                <div class="row g-2 align-items-center pt-2 border-top border-secondary border-opacity-25 small">
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optGoogleCleanMode" checked>
                            <label class="form-check-label" for="optGoogleCleanMode">Google Clean Mode (Omit priority/freq)</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optStrictIndexable" checked>
                            <label class="form-check-label" for="optStrictIndexable">Exclude 3xx/4xx, noindex &amp; canonicalized</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optIncludeLastmod" checked>
                            <label class="form-check-label" for="optIncludeLastmod">Honest W3C &lt;lastmod&gt; Dates</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optEmbedImages" checked>
                            <label class="form-check-label" for="optEmbedImages">Inline &lt;image:image&gt; &amp; &lt;video:video&gt;</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optExcludeQueryParams" checked>
                            <label class="form-check-label" for="optExcludeQueryParams">Drop UTM/Filter Query Traps</label>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 col-lg-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="optIncludeXsl" checked>
                            <label class="form-check-label" for="optIncludeXsl">Yoast/RankMath XSL Stylesheet</label>
                        </div>
                    </div>
                    <div class="col-md-8 col-lg-6">
                        <div class="d-flex align-items-center gap-2">
                            <label for="optArchitecture" class="fw-semibold text-body-secondary text-nowrap mb-0">Structure:</label>
                            <select id="optArchitecture" class="form-select form-select-sm font-mono">
                                <option value="modular" selected>Modular Sitemap Index (sitemap_index.xml + split sub-sitemaps)</option>
                                <option value="combined">Single Combined Sitemap (sitemap.xml)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Crawl Progress -->
            <div id="smgProgressBox" class="mt-3 p-3 rounded-3 border border-success border-opacity-25 bg-dark bg-opacity-25 d-none">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="fw-bold text-success font-mono" id="smgProgressText">
                        <span class="spinner-border spinner-border-sm me-2" role="status"></span> Crawling &amp; classifying URLs...
                    </span>
                    <span class="font-mono text-body-secondary" id="smgProgressCount">0 crawled / 0 discovered</span>
                </div>
                <div class="progress" style="height: 10px;">
                    <div id="smgProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 5%"></div>
                </div>
            </div>

            <div id="smgAlertBox" class="alert alert-danger mt-3 mb-0 d-none"></div>
        </div>

        <!-- KPI Stats Strip -->
        <div class="row g-2 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Discovered</small>
                    <div class="smg-kpi-val text-info" id="kpiDiscovered">{{ number_format($activeRun->total_discovered ?? 0) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Indexable XML</small>
                    <div class="smg-kpi-val text-success" id="kpiIndexable">{{ number_format($activeRun->total_indexable ?? 0) }}</div>
                </div>
            </div>
            <div class="col-4 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Posts / Pages</small>
                    <div class="smg-kpi-val text-body" id="kpiPostsPages">
                        {{ number_format((($activeRun->type_counts['post'] ?? 0) + ($activeRun->type_counts['page'] ?? 0))) }}
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Cat / Tags</small>
                    <div class="smg-kpi-val text-warning" id="kpiTax">
                        {{ number_format((($activeRun->type_counts['category'] ?? 0) + ($activeRun->type_counts['tag'] ?? 0))) }}
                    </div>
                </div>
            </div>
            <div class="col-4 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Media &amp; Docs</small>
                    <div class="smg-kpi-val text-primary" id="kpiMediaDocs">
                        {{ number_format((($activeRun->type_counts['image'] ?? 0) + ($activeRun->type_counts['video'] ?? 0) + ($activeRun->type_counts['document'] ?? 0))) }}
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4 col-lg-2">
                <div class="smg-kpi">
                    <small class="text-body-secondary text-uppercase d-block">Excluded</small>
                    <div class="smg-kpi-val text-danger" id="kpiExcluded">{{ number_format($activeRun->total_excluded ?? 0) }}</div>
                </div>
            </div>
        </div>

        <!-- Generated XML Preview & File Switcher -->
        <div class="smg-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0"><i class="bi bi-file-earmark-code text-success me-2"></i>Generated Sitemap Files &amp; Live XML Preview</h2>
                    <small class="text-body-secondary">Switch files below to inspect `sitemap_index.xml`, split sitemaps, combined `sitemap.xml`, or `robots.txt` directive.</small>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" id="smgCopyXmlBtn" class="btn btn-sm btn-outline-success rounded-pill px-3" {{ !$activeRun ? 'disabled' : '' }}>
                        <i class="bi bi-copy me-1"></i> Copy XML
                    </button>
                    <a id="smgDownloadActiveXmlBtn" href="{{ $activeRun ? route('tools.sitemap-generator.xml', ['run' => $activeRun->id, 'file' => 'sitemap_index.xml']) : '#' }}" class="btn btn-sm btn-outline-info rounded-pill px-3 {{ !$activeRun ? 'disabled' : '' }}">
                        <i class="bi bi-download me-1"></i> Download Active File
                    </a>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mb-3" id="smgFileTabs"></div>

            <pre class="smg-xml-preview mb-0" id="smgXmlPreview">@if(!$activeRun)&lt;!-- Enter a target website URL or paste up to 10,000 URLs above and click Generate Sitemap. --&gt;@endif</pre>
        </div>

        <!-- Discovered URLs Explorer -->
        <div class="smg-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0"><i class="bi bi-table text-info me-2"></i>URL Inventory &amp; Indexability Classification</h2>
                <div class="d-flex flex-wrap gap-2">
                    <input type="text" id="smgSearchInput" class="form-control form-control-sm" style="width: 220px;" placeholder="Filter URL, title, reason...">
                    <select id="smgTypeFilter" class="form-select form-select-sm" style="width: 170px;">
                        <option value="">All Types</option>
                        @foreach($entityTypes as $typeKey => $meta)
                            <option value="{{ $typeKey }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                    <select id="smgIndexableFilter" class="form-select form-select-sm" style="width: 160px;">
                        <option value="">All Statuses</option>
                        <option value="1">Included in XML</option>
                        <option value="0">Excluded</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-2">
                    <thead>
                        <tr>
                            <th>URL</th>
                            <th>Type</th>
                            <th>HTTP</th>
                            <th>XML Status</th>
                            <th>Media</th>
                            <th>Lastmod</th>
                        </tr>
                    </thead>
                    <tbody id="smgItemsTbody">
                        <tr>
                            <td colspan="6" class="text-center py-4 text-body-secondary">No sitemap run selected yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                <small class="text-body-secondary font-mono" id="smgPaginationInfo"></small>
                <div class="btn-group btn-group-sm" id="smgPaginationBtns"></div>
            </div>
        </div>
    </div>
</div>

<!-- Tool In-Depth Guide, TOC, FAQs & Related Widgets -->
@include('frontend.services.partials.tool-guide', [
    'tool' => $tool ?? null,
    'relatedTools' => $relatedTools ?? null,
    'relatedPosts' => $relatedPosts ?? null,
])

@push('scripts')
<script>
window.SITEMAP_GEN_CONFIG = {
    csrfToken: @json(csrf_token()),
    activeRunId: @json($activeRun ? $activeRun->id : null),
    activeStatus: @json($activeRun ? $activeRun->status : null),
    startUrl: @json(route('tools.sitemap-generator.start')),
    listUrl: @json(route('tools.sitemap-generator.list')),
    baseRunUrl: @json(url('/tools/sitemap-generator'))
};
</script>
<script src="{{ asset('js/sitemap-generator.js') }}?v={{ $jsVersion }}" defer></script>
@endpush
@endsection
