@extends('layouts.app')

@section('title', $category->name . ' - Articles | Shrawan Effects')
@section('meta_description', $category->description ?: 'Read practical tutorials, benchmarks, and technical articles under ' . $category->name . ' on Shrawan Effects.')
@section('canonical_url', route('blog.category', $category->slug))
@if($posts->total() === 0)
@section('robots_meta', 'noindex, follow')
@endif
@section('pagination_links')
@if($posts->previousPageUrl())<link rel="prev" href="{{ preg_replace('/^http:/i', 'https:', $posts->previousPageUrl()) }}" />@endif
@if($posts->nextPageUrl())<link rel="next" href="{{ preg_replace('/^http:/i', 'https:', $posts->nextPageUrl()) }}" />@endif
@endsection
@push('schema')
{!! \App\Services\Seo\SeoSchemaService::generateCollectionSchema($category->name . ' Articles', $category->description ?: 'Articles in ' . $category->name, route('blog.category', $category->slug), $posts, [['name' => 'Home', 'url' => route('home')], ['name' => 'Articles', 'url' => route('blog.index')], ['name' => $category->name, 'url' => route('blog.category', $category->slug)]]) !!}
@endpush

@php
    $catLeadPost = (isset($posts) && $posts->count() > 0) ? $posts->first() : null;
@endphp
@section('lcp_preload')
@if($catLeadPost && $catLeadPost->image_url)
    <link rel="preload" as="image" href="{{ $catLeadPost->image_url }}" fetchpriority="high">
@endif
@endsection

@section('content')
    <div class="py-4 hero-banner mb-4">
        <div class="container position-relative" style="z-index: 1;">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('blog.index') }}" class="text-decoration-none">Articles</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle text-white shadow-sm" style="width: 56px; height: 56px; background: linear-gradient(135deg, {{ $category->color }}, #6366f1);">
                    <i class="bi bi-folder2-open fs-3"></i>
                </div>
                <div>
                    <h1 class="fw-bold mb-1 display-5">{{ $category->name }}</h1>
                    <p class="text-body-secondary mb-0 fs-5">{{ $category->description ?? 'Articles in ' . $category->name }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="bento-grid">
            <div class="bento-span-8">
                <div class="bento-grid">
                    @forelse($posts as $post)
                        @php $catDim = $post->image_dimensions; @endphp
                        <div class="bento-span-6 d-flex">
                            <article class="card card-post bento-card spotlight-card w-100 d-flex flex-column">
                                <div class="post-thumb-container">
                                    <img src="{{ $post->thumbnail_url }}" class="card-img-top post-thumb" alt="{{ $post->title }}" width="{{ $catDim['width'] }}" height="{{ $catDim['height'] }}" style="width: 100%; height: auto; display: block;" @if($loop->first) fetchpriority="high" loading="eager" @else loading="lazy" @endif decoding="async">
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
                                    <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center">
                                            <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" width="30" height="30" loading="lazy" decoding="async" class="author-avatar me-2" style="width: 30px; height: 30px;">
                                            <span class="fw-semibold small">{{ $post->author->name }}</span>
                                        </div>
                                        <div class="text-body-secondary small">
                                            <i class="bi bi-clock me-1 text-success"></i>{{ $post->reading_time }} min
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>

                        @if($loop->iteration === 2 || ($loop->iteration % 4 === 0 && !$loop->last))
                            <div class="bento-span-12">
                                @include('components.ad-slot', ['slotName' => 'feed', 'label' => 'In-Feed Native Ad (Responsive)', 'minHeight' => '100px'])
                            </div>
                        @endif
                    @empty
                        <div class="bento-span-12">
                            <div class="p-5 text-center bento-card">
                                <i class="bi bi-folder-x fs-1 text-muted"></i>
                                <h4 class="mt-3 fw-bold">No articles found in this category</h4>
                                <a href="{{ route('blog.index') }}" class="btn btn-gradient rounded-pill px-4 mt-2">Explore Other Articles</a>
                            </div>
                        </div>
                    @endforelse
                </div>

                @if($posts->hasPages())
                    <div class="d-flex justify-content-center mt-5">
                        {{ $posts->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>

            <!-- Sidebar Bento Stack -->
            <div class="bento-span-4">
                <div class="sticky-top-widget d-flex flex-column gap-3">
                    <div class="bento-card p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-grid me-2 text-primary"></i> All Categories</h5>
                        <ul class="list-group list-group-flush">
                            @foreach($categories as $cat)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-transparent">
                                    <a href="{{ route('blog.category', $cat->slug) }}" class="text-decoration-none {{ $cat->id === $category->id ? 'fw-bold text-gradient' : 'text-body' }}">
                                        {{ $cat->name }}
                                    </a>
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">{{ $cat->published_posts_count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <!-- Sidebar Ad Slot -->
                    @include('components.ad-slot', ['slotName' => 'sidebar', 'label' => 'Sidebar Display Ad (300x250)', 'minHeight' => '250px', 'class' => 'my-0'])

                    @if($popularPosts->count() > 0)
                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-body hover-lift">
                            <h5 class="fw-bold mb-3"><i class="bi bi-fire me-2 text-gradient-fire"></i> Popular Reads</h5>
                            <div class="d-flex flex-column gap-3">
                                @foreach($popularPosts as $popPost)
                                    <div class="d-flex gap-3 align-items-center">
                                        <img src="{{ $popPost->image_url }}" alt="{{ $popPost->title }}" class="rounded-3 object-fit-cover" style="width: 70px; height: 60px;">
                                        <div>
                                            <h6 class="mb-1 fw-semibold" style="font-size: 1rem;">
                                                <a href="{{ route('blog.show', $popPost->slug) }}" class="text-decoration-none text-body">
                                                    {{ Str::limit($popPost->title, 45) }}
                                                </a>
                                            </h6>
                                            <div class="text-muted" style="font-size: 1rem;">
                                                <i class="bi bi-eye me-1 text-primary"></i>{{ number_format($popPost->views_count) }} views
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
