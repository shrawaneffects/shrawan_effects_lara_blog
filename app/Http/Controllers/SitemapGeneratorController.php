<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SitemapItem;
use App\Models\SitemapRun;
use App\Models\Tool;
use App\Services\SitemapGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapGeneratorController extends Controller
{
    public function __construct(
        private readonly SitemapGeneratorService $generator
    ) {
    }

    /**
     * Render XML Sitemap Generator tool page.
     */
    public function index(Request $request): View
    {
        $activeRun = null;
        $recentRuns = collect();
        $tool = null;
        $relatedTools = collect();
        $relatedPosts = collect();

        try {
            if (Schema::hasTable('sitemap_generator_runs')) {
                $recentRuns = SitemapRun::latest('id')->limit(10)->get();
                if ($request->filled('run')) {
                    $activeRun = SitemapRun::find((int) $request->input('run'));
                }
                if (!$activeRun) {
                    $activeRun = $recentRuns->first();
                }
            }

            if (Schema::hasTable('tools')) {
                $tool = Tool::where('slug', 'sitemap-generator')->first();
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

        return view('frontend.tools.sitemap-generator', [
            'activeRun' => $activeRun,
            'recentRuns' => $recentRuns,
            'entityTypes' => SitemapGeneratorService::ENTITY_TYPES,
            'defaultTargetUrl' => url('/'),
            'tool' => $tool,
            'relatedTools' => $relatedTools,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    /**
     * Start a website crawl sitemap run (up to 10,000 links).
     */
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_url' => ['required', 'string', 'max:500'],
            'max_links' => ['sometimes', 'integer', 'min:10', 'max:' . SitemapGeneratorService::MAX_LINKS],
            'split_limit' => ['sometimes', 'integer', 'min:100', 'max:' . SitemapGeneratorService::HARD_XML_LIMIT],
            'include_types' => ['sometimes', 'array'],
            'include_types.*' => ['string', 'max:30'],
            'options' => ['sometimes', 'array'],
        ]);

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(60);
            }

            $run = $this->generator->startCrawlRun(
                $validated['target_url'],
                (int) ($validated['max_links'] ?? 2500),
                (int) ($validated['split_limit'] ?? SitemapGeneratorService::DEFAULT_SPLIT_LIMIT),
                $validated['include_types'] ?? array_keys(SitemapGeneratorService::ENTITY_TYPES),
                $validated['options'] ?? [],
                $request->getHost()
            );

            return response()->json([
                'ok' => true,
                'run' => $this->generator->buildProgressPayload($run),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Failed to start sitemap crawl: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Generate sitemap instantly from a bulk URL list (up to 10,000 URLs).
     */
    public function generateFromList(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url_list' => ['required', 'string', 'max:2500000'],
            'split_limit' => ['sometimes', 'integer', 'min:100', 'max:' . SitemapGeneratorService::HARD_XML_LIMIT],
            'include_types' => ['sometimes', 'array'],
            'include_types.*' => ['string', 'max:30'],
            'options' => ['sometimes', 'array'],
        ]);

        try {
            if (function_exists('set_time_limit')) {
                @set_time_limit(60);
            }

            $run = $this->generator->createRunFromUrlList(
                $validated['url_list'],
                (int) ($validated['split_limit'] ?? SitemapGeneratorService::DEFAULT_SPLIT_LIMIT),
                $validated['include_types'] ?? array_keys(SitemapGeneratorService::ENTITY_TYPES),
                $validated['options'] ?? []
            );

            return response()->json([
                'ok' => true,
                'run' => $this->generator->buildProgressPayload($run),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Failed to generate sitemap from URL list: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Crawl the next batch of URLs for an active run.
     */
    public function crawlBatch(Request $request, SitemapRun $run): JsonResponse
    {
        $validated = $request->validate([
            'batch_size' => ['sometimes', 'integer', 'min:1', 'max:25'],
        ]);

        if (function_exists('set_time_limit')) {
            @set_time_limit(60);
        }

        try {
            $payload = $this->generator->crawlBatch(
                $run,
                (int) ($validated['batch_size'] ?? 15),
                $request->getHost()
            );

            return response()->json([
                'ok' => true,
                'run' => $payload,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Crawl batch error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Stop crawling early and finalize collected sitemap links.
     */
    public function stop(SitemapRun $run): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'run' => $this->generator->stopRun($run),
        ]);
    }

    /**
     * Fetch file manifest, XML preview, and paginated URL inventory for UI.
     */
    public function data(Request $request, SitemapRun $run): JsonResponse
    {
        $fileName = (string) $request->input('file', 'sitemap_index.xml');
        $typeFilter = trim((string) $request->input('entity_type', ''));
        $indexableFilter = trim((string) $request->input('indexable', ''));
        $search = trim((string) $request->input('search', ''));
        $perPage = max(10, min(100, (int) $request->input('per_page', 25)));

        $itemsQuery = $run->items()->orderBy('id', 'asc');
        if ($typeFilter !== '') {
            $itemsQuery->where('entity_type', $typeFilter);
        }
        if ($indexableFilter === '1') {
            $itemsQuery->where('is_indexable', true);
        } elseif ($indexableFilter === '0') {
            $itemsQuery->where('is_crawled', true)->where('is_indexable', false);
        }
        if ($search !== '') {
            $itemsQuery->where(function ($q) use ($search) {
                $q->where('url', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('exclude_reason', 'like', "%{$search}%");
            });
        }

        $itemsPage = $itemsQuery->paginate($perPage);

        return response()->json([
            'ok' => true,
            'run' => $this->generator->buildProgressPayload($run),
            'files' => $this->generator->getFileManifest($run),
            'preview_file' => $fileName,
            'preview_content' => $this->generator->renderFileContent($run, $fileName, 250),
            'items' => $itemsPage->items(),
            'pagination' => [
                'current_page' => $itemsPage->currentPage(),
                'last_page' => $itemsPage->lastPage(),
                'total' => $itemsPage->total(),
            ],
        ]);
    }

    /**
     * Download single XML / XSL / robots file cleanly.
     */
    public function downloadXml(Request $request, SitemapRun $run): Response
    {
        $fileName = basename((string) $request->input('file', 'sitemap.xml'));
        $content = $this->generator->renderFileContent($run, $fileName, 0);

        $mime = match (true) {
            str_ends_with($fileName, '.txt') => 'text/plain; charset=UTF-8',
            str_ends_with($fileName, '.xsl') => 'application/xslt+xml; charset=UTF-8',
            default => 'application/xml; charset=UTF-8',
        };

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName) . '"',
        ]);
    }

    /**
     * Download full Yoast / Rank Math / AIOSEO modular ZIP archive.
     */
    public function downloadZip(SitemapRun $run)
    {
        $zipPath = $this->generator->buildZipArchive($run);
        $safeDomain = preg_replace('/[^a-zA-Z0-9.-]/', '_', $run->domain);

        return response()->download($zipPath, "sitemap-package-{$safeDomain}.zip")->deleteFileAfterSend(true);
    }

    /**
     * Export complete discovered URL inventory as UTF-8 CSV.
     */
    public function exportCsv(SitemapRun $run): StreamedResponse
    {
        $safeDomain = preg_replace('/[^a-zA-Z0-9.-]/', '_', $run->domain);

        return response()->streamDownload(function () use ($run) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['URL', 'Type', 'HTTP Status', 'Indexable', 'Exclude Reason', 'Title', 'Lastmod', 'Canonical URL', 'Images Count', 'Videos Count', 'Found On']);

            $run->items()->orderBy('id', 'asc')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->url,
                        $r->entity_type,
                        $r->status_code,
                        $r->is_indexable ? 'YES' : 'NO',
                        $r->exclude_reason,
                        $r->title,
                        $r->lastmod,
                        $r->canonical_url,
                        is_array($r->images) ? count($r->images) : 0,
                        is_array($r->videos) ? count($r->videos) : 0,
                        $r->found_on_url,
                    ]);
                }
            });

            fclose($out);
        }, "sitemap-inventory-{$safeDomain}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
