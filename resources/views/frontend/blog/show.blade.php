@extends('layouts.app')

@php
    $seo = $post->seo_data;
    $ogImg = $seo->og_image ? (str_starts_with($seo->og_image, 'http') ? $seo->og_image : asset('storage/' . $seo->og_image)) : $post->image_url;
    $twImg = $seo->twitter_image ? (str_starts_with($seo->twitter_image, 'http') ? $seo->twitter_image : asset('storage/' . $seo->twitter_image)) : $ogImg;
@endphp

@section('title', $seo->effective_title)
@section('meta_description', $seo->effective_description)
@section('meta_keywords', $seo->primary_keyword ? $seo->primary_keyword . ', ' . ($post->meta_keywords ?? '') : ($post->meta_keywords ?? ''))
@section('canonical_url', $seo->effective_canonical)
@section('robots_meta', $seo->robots_directive)

@section('og_title', $seo->og_title ?: $seo->effective_title)
@section('og_description', $seo->og_description ?: $seo->effective_description)
@section('og_image', $ogImg)
@section('og_type', 'article')

@section('twitter_card', $seo->twitter_card ?: 'summary_large_image')
@section('twitter_title', $seo->twitter_title ?: ($seo->og_title ?: $seo->effective_title))
@section('twitter_description', $seo->twitter_description ?: ($seo->og_description ?: $seo->effective_description))
@section('twitter_image', $twImg)

@section('lcp_preload')
@if($post->image_url)
    <link rel="preload" as="image" href="{{ $post->image_url }}" fetchpriority="high">
@endif
@endsection

@push('schema')
{!! \App\Services\Seo\SeoSchemaService::generate($post) !!}
@php
    $customSchemaRaw = trim((string) ($post->custom_schema ?? ''));
    $customDuplicatesCoreGraph = $customSchemaRaw !== '' && (
        str_contains($customSchemaRaw, '"@graph"') ||
        str_contains($customSchemaRaw, '"BlogPosting"') ||
        str_contains($customSchemaRaw, '"Article"') ||
        str_contains($customSchemaRaw, '"TechArticle"') ||
        str_contains($customSchemaRaw, '"NewsArticle"') ||
        str_contains($customSchemaRaw, '"BreadcrumbList"')
    );
@endphp
@if($customSchemaRaw !== '' && !$customDuplicatesCoreGraph)
{!! $post->schema_json_ld !!}
@endif
@endpush

@section('content')
    <article class="py-4">
        <!-- Post Header -->
        <!-- Post Layout: Main Content + Right Sidebar -->
        <div class="container-xl">
            <div class="row g-4 g-xl-5">
                <!-- Main Post Content -->
                <div class="col-lg-8 col-xl-9">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">Articles</a></li>
                            @if($post->category)
                                <li class="breadcrumb-item"><a href="{{ route('blog.category', $post->category->slug) }}" class="text-decoration-none">{{ $post->category->name }}</a></li>
                            @endif
                        </ol>
                    </nav>

                    <div class="mb-3 d-flex align-items-center gap-2">
                        @if($post->category)
                            <a href="{{ route('blog.category', $post->category->slug) }}" class="badge badge-category text-white text-decoration-none" style="background-color: {{ $post->category->color }};">
                                {{ $post->category->name }}
                            </a>
                        @endif
                        @if($post->status === 'draft')
                            <span class="badge bg-secondary ms-1">Draft Preview</span>
                        @endif
                        @if($post->is_featured)
                            <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i> Featured</span>
                        @endif
                    </div>

                    <h1 class="display-5 fw-bold mb-4">{{ $post->title }}</h1>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                        <div class="d-flex align-items-center">
                            <a href="{{ route('blog.author', $post->author->id) }}">
                                <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" width="40" height="40" class="author-avatar me-3" decoding="async">
                            </a>
                            <div>
                                <h6 class="mb-0 fw-bold">
                                    <a href="{{ route('blog.author', $post->author->id) }}" class="text-decoration-none text-body">
                                        {{ $post->author->name }}
                                    </a>
                                </h6>
                                <span class="text-body-secondary d-block small">
                                    {{ $post->published_at ? $post->published_at->format('M d, Y') : 'Draft' }}
                                    @if($post->updated_at && $post->published_at && $post->updated_at->gt($post->published_at->copy()->addDay()))
                                        &bull; Updated {{ $post->updated_at->format('M d, Y') }}
                                    @endif
                                    &bull; <i class="bi bi-clock me-1 text-success" aria-hidden="true"></i>{{ $post->reading_time }}m read &bull;
                                    <i class="bi bi-eye me-1 text-success" aria-hidden="true"></i>{{ number_format($post->views_count) }} views
                                </span>
                            </div>
                        </div>

                        <!-- Social Share Buttons with Gradient Hover -->
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-muted d-none d-sm-inline fw-semibold small">Share:</span>
                            <a href="https://twitter.com/intent/tweet?text={{ urlencode($post->title) }}&url={{ urlencode(request()->fullUrl()) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on X" class="btn btn-outline-secondary btn-sm rounded-circle p-2 hover-lift" style="width: 38px; height: 38px; display: inline-flex; align-items-center; justify-content: center;" title="Share on X">
                                <i class="bi bi-twitter-x" aria-hidden="true"></i>
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->fullUrl()) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook" class="btn btn-outline-secondary btn-sm rounded-circle p-2 hover-lift" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" title="Share on Facebook">
                                <i class="bi bi-facebook" aria-hidden="true"></i>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(request()->fullUrl()) }}&title={{ urlencode($post->title) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn" class="btn btn-outline-secondary btn-sm rounded-circle p-2 hover-lift" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" title="Share on LinkedIn">
                                <i class="bi bi-linkedin" aria-hidden="true"></i>
                            </a>
                            <button type="button" id="copyArticleUrlBtn" aria-label="Copy article link" class="btn btn-outline-secondary btn-sm rounded-circle p-2 hover-lift" style="width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center;" onclick="navigator.clipboard && navigator.clipboard.writeText(window.location.href).then(() => { this.innerHTML = '<i class=\'bi bi-check2 fs-5 text-success\' aria-hidden=\'true\'></i>'; window.dataLayer = window.dataLayer || []; window.dataLayer.push({ event: 'share_article', platform: 'copy_link' }); setTimeout(() => { this.innerHTML = '<i class=\'bi bi-link-45deg fs-5\' aria-hidden=\'true\'></i>'; }, 1800); });" title="Copy Link">
                                <i class="bi bi-link-45deg fs-5" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Top Article Ad Slot -->
                    @include('components.ad-slot', ['slotName' => 'post_top', 'label' => 'Article Top Leaderboard (Responsive)', 'minHeight' => '90px', 'class' => 'mb-4'])

                    <!-- Featured Image -->
                    @php $heroDim = $post->image_dimensions; @endphp
                    <div class="mb-5 text-center post-thumb-container">
                        <img src="{{ $post->image_url }}" alt="{{ $post->title }}" width="{{ $heroDim['width'] }}" height="{{ $heroDim['height'] }}" itemprop="image" fetchpriority="high" loading="eager" decoding="async" class="img-fluid rounded-4 shadow-lg w-100 hover-lift" style="width: 100%; height: auto; display: block;">
                    </div>

                    <!-- Table of Contents (TOC) Component -->
                    @if($post->enable_toc && count($post->table_of_contents) > 0)
                        <div class="toc-container bento-card mb-5 p-4" style="border-left: 4px solid #1DBF04 !important;">
                            <div class="d-flex align-items-center justify-content-between" data-bs-toggle="collapse" data-bs-target="#tableOfContentsCollapse" aria-expanded="true" style="cursor: pointer;">
                                <h5 class="fw-bold mb-0 d-flex align-items-center">
                                    <i class="bi bi-list-nested text-gradient me-2 fs-4"></i>
                                    <span>Table of <span class="text-gradient">Contents</span></span>
                                </h5>
                                <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1" type="button">
                                    <i class="bi bi-chevron-down me-1"></i> <span>Toggle</span>
                                </button>
                            </div>
                            <div class="collapse show mt-3" id="tableOfContentsCollapse">
                                <ul class="list-unstyled mb-0 d-flex flex-column gap-2 border-top pt-3">
                                    @foreach($post->table_of_contents as $item)
                                        <li class="{{ $item['level'] === 3 ? 'ps-4' : '' }}">
                                            <a href="#{{ $item['id'] }}" class="toc-link text-decoration-none text-body d-inline-flex align-items-center small">
                                                <i class="bi bi-chevron-right me-2 text-primary"></i>
                                                <span>{{ $item['title'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    <!-- Post Body Content -->
                    <div class="post-content mb-5">
                        {!! $post->processed_content !!}
                    </div>

                    <!-- Bottom Article Ad Slot -->
                    @include('components.ad-slot', ['slotName' => 'post_bottom', 'label' => 'Article Bottom Banner (Responsive)', 'minHeight' => '100px', 'class' => 'mb-5'])

                    <!-- Tags -->
                    @if($post->tags->count() > 0)
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-4 border-top mb-5">
                            <span class="fw-bold text-muted me-2"><i class="bi bi-tags me-1 text-primary"></i> Tags:</span>
                            @foreach($post->tags as $tag)
                                <a href="{{ route('blog.tag', $tag->slug) }}" class="tag-pill">
                                    #{{ $tag->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <!-- Contextual Tools & Consultation CRO Banner -->
                    <div class="bento-card-navy p-4 mb-5 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div style="max-width: 560px;">
                            <span class="badge rounded-pill font-mono mb-2" style="background: #2E6E65; color: #F4F7ED; border: 1px solid #86EE60;">
                                <i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> DEVELOPER &amp; SEO TOOLKIT
                            </span>
                            <h4 class="fw-bold mb-1">Need Faster Diagnostics or Custom Architecture?</h4>
                            <p class="small mb-0 opacity-75">Run a full technical SEO site audit, build up to 10,000-URL XML sitemaps, or get in touch for fullstack engineering support.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('tools.index') }}" class="btn btn-sm btn-gradient rounded-pill px-3">
                                <i class="bi bi-tools me-1" aria-hidden="true"></i> Free SEO &amp; Dev Tools
                            </a>
                            <a href="{{ route('contact.index') }}" class="btn btn-sm btn-outline-light rounded-pill px-3">
                                <i class="bi bi-chat-square-text me-1" aria-hidden="true"></i> Contact Team
                            </a>
                        </div>
                    </div>

                    <!-- Frequently Asked Questions (FAQs) -->
                    @if(!empty($post->faqs) && is_array($post->faqs) && count($post->faqs) > 0)
                        <div class="mb-5 pt-4 border-top" id="articleFaqs">
                            <div class="d-flex align-items-center mb-4">
                                <h3 class="fw-bold mb-0">
                                    <i class="bi bi-question-circle text-gradient me-2 fs-3"></i>
                                    <span>Frequently Asked <span class="text-gradient">Questions</span></span>
                                </h3>
                            </div>

                            <div class="accordion accordion-flush d-flex flex-column gap-3" id="faqAccordion">
                                @foreach($post->faqs as $index => $faq)
                                    @if(!empty($faq['question']) && !empty($faq['answer']))
                                        <div class="accordion-item border rounded-4 bg-body shadow-sm overflow-hidden hover-lift">
                                            <h2 class="accordion-header" id="faqHeading{{ $index }}">
                                                <button class="accordion-button {{ $index !== 0 ? 'collapsed' : '' }} fw-bold text-body bg-transparent p-3 p-md-4" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse{{ $index }}" aria-expanded="{{ $index === 0 ? 'true' : 'false' }}" aria-controls="faqCollapse{{ $index }}">
                                                    <span class="badge bg-primary-subtle text-primary rounded-circle me-3 px-2 py-1">Q{{ $index + 1 }}</span>
                                                    {{ $faq['question'] }}
                                                </button>
                                            </h2>
                                            <div id="faqCollapse{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" aria-labelledby="faqHeading{{ $index }}" data-bs-parent="#faqAccordion">
                                                <div class="accordion-body px-4 pb-4 pt-0 text-body-secondary">
                                                    {{ $faq['answer'] }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Author Box Bento Card -->
                    <div class="bento-card p-4 mb-5">
                        <div class="d-flex flex-wrap flex-sm-nowrap gap-4 align-items-center">
                            <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" width="64" height="64" loading="lazy" decoding="async" class="author-avatar-lg flex-shrink-0">
                            <div>
                                <span class="badge rounded-pill mb-1" style="background: #2B3752; color: #86EE60;">Written by</span>
                                <h4 class="fw-bold mb-1">
                                    <a href="{{ route('blog.author', $post->author->id) }}" class="text-decoration-none text-body">
                                        {{ $post->author->name }}
                                    </a>
                                </h4>
                                <p class="text-body-secondary mb-0 small">{{ $post->author->bio ?? 'Tech writer and software architect.' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Next & Previous Navigation Bento Cards with Thumbnails -->
                    <div class="bento-grid mb-5">
                        <div class="bento-span-6 d-flex">
                            @if(isset($previousPost) && $previousPost)
                                @php $prevDim = $previousPost->image_dimensions; @endphp
                                <a href="{{ route('blog.show', $previousPost->slug) }}" class="bento-card p-3 w-100 text-decoration-none d-flex align-items-center gap-3 position-relative">
                                    <div class="flex-shrink-0 rounded-3 overflow-hidden border" style="width: 96px; border-color: var(--bento-border) !important;">
                                        <img src="{{ $previousPost->thumbnail_url }}" alt="{{ $previousPost->title }}" width="{{ $prevDim['width'] }}" height="{{ $prevDim['height'] }}" class="w-100" style="height: auto; display: block; object-fit: contain;" loading="lazy" decoding="async">
                                    </div>
                                    <div class="min-w-0 flex-grow-1">
                                        <span class="text-success d-block small fw-bold font-mono"><i class="bi bi-arrow-left me-1"></i> PREVIOUS ARTICLE</span>
                                        <h6 class="fw-bold mt-1 mb-1 text-body line-clamp-2">{{ Str::limit($previousPost->title, 58) }}</h6>
                                        <small class="text-body-secondary font-mono">{{ $previousPost->reading_time }}m read</small>
                                    </div>
                                </a>
                            @endif
                        </div>
                        <div class="bento-span-6 d-flex">
                            @if(isset($nextPost) && $nextPost)
                                @php $nextDim = $nextPost->image_dimensions; @endphp
                                <a href="{{ route('blog.show', $nextPost->slug) }}" class="bento-card p-3 w-100 text-decoration-none d-flex align-items-center justify-content-between gap-3 text-sm-end position-relative">
                                    <div class="min-w-0 flex-grow-1">
                                        <span class="text-success d-block small fw-bold font-mono">NEXT ARTICLE <i class="bi bi-arrow-right ms-1"></i></span>
                                        <h6 class="fw-bold mt-1 mb-1 text-body line-clamp-2">{{ Str::limit($nextPost->title, 58) }}</h6>
                                        <small class="text-body-secondary font-mono">{{ $nextPost->reading_time }}m read</small>
                                    </div>
                                    <div class="flex-shrink-0 rounded-3 overflow-hidden border" style="width: 96px; border-color: var(--bento-border) !important;">
                                        <img src="{{ $nextPost->thumbnail_url }}" alt="{{ $nextPost->title }}" width="{{ $nextDim['width'] }}" height="{{ $nextDim['height'] }}" class="w-100" style="height: auto; display: block; object-fit: contain;" loading="lazy" decoding="async">
                                    </div>
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Article Internal Linking & Architecture Network (Excluding Media) -->
                    @php
                        $incomingPosts = $post->incoming_posts;
                        $outgoingPosts = $post->outgoing_posts;
                    @endphp

                    @if($incomingPosts->count() > 0 || $outgoingPosts->count() > 0)
                        <div class="bento-card p-4 mb-5" style="border-left: 4px solid var(--neon-green) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h5 class="fw-bold mb-0 d-flex align-items-center">
                                    <i class="bi bi-diagram-3-fill text-primary me-2"></i>
                                    <span>Knowledge Graph & <span class="text-gradient">Connected Guides</span></span>
                                </h5>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                                    {{ $incomingPosts->count() }} Inbound &bull; {{ $outgoingPosts->count() }} Outbound
                                </span>
                            </div>

                            <div class="row g-3">
                                <!-- Incoming Links / Referenced by -->
                                @if($incomingPosts->count() > 0)
                                    <div class="{{ $outgoingPosts->count() > 0 ? 'col-md-6' : 'col-12' }}">
                                        <div class="p-3 rounded-3 bg-body-tertiary h-100">
                                            <h6 class="fw-bold text-muted text-uppercase mb-2 small">
                                                <i class="bi bi-arrow-down-left-square-fill text-success me-1"></i> Articles Linking Here (Inbound)
                                            </h6>
                                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                                @foreach($incomingPosts as $inPost)
                                                    <li>
                                                        <a href="{{ route('blog.show', $inPost->slug) }}" class="text-decoration-none text-body fw-semibold d-flex align-items-center justify-content-between hover-lift small">
                                                            <span class="text-truncate" style="max-width: 85%;">{{ $inPost->title }}</span>
                                                            <i class="bi bi-arrow-right-short text-primary"></i>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif

                                <!-- Outgoing Links / References in this article -->
                                @if($outgoingPosts->count() > 0)
                                    <div class="{{ $incomingPosts->count() > 0 ? 'col-md-6' : 'col-12' }}">
                                        <div class="p-3 rounded-3 bg-body-tertiary h-100">
                                            <h6 class="fw-bold text-muted text-uppercase mb-2 small">
                                                <i class="bi bi-arrow-up-right-square-fill text-info me-1"></i> Referenced Guides (Outbound)
                                            </h6>
                                            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                                @foreach($outgoingPosts as $outPost)
                                                    <li>
                                                        <a href="{{ route('blog.show', $outPost->slug) }}" class="text-decoration-none text-body fw-semibold d-flex align-items-center justify-content-between hover-lift small">
                                                            <span class="text-truncate" style="max-width: 85%;">{{ $outPost->title }}</span>
                                                            <i class="bi bi-arrow-right-short text-primary"></i>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Related Posts -->
                    @if($relatedPosts->count() > 0)
                        <div class="mb-5 pt-4 border-top">
                            <h3 class="fw-bold mb-4">
                                <i class="bi bi-collection text-gradient me-2"></i>
                                <span>You Might <span class="text-gradient">Also Like</span></span>
                            </h3>
                            <div class="bento-grid">
                                @foreach($relatedPosts as $rPost)
                                    @php $rDim = $rPost->image_dimensions; @endphp
                                    <div class="bento-span-4 d-flex">
                                        <article class="card card-post bento-card spotlight-card w-100 d-flex flex-column">
                                            <div class="post-thumb-container">
                                                <img src="{{ $rPost->thumbnail_url }}" class="card-img-top post-thumb" alt="{{ $rPost->title }}" width="{{ $rDim['width'] }}" height="{{ $rDim['height'] }}" style="width: 100%; height: auto; display: block;" loading="lazy" decoding="async">
                                            </div>
                                            <div class="card-body p-3 d-flex flex-column">
                                                <h6 class="card-title fw-bold mb-2">
                                                    <a href="{{ route('blog.show', $rPost->slug) }}" class="text-decoration-none text-body">
                                                        {{ Str::limit($rPost->title, 55) }}
                                                    </a>
                                                </h6>
                                                <div class="mt-auto text-body-secondary small">
                                                    <i class="bi bi-clock me-1 text-success"></i>{{ $rPost->reading_time }} min read
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Comments Section -->
                    <div class="pt-4 border-top" id="commentsSection">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <h3 class="fw-bold mb-0">
                                <i class="bi bi-chat-left-text text-primary me-2"></i> Comments ({{ $comments->count() }})
                            </h3>
                        </div>

                        <!-- Post a Comment Form -->
                        <div class="bento-card p-4 mb-5">
                            <h5 class="fw-bold mb-3">Leave a Comment</h5>
                            <form action="{{ route('comments.store', $post->id) }}" method="POST">
                                @csrf
                                @guest
                                    <div class="row g-3 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Your Name *</label>
                                            <input type="text" name="guest_name" class="form-control" placeholder="Jane Doe" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold">Your Email *</label>
                                            <input type="email" name="guest_email" class="form-control" placeholder="jane@example.com" required>
                                        </div>
                                    </div>
                                @else
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="rounded-circle" width="28" height="28">
                                        <span class="fw-semibold" style="font-size: 1rem;">Commenting as <strong>{{ auth()->user()->name }}</strong></span>
                                    </div>
                                @endguest

                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Comment *</label>
                                    <textarea name="content" class="form-control rounded-4 p-3" rows="4" placeholder="Join the discussion... Share your insights or questions" required></textarea>
                                </div>

                                @include('components.captcha')

                                <button type="submit" class="btn btn-gradient px-4 rounded-pill">
                                    <i class="bi bi-send-fill me-1"></i> Submit Comment
                                </button>
                            </form>
                        </div>

                        <!-- Comments List -->
                        <div class="d-flex flex-column gap-4">
                            @forelse($comments as $comment)
                                <div class="bento-card p-4" id="comment-{{ $comment->id }}">
                                    <div class="d-flex gap-3">
                                        <img src="{{ $comment->author_avatar }}" alt="{{ $comment->author_name }}" class="author-avatar">
                                        <div class="flex-grow-1">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <h6 class="fw-bold mb-0">{{ $comment->author_name }}</h6>
                                                <span class="text-body-secondary" style="font-size: 1rem;">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-body mt-2 mb-2">{{ $comment->content }}</p>

                                            <!-- Reply Toggle Button -->
                                            <button class="btn btn-link btn-sm text-decoration-none p-0 text-primary fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#replyBox-{{ $comment->id }}">
                                                <i class="bi bi-reply me-1"></i> Reply
                                            </button>

                                            <!-- Nested Reply Form -->
                                            <div class="collapse mt-3" id="replyBox-{{ $comment->id }}">
                                                <div class="card card-body bg-body-tertiary border-0 rounded-4 p-3">
                                                    <form action="{{ route('comments.store', $post->id) }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                                                        @guest
                                                            <div class="row g-2 mb-2">
                                                                <div class="col-6">
                                                                    <input type="text" name="guest_name" class="form-control form-control-sm rounded-pill" placeholder="Your Name" required>
                                                                </div>
                                                                <div class="col-6">
                                                                    <input type="email" name="guest_email" class="form-control form-control-sm rounded-pill" placeholder="Your Email" required>
                                                                </div>
                                                            </div>
                                                        @endguest
                                                        <div class="mb-2">
                                                            <textarea name="content" class="form-control form-control-sm rounded-3" rows="2" placeholder="Write your reply..." required></textarea>
                                                        </div>
                                                        <button type="submit" class="btn btn-gradient btn-sm rounded-pill px-3">Reply</button>
                                                    </form>
                                                </div>
                                            </div>

                                            <!-- Nested Replies Display -->
                                            @if($comment->replies->count() > 0)
                                                <div class="mt-4 pt-3 border-top d-flex flex-column gap-3">
                                                    @foreach($comment->replies as $reply)
                                                        <div class="d-flex gap-2">
                                                            <img src="{{ $reply->author_avatar }}" alt="{{ $reply->author_name }}" class="rounded-circle" width="32" height="32">
                                                            <div class="flex-grow-1 bg-body-tertiary p-3 rounded-3">
                                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                                    <span class="fw-bold" style="font-size: 1rem;">{{ $reply->author_name }}</span>
                                                                    <span class="text-muted" style="font-size: 1rem;">{{ $reply->created_at->diffForHumans() }}</span>
                                                                </div>
                                                                <p class="mb-0" style="font-size: 1rem;">{{ $reply->content }}</p>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center p-4 bg-body-tertiary rounded-4">
                                    <p class="text-muted mb-0">No comments yet. Be the first to start the conversation!</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar: Author Bio, Recent Posts, Categories, Comments -->
                <aside class="col-lg-4 col-xl-3 blog-sidebar">
                    @include('frontend.blog.partials.sidebar')
                </aside>
            </div>
        </div>
    </article>

    @push('scripts')
    <script>
        // Smooth scrolling for TOC links
        document.querySelectorAll('.toc-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href').substring(1);
                const targetElem = document.getElementById(targetId);
                if (targetElem) {
                    const yOffset = -90; // offset for sticky navbar
                    const y = targetElem.getBoundingClientRect().top + window.pageYOffset + yOffset;
                    window.scrollTo({ top: y, behavior: 'smooth' });
                    history.pushState(null, null, '#' + targetId);
                }
            });
        });

        // Scroll spy active TOC item highlighting
        window.addEventListener('scroll', function() {
            const headings = document.querySelectorAll('.post-content h2, .post-content h3');
            let activeId = null;
            headings.forEach(h => {
                const rect = h.getBoundingClientRect();
                if (rect.top <= 140) {
                    activeId = h.id;
                }
            });
            if (activeId) {
                document.querySelectorAll('.toc-link').forEach(link => {
                    if (link.getAttribute('href') === '#' + activeId) {
                        link.classList.add('text-primary', 'fw-bold');
                        link.classList.remove('text-body');
                    } else {
                        link.classList.remove('text-primary', 'fw-bold');
                        link.classList.add('text-body');
                    }
                });
            }
        });
    </script>
    @endpush
@endsection
