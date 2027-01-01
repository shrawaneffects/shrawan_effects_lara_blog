<!-- ========================================================================= -->
<!-- Single Post Right Sidebar: Search, Author Bio, Recent Posts, Categories & Comments -->
<!-- ========================================================================= -->
<div class="sticky-sidebar d-flex flex-column gap-4" style="font-family: var(--font-main);">

    <!-- 0. BLOG SEARCH WIDGET -->
    <div class="bento-card p-3 p-xl-4 sidebar-widget">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-10">
            <span class="text-gradient fw-bold small">
                <i class="bi bi-search text-success me-1"></i> SEARCH ARTICLES
            </span>
        </div>
        <form action="{{ route('blog.index') }}" method="GET" role="search">
            <div class="input-group">
                <input type="text" name="search" class="form-control rounded-start-pill ps-3" placeholder="Search articles..." aria-label="Search articles" value="{{ request('search') }}">
                <button class="btn btn-gradient rounded-end-pill px-3" type="submit" aria-label="Search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- 1. AUTHOR BIO WIDGET -->
    <div class="bento-card p-3 p-xl-4 sidebar-widget">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-10">
            <span class="text-success fw-bold small">
                <i class="bi bi-person-badge-fill me-1"></i> AUTHOR PROFILE
            </span>
            <span class="badge rounded-pill px-2 py-1" style="background: #2B3752; color: #86EE60;">
                {{ ucfirst($post->author->role ?? 'Author') }}
            </span>
        </div>

        <div class="text-center mb-3">
            <a href="{{ route('blog.author', $post->author->id) }}" class="d-inline-block position-relative">
                <img src="{{ $post->author->avatar_url }}" alt="{{ $post->author->name }}" class="rounded-circle shadow-sm" width="76" height="76" style="width: 76px; height: 76px; object-fit: cover; border: 2px solid var(--neon-green); padding: 2px; display: block;">
            </a>
            <h5 class="fw-bold mt-2 mb-1">
                <a href="{{ route('blog.author', $post->author->id) }}" class="text-decoration-none text-body hover-gradient">
                    {{ $post->author->name }}
                </a>
            </h5>
            <span class="text-body-secondary d-block small">
                {{ $post->author->posts_count ?? $post->author->posts()->published()->count() }} Published Articles
            </span>
        </div>

        <!-- Brief Description / Bio -->
        <p class="text-body-secondary text-center mb-3 line-clamp-3 small" style="line-height: 1.55;">
            {{ $post->author->bio ?: 'Fullstack software engineer and tech analyst authoring deep-dive guides on web architecture, Laravel, and AI systems at Shrawan Effects.' }}
        </p>

        <!-- Author Website Link -->
        <div class="text-center mb-3">
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 d-inline-flex align-items-center gap-2 hover-lift" title="Visit Official Website">
                <i class="bi bi-globe2"></i>
                <span>shrawaneffects.com</span>
                <i class="bi bi-box-arrow-up-right small"></i>
            </a>
        </div>

        <!-- Author / Brand Social Media Links -->
        @php
            $authorTwitter = \App\Models\Setting::get('twitter_url');
            $authorLinkedin = \App\Models\Setting::get('linkedin_url');
            $authorGithub = \App\Models\Setting::get('github_url');
            $authorInstagram = \App\Models\Setting::get('instagram_url');
            $authorYoutube = \App\Models\Setting::get('youtube_url');
            $authorFacebook = \App\Models\Setting::get('facebook_url');
            $authorWhatsapp = \App\Models\Setting::get('whatsapp_url');
        @endphp
        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 pt-3 border-top border-secondary border-opacity-10">
            @if(!empty($authorTwitter))
                <a href="{{ $authorTwitter }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="X (Twitter)" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-twitter-x"></i></a>
            @endif
            @if(!empty($authorLinkedin))
                <a href="{{ $authorLinkedin }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="LinkedIn" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-linkedin"></i></a>
            @endif
            @if(!empty($authorGithub))
                <a href="{{ $authorGithub }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="GitHub" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-github"></i></a>
            @endif
            @if(!empty($authorInstagram))
                <a href="{{ $authorInstagram }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="Instagram" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-instagram"></i></a>
            @endif
            @if(!empty($authorYoutube))
                <a href="{{ $authorYoutube }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="YouTube" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-youtube"></i></a>
            @endif
            @if(!empty($authorFacebook))
                <a href="{{ $authorFacebook }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary rounded-circle hover-lift" title="Facebook" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-facebook"></i></a>
            @endif
            @if(!empty($authorWhatsapp))
                @php
                    $waClean = preg_replace('/[^0-9]/', '', $authorWhatsapp);
                    $waSidebarLink = str_starts_with($authorWhatsapp, 'http') ? $authorWhatsapp : 'https://wa.me/' . $waClean;
                @endphp
                <a href="{{ $waSidebarLink }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success rounded-circle hover-lift" title="WhatsApp" style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem;"><i class="bi bi-whatsapp"></i></a>
            @endif
        </div>
    </div>

    <!-- 2. RECENT POSTS WIDGET -->
    @if(isset($recentPosts) && $recentPosts->count() > 0)
        <div class="bento-card p-3 p-xl-4 sidebar-widget">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-10">
                <span class="text-gradient fw-bold small">
                    <i class="bi bi-clock-history text-primary me-1"></i> RECENT POSTS
                </span>
                <span class="badge bg-body-tertiary text-body-secondary rounded-pill">
                    Latest
                </span>
            </div>

            <div class="d-flex flex-column gap-3">
                @foreach($recentPosts->take(3) as $rPost)
                    @php $sbDim = $rPost->image_dimensions; @endphp
                    <div class="d-flex gap-3 align-items-start {{ !$loop->last ? 'pb-3 border-bottom border-secondary border-opacity-10' : '' }}">
                        <a href="{{ route('blog.show', $rPost->slug) }}" class="flex-shrink-0 position-relative rounded-3 overflow-hidden shadow-sm border" style="width: 76px; border-color: var(--bento-border) !important;">
                            <img src="{{ $rPost->thumbnail_url }}" alt="{{ $rPost->title }}" width="{{ $sbDim['width'] }}" height="{{ $sbDim['height'] }}" class="w-100 hover-scale" style="height: auto; display: block; object-fit: contain;" loading="lazy" decoding="async">
                        </a>
                        <div class="flex-grow-1 overflow-hidden">
                            @if($rPost->category)
                                <a href="{{ route('blog.category', $rPost->category->slug) }}" class="badge rounded-pill text-decoration-none mb-1 text-truncate d-inline-block" style="background-color: {{ $rPost->category->color }}; color: #fff; max-width: 100%;">
                                    {{ $rPost->category->name }}
                                </a>
                            @endif
                            <h6 class="mb-1 fw-semibold line-clamp-2 small" style="line-height: 1.4;">
                                <a href="{{ route('blog.show', $rPost->slug) }}" class="text-decoration-none text-body hover-gradient">
                                    {{ $rPost->title }}
                                </a>
                            </h6>
                            <div class="d-flex flex-wrap align-items-center gap-2 text-body-secondary small">
                                <span><i class="bi bi-calendar3 me-1"></i>{{ $rPost->published_at ? $rPost->published_at->format('M d') : 'Recent' }}</span>
                                <span>&bull;</span>
                                <span><i class="bi bi-clock me-1"></i>{{ $rPost->reading_time }}m</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 3. TOP CATEGORIES WIDGET -->
    @if(isset($topCategories) && $topCategories->count() > 0)
        <div class="bento-card p-3 p-xl-4 sidebar-widget">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-10">
                <span class="text-gradient fw-bold small">
                    <i class="bi bi-folder-fill text-success me-1"></i> TOP CATEGORIES
                </span>
                <span class="badge bg-body-tertiary text-body-secondary rounded-pill">
                    Topics
                </span>
            </div>

            <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                @foreach($topCategories->take(5) as $cat)
                    <li>
                        <a href="{{ route('blog.category', $cat->slug) }}" class="d-flex justify-content-between align-items-center gap-2 p-2 rounded-3 text-decoration-none text-body bg-body-tertiary hover-lift border small" style="border-color: var(--bento-border) !important;">
                            <div class="d-flex align-items-center gap-2 text-truncate" style="min-width: 0;">
                                <span class="rounded-circle d-inline-block flex-shrink-0 border" style="width: 10px; height: 10px; background-color: {{ $cat->color ?? '#2E6E65' }}; border-color: rgba(244, 247, 237, 0.45) !important;"></span>
                                <span class="fw-medium text-truncate">{{ $cat->name }}</span>
                            </div>
                            <span class="badge rounded-pill flex-shrink-0" style="background: #2E6E65; color: #F4F7ED;">
                                {{ $cat->published_posts_count }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 4. TOP COMMENTS WIDGET -->
    @if(isset($topComments) && $topComments->count() > 0)
        <div class="bento-card p-3 p-xl-4 sidebar-widget">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom border-secondary border-opacity-10">
                <span class="text-gradient fw-bold small">
                    <i class="bi bi-chat-left-quote-fill text-info me-1"></i> TOP COMMENTS
                </span>
                <span class="badge bg-body-tertiary text-body-secondary rounded-pill">
                    Feedback
                </span>
            </div>

            <div class="d-flex flex-column gap-3">
                @foreach($topComments->take(5) as $topC)
                    <div class="{{ !$loop->last ? 'pb-3 border-bottom border-secondary border-opacity-10' : '' }}">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <img src="{{ $topC->author_avatar }}" alt="{{ $topC->author_name }}" class="rounded-circle flex-shrink-0" width="24" height="24" style="object-fit: cover;">
                            <span class="fw-bold text-body text-truncate small">
                                {{ $topC->author_name }}
                            </span>
                            <span class="text-body-secondary ms-auto flex-shrink-0 small">
                                {{ $topC->created_at->diffForHumans(null, true) }}
                            </span>
                        </div>
                        @if($topC->post)
                            <div class="text-muted mb-1 text-truncate small">
                                on <a href="{{ route('blog.show', $topC->post->slug) }}#comment-{{ $topC->id }}" class="text-decoration-none text-primary fw-medium">{{ Str::limit($topC->post->title, 28) }}</a>
                            </div>
                        @endif
                        <p class="text-body-secondary mb-0 fst-italic small" style="line-height: 1.5;">
                            &ldquo;{{ Str::limit(strip_tags($topC->content), 75) }}&rdquo;
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
