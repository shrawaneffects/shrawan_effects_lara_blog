<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'status',
        'is_featured',
        'is_trending',
        'views_count',
        'reading_time',
        'enable_toc',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'schema_type',
        'custom_schema',
        'faqs',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_trending' => 'boolean',
            'enable_toc' => 'boolean',
            'faqs' => 'array',
            'views_count' => 'integer',
            'reading_time' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'post_tag');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function approvedComments()
    {
        return $this->hasMany(Comment::class)->where('status', 'approved')->whereNull('parent_id')->with('replies');
    }

    public function seo()
    {
        return $this->hasOne(PostSeo::class);
    }

    public function seoAudits()
    {
        return $this->hasMany(SeoAudit::class)->orderByDesc('audited_at');
    }

    /**
     * Get or create SEO record for this post
     */
    public function getSeoDataAttribute(): PostSeo
    {
        if ($this->relationLoaded('seo') && $this->seo) {
            return $this->seo;
        }

        return $this->seo ?: new PostSeo([
            'post_id' => $this->id,
            'seo_title' => $this->meta_title ?: $this->title,
            'meta_description' => $this->meta_description ?: $this->excerpt,
            'primary_keyword' => null,
            'search_intent' => 'informational',
            'robots_index' => true,
            'robots_follow' => true,
            'include_in_sitemap' => true,
            'schema_type' => $this->schema_type ?: 'BlogPosting',
        ]);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                     ->where(function ($q) {
                         $q->whereNull('published_at')
                           ->orWhere('published_at', '<=', now());
                     });
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeTrending($query)
    {
        return $query->where('is_trending', true);
    }

    public function scopeSearch($query, ?string $term)
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('title', 'LIKE', "%{$term}%")
              ->orWhere('excerpt', 'LIKE', "%{$term}%")
              ->orWhere('content', 'LIKE', "%{$term}%");
        });
    }

    // Accessors & Helpers
    public function getImageUrlAttribute(): string
    {
        // 1. If featured_image is explicitly set and not the generic coffee-laptop unsplash image
        if (!empty($this->featured_image)) {
            $img = trim($this->featured_image);
            $isGenericFallback = str_contains($img, 'photo-1499750310107-5fef28a66643');
            if (!$isGenericFallback) {
                if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:')) {
                    return $img;
                }
                $clean = ltrim($img, '/');
                $relativePath = str_starts_with($clean, 'storage/') ? substr($clean, 8) : $clean;
                if (file_exists(public_path('storage/' . $relativePath)) || file_exists(storage_path('app/public/' . $relativePath))) {
                    return asset('storage/' . $relativePath);
                }
            }
        }

        // 2. Extract first uploaded/embedded image from article content (handles base64 Summernote uploads or storage uploads)
        if (!empty($this->content)) {
            if (preg_match('/<img\s+[^>]*src=["\']([^"\']+)["\']/i', $this->content, $match)) {
                $contentImg = trim($match[1]);
                if (str_starts_with($contentImg, 'http://') || str_starts_with($contentImg, 'https://') || str_starts_with($contentImg, 'data:')) {
                    return $contentImg;
                }
                $clean = ltrim($contentImg, '/');
                if (str_starts_with($clean, 'storage/')) {
                    return asset($clean);
                }
                return asset('storage/' . $clean);
            }
        }

        // 3. Fallback to featured_image if any exists
        if (!empty($this->featured_image)) {
            $img = trim($this->featured_image);
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:')) {
                return $img;
            }
            $clean = ltrim($img, '/');
            $relativePath = str_starts_with($clean, 'storage/') ? substr($clean, 8) : $clean;
            if (file_exists(public_path('storage/' . $relativePath)) || file_exists(storage_path('app/public/' . $relativePath))) {
                return asset('storage/' . $relativePath);
            }
        }

        // 4. Default site image asset if available
        if (file_exists(public_path('storage/default.jpg')) || file_exists(storage_path('app/public/default.jpg'))) {
            return asset('storage/default.jpg');
        }

        return 'https://images.unsplash.com/photo-1499750310107-5fef28a66643?auto=format&fit=crop&w=1200&q=80';
    }

    /**
     * Smaller optimized thumbnail URL for grid cards & sidebars
     */
    public function getThumbnailUrlAttribute(): string
    {
        $url = $this->image_url;
        if (str_contains($url, 'images.unsplash.com')) {
            $url = preg_replace('/([?&])w=\d+/', '$1w=640', $url);
            if (!str_contains($url, 'fm=')) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'fm=webp';
            }
            return $url;
        }
        return $url;
    }

    /**
     * Cached intrinsic image dimensions (eliminates CLS on thumbnails & featured images)
     */
    public function getImageDimensionsAttribute(): array
    {
        $default = ['width' => 1200, 'height' => 675];
        $cacheKey = 'post_img_dim_' . $this->id . '_' . md5((string) $this->featured_image);

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () use ($default) {
            $url = $this->image_url;
            if (preg_match('#/storage/(.+)$#', $url, $m)) {
                $rel = ltrim($m[1], '/');
                foreach ([public_path('storage/' . $rel), storage_path('app/public/' . $rel)] as $localPath) {
                    if (file_exists($localPath) && is_file($localPath)) {
                        $info = @getimagesize($localPath);
                        if (!empty($info[0]) && !empty($info[1])) {
                            return ['width' => (int) $info[0], 'height' => (int) $info[1]];
                        }
                    }
                }
            }
            return $default;
        });
    }

    public static function calculateReadingTime(?string $content): int
    {
        $words = str_word_count(strip_tags($content ?? ''));
        return max(1, (int) ceil($words / 200));
    }

    /**
     * Extract Table of Contents items (h2, h3) from content
     */
    public function getTableOfContentsAttribute(): array
    {
        if (!$this->enable_toc || empty($this->content)) {
            return [];
        }

        $toc = [];
        $pattern = '/<h([2-3])(?:\s+[^>]*)?>(.*?)<\/h\1>/is';
        if (preg_match_all($pattern, $this->content, $matches, PREG_SET_ORDER)) {
            $usedIds = [];
            foreach ($matches as $match) {
                $level = (int) $match[1];
                $title = trim(strip_tags($match[2]));
                if (empty($title)) continue;

                $slug = \Illuminate\Support\Str::slug($title);
                if (empty($slug)) $slug = 'heading';

                $id = $slug;
                $i = 1;
                while (in_array($id, $usedIds)) {
                    $id = $slug . '-' . $i++;
                }
                $usedIds[] = $id;

                $toc[] = [
                    'level' => $level,
                    'title' => $title,
                    'id' => $id,
                ];
            }
        }

        return $toc;
    }

    /**
     * Automatically inject anchor IDs to h2/h3 tags in content and enrich all media attributes
     */
    public function getProcessedContentAttribute(): string
    {
        if (empty($this->content)) {
            return '';
        }

        $usedIds = [];
        $contentWithAnchors = preg_replace_callback(
            '/<h([2-3])(\s+[^>]*)?>(.*?)<\/h\1>/is',
            function ($matches) use (&$usedIds) {
                $level = $matches[1];
                $attributes = $matches[2] ?? '';
                $innerHtml = $matches[3];
                $title = trim(strip_tags($innerHtml));
                $slug = \Illuminate\Support\Str::slug($title);
                if (empty($slug)) $slug = 'heading';

                $id = $slug;
                $i = 1;
                while (in_array($id, $usedIds)) {
                    $id = $slug . '-' . $i++;
                }
                $usedIds[] = $id;

                if (preg_match('/id=[\'"][^\'"]*[\'"]/i', $attributes)) {
                    $newAttributes = preg_replace('/id=[\'"][^\'"]*[\'"]/i', 'id="' . $id . '"', $attributes);
                } else {
                    $newAttributes = ' id="' . $id . '"' . $attributes;
                }

                return "<h{$level}{$newAttributes}>{$innerHtml}</h{$level}>";
            },
            $this->content
        );

        // Enrich all images, videos, iframes, audio, and documents with required SEO/accessibility attributes
        return \App\Services\Media\MediaAttributeEnricherService::enrich($contentWithAnchors, $this->title);
    }

    /**
     * Generate Schema.org JSON-LD structured data script
     */
    public function getSchemaJsonLdAttribute(): string
    {
        if (!empty($this->custom_schema)) {
            $trimmed = trim($this->custom_schema);

            // Dynamically replace any template placeholder tokens
            $siteName = \App\Models\Setting::get('site_name', 'Shrawan Effects');
            $siteLogo = \App\Models\Setting::getLogoUrl() ?? asset('storage/default.jpg');
            $authorName = $this->author ? $this->author->name : 'Shrawan Choudhary';
            $authorUrl = $this->author ? route('blog.author', $this->author->id) : route('home');
            $postUrl = route('blog.show', $this->slug);
            $publishDate = $this->published_at ? $this->published_at->format('Y-m-d') : $this->created_at->format('Y-m-d');
            $modifiedDate = $this->updated_at ? $this->updated_at->format('Y-m-d') : $publishDate;

            $replacements = [
                'REPLACE_SITE_URL' => config('app.url'),
                'REPLACE_SITE_NAME' => $siteName,
                'REPLACE_LOGO_URL' => $siteLogo,
                'REPLACE_AUTHOR_NAME' => $authorName,
                'REPLACE_AUTHOR_PAGE_URL' => $authorUrl,
                'REPLACE_FULL_POST_URL' => $postUrl,
                'REPLACE_FEATURED_IMAGE_URL' => $this->image_url,
                'REPLACE_PUBLISH_DATE_YYYY-MM-DD' => $publishDate,
                'REPLACE_PUBLISH_DATE' => $publishDate,
                'REPLACE_MODIFIED_DATE' => $modifiedDate,
            ];
            $trimmed = str_replace(array_keys($replacements), array_values($replacements), $trimmed);

            if (str_starts_with($trimmed, '<script')) {
                return $trimmed;
            }
            json_decode($trimmed);
            if (json_last_error() === JSON_ERROR_NONE) {
                return '<script type="application/ld+json">' . "\n" . $trimmed . "\n" . '</script>';
            }
        }

        return '';
    }

    /**
     * Accessor for outgoing link count (excluding media files)
     */
    public function getOutgoingLinksCountAttribute(): int
    {
        preg_match_all('/<a\s+[^>]*href=["\']([^"\']+)["\']/i', $this->content ?? '', $matches);
        $hrefs = array_filter($matches[1] ?? [], fn($h) => !\App\Services\Media\MediaAttributeEnricherService::isMediaUrl($h));
        return count($hrefs);
    }

    /**
     * Accessor for incoming link count (excluding media files)
     */
    public function getIncomingLinksCountAttribute(): int
    {
        return static::where('id', '!=', $this->id)
            ->where(function ($q) {
                $q->where('content', 'LIKE', '%/blog/' . $this->slug . '%')
                  ->orWhere('content', 'LIKE', '%/' . $this->slug . '"%')
                  ->orWhere('content', 'LIKE', '%/' . $this->slug . '\'%')
                  ->orWhere('content', 'LIKE', '%href="' . $this->slug . '"%')
                  ->orWhere('content', 'LIKE', '%href=\'' . $this->slug . '\'%');
            })
            ->count();
    }

    /**
     * Get list of published posts that link TO this post (Incoming Links / Backlinks)
     */
    public function getIncomingPostsAttribute()
    {
        return static::published()
            ->where('id', '!=', $this->id)
            ->where(function ($q) {
                $q->where('content', 'LIKE', '%/blog/' . $this->slug . '%')
                  ->orWhere('content', 'LIKE', '%/' . $this->slug . '"%')
                  ->orWhere('content', 'LIKE', '%/' . $this->slug . '\'%')
                  ->orWhere('content', 'LIKE', '%href="' . $this->slug . '"%')
                  ->orWhere('content', 'LIKE', '%href=\'' . $this->slug . '\'%');
            })
            ->get(['id', 'title', 'slug', 'featured_image', 'created_at', 'reading_time']);
    }

    /**
     * Get list of published posts that this post links TO (Outgoing Links)
     */
    public function getOutgoingPostsAttribute()
    {
        preg_match_all('/<a\s+[^>]*href=["\']([^"\']+)["\']/i', $this->content ?? '', $matches);
        $hrefs = $matches[1] ?? [];
        $slugs = [];

        foreach ($hrefs as $href) {
            if (\App\Services\Media\MediaAttributeEnricherService::isMediaUrl($href)) {
                continue;
            }
            if (preg_match('/\/blog\/([a-z0-9-]+)/i', $href, $sm)) {
                $slugs[] = $sm[1];
            } elseif (!str_contains($href, 'http') && !str_starts_with($href, '#') && !str_starts_with($href, '/')) {
                $slugs[] = trim($href);
            }
        }

        $slugs = array_unique(array_filter($slugs, fn($s) => $s !== $this->slug));

        if (empty($slugs)) {
            return collect();
        }

        return static::published()->whereIn('slug', $slugs)->get(['id', 'title', 'slug', 'featured_image', 'created_at', 'reading_time']);
    }

    /**
     * Accessor for orphan post status (true if 0 incoming internal links from other articles)
     */
    public function getIsOrphanAttribute(): bool
    {
        return $this->incoming_links_count === 0;
    }

    /**
     * Compute batch link metrics across all posts (excluding media files)
     */
    public static function computeLinkMetrics($postsCollection)
    {
        $allPosts = static::select('id', 'title', 'slug', 'content')->get();
        $inlinksMap = [];
        $outlinksMap = [];
        $outgoingCounts = [];

        foreach ($allPosts as $p) {
            $inlinksMap[$p->slug] = [];
            $outlinksMap[$p->slug] = [];
        }

        foreach ($allPosts as $source) {
            preg_match_all('/<a\s+[^>]*href=["\']([^"\']+)["\']/i', $source->content ?? '', $matches);
            $rawHrefs = $matches[1] ?? [];

            // Exclude media files (images, video streams, audio, pdf/doc downloads) from standard content link metrics
            $hrefs = array_filter($rawHrefs, fn($h) => !\App\Services\Media\MediaAttributeEnricherService::isMediaUrl($h));

            $totalOut = count($hrefs);
            $internalOut = 0;
            $externalOut = 0;
            $linkedSlugsInSource = [];

            foreach ($hrefs as $href) {
                $isInternal = false;
                foreach ($allPosts as $target) {
                    if ($target->slug !== $source->slug) {
                        if (
                            str_contains($href, '/blog/' . $target->slug) ||
                            str_ends_with($href, '/' . $target->slug) ||
                            $href === $target->slug
                        ) {
                            $linkedSlugsInSource[$target->slug] = [
                                'id' => $source->id,
                                'title' => $source->title,
                                'slug' => $source->slug,
                            ];
                            $outlinksMap[$source->slug][] = [
                                'id' => $target->id,
                                'title' => $target->title,
                                'slug' => $target->slug,
                            ];
                            $isInternal = true;
                        }
                    }
                }

                if ($isInternal || str_starts_with($href, '/') || str_starts_with($href, '#')) {
                    $internalOut++;
                } else {
                    $externalOut++;
                }
            }

            foreach ($linkedSlugsInSource as $targetSlug => $sourceInfo) {
                if (isset($inlinksMap[$targetSlug])) {
                    $inlinksMap[$targetSlug][] = $sourceInfo;
                }
            }

            $outgoingCounts[$source->id] = [
                'total' => $totalOut,
                'internal' => $internalOut,
                'external' => $externalOut,
            ];
        }

        $orphanCount = 0;
        foreach ($allPosts as $p) {
            if (empty($inlinksMap[$p->slug])) {
                $orphanCount++;
            }
        }

        // Attach computed metrics to each item in collection
        foreach ($postsCollection as $post) {
            $incomingList = $inlinksMap[$post->slug] ?? [];
            $outgoingArticles = $outlinksMap[$post->slug] ?? [];

            $post->incoming_links = $incomingList;
            $post->incoming_links_count = count($incomingList);
            $post->outgoing_articles = $outgoingArticles;

            $outData = $outgoingCounts[$post->id] ?? ['total' => 0, 'internal' => 0, 'external' => 0];
            $post->outgoing_links_count = $outData['total'];
            $post->outgoing_internal_count = $outData['internal'];
            $post->outgoing_external_count = $outData['external'];

            $post->is_orphan = ($post->incoming_links_count === 0);
        }

        return [
            'inlinksMap' => $inlinksMap,
            'outlinksMap' => $outlinksMap,
            'outgoingCounts' => $outgoingCounts,
            'totalPosts' => $allPosts->count(),
            'orphanCount' => $orphanCount,
        ];
    }
}
