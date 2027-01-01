@extends('layouts.app')

@section('title', 'Web Tools & SEO Utilities - ' . ($siteName ?? 'Shrawan Effects'))
@section('meta_description', 'Free developer, infrastructure, text conversion, technical SEO crawler, and XML sitemap generator tools supporting up to 10,000 URLs built by Shrawan Effects.')
@section('canonical_url', route('tools.index'))
@push('schema')
{!! \App\Services\Seo\SeoSchemaService::generatePageSchema('CollectionPage', 'Free Technical SEO & Developer Tools - Shrawan Effects', 'Online developer, infrastructure, text conversion, technical SEO crawler, and XML sitemap generator utilities.', route('tools.index'), [['name' => 'Home', 'url' => route('home')], ['name' => 'Tools', 'url' => route('tools.index')]]) !!}
@endpush

@section('content')
    <div class="py-4 hero-banner mb-4">
        <div class="container position-relative" style="z-index: 1;">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2 font-mono">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Tools</li>
                </ol>
            </nav>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="telemetry-tag"><i class="bi bi-tools"></i> SHRAWAN EFFECTS // TOOLS SUITE</span>
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 font-mono">
                    FREE BROWSER UTILITIES
                </span>
            </div>

            <h1 class="fw-bold mb-2 display-5 font-cyber">
                Free Technical <span class="text-gradient">SEO &amp; Developer Tools</span>
            </h1>
            <p class="text-body-secondary fs-5 mb-4" style="max-width: 780px;">
                Fast, accurate web utilities engineered for SEO specialists, web developers, and content creators — from 10,000-URL XML sitemap generation and full-site audits to bulk DNS/IP resolution.
            </p>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('tools.sitemap-generator') }}" class="btn btn-gradient rounded-pill px-4 py-2">
                    <i class="bi bi-diagram-3 me-2"></i> XML Sitemap Generator
                </a>
                <a href="{{ route('shrawanoz.audit') }}" class="btn btn-gradient-cyan rounded-pill px-4 py-2">
                    <i class="bi bi-radar me-2"></i> SHRAWANOZ AUDIT SEO
                </a>
                <a href="{{ route('tools.bulk-ip-checker') }}" class="btn btn-tactical rounded-pill px-4 py-2">
                    <i class="bi bi-hdd-network me-2"></i> Bulk Website IP Checker
                </a>
                <a href="{{ route('tools.convertcase') }}" class="btn btn-tactical rounded-pill px-4 py-2">
                    <i class="bi bi-type me-2"></i> Convert Case
                </a>
            </div>
        </div>
    </div>

    <div class="container pb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 border-bottom pb-3">
            <div>
                <h2 class="h3 fw-bold mb-0 font-cyber">Available <span class="text-gradient">Web Tools</span></h2>
            </div>
            <p class="text-body-secondary mb-0 font-mono small">
                {{ $tools->count() }} ACTIVE TOOLS
            </p>
        </div>

        <div class="bento-grid">
            @forelse($tools as $tool)
                <div class="{{ $loop->index < 2 ? 'bento-span-6' : 'bento-span-4' }} d-flex">
                    <article class="card card-post bento-card spotlight-card w-100 p-4 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <div class="p-3 rounded-4 border text-success fs-4" style="background: var(--bento-subtle); border-color: var(--bento-border) !important;">
                                <i class="bi {{ $tool->icon ?: 'bi-tools' }}"></i>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if(!empty($tool->category))
                                    <span class="badge bg-body-tertiary text-body border font-mono">{{ $tool->category }}</span>
                                @endif
                                @if(!empty($tool->badge))
                                    <span class="badge font-mono" style="background: #2B3752; color: #86EE60; border: 1px solid #2E6E65;">{{ $tool->badge }}</span>
                                @endif
                            </div>
                        </div>

                        <h3 class="h5 fw-bold mb-2">
                            <a href="{{ $tool->live_url }}" class="text-decoration-none text-body stretched-link">
                                {{ $tool->title }}
                            </a>
                        </h3>

                        <p class="card-text text-body-secondary mb-4">
                            {{ $tool->summary }}
                        </p>

                        <div class="mt-auto pt-3 border-top border-secondary border-opacity-25 d-flex align-items-center justify-content-between font-mono small text-success">
                            <span>Launch Tool</span>
                            <i class="bi bi-arrow-right"></i>
                        </div>
                    </article>
                </div>
            @empty
                <div class="bento-span-12">
                    <div class="p-5 text-center rounded-4 empty-state-box bento-card">
                        <i class="bi bi-tools fs-1 text-success opacity-50"></i>
                        <h4 class="mt-3">No public tools configured yet</h4>
                    </div>
                </div>
            @endforelse
        </div>

        @if(isset($recentPosts) && $recentPosts->count() > 0)
            <div class="mt-5 pt-4 border-top border-secondary border-opacity-25">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <h3 class="h4 fw-bold mb-0 font-cyber">Related <span class="text-gradient">Articles</span></h3>
                    <a href="{{ route('blog.index') }}" class="btn btn-tactical btn-sm rounded-pill px-3">All Posts</a>
                </div>
                <div class="bento-grid">
                    @foreach($recentPosts as $post)
                        <div class="bento-span-3 d-flex">
                            <article class="card card-post bento-card spotlight-card w-100 d-flex flex-column">
                                <div class="post-thumb-container">
                                    <img src="{{ $post->image_url }}" class="card-img-top post-thumb" alt="{{ $post->title }}" style="width: 100%; height: auto; display: block;" loading="lazy">
                                </div>
                                <div class="card-body d-flex flex-column p-3">
                                    <h6 class="card-title fw-bold mb-2">
                                        <a href="{{ route('blog.show', $post->slug) }}" class="text-decoration-none text-body stretched-link">
                                            {{ Str::limit($post->title, 70) }}
                                        </a>
                                    </h6>
                                    <div class="mt-auto font-mono text-body-secondary small">
                                        {{ $post->published_at ? $post->published_at->format('M d, Y') : 'Recent' }} &bull; {{ $post->reading_time }}m read
                                    </div>
                                </div>
                            </article>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
