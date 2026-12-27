<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\ShrawanozAuditIssue;
use App\Models\ShrawanozAuditPage;
use App\Models\ShrawanozAuditRun;
use App\Models\Tool;
use App\Services\ShrawanozAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShrawanozAuditController extends Controller
{
    public function __construct(
        private readonly ShrawanozAuditService $auditService
    ) {
    }

    /**
     * Render the SHRAWANOZ AUDIT SEO Dashboard.
     */
    public function index(Request $request): View
    {
        $activeRun = null;
        $recentRuns = collect();
        $tool = null;
        $relatedTools = collect();
        $relatedPosts = collect();

        try {
            if (Schema::hasTable('shrawanoz_audit_runs')) {
                $recentRuns = ShrawanozAuditRun::latest('id')->limit(15)->get();
                if ($request->filled('run')) {
                    $activeRun = ShrawanozAuditRun::find((int) $request->input('run'));
                }
                if (!$activeRun) {
                    $activeRun = $recentRuns->first();
                }
            }

            if (Schema::hasTable('tools')) {
                $tool = Tool::where('slug', 'shrawanoz-audit-seo')->first();
                if ($tool) {
                    $relatedTools = $tool->related_tools_list;
                    $relatedPosts = $tool->related_posts_list;
                } else {
                    $relatedTools = Tool::active()->frontend()->limit(4)->get();
                    if (class_exists(Post::class)) {
                        $relatedPosts = Post::published()->latest('published_at')->limit(4)->get();
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $initialAnalytics = null;
        if ($activeRun) {
            $crawled = $activeRun->pages()->where('is_crawled', true);
            $statusDist = [
                'ok_2xx' => (clone $crawled)->whereBetween('status_code', [200, 299])->count(),
                'redirect_3xx' => (clone $crawled)->whereBetween('status_code', [300, 399])->count(),
                'client_4xx' => (clone $crawled)->whereBetween('status_code', [400, 499])->count(),
                'server_5xx' => (clone $crawled)->where(function ($q) {
                    $q->where('status_code', '>=', 500)->orWhere('status_code', 0);
                })->count(),
            ];
            $summary = $activeRun->issue_summary ?? [];
            $categoryTotals = [];
            foreach (ShrawanozAuditService::ISSUE_CATALOG as $key => $meta) {
                $cat = $meta['category'];
                $categoryTotals[$cat] = ($categoryTotals[$cat] ?? 0) + (int) ($summary[$key] ?? 0);
            }
            $initialAnalytics = [
                'status_distribution' => $statusDist,
                'category_breakdown' => $categoryTotals,
            ];
        }

        return view('frontend.shrawanoz-audit.index', [
            'activeRun' => $activeRun,
            'recentRuns' => $recentRuns,
            'issueCatalog' => ShrawanozAuditService::ISSUE_CATALOG,
            'defaultTargetUrl' => url('/'),
            'initialAnalytics' => $initialAnalytics,
            'tool' => $tool,
            'relatedTools' => $relatedTools,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    /**
     * Start a new full-website crawl run.
     */
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_url' => ['required', 'string', 'max:500'],
            'max_pages' => ['sometimes', 'integer', 'min:10', 'max:1000'],
        ]);

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(60);
            }

            $run = $this->auditService->startAudit(
                $validated['target_url'],
                (int) ($validated['max_pages'] ?? 250),
                $request->getHost()
            );

            return response()->json([
                'ok' => true,
                'run' => $this->auditService->buildProgressPayload($run),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Failed to initialize site crawl: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Crawl the next batch of discovered pages for a run.
     */
    public function crawlBatch(Request $request, ShrawanozAuditRun $run): JsonResponse
    {
        $validated = $request->validate([
            'batch_size' => ['sometimes', 'integer', 'min:1', 'max:10'],
        ]);

        if (function_exists('set_time_limit')) {
            @set_time_limit(60);
        }

        try {
            $progress = $this->auditService->crawlBatch(
                $run,
                (int) ($validated['batch_size'] ?? 5),
                $request->getHost()
            );

            return response()->json([
                'ok' => true,
                'run' => $progress,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Batch crawl error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stop an in-progress crawl early and compute final cross-page metrics.
     */
    public function stop(ShrawanozAuditRun $run): JsonResponse
    {
        $progress = $this->auditService->finalizeAudit($run);

        return response()->json([
            'ok' => true,
            'run' => $progress,
        ]);
    }

    /**
     * Provide dashboard analytics, filtered issues, and filtered crawled pages.
     */
    public function data(Request $request, ShrawanozAuditRun $run): JsonResponse
    {
        $crawledPages = $run->pages()->where('is_crawled', true);

        $statusDist = [
            'ok_2xx' => (clone $crawledPages)->whereBetween('status_code', [200, 299])->count(),
            'redirect_3xx' => (clone $crawledPages)->whereBetween('status_code', [300, 399])->count(),
            'client_4xx' => (clone $crawledPages)->whereBetween('status_code', [400, 499])->count(),
            'server_5xx' => (clone $crawledPages)->where(function ($q) {
                $q->where('status_code', '>=', 500)->orWhere('status_code', 0);
            })->count(),
            'redirects_with_hops' => (clone $crawledPages)->where('redirect_hops', '>', 0)->count(),
        ];

        $noindexPages = (clone $crawledPages)->where(function ($q) {
            $q->where('meta_robots', 'like', '%noindex%')
              ->orWhere('x_robots_tag', 'like', '%noindex%');
        })->count();

        $indexabilityDist = [
            'indexable' => max(0, $statusDist['ok_2xx'] - $noindexPages),
            'noindex' => $noindexPages,
            'non_200' => $statusDist['redirect_3xx'] + $statusDist['client_4xx'] + $statusDist['server_5xx'],
        ];

        // Issues filter query
        $issuesQuery = $run->issues();
        if ($request->filled('issue_key')) {
            $issuesQuery->where('issue_key', $request->input('issue_key'));
        }
        if ($request->filled('severity')) {
            $issuesQuery->where('severity', $request->input('severity'));
        }
        if ($request->filled('category')) {
            $issuesQuery->where('category', $request->input('category'));
        }
        if ($request->filled('issue_search')) {
            $term = trim($request->input('issue_search'));
            $issuesQuery->where(function ($q) use ($term) {
                $q->where('page_url', 'like', "%{$term}%")
                  ->orWhere('issue_label', 'like', "%{$term}%")
                  ->orWhere('details', 'like', "%{$term}%");
            });
        }

        $issues = $issuesQuery
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'warning' THEN 2 ELSE 3 END")
            ->orderBy('id', 'asc')
            ->paginate(25, ['*'], 'issues_page');

        // Pages filter query
        $pagesQuery = $run->pages()->where('is_crawled', true);
        if ($request->filled('status_group')) {
            $sg = $request->input('status_group');
            if ($sg === '2xx') $pagesQuery->whereBetween('status_code', [200, 299]);
            elseif ($sg === '3xx') $pagesQuery->where(fn($q) => $q->whereBetween('status_code', [300, 399])->orWhere('redirect_hops', '>', 0));
            elseif ($sg === '4xx') $pagesQuery->whereBetween('status_code', [400, 499]);
            elseif ($sg === '5xx') $pagesQuery->where(fn($q) => $q->where('status_code', '>=', 500)->orWhere('status_code', 0));
            elseif ($sg === 'issues') $pagesQuery->where('issues_count', '>', 0);
        }
        if ($request->filled('page_search')) {
            $term = trim($request->input('page_search'));
            $pagesQuery->where(function ($q) use ($term) {
                $q->where('url', 'like', "%{$term}%")
                  ->orWhere('title', 'like', "%{$term}%")
                  ->orWhere('h1_text', 'like', "%{$term}%");
            });
        }

        $pages = $pagesQuery
            ->orderByDesc('issues_count')
            ->orderBy('id', 'asc')
            ->paginate(25, ['*'], 'pages_page');

        // Redirects & Errors list
        $redirectsAndErrors = $run->pages()
            ->where('is_crawled', true)
            ->where(function ($q) {
                $q->where('redirect_hops', '>', 0)
                  ->orWhere('status_code', '>=', 300)
                  ->orWhere('status_code', 0);
            })
            ->orderByDesc('redirect_hops')
            ->orderByDesc('status_code')
            ->limit(100)
            ->get();

        // Category breakdown from issue_summary
        $summary = $run->issue_summary ?? [];
        $categoryTotals = [];
        foreach (ShrawanozAuditService::ISSUE_CATALOG as $key => $meta) {
            $cat = $meta['category'];
            $categoryTotals[$cat] = ($categoryTotals[$cat] ?? 0) + (int) ($summary[$key] ?? 0);
        }

        return response()->json([
            'ok' => true,
            'run' => $this->auditService->buildProgressPayload($run),
            'status_distribution' => $statusDist,
            'indexability_distribution' => $indexabilityDist,
            'category_breakdown' => $categoryTotals,
            'issues' => $issues,
            'pages' => $pages,
            'redirects_and_errors' => $redirectsAndErrors,
        ]);
    }

    /**
     * Export issues or crawled pages to CSV.
     */
    public function exportCsv(Request $request, ShrawanozAuditRun $run): StreamedResponse
    {
        $type = $request->input('type', 'issues');
        $filename = "shrawanoz-audit-seo-{$run->domain}-{$type}-" . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($run, $type) {
            $out = fopen('php://output', 'w');

            if ($type === 'pages') {
                fputcsv($out, [
                    'URL', 'HTTP Status', 'Final URL', 'Redirect Hops', 'Load Time (ms)',
                    'Title', 'Title Length', 'Title Count', 'Meta Description', 'Desc Length',
                    'H1', 'H1 Count', 'Canonical URL', 'Meta Robots', 'X-Robots-Tag',
                    'Word Count', 'Issues Count', 'Found On URL',
                ]);
                $run->pages()->where('is_crawled', true)->orderBy('id')->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $p) {
                        fputcsv($out, [
                            $p->url, $p->status_code, $p->final_url, $p->redirect_hops, $p->load_time_ms,
                            $p->title, $p->title_length, $p->title_count, $p->meta_description, $p->description_length,
                            $p->h1_text, $p->h1_count, $p->canonical_url, $p->meta_robots, $p->x_robots_tag,
                            $p->word_count, $p->issues_count, $p->found_on_url,
                        ]);
                    }
                });
            } else {
                fputcsv($out, [
                    'Severity', 'Category', 'Issue Type', 'Page URL', 'HTTP Status',
                    'Details', 'Found On URL', 'Recommendation',
                ]);
                $run->issues()->orderBy('id')->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $i) {
                        fputcsv($out, [
                            strtoupper($i->severity), $i->category, $i->issue_label, $i->page_url,
                            $i->status_code, $i->details, $i->found_on_url, $i->recommendation,
                        ]);
                    }
                });
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
