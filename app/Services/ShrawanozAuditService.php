<?php

namespace App\Services;

use App\Models\ShrawanozAuditIssue;
use App\Models\ShrawanozAuditPage;
use App\Models\ShrawanozAuditRun;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShrawanozAuditService
{
    public const SLOW_LOAD_THRESHOLD_MS = 1500;
    public const URL_MAX_LENGTH = 115;
    public const TITLE_MIN_LENGTH = 30;
    public const TITLE_MAX_LENGTH = 60;
    public const DESC_MIN_LENGTH = 70;
    public const DESC_MAX_LENGTH = 160;
    public const THIN_CONTENT_WORDS = 300;
    public const MAX_REDIRECT_HOPS = 6;

    /**
     * Exact catalog of all 25 SEO audit issue checks.
     */
    public const ISSUE_CATALOG = [
        'error_5xx' => [
            'label' => '5xx Error',
            'severity' => 'critical',
            'category' => 'Redirects & HTTP',
            'description' => 'Server returned a 5xx server error status code or failed to respond.',
            'recommendation' => 'Inspect server error logs, PHP exceptions, and upstream gateway configuration immediately.',
        ],
        'error_4xx' => [
            'label' => '4xx Error',
            'severity' => 'critical',
            'category' => 'Redirects & HTTP',
            'description' => 'Page returned a 4xx client error (e.g. 404 Not Found or 403 Forbidden).',
            'recommendation' => 'Restore the missing page, update internal links pointing to it, or set a 301 permanent redirect.',
        ],
        'redirect_to_4xx' => [
            'label' => 'Redirect to 4xx',
            'severity' => 'critical',
            'category' => 'Redirects & HTTP',
            'description' => 'A redirecting URL ultimately resolves to a broken 4xx error page.',
            'recommendation' => 'Update the redirect target to point to a valid, live 200 OK destination URL.',
        ],
        'redirect_chain' => [
            'label' => 'Redirect Chain',
            'severity' => 'critical',
            'category' => 'Redirects & HTTP',
            'description' => 'URL goes through 2 or more consecutive redirects before reaching the destination.',
            'recommendation' => 'Point the original URL directly to the final destination in a single 301 redirect hop.',
        ],
        'temporary_redirect' => [
            'label' => 'Temporary Redirect',
            'severity' => 'warning',
            'category' => 'Redirects & HTTP',
            'description' => 'URL uses a temporary redirect (302, 303, or 307) instead of a permanent 301 redirect.',
            'recommendation' => 'Change temporary redirects to 301 Permanent Redirects if the move is permanent so link equity passes cleanly.',
        ],
        'missing_title' => [
            'label' => 'Missing Title',
            'severity' => 'critical',
            'category' => 'Titles',
            'description' => 'The HTML document is missing a <title> tag or the title tag is empty.',
            'recommendation' => 'Add a unique, descriptive 30-60 character <title> tag inside the <head> element.',
        ],
        'multiple_titles' => [
            'label' => 'Multiple Titles',
            'severity' => 'warning',
            'category' => 'Titles',
            'description' => 'More than one <title> tag was found on the page.',
            'recommendation' => 'Remove duplicate <title> elements so search engines see exactly one authoritative title.',
        ],
        'title_too_short' => [
            'label' => 'Title Too Short',
            'severity' => 'warning',
            'category' => 'Titles',
            'description' => 'Page <title> is shorter than 30 characters.',
            'recommendation' => 'Expand the title tag to 30-60 characters with relevant primary keywords and context.',
        ],
        'title_too_long' => [
            'label' => 'Title Too Long',
            'severity' => 'warning',
            'category' => 'Titles',
            'description' => 'Page <title> exceeds 60 characters and risks truncation in Google SERPs.',
            'recommendation' => 'Trim the title tag to 60 characters or fewer while keeping primary keywords near the front.',
        ],
        'duplicate_titles' => [
            'label' => 'Duplicate Titles',
            'severity' => 'warning',
            'category' => 'Titles',
            'description' => 'Multiple crawlable pages share the exact same <title> tag.',
            'recommendation' => 'Write a distinct, unique <title> for each URL to avoid keyword cannibalization.',
        ],
        'missing_description' => [
            'label' => 'Missing Description',
            'severity' => 'critical',
            'category' => 'Meta & Descriptions',
            'description' => 'The page has no <meta name="description"> tag or its content is empty.',
            'recommendation' => 'Add a compelling 120-160 character meta description summarizing the page value.',
        ],
        'description_too_short' => [
            'label' => 'Description Too Short',
            'severity' => 'notice',
            'category' => 'Meta & Descriptions',
            'description' => 'Meta description is shorter than 70 characters.',
            'recommendation' => 'Expand the meta description to 70-160 characters to maximize SERP click-through rate.',
        ],
        'description_too_long' => [
            'label' => 'Description Too Long',
            'severity' => 'notice',
            'category' => 'Meta & Descriptions',
            'description' => 'Meta description exceeds 160 characters and may be truncated in search snippets.',
            'recommendation' => 'Tighten the meta description so the core message fits within 160 characters.',
        ],
        'missing_or_invalid_h1' => [
            'label' => 'Missing or Invalid H1',
            'severity' => 'critical',
            'category' => 'Headings & Canonical',
            'description' => 'Page is missing an <h1> heading, has an empty <h1>, or contains multiple <h1> tags.',
            'recommendation' => 'Include exactly one clear, non-empty <h1> heading describing the primary topic.',
        ],
        'missing_canonical_tag' => [
            'label' => 'Missing Canonical Tag',
            'severity' => 'warning',
            'category' => 'Headings & Canonical',
            'description' => 'Page lacks a <link rel="canonical"> tag.',
            'recommendation' => 'Add a self-referencing <link rel="canonical" href="..."> tag to consolidate indexing signals.',
        ],
        'thin_content' => [
            'label' => 'Thin Content',
            'severity' => 'warning',
            'category' => 'Content Quality',
            'description' => 'Page body contains fewer than 300 words of indexable text.',
            'recommendation' => 'Enrich the page with valuable, original content (300+ words) or noindex utility pages.',
        ],
        'duplicate_content' => [
            'label' => 'Duplicate Content',
            'severity' => 'critical',
            'category' => 'Content Quality',
            'description' => 'Multiple URLs have identical or near-identical main body text.',
            'recommendation' => 'Consolidate duplicate URLs with 301 redirects or rel="canonical", or write unique content.',
        ],
        'meta_noindex' => [
            'label' => 'Meta Noindex',
            'severity' => 'warning',
            'category' => 'Indexability & Robots',
            'description' => 'Meta robots / googlebot tag includes a "noindex" directive.',
            'recommendation' => 'Remove "noindex" if this page should appear in search results; verify intentional otherwise.',
        ],
        'meta_nofollow' => [
            'label' => 'Meta Nofollow',
            'severity' => 'notice',
            'category' => 'Indexability & Robots',
            'description' => 'Meta robots / googlebot tag includes a "nofollow" directive.',
            'recommendation' => 'Remove "nofollow" unless you intentionally want crawlers not to follow links on this page.',
        ],
        'meta_refresh' => [
            'label' => 'Meta Refresh',
            'severity' => 'warning',
            'category' => 'Indexability & Robots',
            'description' => 'Page contains a <meta http-equiv="refresh"> tag.',
            'recommendation' => 'Replace meta refresh redirects with server-side HTTP 301 redirects.',
        ],
        'x_robots_noindex' => [
            'label' => 'X-Robots Noindex',
            'severity' => 'warning',
            'category' => 'Indexability & Robots',
            'description' => 'HTTP X-Robots-Tag response header contains "noindex".',
            'recommendation' => 'Remove X-Robots-Tag: noindex in server config or middleware if page should be indexed.',
        ],
        'x_robots_nofollow' => [
            'label' => 'X-Robots Nofollow',
            'severity' => 'notice',
            'category' => 'Indexability & Robots',
            'description' => 'HTTP X-Robots-Tag response header contains "nofollow".',
            'recommendation' => 'Review server headers and remove X-Robots-Tag: nofollow if internal link equity should flow.',
        ],
        'url_too_long' => [
            'label' => 'URL Too Long',
            'severity' => 'notice',
            'category' => 'URL & Performance',
            'description' => 'URL exceeds 115 characters in length.',
            'recommendation' => 'Shorten permalink slugs to clean, concise keywords under 115 characters.',
        ],
        'overly_dynamic_url' => [
            'label' => 'Overly Dynamic URL',
            'severity' => 'notice',
            'category' => 'URL & Performance',
            'description' => 'URL uses excessive query parameters (?a=1&b=2&c=3) or session identifiers.',
            'recommendation' => 'Use clean SEO-friendly URL paths and set canonical tags on parameterized variations.',
        ],
        'slow_load_time' => [
            'label' => 'Slow Load Time',
            'severity' => 'warning',
            'category' => 'URL & Performance',
            'description' => 'Server response / page download time exceeded 1,500 ms.',
            'recommendation' => 'Enable page/database caching, optimize database queries, and reduce server TTFB.',
        ],
    ];

    /**
     * Normalize user-supplied start URL.
     */
    public function normalizeStartUrl(string $input): ?string
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        if (!preg_match('#^https?://#i', $input)) {
            $input = 'https://' . ltrim($input, '/');
        }

        $parts = parse_url($input);
        if (!$parts || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }

        return "{$scheme}://{$host}{$port}{$path}";
    }

    /**
     * Start a new audit run and seed initial URLs from homepage + sitemap.xml.
     */
    public function startAudit(string $rawUrl, int $maxPages = 250, ?string $appHost = null): ShrawanozAuditRun
    {
        $targetUrl = $this->normalizeStartUrl($rawUrl);
        if (!$targetUrl) {
            throw new \InvalidArgumentException('Please enter a valid http:// or https:// website URL.');
        }

        $parts = parse_url($targetUrl);
        $domain = strtolower($parts['host']);
        $this->assertSafeHost($domain, $appHost);

        $maxPages = max(10, min(1000, $maxPages));

        $zeroSummary = [];
        foreach (array_keys(self::ISSUE_CATALOG) as $key) {
            $zeroSummary[$key] = 0;
        }

        $run = ShrawanozAuditRun::create([
            'target_url' => $targetUrl,
            'domain' => $domain,
            'status' => 'crawling',
            'max_pages' => $maxPages,
            'health_score' => 100,
            'total_discovered' => 0,
            'total_crawled' => 0,
            'total_errors' => 0,
            'total_warnings' => 0,
            'total_notices' => 0,
            'total_issues' => 0,
            'avg_load_time_ms' => 0,
            'issue_summary' => $zeroSummary,
            'started_at' => now(),
        ]);

        // 1. Seed root start URL
        $this->enqueueUrls($run, [$targetUrl], $targetUrl);

        // 2. Discover URLs from sitemap.xml (up to maxPages)
        $baseOrigin = ($parts['scheme'] ?? 'https') . '://' . $domain . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $sitemapUrls = $this->discoverFromSitemap($baseOrigin . '/sitemap.xml', $domain, $maxPages);
        if (!empty($sitemapUrls)) {
            $this->enqueueUrls($run, $sitemapUrls, $baseOrigin . '/sitemap.xml');
        }

        $run->total_discovered = $run->pages()->count();
        $run->save();

        return $run->fresh();
    }

    /**
     * Crawl the next batch of uncrawled pages for a run.
     */
    public function crawlBatch(ShrawanozAuditRun $run, int $batchSize = 5, ?string $appHost = null): array
    {
        if (in_array($run->status, ['completed', 'stopped'], true)) {
            return $this->buildProgressPayload($run);
        }

        $remainingAllowance = max(0, $run->max_pages - $run->total_crawled);
        if ($remainingAllowance === 0) {
            return $this->finalizeAudit($run);
        }

        $limit = min(max(1, $batchSize), 10, $remainingAllowance);
        $pages = $run->pages()
            ->where('is_crawled', false)
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        if ($pages->isEmpty()) {
            return $this->finalizeAudit($run);
        }

        // Perform real HTTP fetch with redirect hop tracing
        $responses = $this->fetchUrlsWithRedirectTrace($pages->pluck('url', 'id')->all(), $appHost);

        $newlyDiscovered = [];
        $parsedDomain = $run->domain;

        foreach ($pages as $page) {
            $res = $responses[$page->id] ?? null;
            if (!$res) {
                continue;
            }

            $this->processCrawledPage($run, $page, $res, $parsedDomain, $newlyDiscovered);
        }

        if (!empty($newlyDiscovered)) {
            $currentTotal = $run->pages()->count();
            $slotsLeft = max(0, $run->max_pages - $currentTotal);
            if ($slotsLeft > 0) {
                foreach ($newlyDiscovered as $foundOn => $urls) {
                    if ($slotsLeft <= 0) break;
                    $chunk = array_slice($urls, 0, $slotsLeft);
                    $added = $this->enqueueUrls($run, $chunk, $foundOn);
                    $slotsLeft -= $added;
                }
            }
        }

        $this->refreshRunMetrics($run);

        $hasMorePending = $run->pages()->where('is_crawled', false)->exists();
        if (!$hasMorePending || $run->total_crawled >= $run->max_pages) {
            return $this->finalizeAudit($run);
        }

        return $this->buildProgressPayload($run);
    }

    /**
     * Run cross-page analyses (Duplicate Titles & Duplicate Content) and finalize the run.
     */
    public function finalizeAudit(ShrawanozAuditRun $run): array
    {
        // Remove any prior cross-page issues for idempotency
        $run->issues()->whereIn('issue_key', ['duplicate_titles', 'duplicate_content'])->delete();

        $okPages = $run->pages()
            ->where('is_crawled', true)
            ->whereBetween('status_code', [200, 299])
            ->get();

        // 1. Duplicate Titles Detection (exact match, case-insensitive)
        $titleGroups = [];
        foreach ($okPages as $p) {
            $t = trim((string) $p->title);
            if ($t !== '') {
                $norm = mb_strtolower($t);
                $titleGroups[$norm][] = $p;
            }
        }

        foreach ($titleGroups as $normTitle => $group) {
            if (count($group) > 1) {
                $totalDupes = count($group);
                foreach ($group as $page) {
                    $others = collect($group)
                        ->where('id', '!=', $page->id)
                        ->pluck('url')
                        ->take(3)
                        ->implode(', ');
                    $this->createIssueRecord(
                        $run,
                        $page,
                        'duplicate_titles',
                        "Title \"{$page->title}\" is duplicated across {$totalDupes} pages (also on: {$others})."
                    );
                }
            }
        }

        // 2. Duplicate Content Detection (identical normalized body hash on >= 50 words)
        $contentGroups = [];
        foreach ($okPages as $p) {
            if (!empty($p->content_hash) && $p->word_count >= 50) {
                $contentGroups[$p->content_hash][] = $p;
            }
        }

        foreach ($contentGroups as $hash => $group) {
            if (count($group) > 1) {
                $totalDupes = count($group);
                foreach ($group as $page) {
                    $others = collect($group)
                        ->where('id', '!=', $page->id)
                        ->pluck('url')
                        ->take(3)
                        ->implode(', ');
                    $this->createIssueRecord(
                        $run,
                        $page,
                        'duplicate_content',
                        "Body content ({$page->word_count} words) matches {$totalDupes} URLs cleanly (also found on: {$others})."
                    );
                }
            }
        }

        // Recompute issues_count per page cleanly
        $countsByPage = $run->issues()
            ->select('page_id', DB::raw('COUNT(*) as cnt'))
            ->groupBy('page_id')
            ->pluck('cnt', 'page_id');

        foreach ($run->pages()->where('is_crawled', true)->get() as $p) {
            $cnt = (int) ($countsByPage[$p->id] ?? 0);
            if ($p->issues_count !== $cnt) {
                $p->issues_count = $cnt;
                $p->save();
            }
        }

        $run->status = 'completed';
        $run->completed_at = now();
        $run->save();

        $this->refreshRunMetrics($run);

        return $this->buildProgressPayload($run->fresh());
    }

    /**
     * Evaluate single page HTTP + DOM SEO signals and extract outbound internal links.
     */
    protected function processCrawledPage(
        ShrawanozAuditRun $run,
        ShrawanozAuditPage $page,
        array $res,
        string $rootDomain,
        array &$newlyDiscovered
    ): void {
        $statusCode = (int) ($res['status_code'] ?? 0);
        $redirectChain = $res['redirect_chain'] ?? [];
        $redirectHops = count($redirectChain);
        $finalUrl = $res['final_url'] ?? $page->url;
        $loadTimeMs = (int) ($res['load_time_ms'] ?? 0);
        $xRobotsTag = trim((string) ($res['x_robots_tag'] ?? ''));
        $body = (string) ($res['body'] ?? '');
        $contentType = strtolower((string) ($res['content_type'] ?? ''));
        $errorMessage = $res['error'] ?? null;

        $page->is_crawled = true;
        $page->status_code = $statusCode;
        $page->final_url = Str::limit($finalUrl, 690, '');
        $page->redirect_hops = $redirectHops;
        $page->redirect_chain = $redirectChain;
        $page->load_time_ms = $loadTimeMs;
        $page->x_robots_tag = Str::limit($xRobotsTag, 250, '');
        $page->error_message = $errorMessage ? Str::limit($errorMessage, 490, '') : null;
        $page->crawled_at = now();

        // Check URL-level & HTTP-level rules regardless of HTML body
        if ($statusCode === 0 || $statusCode >= 500) {
            $detail = $errorMessage ? "Connection/Server failure: {$errorMessage}" : "Server returned HTTP {$statusCode}.";
            $this->createIssueRecord($run, $page, 'error_5xx', $detail);
        } elseif ($statusCode >= 400 && $statusCode < 500) {
            $this->createIssueRecord($run, $page, 'error_4xx', "Page returned HTTP {$statusCode}.");
            if ($redirectHops > 0) {
                $this->createIssueRecord($run, $page, 'redirect_to_4xx', "URL redirected {$redirectHops} time(s) and landed on HTTP {$statusCode} ({$finalUrl}).");
            }
        }

        if ($redirectHops > 0) {
            $tempStatuses = array_filter($redirectChain, fn($hop) => in_array((int) ($hop['status'] ?? 0), [302, 303, 307], true));
            if (!empty($tempStatuses)) {
                $codes = implode(', ', array_unique(array_column($tempStatuses, 'status')));
                $this->createIssueRecord($run, $page, 'temporary_redirect', "Temporary HTTP status ({$codes}) used in redirect path.");
            }
            if ($redirectHops >= 2 || !empty($res['redirect_loop'])) {
                $chainSummary = collect($redirectChain)->map(fn($h) => "{$h['status']}")->implode(' -> ') . " -> {$statusCode}";
                $this->createIssueRecord($run, $page, 'redirect_chain', "Detected {$redirectHops} redirect hops ({$chainSummary}).");
            }
        }

        if ($loadTimeMs > self::SLOW_LOAD_THRESHOLD_MS) {
            $this->createIssueRecord($run, $page, 'slow_load_time', "Response took {$loadTimeMs} ms (threshold: " . self::SLOW_LOAD_THRESHOLD_MS . " ms).");
        }

        $urlLen = mb_strlen($page->url);
        if ($urlLen > self::URL_MAX_LENGTH) {
            $this->createIssueRecord($run, $page, 'url_too_long', "URL length is {$urlLen} characters (recommended <= " . self::URL_MAX_LENGTH . ").");
        }

        if ($this->isOverlyDynamicUrl($page->url)) {
            $this->createIssueRecord($run, $page, 'overly_dynamic_url', "URL contains excessive query parameters or session tokens.");
        }

        if ($xRobotsTag !== '') {
            $xLower = strtolower($xRobotsTag);
            if (str_contains($xLower, 'noindex')) {
                $this->createIssueRecord($run, $page, 'x_robots_noindex', "HTTP header X-Robots-Tag: {$xRobotsTag}");
            }
            if (str_contains($xLower, 'nofollow')) {
                $this->createIssueRecord($run, $page, 'x_robots_nofollow', "HTTP header X-Robots-Tag: {$xRobotsTag}");
            }
        }

        // Parse HTML if 2xx and HTML content
        $isHtml = ($statusCode >= 200 && $statusCode < 300) && ($body !== '') && (
            str_contains($contentType, 'text/html') ||
            str_contains($contentType, 'application/xhtml') ||
            str_contains(strtolower(substr(ltrim($body), 0, 500)), '<html') ||
            str_contains(strtolower(substr(ltrim($body), 0, 500)), '<!doctype')
        );

        if ($isHtml) {
            $this->analyzeHtmlDocument($run, $page, $body, $finalUrl, $rootDomain, $newlyDiscovered);
        }

        $page->issues_count = $page->issues()->count();
        $page->save();
    }

    /**
     * Parse HTML via DOMDocument to inspect titles, meta tags, H1, canonical, word count & links.
     */
    protected function analyzeHtmlDocument(
        ShrawanozAuditRun $run,
        ShrawanozAuditPage $page,
        string $html,
        string $baseUrl,
        string $rootDomain,
        array &$newlyDiscovered
    ): void {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        if (!$loaded) {
            return;
        }

        $xpath = new DOMXPath($dom);

        // 1. Title tags
        $titleNodes = $xpath->query('//title');
        $titleCount = $titleNodes ? $titleNodes->length : 0;
        $titleText = '';
        if ($titleCount > 0) {
            $titleText = trim(preg_replace('/\s+/u', ' ', $titleNodes->item(0)->textContent ?? ''));
        }
        $titleLength = mb_strlen($titleText);

        $page->title = Str::limit($titleText, 490, '');
        $page->title_count = $titleCount;
        $page->title_length = $titleLength;

        if ($titleCount === 0 || $titleText === '') {
            $this->createIssueRecord($run, $page, 'missing_title', 'No non-empty <title> element found.');
        } else {
            if ($titleCount > 1) {
                $this->createIssueRecord($run, $page, 'multiple_titles', "Found {$titleCount} <title> tags in HTML.");
            }
            if ($titleLength < self::TITLE_MIN_LENGTH) {
                $this->createIssueRecord($run, $page, 'title_too_short', "Title is {$titleLength} characters (minimum recommended: " . self::TITLE_MIN_LENGTH . ").");
            } elseif ($titleLength > self::TITLE_MAX_LENGTH) {
                $this->createIssueRecord($run, $page, 'title_too_long', "Title is {$titleLength} characters (maximum recommended: " . self::TITLE_MAX_LENGTH . ").");
            }
        }

        // 2. Meta description, Meta robots, Meta refresh
        $metaNodes = $xpath->query('//meta');
        $metaDescription = '';
        $hasDescriptionTag = false;
        $robotsTokens = [];
        $hasMetaRefresh = false;

        if ($metaNodes) {
            foreach ($metaNodes as $meta) {
                $name = strtolower(trim($meta->getAttribute('name')));
                $httpEquiv = strtolower(trim($meta->getAttribute('http-equiv')));
                $content = trim($meta->getAttribute('content'));

                if ($name === 'description') {
                    $hasDescriptionTag = true;
                    if ($metaDescription === '' && $content !== '') {
                        $metaDescription = preg_replace('/\s+/u', ' ', $content);
                    }
                } elseif (in_array($name, ['robots', 'googlebot'], true) && $content !== '') {
                    foreach (preg_split('/[\s,]+/', strtolower($content)) as $tok) {
                        if ($tok !== '') {
                            $robotsTokens[$tok] = true;
                        }
                    }
                }

                if ($httpEquiv === 'refresh') {
                    $hasMetaRefresh = true;
                }
            }
        }

        $descLength = mb_strlen($metaDescription);
        $page->meta_description = $metaDescription !== '' ? Str::limit($metaDescription, 1000, '') : null;
        $page->description_length = $descLength;
        $page->meta_robots = !empty($robotsTokens) ? Str::limit(implode(', ', array_keys($robotsTokens)), 250, '') : null;
        $page->has_meta_refresh = $hasMetaRefresh;

        if (!$hasDescriptionTag || $descLength === 0) {
            $this->createIssueRecord($run, $page, 'missing_description', 'No <meta name="description"> content defined.');
        } elseif ($descLength < self::DESC_MIN_LENGTH) {
            $this->createIssueRecord($run, $page, 'description_too_short', "Meta description is {$descLength} characters (minimum recommended: " . self::DESC_MIN_LENGTH . ").");
        } elseif ($descLength > self::DESC_MAX_LENGTH) {
            $this->createIssueRecord($run, $page, 'description_too_long', "Meta description is {$descLength} characters (maximum recommended: " . self::DESC_MAX_LENGTH . ").");
        }

        if (isset($robotsTokens['noindex'])) {
            $this->createIssueRecord($run, $page, 'meta_noindex', "Found meta robots directive: {$page->meta_robots}");
        }
        if (isset($robotsTokens['nofollow'])) {
            $this->createIssueRecord($run, $page, 'meta_nofollow', "Found meta robots directive: {$page->meta_robots}");
        }
        if ($hasMetaRefresh) {
            $this->createIssueRecord($run, $page, 'meta_refresh', 'Detected <meta http-equiv="refresh"> tag.');
        }

        // 3. H1 Check (Missing or Invalid H1)
        $h1Nodes = $xpath->query('//h1');
        $h1Count = $h1Nodes ? $h1Nodes->length : 0;
        $firstH1 = '';
        $hasEmptyH1 = false;

        if ($h1Count > 0) {
            foreach ($h1Nodes as $idx => $h1Node) {
                $txt = trim(preg_replace('/\s+/u', ' ', $h1Node->textContent ?? ''));
                if ($idx === 0) {
                    $firstH1 = $txt;
                }
                if ($txt === '') {
                    $hasEmptyH1 = true;
                }
            }
        }

        $page->h1_count = $h1Count;
        $page->h1_text = $firstH1 !== '' ? Str::limit($firstH1, 490, '') : null;

        if ($h1Count === 0) {
            $this->createIssueRecord($run, $page, 'missing_or_invalid_h1', 'No <h1> heading found on the page.');
        } elseif ($hasEmptyH1) {
            $this->createIssueRecord($run, $page, 'missing_or_invalid_h1', 'An empty <h1> tag was found without visible heading text.');
        } elseif ($h1Count > 1) {
            $this->createIssueRecord($run, $page, 'missing_or_invalid_h1', "Found {$h1Count} <h1> tags; pages should contain exactly one primary H1.");
        }

        // 4. Canonical Tag Check
        $canonicalUrl = '';
        $linkNodes = $xpath->query('//link[@rel]');
        if ($linkNodes) {
            foreach ($linkNodes as $link) {
                $rels = preg_split('/\s+/', strtolower(trim($link->getAttribute('rel'))));
                if (in_array('canonical', $rels, true)) {
                    $href = trim($link->getAttribute('href'));
                    if ($href !== '') {
                        $canonicalUrl = $href;
                        break;
                    }
                }
            }
        }
        $page->canonical_url = $canonicalUrl !== '' ? Str::limit($canonicalUrl, 690, '') : null;

        if ($canonicalUrl === '') {
            $this->createIssueRecord($run, $page, 'missing_canonical_tag', 'No <link rel="canonical" href="..."> tag present in document.');
        }

        // 5. Discover Links before mutating DOM for word count
        $internalLinks = [];
        $externalCount = 0;
        $anchorNodes = $xpath->query('//a[@href]');
        if ($anchorNodes) {
            foreach ($anchorNodes as $a) {
                $href = trim($a->getAttribute('href'));
                if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'javascript:') || str_starts_with(strtolower($href), 'mailto:') || str_starts_with(strtolower($href), 'tel:')) {
                    continue;
                }

                $resolved = $this->resolveUrl($href, $baseUrl);
                if (!$resolved) {
                    continue;
                }

                if ($this->isSameSiteUrl($resolved, $rootDomain)) {
                    $internalLinks[] = $resolved;
                } else {
                    $externalCount++;
                }
            }
        }

        $internalLinks = array_values(array_unique($internalLinks));
        $page->internal_links_count = count($internalLinks);
        $page->external_links_count = $externalCount;

        if (!empty($internalLinks)) {
            $newlyDiscovered[$page->url] = array_merge($newlyDiscovered[$page->url] ?? [], $internalLinks);
        }

        // 6. Body Word Count & Content Hash for Thin Content & Duplicate Content
        // Remove non-content nodes
        foreach ($xpath->query('//script|//style|//noscript|//svg|//template') as $noise) {
            $noise->parentNode?->removeChild($noise);
        }

        $bodyNode = $xpath->query('//body')->item(0);
        $bodyText = $bodyNode ? trim(preg_replace('/\s+/u', ' ', $bodyNode->textContent ?? '')) : '';
        $wordCount = $bodyText === '' ? 0 : count(preg_split('/\s+/u', $bodyText));
        $page->word_count = $wordCount;

        if ($wordCount < self::THIN_CONTENT_WORDS) {
            $this->createIssueRecord($run, $page, 'thin_content', "Page contains {$wordCount} words (minimum recommended: " . self::THIN_CONTENT_WORDS . " words).");
        }

        // Extract core content (prefer <main> or <article>, otherwise body minus <header>/<nav>/<footer>) for accurate Duplicate Content hashing
        $mainText = '';
        $mainNode = $xpath->query('//main|//article')->item(0);
        if ($mainNode) {
            $mainText = trim(preg_replace('/\s+/u', ' ', $mainNode->textContent ?? ''));
        }

        if (mb_strlen($mainText) < 120) {
            foreach ($xpath->query('//header|//nav|//footer') as $chrome) {
                $chrome->parentNode?->removeChild($chrome);
            }
            $mainText = $bodyNode ? trim(preg_replace('/\s+/u', ' ', $bodyNode->textContent ?? '')) : $bodyText;
        }

        $normalizedHashText = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]+/u', '', $mainText)));
        $page->content_hash = $normalizedHashText !== '' ? sha1($normalizedHashText) : null;
    }

    /**
     * Enqueue normalized URLs into shrawanoz_audit_pages without duplicates.
     */
    public function enqueueUrls(ShrawanozAuditRun $run, array $urls, ?string $foundOn = null): int
    {
        $inserted = 0;
        $now = now();
        $rows = [];

        foreach ($urls as $u) {
            $clean = $this->cleanEnqueueUrl($u);
            if (!$clean || !$this->isSameSiteUrl($clean, $run->domain)) {
                continue;
            }

            $hash = sha1($clean);
            $rows[$hash] = [
                'run_id' => $run->id,
                'url' => Str::limit($clean, 690, ''),
                'url_hash' => $hash,
                'found_on_url' => $foundOn ? Str::limit($foundOn, 690, '') : null,
                'is_crawled' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (empty($rows)) {
            return 0;
        }

        // Ignore duplicates via insertOrIgnore
        foreach (array_chunk(array_values($rows), 100) as $chunk) {
            $inserted += DB::table('shrawanoz_audit_pages')->insertOrIgnore($chunk);
        }

        return $inserted;
    }

    /**
     * Discover URLs from sitemap.xml (supports sitemapindex).
     */
    protected function discoverFromSitemap(string $sitemapUrl, string $domain, int $maxUrls = 250, int $depth = 0): array
    {
        if ($depth > 2) {
            return [];
        }

        $urls = [];
        $res = $this->simpleHttpGet($sitemapUrl, 8);
        if (!$res || $res['status_code'] < 200 || $res['status_code'] >= 400 || empty($res['body'])) {
            return [];
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($res['body']);
        libxml_clear_errors();
        if (!$xml) {
            return [];
        }

        $rootName = strtolower($xml->getName());
        if ($rootName === 'sitemapindex') {
            $childCount = 0;
            foreach ($xml->sitemap as $child) {
                $loc = trim((string) ($child->loc ?? ''));
                if ($loc !== '' && $childCount < 5) {
                    $childCount++;
                    $urls = array_merge($urls, $this->discoverFromSitemap($loc, $domain, $maxUrls - count($urls), $depth + 1));
                    if (count($urls) >= $maxUrls) break;
                }
            }
        } elseif ($rootName === 'urlset') {
            foreach ($xml->url as $u) {
                $loc = trim((string) ($u->loc ?? ''));
                if ($loc !== '' && $this->isSameSiteUrl($loc, $domain)) {
                    $urls[] = $loc;
                    if (count($urls) >= $maxUrls) break;
                }
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Fetch multiple URLs concurrently using curl_multi, tracing redirect hops accurately.
     */
    protected function fetchUrlsWithRedirectTrace(array $urlMap, ?string $appHost = null): array
    {
        // Track per-URL state during hop resolution
        $states = [];
        foreach ($urlMap as $id => $url) {
            $states[$id] = [
                'current_url' => $url,
                'redirect_chain' => [],
                'visited' => [$url => true],
                'redirect_loop' => false,
                'total_time_ms' => 0,
                'status_code' => 0,
                'final_url' => $url,
                'x_robots_tag' => '',
                'content_type' => '',
                'body' => '',
                'error' => null,
                'done' => false,
            ];
        }

        for ($hop = 0; $hop <= self::MAX_REDIRECT_HOPS; $hop++) {
            $pendingIds = array_keys(array_filter($states, fn($s) => !$s['done']));
            if (empty($pendingIds)) {
                break;
            }

            $hopResponses = $this->multiCurlHop(
                array_combine($pendingIds, array_map(fn($id) => $states[$id]['current_url'], $pendingIds))
            );

            foreach ($hopResponses as $id => $resp) {
                $states[$id]['total_time_ms'] += (int) ($resp['time_ms'] ?? 0);
                $status = (int) ($resp['status_code'] ?? 0);
                $headers = $resp['headers'] ?? [];
                $xRobots = $headers['x-robots-tag'] ?? '';
                if ($xRobots !== '') {
                    $states[$id]['x_robots_tag'] = trim($states[$id]['x_robots_tag'] . ' ' . $xRobots);
                }

                if (in_array($status, [301, 302, 303, 307, 308], true) && !empty($headers['location']) && $hop < self::MAX_REDIRECT_HOPS) {
                    $location = trim($headers['location']);
                    $nextUrl = $this->resolveUrl($location, $states[$id]['current_url']);

                    $states[$id]['redirect_chain'][] = [
                        'url' => $states[$id]['current_url'],
                        'status' => $status,
                        'location' => $nextUrl ?: $location,
                    ];

                    if (!$nextUrl || isset($states[$id]['visited'][$nextUrl])) {
                        $states[$id]['redirect_loop'] = true;
                        $states[$id]['status_code'] = $status;
                        $states[$id]['final_url'] = $nextUrl ?: $states[$id]['current_url'];
                        $states[$id]['done'] = true;
                        continue;
                    }

                    // Safety check on redirect target host
                    $nextHost = strtolower((string) parse_url($nextUrl, PHP_URL_HOST));
                    if ($nextHost !== '' && !$this->isSafeHostBoolean($nextHost, $appHost)) {
                        $states[$id]['status_code'] = $status;
                        $states[$id]['final_url'] = $nextUrl;
                        $states[$id]['done'] = true;
                        continue;
                    }

                    $states[$id]['visited'][$nextUrl] = true;
                    $states[$id]['current_url'] = $nextUrl;
                } else {
                    $states[$id]['status_code'] = $status;
                    $states[$id]['final_url'] = $states[$id]['current_url'];
                    $states[$id]['content_type'] = $headers['content-type'] ?? '';
                    $states[$id]['body'] = $resp['body'] ?? '';
                    $states[$id]['error'] = $resp['error'] ?? null;
                    $states[$id]['done'] = true;
                }
            }
        }

        // Convert to expected result structure
        $results = [];
        foreach ($states as $id => $st) {
            $results[$id] = [
                'status_code' => $st['status_code'],
                'final_url' => $st['final_url'],
                'redirect_chain' => $st['redirect_chain'],
                'redirect_loop' => $st['redirect_loop'],
                'load_time_ms' => $st['total_time_ms'],
                'x_robots_tag' => $st['x_robots_tag'],
                'content_type' => $st['content_type'],
                'body' => $st['body'],
                'error' => $st['error'],
            ];
        }

        return $results;
    }

    /**
     * Execute one round of concurrent curl_multi requests without auto-following redirects.
     */
    protected function multiCurlHop(array $urlsById): array
    {
        $mh = curl_multi_init();
        $handles = [];
        $headersById = [];

        foreach ($urlsById as $id => $url) {
            $headersById[$id] = [];
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'ShrawanozAuditSEO/1.0 (+https://shrawaneffects.com/shrawanoz-audit-seo)',
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language: en-US,en;q=0.9',
                ],
                CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$headersById, $id) {
                    $len = strlen($headerLine);
                    $parts = explode(':', $headerLine, 2);
                    if (count($parts) === 2) {
                        $key = strtolower(trim($parts[0]));
                        $val = trim($parts[1]);
                        if (isset($headersById[$id][$key])) {
                            $headersById[$id][$key] .= ', ' . $val;
                        } else {
                            $headersById[$id][$key] = $val;
                        }
                    }
                    return $len;
                },
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$id] = $ch;
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                curl_multi_select($mh, 0.25);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $responses = [];
        foreach ($handles as $id => $ch) {
            $body = curl_multi_getcontent($ch);
            $info = curl_getinfo($ch);
            $err = curl_error($ch);

            $responses[$id] = [
                'status_code' => (int) ($info['http_code'] ?? 0),
                'time_ms' => (int) round(((float) ($info['total_time'] ?? 0)) * 1000),
                'headers' => $headersById[$id] ?? [],
                'body' => is_string($body) ? $body : '',
                'error' => $err !== '' ? $err : null,
            ];

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);
        return $responses;
    }

    /**
     * Simple single GET helper for sitemap discovery.
     */
    protected function simpleHttpGet(string $url, int $timeout = 8): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'ShrawanozAuditSEO/1.0 (+https://shrawaneffects.com/shrawanoz-audit-seo)',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false) {
            return null;
        }

        return ['status_code' => $code, 'body' => (string) $body];
    }

    /**
     * Create one issue entry from ISSUE_CATALOG.
     */
    protected function createIssueRecord(ShrawanozAuditRun $run, ShrawanozAuditPage $page, string $issueKey, string $details): void
    {
        $meta = self::ISSUE_CATALOG[$issueKey] ?? null;
        if (!$meta) {
            return;
        }

        ShrawanozAuditIssue::create([
            'run_id' => $run->id,
            'page_id' => $page->id,
            'issue_key' => $issueKey,
            'issue_label' => $meta['label'],
            'severity' => $meta['severity'],
            'category' => $meta['category'],
            'page_url' => $page->url,
            'found_on_url' => $page->found_on_url,
            'status_code' => $page->status_code,
            'details' => $details,
            'recommendation' => $meta['recommendation'],
        ]);
    }

    /**
     * Recompute aggregate KPI stats and health score on ShrawanozAuditRun.
     */
    public function refreshRunMetrics(ShrawanozAuditRun $run): void
    {
        $totalDiscovered = $run->pages()->count();
        $totalCrawled = $run->pages()->where('is_crawled', true)->count();
        $avgLoad = (int) round((float) ($run->pages()->where('is_crawled', true)->avg('load_time_ms') ?? 0));

        $summary = [];
        foreach (array_keys(self::ISSUE_CATALOG) as $key) {
            $summary[$key] = 0;
        }

        $groupedKeys = $run->issues()
            ->select('issue_key', DB::raw('COUNT(*) as cnt'))
            ->groupBy('issue_key')
            ->pluck('cnt', 'issue_key');

        foreach ($groupedKeys as $key => $cnt) {
            if (array_key_exists($key, $summary)) {
                $summary[$key] = (int) $cnt;
            }
        }

        $groupedSeverity = $run->issues()
            ->select('severity', DB::raw('COUNT(*) as cnt'))
            ->groupBy('severity')
            ->pluck('cnt', 'severity');

        $errors = (int) ($groupedSeverity['critical'] ?? 0);
        $warnings = (int) ($groupedSeverity['warning'] ?? 0);
        $notices = (int) ($groupedSeverity['notice'] ?? 0);
        $totalIssues = $errors + $warnings + $notices;

        // Weighted health score relative to crawled pages
        if ($totalCrawled > 0) {
            $penalty = (($errors * 4.5) + ($warnings * 1.5) + ($notices * 0.4)) / max(1, $totalCrawled) * 8;
            $healthScore = (int) max(5, min(100, round(100 - $penalty)));
        } else {
            $healthScore = 100;
        }

        $run->total_discovered = $totalDiscovered;
        $run->total_crawled = $totalCrawled;
        $run->total_errors = $errors;
        $run->total_warnings = $warnings;
        $run->total_notices = $notices;
        $run->total_issues = $totalIssues;
        $run->avg_load_time_ms = $avgLoad;
        $run->health_score = $healthScore;
        $run->issue_summary = $summary;
        $run->save();
    }

    /**
     * Build live JSON payload for frontend polling.
     */
    public function buildProgressPayload(ShrawanozAuditRun $run): array
    {
        return [
            'run_id' => $run->id,
            'domain' => $run->domain,
            'target_url' => $run->target_url,
            'status' => $run->status,
            'max_pages' => $run->max_pages,
            'total_discovered' => $run->total_discovered,
            'total_crawled' => $run->total_crawled,
            'health_score' => $run->health_score,
            'total_errors' => $run->total_errors,
            'total_warnings' => $run->total_warnings,
            'total_notices' => $run->total_notices,
            'total_issues' => $run->total_issues,
            'avg_load_time_ms' => $run->avg_load_time_ms,
            'issue_summary' => $run->issue_summary ?? [],
        ];
    }

    /**
     * Resolve relative or root-relative link against base URL.
     */
    protected function resolveUrl(string $href, string $baseUrl): ?string
    {
        $href = trim($href);
        if ($href === '') {
            return null;
        }

        // Strip fragment
        $hashPos = strpos($href, '#');
        if ($hashPos !== false) {
            $href = substr($href, 0, $hashPos);
        }
        if ($href === '') {
            return null;
        }

        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        if (str_starts_with($href, '//')) {
            return $base['scheme'] . ':' . $href;
        }

        $origin = $base['scheme'] . '://' . $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');

        if (str_starts_with($href, '/')) {
            return $origin . $href;
        }

        $basePath = $base['path'] ?? '/';
        $dir = str_ends_with($basePath, '/') ? $basePath : dirname($basePath) . '/';
        $path = $this->resolveDotSegments($dir . $href);

        return $origin . $path;
    }

    protected function resolveDotSegments(string $path): string
    {
        $parts = explode('/', $path);
        $stack = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($stack);
            } else {
                $stack[] = $part;
            }
        }
        return '/' . implode('/', $stack);
    }

    /**
     * Clean discovered URL for crawling queue (skip media/assets/admin/auth).
     */
    protected function cleanEnqueueUrl(string $url): ?string
    {
        $hashPos = strpos($url, '#');
        if ($hashPos !== false) {
            $url = substr($url, 0, $hashPos);
        }

        $parts = parse_url(trim($url));
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if ($path === '') {
            $path = '/';
        }

        // Skip binary/static assets & login/admin endpoints so site crawler inspects real website pages
        $lowerPath = strtolower($path);
        $skipExts = [
            '.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg', '.ico', '.avif',
            '.css', '.js', '.mjs', '.map', '.json', '.xml', '.txt',
            '.pdf', '.zip', '.rar', '.7z', '.tar', '.gz',
            '.mp4', '.mp3', '.wav', '.webm', '.ogg', '.woff', '.woff2', '.ttf', '.eot',
        ];
        foreach ($skipExts as $ext) {
            if (str_ends_with($lowerPath, $ext)) {
                return null;
            }
        }

        if (
            str_starts_with($lowerPath, '/admin') ||
            str_starts_with($lowerPath, '/storage/') ||
            str_starts_with($lowerPath, '/logout')
        ) {
            return null;
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';

        return "{$scheme}://{$host}{$port}{$path}{$query}";
    }

    protected function isSameSiteUrl(string $url, string $rootDomain): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }

        $bareTarget = preg_replace('/^www\./', '', $host);
        $bareRoot = preg_replace('/^www\./', '', strtolower($rootDomain));

        return $bareTarget === $bareRoot;
    }

    protected function isOverlyDynamicUrl(string $url): bool
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);
        if ($query === '') {
            return false;
        }

        if (preg_match('/(phpsessid|jsessionid|sid=|session_id=|utm_|fbclid=|gclid=)/i', $query)) {
            return true;
        }

        parse_str($query, $params);
        if (is_array($params) && count($params) >= 3) {
            return true;
        }

        return substr_count($query, '&') >= 2;
    }

    protected function assertSafeHost(string $host, ?string $appHost = null): void
    {
        if (!$this->isSafeHostBoolean($host, $appHost)) {
            throw new \InvalidArgumentException("Target host '{$host}' is restricted for security reasons.");
        }
    }

    protected function isSafeHostBoolean(string $host, ?string $appHost = null): bool
    {
        $host = strtolower($host);
        if ($appHost && strtolower($appHost) === $host) {
            return true;
        }

        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : @gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
