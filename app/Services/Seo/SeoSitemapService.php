<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class SeoSitemapService
{
    /**
     * Generate dynamic XML sitemap string
     */
    public static function generateXml(): string
    {
        $urls = [];
        $normalize = static fn (string $u): string => preg_replace('/^http:/i', 'https:', $u);

        // 1. Home page (canonical trailing slash)
        $urls[] = [
            'loc' => rtrim($normalize(route('home')), '/') . '/',
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
        ];

        // 2. Articles Index page
        $urls[] = [
            'loc' => $normalize(route('blog.index')),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '0.9',
        ];

        // 3. Tools Hub & Core Developer/SEO Tools
        $toolRoutes = [
            ['name' => 'tools.index', 'priority' => '0.9'],
            ['name' => 'tools.sitemap-generator', 'priority' => '0.85'],
            ['name' => 'tools.bulk-ip-checker', 'priority' => '0.85'],
            ['name' => 'tools.convertcase', 'priority' => '0.85'],
            ['name' => 'shrawanoz.audit', 'priority' => '0.85'],
        ];
        foreach ($toolRoutes as $tr) {
            if (Route::has($tr['name'])) {
                $urls[] = [
                    'loc' => $normalize(route($tr['name'])),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => $tr['priority'],
                ];
            }
        }

        // 4. Non-empty active Category pages only (avoid thin 0-post archive pages)
        $categories = Category::where('is_active', true)
            ->withCount('publishedPosts')
            ->having('published_posts_count', '>', 0)
            ->get();
        foreach ($categories as $cat) {
            $urls[] = [
                'loc' => $normalize(route('blog.category', $cat->slug)),
                'lastmod' => $cat->updated_at ? $cat->updated_at->toAtomString() : now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        // 5. Published static info routes (FAQ, Contact, Services)
        foreach (['faq' => '0.6', 'contact.index' => '0.6', 'services.index' => '0.7'] as $rName => $prio) {
            if (Route::has($rName)) {
                $urls[] = [
                    'loc' => $normalize(route($rName)),
                    'lastmod' => now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => $prio,
                ];
            }
        }

        // 6. Active Services
        if (class_exists(Service::class)) {
            foreach (Service::where('is_active', true)->get() as $srv) {
                $urls[] = [
                    'loc' => $normalize(route('services.show', $srv->slug)),
                    'lastmod' => $srv->updated_at ? $srv->updated_at->toAtomString() : now()->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.7',
                ];
            }
        }

        // 7. Published Pages (About Us, Privacy Policy, Terms, etc.)
        $pages = Page::published()->get();
        foreach ($pages as $page) {
            $urls[] = [
                'loc' => $normalize(route('page.show', $page->slug)),
                'lastmod' => $page->updated_at ? $page->updated_at->toAtomString() : now()->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        // 8. Active Authors with published posts
        $authors = User::where('is_active', true)
            ->whereHas('posts', fn ($q) => $q->published())
            ->get();
        foreach ($authors as $author) {
            $urls[] = [
                'loc' => $normalize(route('blog.author', $author->id)),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ];
        }

        // 9. Published, indexable, canonical Blog Posts
        $posts = Post::published()
            ->with('seo')
            ->where(function ($q) {
                $q->whereDoesntHave('seo')
                  ->orWhereHas('seo', function ($sq) {
                      $sq->where('robots_index', true)
                         ->where('include_in_sitemap', true);
                  });
            })
            ->latest('updated_at')
            ->get();

        foreach ($posts as $post) {
            $urls[] = [
                'loc' => $normalize(route('blog.show', $post->slug)),
                'lastmod' => $post->updated_at ? $post->updated_at->toAtomString() : ($post->published_at ? $post->published_at->toAtomString() : now()->toAtomString()),
                'changefreq' => 'weekly',
                'priority' => $post->is_featured ? '0.9' : '0.8',
            ];
        }

        // Deduplicate by normalized URL
        $seen = [];
        $uniqueUrls = [];
        foreach ($urls as $u) {
            if (!isset($seen[$u['loc']])) {
                $seen[$u['loc']] = true;
                $uniqueUrls[] = $u;
            }
        }

        // Build XML output
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($uniqueUrls as $u) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$u['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }
}
