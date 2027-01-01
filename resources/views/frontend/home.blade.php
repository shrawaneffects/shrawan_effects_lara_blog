@extends('layouts.app')

@php
    $hpCustomTitle = \App\Models\Setting::get('homepage_meta_title');
    $siteName = \App\Models\Setting::get('site_name', config('app.name', 'Shrawan Effects'));
    $siteTagline = \App\Models\Setting::get('site_tagline');
    
    // High-CTR, authoritative SEO title
    if (!empty($hpCustomTitle)) {
        $hpMetaTitle = $hpCustomTitle;
    } elseif (!empty($siteTagline) && $siteTagline !== 'Tech update available here') {
        $hpMetaTitle = $siteName . ' - ' . $siteTagline;
    } else {
        $hpMetaTitle = $siteName . ' | Fullstack Web Development, AI Automation & Tech Insights';
    }

    $hpCustomDesc = \App\Models\Setting::get('homepage_meta_description');
    if (!empty($hpCustomDesc) && !str_starts_with($hpCustomDesc, 'Shrawan Effects is a website where you can always find tech-relevant content')) {
        $hpMetaDesc = $hpCustomDesc;
    } else {
        $hpMetaDesc = 'Explore cutting-edge fullstack web development, Laravel & React engineering, AI automation solutions, and expert technology insights at Shrawan Effects.';
    }

    $hpMetaKeywords = \App\Models\Setting::get('homepage_meta_keywords', 'fullstack web development, laravel 12, react, php, ai automation, openseo suite, tech tutorials, shrawan effects');
@endphp

@section('title', $hpMetaTitle)
@section('meta_description', $hpMetaDesc)
@section('meta_keywords', $hpMetaKeywords)
@section('og_title', $hpMetaTitle)

@php
    $leadHeroPost = (isset($featuredPosts) && $featuredPosts->count() > 0) ? $featuredPosts->first() : null;
@endphp
@section('lcp_preload')
@if($leadHeroPost && $leadHeroPost->image_url)
    <link rel="preload" as="image" href="{{ $leadHeroPost->image_url }}" fetchpriority="high">
@endif
@endsection
@section('og_description', $hpMetaDesc)
@section('twitter_title', $hpMetaTitle)
@section('twitter_description', $hpMetaDesc)
@section('canonical_url', 'https://shrawaneffects.com')

@push('schema')
{!! \App\Services\Seo\SeoSchemaService::generateHomepageSchema() !!}
@endpush

@section('content')
    <!-- Hero Bento Grid / Featured Section -->
    @if($featuredPosts->count() > 0)
        <section class="hero-banner">
            <div class="container position-relative" style="z-index: 1;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-15">
                    <div>
                        <h1 class="h3 fw-bold mb-1 text-gradient">Fullstack Engineering, AI Automation &amp; Tech Insights</h1>
                        <p class="text-body-secondary small mb-0">Practical tutorials, system architecture deep dives, and free browser-based developer &amp; SEO tools.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('blog.index') }}" class="btn btn-sm btn-tactical rounded-pill px-3">Browse Articles</a>
                        <a href="{{ route('tools.index') }}" class="btn btn-sm btn-gradient rounded-pill px-3">Free SEO Tools</a>
                    </div>
                </div>
                <div class="bento-grid">
                    <!-- Main Lead Hero Post (7 Columns Bento Cell) -->
                    @php
                        $leadPost = $featuredPosts->first();
                        $leadDim = $leadPost->image_dimensions;
                    @endphp
                    <div class="bento-span-7 d-flex">
                        <article class="card card-post bento-card spotlight-card w-100 position-relative d-flex flex-column">
                            <div class="post-thumb-container position-relative">
                                <img src="{{ $leadPost->image_url }}" class="featured-thumb" alt="{{ $leadPost->title }}" width="{{ $leadDim['width'] }}" height="{{ $leadDim['height'] }}" style="width: 100%; height: auto; display: block;" fetchpriority="high" loading="eager" decoding="async">
                                <div class="position-absolute top-0 end-0 m-3">
                                    <span class="badge priority-intel-badge">
                                        <i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i> Featured
                                    </span>
                                </div>
                            </div>
                            <div class="card-body p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="mb-2 d-flex align-items-center gap-2">
                                        @if($leadPost->category)
                                            <a href="{{ route('blog.category', $leadPost->category->slug) }}" class="badge badge-category text-white text-decoration-none" style="background-color: {{ $leadPost->category->color }};">
                                                {{ $leadPost->category->name }}
                                            </a>
                                        @endif
                                    </div>
                                    <h2 class="h4 card-title fw-bold">
                                        <a href="{{ route('blog.show', $leadPost->slug) }}" class="text-decoration-none text-body stretched-link">
                                            {{ $leadPost->title }}
                                        </a>
                                    </h2>
                                    <p class="card-text text-body-secondary mt-2">{{ $leadPost->excerpt }}</p>
                                </div>
                                <div class="d-flex align-items-center mt-auto pt-3 border-top border-secondary border-opacity-25">
                                    <img src="{{ $leadPost->author->avatar_url }}" alt="{{ $leadPost->author->name }}" class="author-avatar me-3" width="40" height="40" loading="lazy" decoding="async">
                                    <div class="d-flex flex-column">
                                        <h6 class="mb-0 fw-semibold">{{ $leadPost->author->name }}</h6>
                                        <span class="text-body-secondary font-mono small">
                                            {{ $leadPost->published_at ? $leadPost->published_at->format('M d, Y') : 'Recently' }} &bull; {{ $leadPost->reading_time }} MIN READ
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>

                    <!-- Secondary Bento Stack (5 Columns Bento Column) -->
                    <div class="bento-span-5 d-flex flex-column gap-3">
                        @foreach($featuredPosts->skip(1) as $fPost)
                            @php $fDim = $fPost->image_dimensions; @endphp
                            <article class="card card-post bento-card spotlight-card flex-grow-1 d-flex flex-column">
                                <div class="post-thumb-container position-relative">
                                    <img src="{{ $fPost->thumbnail_url }}" class="img-fluid w-100 post-thumb" alt="{{ $fPost->title }}" width="{{ $fDim['width'] }}" height="{{ $fDim['height'] }}" style="width: 100%; height: auto; display: block;" loading="lazy" decoding="async">
                                </div>
                                <div class="card-body p-3 p-md-4 d-flex flex-column">
                                    <div class="mb-2">
                                        @if($fPost->category)
                                            <a href="{{ route('blog.category', $fPost->category->slug) }}" class="badge badge-category text-white text-decoration-none" style="background-color: {{ $fPost->category->color }};">
                                                {{ $fPost->category->name }}
                                            </a>
                                        @endif
                                    </div>
                                    <h5 class="fw-bold mb-2 card-title">
                                        <a href="{{ route('blog.show', $fPost->slug) }}" class="text-decoration-none text-body stretched-link">
                                            {{ $fPost->title }}
                                        </a>
                                    </h5>
                                    <p class="card-text text-body-secondary mt-1 mb-3 small">
                                        {{ Str::limit($fPost->excerpt, 100) }}
                                    </p>
                                    <div class="d-flex align-items-center justify-content-between mt-auto pt-2 border-top border-secondary border-opacity-25 text-body-secondary font-mono small">
                                        <div class="d-flex align-items-center gap-2">
                                            @if($fPost->author)
                                                <img src="{{ $fPost->author->avatar_url }}" alt="{{ $fPost->author->name }}" class="rounded-circle author-avatar" width="22" height="22" loading="lazy" decoding="async" style="width: 22px; height: 22px;">
                                                <span>{{ $fPost->author->name }}</span>
                                            @endif
                                        </div>
                                        <div>
                                            <span>{{ $fPost->published_at ? $fPost->published_at->format('M d, Y') : 'Recent' }}</span>
                                            <span class="mx-1">&bull;</span>
                                            <span class="text-success"><i class="bi bi-clock me-1"></i>{{ $fPost->reading_time }}m</span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach

                        <!-- Quick SEO & Web Tools Navy Bento Tile -->
                        <div class="bento-card-navy p-3 p-md-4 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge rounded-pill font-mono" style="background: #2E6E65; color: #F4F7ED; border: 1px solid #86EE60;">
                                    <i class="bi bi-tools me-1"></i> WEB TOOLS SUITE
                                </span>
                                <a href="{{ route('tools.index') }}" class="small text-decoration-none fw-semibold" style="color: #86EE60;">
                                    All Tools <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                            <h5 class="fw-bold mb-2">Fast SEO, Sitemap &amp; Utility Tools</h5>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                <a href="{{ route('tools.sitemap-generator') }}" class="btn btn-sm btn-gradient rounded-pill px-3">
                                    <i class="bi bi-diagram-3 me-1"></i> Sitemap Generator
                                </a>
                                <a href="{{ route('shrawanoz.audit') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                    <i class="bi bi-radar me-1"></i> SEO Audit
                                </a>
                                <a href="{{ route('tools.bulk-ip-checker') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                    <i class="bi bi-hdd-network me-1"></i> Bulk IP
                                </a>
                                <a href="{{ route('tools.convertcase') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                    <i class="bi bi-type me-1"></i> Convert Case
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- Trending Topics Bento Row -->
    @if($trendingPosts->count() > 0)
        <section class="py-4 border-bottom position-relative">
            <div class="container">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="fw-bold mb-0 d-flex align-items-center font-cyber">
                        <i class="bi bi-cpu-fill text-success me-2 fs-4"></i>
                        <span>Trending <span class="text-gradient">Topics</span></span>
                    </h3>
                    <a href="{{ route('blog.index', ['sort' => 'popular']) }}" class="btn btn-tactical btn-sm rounded-pill px-3">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>

                <div class="bento-grid">
                    @foreach($trendingPosts as $index => $tPost)
                        <div class="bento-span-3 d-flex">
                            <article class="trending-card bento-card d-flex gap-3 w-100 spotlight-card">
                                <span class="trend-number fs-2 fw-bold lh-1">0{{ $index + 1 }}</span>
                                <div class="d-flex flex-column min-w-0">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <img src="{{ $tPost->author->avatar_url }}" alt="{{ $tPost->author->name }}" class="rounded-circle author-avatar" width="22" height="22" loading="lazy" decoding="async" style="width: 22px; height: 22px;">
                                        <span class="fw-semibold small text-truncate">{{ $tPost->author->name }}</span>
                                    </div>
                                    <h6 class="fw-bold mb-2">
                                        <a href="{{ route('blog.show', $tPost->slug) }}" class="text-decoration-none text-body">
                                            {{ Str::limit($tPost->title, 65) }}
                                        </a>
                                    </h6>
                                    <div class="mt-auto font-mono text-body-secondary small">
                                        <span>{{ $tPost->published_at ? $tPost->published_at->format('M d, Y') : 'Recent' }}</span>
                                        <span class="mx-1">&bull;</span>
                                        <span class="text-success"><i class="bi bi-eye me-1"></i>{{ number_format($tPost->views_count) }}</span>
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Category Highlights Bento Grid -->
    @if($categories->count() > 0)
        <section class="py-4 border-bottom position-relative">
            <div class="container">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h3 class="fw-bold mb-0 font-cyber">
                        <i class="bi bi-grid-3x3-gap-fill text-success me-2"></i>
                        <span>Explore <span class="text-gradient">Categories</span></span>
                    </h3>
                    <a href="{{ route('blog.index') }}" class="btn btn-tactical btn-sm rounded-pill px-3">All Categories</a>
                </div>

                <div class="bento-grid">
                    @foreach($categories as $category)
                        <div class="bento-span-2 d-flex">
                            <a href="{{ route('blog.category', $category->slug) }}" class="category-card bento-card text-decoration-none text-center p-3 w-100 d-flex flex-column align-items-center justify-content-center">
                                <div class="category-icon d-inline-flex align-items-center justify-content-center mx-auto mb-2 rounded-circle text-white shadow-sm" style="width: 48px; height: 48px; background: linear-gradient(135deg, #2B3752, #2E6E65);">
                                    <i class="bi bi-bookmark-fill fs-5"></i>
                                </div>
                                <h6 class="fw-bold text-body mb-1 text-truncate w-100">{{ $category->name }}</h6>
                                <span class="badge font-mono rounded-pill px-2 category-docs-count">
                                    {{ $category->published_posts_count }} Articles
                                </span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Homepage Mid-Section Ad Slot -->
    <div class="container my-2">
        @include('components.ad-slot', ['slotName' => 'home_middle', 'label' => 'Homepage Mid-Feed Leaderboard (728x90 / Responsive)', 'minHeight' => '100px'])
    </div>

    <!-- Latest Posts Bento Section + Sidebar -->
    <section class="py-4">
        <div class="container">
            <div class="bento-grid">
                <!-- Articles Bento Grid (8 Columns) -->
                <div class="bento-span-8">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 class="fw-bold mb-0 font-cyber">
                            <i class="bi bi-hdd-network-fill text-success me-2"></i>
                            <span>Latest <span class="text-gradient">Posts</span></span>
                        </h3>
                        <a href="{{ route('blog.index') }}" class="btn btn-tactical btn-sm rounded-pill px-3">All Posts</a>
                    </div>

                    <div class="bento-grid">
                        @forelse($recentPosts as $post)
                            @php $pDim = $post->image_dimensions; @endphp
                            @if($loop->first)
                                <!-- First Latest Post: Full-Width Bento Horizontal Feature Card -->
                                <div class="bento-span-12">
                                    <article class="card card-post bento-card spotlight-card bento-spotlight-horizontal">
                                        <div class="post-thumb-container position-relative d-flex align-items-center">
                                            <img src="{{ $post->thumbnail_url }}" class="post-thumb w-100" alt="{{ $post->title }}" width="{{ $pDim['width'] }}" height="{{ $pDim['height'] }}" style="width: 100%; height: auto; display: block;" loading="lazy" decoding="async">
                                            @if($post->category)
                                                <a href="{{ route('blog.category', $post->category->slug) }}" class="badge badge-category text-white text-decoration-none position-absolute top-0 start-0 m-3" style="background-color: {{ $post->category->color }};">
                                                    {{ $post->category->name }}
                                                </a>
                                            @endif
                                        </div>
                                        <div class="card-body d-flex flex-column p-4">
                                            <span class="badge rounded-pill font-mono mb-2 align-self-start" style="background: #86EE60; color: #2B3752;">
                                                LATEST RELEASE
                                            </span>
                                            <h4 class="card-title fw-bold mb-2">
                                                <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-body">
                                                    {{ $post->title }}
                                                </a>
                                            </h4>
                                            <p class="card-text text-body-secondary mb-3 small">
                                                {{ Str::limit($post->excerpt, 150) }}
                                            </p>
                                            <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="author-avatar me-2" width="32" height="32" loading="lazy" decoding="async" style="width: 32px; height: 32px;">
                                                    <span class="fw-semibold small">{{ $post->author->name }}</span>
                                                </div>
                                                <div class="font-mono text-body-secondary small">
                                                    <i class="bi bi-clock me-1 text-success"></i>{{ $post->reading_time }}m
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            @else
                                <div class="bento-span-6 d-flex">
                                    <article class="card card-post bento-card spotlight-card w-100 d-flex flex-column">
                                        <div class="post-thumb-container position-relative">
                                            <img src="{{ $post->thumbnail_url }}" class="card-img-top post-thumb" alt="{{ $post->title }}" width="{{ $pDim['width'] }}" height="{{ $pDim['height'] }}" style="width: 100%; height: auto; display: block;" loading="lazy" decoding="async">
                                            @if($post->category)
                                                <a href="{{ route('blog.category', $post->category->slug) }}" class="badge badge-category text-white text-decoration-none position-absolute top-0 start-0 m-3" style="background-color: {{ $post->category->color }};">
                                                    {{ $post->category->name }}
                                                </a>
                                            @endif
                                        </div>
                                        <div class="card-body d-flex flex-column p-4">
                                            <h5 class="card-title fw-bold mb-2">
                                                <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-body">
                                                    {{ $post->title }}
                                                </a>
                                            </h5>
                                            <p class="card-text text-body-secondary mb-3 small">
                                                {{ Str::limit($post->excerpt, 110) }}
                                            </p>
                                            <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center">
                                                    <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="author-avatar me-2" width="32" height="32" loading="lazy" decoding="async" style="width: 32px; height: 32px;">
                                                    <span class="fw-semibold small">{{ $post->author->name }}</span>
                                                </div>
                                                <div class="font-mono text-body-secondary small">
                                                    <i class="bi bi-clock me-1 text-success"></i>{{ $post->reading_time }}m
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            @endif
                        @empty
                            <div class="bento-span-12">
                                <div class="p-4 text-center rounded-4 empty-state-box bento-card">
                                    <i class="bi bi-cpu fs-1 text-success opacity-50"></i>
                                    <h5 class="mt-3 font-cyber">NO ARTICLES PUBLISHED YET</h5>
                                    <p class="text-body-secondary font-mono small">Check back soon for new updates.</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('blog.index') }}" class="btn btn-gradient btn-lg px-5 shadow-sm rounded-pill">
                            <i class="bi bi-grid me-2"></i> Explore All Posts
                        </a>
                    </div>
                </div>

                <!-- Sidebar Bento Stack (4 Columns) -->
                <div class="bento-span-4">
                    <div class="sticky-top-widget d-flex flex-column gap-3">
                        <!-- Search Box Bento Widget -->
                        <div class="bento-card p-4">
                            <h5 class="fw-bold mb-3 font-cyber"><i class="bi bi-search me-2 text-success"></i> Search Articles</h5>
                            <form action="{{ route('blog.index') }}" method="GET" role="search">
                                <div class="input-group">
                                    <input type="text" name="search" class="form-control rounded-start-pill ps-3" placeholder="Search articles..." aria-label="Search articles by keywords">
                                    <button class="btn btn-gradient rounded-end-pill px-3" type="submit" aria-label="Search articles"><i class="bi bi-search" aria-hidden="true"></i></button>
                                </div>
                            </form>
                        </div>

                        <!-- Popular Tags Bento Widget -->
                        @if($popularTags->count() > 0)
                            <div class="bento-card p-4">
                                <h5 class="fw-bold mb-3 font-cyber"><i class="bi bi-tags me-2 text-success"></i> Popular Tags</h5>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($popularTags as $tag)
                                        <a href="{{ route('blog.tag', $tag->slug) }}" class="tag-pill">
                                            #{{ $tag->name }} <span class="badge ms-1 rounded-pill">{{ $tag->published_posts_count }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Sidebar Ad Slot -->
                        @include('components.ad-slot', ['slotName' => 'sidebar', 'label' => 'Sidebar Display Ad (300x250)', 'minHeight' => '250px', 'class' => 'my-0'])

                        <!-- Newsletter Navy Bento Card -->
                        <div class="card card-newsletter-gradient bento-card-navy p-4">
                            <div class="position-relative" style="z-index: 1;">
                                <i class="bi bi-broadcast-pin fs-2 mb-2 d-inline-block text-accent-green"></i>
                                <h4 class="fw-bold font-cyber">Subscribe Newsletter</h4>
                                <p class="small opacity-75">Receive curated web development tutorials, tech insights, and software updates.</p>
                                <form action="{{ route('newsletter.store') }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <input type="email" name="email" class="form-control rounded-pill border-0 px-3 py-2 font-mono newsletter-input" placeholder="info@shrawaneffects.com" aria-label="Email address for subscription" required>
                                    </div>
                                    @include('components.captcha')
                                    <button type="submit" class="btn btn-gradient w-100 rounded-pill py-2" aria-label="Initiate subscription">
                                        <i class="bi bi-shield-check me-1"></i> Subscribe Now
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
