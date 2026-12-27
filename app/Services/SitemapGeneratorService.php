<?php

namespace App\Services;

use App\Models\SitemapItem;
use App\Models\SitemapRun;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use XMLWriter;
use ZipArchive;

class SitemapGeneratorService
{
    public const MAX_LINKS = 10000;
    public const DEFAULT_SPLIT_LIMIT = 1000;
    public const HARD_XML_LIMIT = 50000;

    public const ENTITY_TYPES = [
        'post' => [
            'label' => 'Posts / Articles',
            'file_prefix' => 'post-sitemap',
            'icon' => 'bi-journal-richtext',
            'color' => 'success',
            'priority' => '0.8',
            'changefreq' => 'weekly',
        ],
        'page' => [
            'label' => 'Pages',
            'file_prefix' => 'page-sitemap',
            'icon' => 'bi-file-earmark-text',
            'color' => 'info',
            'priority' => '0.8',
            'changefreq' => 'monthly',
        ],
        'category' => [
            'label' => 'Categories',
            'file_prefix' => 'category-sitemap',
            'icon' => 'bi-folder2-open',
            'color' => 'primary',
            'priority' => '0.6',
            'changefreq' => 'weekly',
        ],
        'tag' => [
            'label' => 'Tags',
            'file_prefix' => 'tag-sitemap',
            'icon' => 'bi-tags',
            'color' => 'warning',
            'priority' => '0.5',
            'changefreq' => 'weekly',
        ],
        'image' => [
            'label' => 'Images',
            'file_prefix' => 'image-sitemap',
            'icon' => 'bi-images',
            'color' => 'info',
            'priority' => '0.6',
            'changefreq' => 'monthly',
        ],
        'video' => [
            'label' => 'Videos',
            'file_prefix' => 'video-sitemap',
            'icon' => 'bi-play-btn',
            'color' => 'danger',
            'priority' => '0.7',
            'changefreq' => 'weekly',
        ],
        'document' => [
            'label' => 'Documents (PDF / Docs)',
            'file_prefix' => 'document-sitemap',
            'icon' => 'bi-file-earmark-pdf',
            'color' => 'warning',
            'priority' => '0.6',
            'changefreq' => 'monthly',
        ],
        'other' => [
            'label' => 'Archives / Other URLs',
            'file_prefix' => 'misc-sitemap',
            'icon' => 'bi-link-45deg',
            'color' => 'secondary',
            'priority' => '0.5',
            'changefreq' => 'monthly',
        ],
    ];

    protected const DOCUMENT_EXTENSIONS = [
        '.pdf', '.doc', '.docx', '.xls', '.xlsx', '.ppt', '.pptx',
        '.csv', '.txt', '.rtf', '.odt', '.ods', '.odp', '.epub',
    ];

    protected const IMAGE_EXTENSIONS = [
        '.jpg', '.jpeg', '.png', '.webp', '.gif', '.avif', '.svg', '.bmp',
    ];

    protected const VIDEO_EXTENSIONS = [
        '.mp4', '.webm', '.mov', '.m4v', '.ogv', '.mkv', '.avi',
    ];

    /**
     * Normalize and validate target start URL.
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
     * Start a website crawl run up to 10,000 links.
     */
    public function startCrawlRun(
        string $rawUrl,
        int $maxLinks,
        int $splitLimit,
        array $includeTypes,
        array $options,
        ?string $appHost = null
    ): SitemapRun {
        $targetUrl = $this->normalizeStartUrl($rawUrl);
        if (!$targetUrl) {
            throw new \InvalidArgumentException('Please enter a valid http:// or https:// website URL.');
        }

        $parts = parse_url($targetUrl);
        $domain = strtolower($parts['host']);
        $this->assertSafeHost($domain, $appHost);

        $maxLinks = max(10, min(self::MAX_LINKS, $maxLinks));
        $splitLimit = max(100, min(self::HARD_XML_LIMIT, $splitLimit));
        $cleanTypes = $this->sanitizeIncludeTypes($includeTypes);

        $run = SitemapRun::create([
            'target_url' => $targetUrl,
            'domain' => $domain,
            'mode' => 'crawl',
            'status' => 'crawling',
            'max_links' => $maxLinks,
            'split_limit' => $splitLimit,
            'include_types' => $cleanTypes,
            'options' => $this->normalizeOptions($options),
            'total_discovered' => 0,
            'total_crawled' => 0,
            'total_indexable' => 0,
            'total_excluded' => 0,
            'type_counts' => $this->emptyTypeCounts(),
            'excluded_summary' => [],
            'started_at' => now(),
        ]);

        // Seed root URL first
        $seedRecords = [[
            'url' => $targetUrl,
            'entity_type' => 'page',
            'found_on' => $targetUrl,
            'is_crawled' => false,
            'is_indexable' => false,
            'status_code' => null,
        ]];

        // Parse robots.txt for Sitemap declarations & seed existing XML sitemaps cleanly
        $origin = ($parts['scheme'] ?? 'https') . '://' . $domain . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $robots = $this->fetchSingleText($origin . '/robots.txt', 5);
        $sitemapSeeds = [$origin . '/sitemap_index.xml', $origin . '/sitemap.xml'];
        if ($robots && preg_match_all('/^\s*Sitemap:\s*(https?:\/\/\S+)/im', $robots, $m)) {
            foreach ($m[1] as $smUrl) {
                array_unshift($sitemapSeeds, trim($smUrl));
            }
        }
        $sitemapSeeds = array_values(array_unique($sitemapSeeds));

        $discoveredUrls = [];
        foreach ($sitemapSeeds as $smSeed) {
            if (count($discoveredUrls) >= $maxLinks) {
                break;
            }
            $this->collectUrlsFromXmlSitemap($smSeed, $domain, $maxLinks, $discoveredUrls, 0);
        }

        foreach ($discoveredUrls as $u) {
            if (count($seedRecords) >= $maxLinks) {
                break;
            }
            $cleaned = $this->cleanQueueUrl($u['url'], $options['exclude_query_params'] ?? true);
            if (!$cleaned) {
                continue;
            }
            $type = $this->classifyUrl($cleaned);
            $seedRecords[] = [
                'url' => $cleaned,
                'entity_type' => $type,
                'found_on' => $origin . '/sitemap.xml',
                'is_crawled' => false,
                'is_indexable' => false,
                'lastmod' => $u['lastmod'] ?? null,
                'status_code' => null,
            ];
        }

        $this->bulkInsertItems($run, $seedRecords);
        $this->refreshRunStats($run);

        return $run->fresh();
    }

    /**
     * Create an instant completed sitemap run from up to 10,000 pasted/uploaded URLs.
     */
    public function createRunFromUrlList(
        string $rawList,
        int $splitLimit,
        array $includeTypes,
        array $options
    ): SitemapRun {
        $lines = preg_split('/[\r\n,;]+/', $rawList);
        $cleanTypes = $this->sanitizeIncludeTypes($includeTypes);
        $normalizedOpts = $this->normalizeOptions($options);
        $splitLimit = max(100, min(self::HARD_XML_LIMIT, $splitLimit));

        $uniqueUrls = [];
        $firstHost = null;
        $firstOrigin = null;

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!preg_match('#^https?://#i', $line)) {
                $line = 'https://' . ltrim($line, '/');
            }
            $parts = parse_url($line);
            if (!$parts || empty($parts['host'])) {
                continue;
            }
            $scheme = strtolower($parts['scheme'] ?? 'https');
            if (!in_array($scheme, ['http', 'https'], true)) {
                continue;
            }

            $host = strtolower($parts['host']);
            if ($firstHost === null) {
                $firstHost = $host;
                $firstOrigin = $scheme . '://' . $host . (isset($parts['port']) ? ':' . $parts['port'] : '');
            }

            $path = $parts['path'] ?? '/';
            if ($path === '') {
                $path = '/';
            }
            $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
            $fullUrl = $scheme . '://' . $host . (isset($parts['port']) ? ':' . $parts['port'] : '') . $path . $query;
            $hash = sha1($fullUrl);
            if (!isset($uniqueUrls[$hash])) {
                $uniqueUrls[$hash] = $fullUrl;
            }

            if (count($uniqueUrls) >= self::MAX_LINKS) {
                break;
            }
        }

        if (empty($uniqueUrls)) {
            throw new \InvalidArgumentException('No valid http:// or https:// URLs found in your list.');
        }

        $run = SitemapRun::create([
            'target_url' => $firstOrigin ?: 'https://custom-list.local',
            'domain' => $firstHost ?: 'custom-urls',
            'mode' => 'bulk_list',
            'status' => 'completed',
            'max_links' => count($uniqueUrls),
            'split_limit' => $splitLimit,
            'include_types' => $cleanTypes,
            'options' => $normalizedOpts,
            'total_discovered' => count($uniqueUrls),
            'total_crawled' => count($uniqueUrls),
            'total_indexable' => 0,
            'total_excluded' => 0,
            'type_counts' => $this->emptyTypeCounts(),
            'excluded_summary' => [],
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $records = [];
        foreach ($uniqueUrls as $url) {
            $type = $this->classifyUrl($url);
            $included = in_array($type, $cleanTypes, true);
            $meta = self::ENTITY_TYPES[$type] ?? self::ENTITY_TYPES['other'];
            $isTrap = ($normalizedOpts['exclude_query_params'] ?? true) && $this->hasTrapQueryParams($url);

            $isIndexable = $included && !$isTrap;
            $excludeReason = null;
            if (!$included) {
                $excludeReason = 'Excluded content type (' . $type . ')';
            } elseif ($isTrap) {
                $excludeReason = 'Query/filter trap parameter excluded';
            }

            $records[] = [
                'url' => $url,
                'entity_type' => $type,
                'found_on' => 'Bulk URL Import',
                'is_crawled' => true,
                'is_indexable' => $isIndexable,
                'exclude_reason' => $excludeReason,
                'status_code' => 200,
                'lastmod' => ($normalizedOpts['include_lastmod'] ?? true) ? gmdate('Y-m-d\TH:i:s+00:00') : null,
                'priority' => $meta['priority'],
                'changefreq' => $meta['changefreq'],
                'images' => $type === 'image' ? [['loc' => $url, 'title' => basename((string) parse_url($url, PHP_URL_PATH))]] : null,
                'videos' => $type === 'video' ? [['content_loc' => $url, 'title' => basename((string) parse_url($url, PHP_URL_PATH))]] : null,
            ];
        }

        $this->bulkInsertItems($run, $records);
        $this->refreshRunStats($run);

        return $run->fresh();
    }

    /**
     * Crawl next batch of queued URLs using concurrent cURL handles.
     */
    public function crawlBatch(SitemapRun $run, int $batchSize = 15, ?string $appHost = null): array
    {
        if (in_array($run->status, ['completed', 'stopped'], true)) {
            return $this->buildProgressPayload($run);
        }

        $limit = max(1, min(25, $batchSize));
        $items = $run->items()
            ->where('is_crawled', false)
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        if ($items->isEmpty()) {
            $run->status = 'completed';
            $run->completed_at = now();
            $run->save();
            $this->refreshRunStats($run);
            return $this->buildProgressPayload($run->fresh());
        }

        $responses = $this->multiFetchUrls($items, $appHost);
        $options = $run->options ?? $this->normalizeOptions([]);
        $includeTypes = $run->include_types ?? array_keys(self::ENTITY_TYPES);
        $remainingSlots = max(0, $run->max_links - $run->items()->count());
        $newQueueRecords = [];

        foreach ($items as $item) {
            $res = $responses[$item->id] ?? null;
            if (!$res) {
                $item->update([
                    'is_crawled' => true,
                    'is_indexable' => false,
                    'exclude_reason' => 'Request timed out',
                    'status_code' => 0,
                ]);
                continue;
            }

            $statusCode = (int) $res['status_code'];
            $contentType = strtolower((string) ($res['content_type'] ?? ''));
            $headers = $res['headers'] ?? [];
            $body = (string) ($res['body'] ?? '');
            $finalUrl = (string) ($res['final_url'] ?? $item->url);
            $effectiveType = $item->entity_type ?: $this->classifyUrl($item->url, $contentType);
            $meta = self::ENTITY_TYPES[$effectiveType] ?? self::ENTITY_TYPES['other'];

            // Indexability checks per Google Search Central + Yoast + Rank Math + AIOSEO
            $isIndexable = true;
            $excludeReason = null;

            if ($statusCode < 200 || $statusCode >= 300) {
                $isIndexable = false;
                $excludeReason = $statusCode >= 300 && $statusCode < 400
                    ? "Redirect ({$statusCode})"
                    : ($statusCode > 0 ? "HTTP Error ({$statusCode})" : 'Unreachable');
            } elseif (($options['strict_indexable'] ?? true) && !empty($headers['x-robots-tag']) && stripos($headers['x-robots-tag'], 'noindex') !== false) {
                $isIndexable = false;
                $excludeReason = 'X-Robots-Tag: noindex';
            } elseif ($this->urlsDifferMeaningfully($item->url, $finalUrl)) {
                $isIndexable = false;
                $excludeReason = 'Redirected to ' . $finalUrl;
            }

            $title = null;
            $canonicalUrl = null;
            $lastmod = $this->formatW3cDatetime($headers['last-modified'] ?? null);
            $pageImages = [];
            $pageVideos = [];

            if ($statusCode >= 200 && $statusCode < 300 && str_contains($contentType, 'text/html') && $body !== '') {
                $parsed = $this->parseHtmlSignals($body, $item->url, $run->domain, $options);
                $title = $parsed['title'];
                $canonicalUrl = $parsed['canonical'];

                if (!empty($parsed['lastmod'])) {
                    $lastmod = $parsed['lastmod'];
                }

                // Reclassify if HTML reveals article/collection/video signals
                if ($effectiveType === 'page' && $parsed['detected_type']) {
                    $effectiveType = $parsed['detected_type'];
                    $meta = self::ENTITY_TYPES[$effectiveType] ?? self::ENTITY_TYPES['other'];
                }

                if ($isIndexable && ($options['strict_indexable'] ?? true)) {
                    if ($parsed['has_noindex']) {
                        $isIndexable = false;
                        $excludeReason = 'Meta Robots: noindex';
                    } elseif ($canonicalUrl && $this->urlsDifferMeaningfully($item->url, $canonicalUrl)) {
                        $isIndexable = false;
                        $excludeReason = 'Canonicalized to another URL';
                    }
                }

                // Collect images and videos attached to this page + queue them if room left
                $pageImages = array_slice($parsed['images'], 0, 20);
                $pageVideos = array_slice($parsed['videos'], 0, 10);

                if (!in_array($effectiveType, $includeTypes, true) && $isIndexable) {
                    $isIndexable = false;
                    $excludeReason = 'Excluded content type (' . $effectiveType . ')';
                }

                // Enqueue newly discovered links, documents, images, and videos up to max_links
                if ($remainingSlots > 0) {
                    foreach ($parsed['links'] as $linkUrl) {
                        if ($remainingSlots <= 0) {
                            break;
                        }
                        $lType = $this->classifyUrl($linkUrl);
                        $isDoc = $lType === 'document';
                        $newQueueRecords[] = [
                            'url' => $linkUrl,
                            'entity_type' => $lType,
                            'found_on' => $item->url,
                            // Documents are verified directly as downloadable document assets without pulling large binary payloads
                            'is_crawled' => $isDoc,
                            'is_indexable' => $isDoc && in_array('document', $includeTypes, true),
                            'exclude_reason' => ($isDoc && !in_array('document', $includeTypes, true)) ? 'Excluded content type (document)' : null,
                            'status_code' => $isDoc ? 200 : null,
                            'title' => $isDoc ? basename((string) parse_url($linkUrl, PHP_URL_PATH)) : null,
                            'priority' => $isDoc ? '0.6' : null,
                            'changefreq' => $isDoc ? 'monthly' : null,
                        ];
                        $remainingSlots--;
                    }

                    if (in_array('image', $includeTypes, true)) {
                        foreach ($pageImages as $img) {
                            if ($remainingSlots <= 0) {
                                break;
                            }
                            $newQueueRecords[] = [
                                'url' => $img['loc'],
                                'entity_type' => 'image',
                                'found_on' => $item->url,
                                'is_crawled' => true,
                                'is_indexable' => true,
                                'status_code' => 200,
                                'title' => $img['title'] ?: ($img['caption'] ?: basename((string) parse_url($img['loc'], PHP_URL_PATH))),
                                'images' => [$img],
                                'priority' => '0.6',
                                'changefreq' => 'monthly',
                            ];
                            $remainingSlots--;
                        }
                    }

                    if (in_array('video', $includeTypes, true)) {
                        foreach ($pageVideos as $vid) {
                            if ($remainingSlots <= 0) {
                                break;
                            }
                            $vidUrl = $vid['content_loc'] ?: ($vid['player_loc'] ?: '');
                            if ($vidUrl === '') {
                                continue;
                            }
                            $newQueueRecords[] = [
                                'url' => $vidUrl,
                                'entity_type' => 'video',
                                'found_on' => $item->url,
                                'is_crawled' => true,
                                'is_indexable' => true,
                                'status_code' => 200,
                                'title' => $vid['title'] ?: 'Video Asset',
                                'videos' => [$vid],
                                'priority' => '0.7',
                                'changefreq' => 'weekly',
                            ];
                            $remainingSlots--;
                        }
                    }
                }
            } elseif (!in_array($effectiveType, $includeTypes, true) && $isIndexable) {
                $isIndexable = false;
                $excludeReason = 'Excluded content type (' . $effectiveType . ')';
            }

            if ($effectiveType === 'image' && empty($pageImages)) {
                $pageImages = [['loc' => $item->url, 'title' => $title ?: basename((string) parse_url($item->url, PHP_URL_PATH))]];
            }

            $item->update([
                'entity_type' => $effectiveType,
                'is_crawled' => true,
                'is_indexable' => $isIndexable,
                'exclude_reason' => $excludeReason,
                'status_code' => $statusCode,
                'title' => $title ? mb_substr($title, 0, 480) : $item->title,
                'canonical_url' => $canonicalUrl ? mb_substr($canonicalUrl, 0, 680) : null,
                'lastmod' => $lastmod ?: $item->lastmod,
                'content_type' => $contentType ? mb_substr($contentType, 0, 120) : null,
                'priority' => $item->priority ?: $meta['priority'],
                'changefreq' => $item->changefreq ?: $meta['changefreq'],
                'images' => !empty($pageImages) ? $pageImages : $item->images,
                'videos' => !empty($pageVideos) ? $pageVideos : $item->videos,
            ]);
        }

        if (!empty($newQueueRecords)) {
            $this->bulkInsertItems($run, $newQueueRecords);
        }

        $this->refreshRunStats($run);

        $hasPending = $run->items()->where('is_crawled', false)->exists();
        if (!$hasPending) {
            $run->status = 'completed';
            $run->completed_at = now();
            $run->save();
        }

        return $this->buildProgressPayload($run->fresh());
    }

    /**
     * Finalize crawl early (Stop Crawl button).
     */
    public function stopRun(SitemapRun $run): array
    {
        $run->status = 'completed';
        $run->completed_at = now();
        $run->save();
        $this->refreshRunStats($run);

        return $this->buildProgressPayload($run->fresh());
    }

    /**
     * Build manifest of all generated XML files for this run.
     */
    public function getFileManifest(SitemapRun $run): array
    {
        $options = $run->options ?? $this->normalizeOptions([]);
        $splitLimit = max(100, min(self::HARD_XML_LIMIT, (int) ($run->split_limit ?: self::DEFAULT_SPLIT_LIMIT)));
        $files = [];
        $baseOrigin = rtrim($run->target_url, '/');
        $parsed = parse_url($run->target_url);
        if ($parsed && !empty($parsed['scheme']) && !empty($parsed['host'])) {
            $baseOrigin = $parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        }

        // Index file always first
        $totalIndexable = $run->items()->where('is_indexable', true)->count();
        $files[] = [
            'name' => 'sitemap_index.xml',
            'label' => 'Master Sitemap Index (Yoast / Rank Math / AIOSEO)',
            'type' => 'index',
            'count' => $totalIndexable,
            'loc' => $baseOrigin . '/sitemap_index.xml',
        ];

        // Combined single sitemap
        $files[] = [
            'name' => 'sitemap.xml',
            'label' => 'Combined Single Sitemap (All Included URLs)',
            'type' => 'combined',
            'count' => $totalIndexable,
            'loc' => $baseOrigin . '/sitemap.xml',
        ];

        // Per-entity split sitemaps
        $typeCounts = $run->items()
            ->where('is_indexable', true)
            ->select('entity_type', DB::raw('COUNT(*) as cnt'))
            ->groupBy('entity_type')
            ->pluck('cnt', 'entity_type');

        foreach (self::ENTITY_TYPES as $typeKey => $meta) {
            $cnt = (int) ($typeCounts[$typeKey] ?? 0);
            if ($cnt <= 0) {
                continue;
            }
            $chunks = (int) ceil($cnt / $splitLimit);
            for ($part = 1; $part <= $chunks; $part++) {
                $fileName = $meta['file_prefix'] . ($part > 1 ? $part : '') . '.xml';
                $partCount = ($part < $chunks) ? $splitLimit : ($cnt - (($part - 1) * $splitLimit));
                $files[] = [
                    'name' => $fileName,
                    'label' => $meta['label'] . ($chunks > 1 ? " (Part {$part}/{$chunks})" : ''),
                    'type' => $typeKey,
                    'part' => $part,
                    'count' => $partCount,
                    'loc' => $baseOrigin . '/' . $fileName,
                ];
            }
        }

        $files[] = [
            'name' => 'robots-snippet.txt',
            'label' => 'robots.txt Sitemap Directive',
            'type' => 'robots',
            'count' => 1,
            'loc' => $baseOrigin . '/robots.txt',
        ];

        return $files;
    }

    /**
     * Render requested XML / XSL / robots content for download or live preview.
     */
    public function renderFileContent(SitemapRun $run, string $fileName, int $previewLimit = 0): string
    {
        $options = $run->options ?? $this->normalizeOptions([]);
        $splitLimit = max(100, min(self::HARD_XML_LIMIT, (int) ($run->split_limit ?: self::DEFAULT_SPLIT_LIMIT)));
        $fileName = basename(trim($fileName));

        if ($fileName === 'robots-snippet.txt') {
            $parsed = parse_url($run->target_url);
            $origin = ($parsed && !empty($parsed['scheme']) && !empty($parsed['host']))
                ? $parsed['scheme'] . '://' . $parsed['host'] . (isset($parsed['port']) ? ':' . $parsed['port'] : '')
                : rtrim($run->target_url, '/');
            $arch = $options['architecture'] ?? 'modular';
            $primaryFile = $arch === 'combined' ? 'sitemap.xml' : 'sitemap_index.xml';

            return "# Add this directive to your robots.txt (Google, Bing, Yoast & Rank Math recommendation)\nUser-agent: *\nAllow: /\n\nSitemap: {$origin}/{$primaryFile}\n";
        }

        if ($fileName === 'sitemap.xsl') {
            return $this->renderXslStylesheet($run);
        }

        if ($fileName === 'sitemap_index.xml') {
            return $this->renderSitemapIndexXml($run, $options);
        }

        if ($fileName === 'sitemap.xml') {
            $query = $run->items()->where('is_indexable', true)->orderBy('id', 'asc');
            if ($previewLimit > 0) {
                $query->limit($previewLimit);
            }
            return $this->renderUrlSetXml($query->get(), $options, 'all');
        }

        // Match split filename e.g. post-sitemap.xml or post-sitemap2.xml
        foreach (self::ENTITY_TYPES as $typeKey => $meta) {
            $prefix = preg_quote($meta['file_prefix'], '/');
            if (preg_match('/^' . $prefix . '(\d*)\.xml$/', $fileName, $m)) {
                $part = $m[1] !== '' ? max(1, (int) $m[1]) : 1;
                $offset = ($part - 1) * $splitLimit;
                $take = $previewLimit > 0 ? min($splitLimit, $previewLimit) : $splitLimit;

                $items = $run->items()
                    ->where('is_indexable', true)
                    ->where('entity_type', $typeKey)
                    ->orderBy('id', 'asc')
                    ->offset($offset)
                    ->limit($take)
                    ->get();

                return $this->renderUrlSetXml($items, $options, $typeKey);
            }
        }

        return $this->renderSitemapIndexXml($run, $options);
    }

    /**
     * Build downloadable ZIP package containing all modular sitemaps, sitemap_index.xml, sitemap.xsl, and robots-snippet.txt.
     */
    public function buildZipArchive(SitemapRun $run): string
    {
        $tmpDir = storage_path('app/temp');
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $zipPath = $tmpDir . '/sitemap-' . $run->id . '-' . time() . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not initialize ZIP archive.');
        }

        $manifest = $this->getFileManifest($run);
        foreach ($manifest as $file) {
            $content = $this->renderFileContent($run, $file['name'], 0);
            $zip->addFromString($file['name'], $content);
        }

        $zip->addFromString('sitemap.xsl', $this->renderXslStylesheet($run));
        $zip->close();

        return $zipPath;
    }

    /**
     * Render Master Sitemap Index XML (<sitemapindex>).
     */
    protected function renderSitemapIndexXml(SitemapRun $run, array $options): string
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->setIndentString('  ');
        $writer->startDocument('1.0', 'UTF-8');

        if (!empty($options['include_xsl'])) {
            $writer->writePi('xml-stylesheet', 'type="text/xsl" href="sitemap.xsl"');
        }

        $writer->startElement('sitemapindex');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $manifest = $this->getFileManifest($run);
        $nowIso = gmdate('Y-m-d\TH:i:s+00:00');
        foreach ($manifest as $entry) {
            if (in_array($entry['type'], ['index', 'combined', 'robots'], true)) {
                continue;
            }
            $writer->startElement('sitemap');
            $writer->writeElement('loc', $entry['loc']);
            if (!empty($options['include_lastmod'])) {
                $writer->writeElement('lastmod', $nowIso);
            }
            $writer->endElement();
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * Render <urlset> XML following Google Search Central + Yoast + Rank Math + AIOSEO standards.
     */
    protected function renderUrlSetXml($items, array $options, string $contextType): string
    {
        $includeLastmod = !empty($options['include_lastmod']);
        $includeLegacy = !empty($options['include_legacy_tags']); // changefreq & priority (optional; Google ignores)
        $embedImages = !empty($options['embed_images']);
        $embedVideos = !empty($options['embed_videos']);
        $includeXsl = !empty($options['include_xsl']);

        $needsImageNs = $contextType === 'image' || $embedImages || $contextType === 'all';
        $needsVideoNs = $contextType === 'video' || $embedVideos || $contextType === 'all';

        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->setIndent(true);
        $writer->setIndentString('  ');
        $writer->startDocument('1.0', 'UTF-8');

        if ($includeXsl) {
            $writer->writePi('xml-stylesheet', 'type="text/xsl" href="sitemap.xsl"');
        }

        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        if ($needsImageNs) {
            $writer->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        }
        if ($needsVideoNs) {
            $writer->writeAttribute('xmlns:video', 'http://www.google.com/schemas/sitemap-video/1.1');
        }

        foreach ($items as $item) {
            $writer->startElement('url');
            $writer->writeElement('loc', $item->url);

            if ($includeLastmod && !empty($item->lastmod)) {
                $writer->writeElement('lastmod', $item->lastmod);
            }

            if ($includeLegacy) {
                if (!empty($item->changefreq)) {
                    $writer->writeElement('changefreq', $item->changefreq);
                }
                if (!empty($item->priority)) {
                    $writer->writeElement('priority', $item->priority);
                }
            }

            // Inline Image Extension (Google Image Sitemap Standard)
            if (($embedImages || $contextType === 'image') && is_array($item->images) && !empty($item->images)) {
                $count = 0;
                foreach ($item->images as $img) {
                    if (empty($img['loc']) || $count >= 25) {
                        continue;
                    }
                    $writer->startElement('image:image');
                    $writer->writeElement('image:loc', $img['loc']);
                    if (!empty($img['title'])) {
                        $writer->writeElement('image:title', $this->xmlSafeString($img['title'], 200));
                    }
                    if (!empty($img['caption'])) {
                        $writer->writeElement('image:caption', $this->xmlSafeString($img['caption'], 300));
                    }
                    $writer->endElement();
                    $count++;
                }
            }

            // Inline Video Extension (Google Video Sitemap Standard)
            if (($embedVideos || $contextType === 'video') && is_array($item->videos) && !empty($item->videos)) {
                $vCount = 0;
                foreach ($item->videos as $vid) {
                    if ($vCount >= 5) {
                        break;
                    }
                    $thumb = $vid['thumbnail_loc'] ?? '';
                    $vTitle = $vid['title'] ?? ($item->title ?: 'Video');
                    $vDesc = $vid['description'] ?? ($item->title ?: 'Embedded video content');
                    $cLoc = $vid['content_loc'] ?? '';
                    $pLoc = $vid['player_loc'] ?? '';
                    if (($cLoc === '' && $pLoc === '') || $thumb === '') {
                        continue;
                    }

                    $writer->startElement('video:video');
                    $writer->writeElement('video:thumbnail_loc', $thumb);
                    $writer->writeElement('video:title', $this->xmlSafeString($vTitle, 100));
                    $writer->writeElement('video:description', $this->xmlSafeString($vDesc, 2000));
                    if ($cLoc !== '') {
                        $writer->writeElement('video:content_loc', $cLoc);
                    }
                    if ($pLoc !== '') {
                        $writer->writeElement('video:player_loc', $pLoc);
                    }
                    $writer->endElement();
                    $vCount++;
                }
            }

            $writer->endElement(); // </url>
        }

        $writer->endElement(); // </urlset>
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * Render Yoast / Rank Math inspired human-readable XSL stylesheet for XML Sitemaps.
     */
    protected function renderXslStylesheet(SitemapRun $run): string
    {
        $domain = htmlspecialchars($run->domain, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return <<<XSL
<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="2.0"
  xmlns:html="http://www.w3.org/TR/REC-html40"
  xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
  xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
  xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
  xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
  <title>XML Sitemap - {$domain}</title>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <style type="text/css">
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; margin: 0; background: #f8fafc; }
    header { background: linear-gradient(135deg, #064e3b, #022c22); color: #fff; padding: 28px 32px; }
    header h1 { margin: 0 0 6px; font-size: 22px; }
    header p { margin: 0; opacity: 0.85; font-size: 14px; }
    main { max-width: 1120px; margin: 24px auto; background: #fff; border-radius: 10px; box-shadow: 0 4px 16px rgba(15,23,42,.06); overflow: hidden; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th { text-align: left; background: #f1f5f9; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; font-weight: 600; }
    td { padding: 10px 16px; border-bottom: 1px solid #f1f5f9; word-break: break-all; }
    a { color: #059669; text-decoration: none; }
    a:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <header>
    <h1>XML Sitemap &amp; Index ({$domain})</h1>
    <p>Generated by Shrawan Effects XML Sitemap Generator following Google Search Central, Yoast SEO, Rank Math &amp; AIOSEO standards.</p>
  </header>
  <main>
    <xsl:if test="sitemap:sitemapindex">
      <table>
        <thead><tr><th>Child Sitemap URL</th><th>Last Modified</th></tr></thead>
        <tbody>
          <xsl:for-each select="sitemap:sitemapindex/sitemap:sitemap">
            <tr><td><a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a></td><td><xsl:value-of select="sitemap:lastmod"/></td></tr>
          </xsl:for-each>
        </tbody>
      </table>
    </xsl:if>
    <xsl:if test="sitemap:urlset">
      <table>
        <thead><tr><th>URL</th><th>Images</th><th>Last Modified</th></tr></thead>
        <tbody>
          <xsl:for-each select="sitemap:urlset/sitemap:url">
            <tr>
              <td><a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc"/></a></td>
              <td><xsl:value-of select="count(image:image)"/></td>
              <td><xsl:value-of select="sitemap:lastmod"/></td>
            </tr>
          </xsl:for-each>
        </tbody>
      </table>
    </xsl:if>
  </main>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
XSL;
    }

    /**
     * Build JSON summary payload for dashboard UI.
     */
    public function buildProgressPayload(SitemapRun $run): array
    {
        return [
            'run_id' => $run->id,
            'target_url' => $run->target_url,
            'domain' => $run->domain,
            'mode' => $run->mode,
            'status' => $run->status,
            'max_links' => $run->max_links,
            'split_limit' => $run->split_limit,
            'include_types' => $run->include_types ?? array_keys(self::ENTITY_TYPES),
            'options' => $run->options ?? $this->normalizeOptions([]),
            'total_discovered' => $run->total_discovered,
            'total_crawled' => $run->total_crawled,
            'total_indexable' => $run->total_indexable,
            'total_excluded' => $run->total_excluded,
            'type_counts' => $run->type_counts ?? $this->emptyTypeCounts(),
            'excluded_summary' => $run->excluded_summary ?? [],
        ];
    }

    /**
     * Recompute KPI totals and per-type counts safely with SQL aggregation.
     */
    public function refreshRunStats(SitemapRun $run): void
    {
        $totalDiscovered = $run->items()->count();
        $totalCrawled = $run->items()->where('is_crawled', true)->count();
        $totalIndexable = $run->items()->where('is_indexable', true)->count();
        $totalExcluded = $run->items()->where('is_crawled', true)->where('is_indexable', false)->count();

        $counts = $this->emptyTypeCounts();
        $grouped = $run->items()
            ->where('is_indexable', true)
            ->select('entity_type', DB::raw('COUNT(*) as cnt'))
            ->groupBy('entity_type')
            ->pluck('cnt', 'entity_type');

        foreach ($grouped as $type => $cnt) {
            if (array_key_exists($type, $counts)) {
                $counts[$type] = (int) $cnt;
            }
        }

        $excludedReasons = $run->items()
            ->where('is_crawled', true)
            ->where('is_indexable', false)
            ->whereNotNull('exclude_reason')
            ->select('exclude_reason', DB::raw('COUNT(*) as cnt'))
            ->groupBy('exclude_reason')
            ->orderByDesc('cnt')
            ->limit(10)
            ->pluck('cnt', 'exclude_reason')
            ->all();

        $run->total_discovered = $totalDiscovered;
        $run->total_crawled = $totalCrawled;
        $run->total_indexable = $totalIndexable;
        $run->total_excluded = $totalExcluded;
        $run->type_counts = $counts;
        $run->excluded_summary = $excludedReasons;
        $run->save();
    }

    /**
     * Efficiently bulk-insert new URLs respecting the 10,000 link run cap.
     */
    protected function bulkInsertItems(SitemapRun $run, array $records): void
    {
        if (empty($records)) {
            return;
        }

        $existingCount = $run->items()->count();
        $budget = max(0, $run->max_links - $existingCount);
        if ($budget <= 0) {
            return;
        }

        $now = now();
        $seen = [];
        $rows = [];

        foreach ($records as $r) {
            $url = mb_substr(trim((string) ($r['url'] ?? '')), 0, 680);
            if ($url === '') {
                continue;
            }
            $hash = sha1($url);
            if (isset($seen[$hash])) {
                continue;
            }
            $seen[$hash] = true;

            $rows[] = [
                'run_id' => $run->id,
                'url' => $url,
                'url_hash' => $hash,
                'entity_type' => $r['entity_type'] ?? 'page',
                'found_on_url' => isset($r['found_on']) ? mb_substr((string) $r['found_on'], 0, 680) : null,
                'is_crawled' => !empty($r['is_crawled']),
                'is_indexable' => !empty($r['is_indexable']),
                'exclude_reason' => $r['exclude_reason'] ?? null,
                'status_code' => $r['status_code'] ?? null,
                'title' => isset($r['title']) ? mb_substr((string) $r['title'], 0, 480) : null,
                'canonical_url' => null,
                'lastmod' => $r['lastmod'] ?? null,
                'content_type' => null,
                'priority' => $r['priority'] ?? null,
                'changefreq' => $r['changefreq'] ?? null,
                'images' => !empty($r['images']) ? json_encode($r['images']) : null,
                'videos' => !empty($r['videos']) ? json_encode($r['videos']) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($rows) >= $budget) {
                break;
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('sitemap_generator_items')->insertOrIgnore($chunk);
        }
    }

    /**
     * Concurrent HTTP fetcher for crawling queued HTML pages.
     */
    protected function multiFetchUrls($items, ?string $appHost = null): array
    {
        $mh = curl_multi_init();
        $handles = [];

        foreach ($items as $item) {
            $host = strtolower((string) parse_url($item->url, PHP_URL_HOST));
            if (!$this->isSafeHost($host, $appHost)) {
                continue;
            }

            $ch = curl_init($item->url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'ShrawanozSitemapGenerator/1.0 (+https://shrawaneffects.com/tools/sitemap-generator)',
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$item->id] = $ch;
        }

        $active = null;
        do {
            $mrc = curl_multi_exec($mh, $active);
            if ($active) {
                curl_multi_select($mh, 0.25);
            }
        } while ($active && $mrc === CURLM_OK);

        $results = [];
        foreach ($handles as $itemId => $ch) {
            $raw = curl_multi_getcontent($ch);
            $info = curl_getinfo($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            $headerSize = (int) ($info['header_size'] ?? 0);
            $rawHeaders = $raw ? substr($raw, 0, $headerSize) : '';
            $body = $raw ? substr($raw, $headerSize) : '';

            $results[$itemId] = [
                'status_code' => (int) ($info['http_code'] ?? 0),
                'content_type' => (string) ($info['content_type'] ?? ''),
                'final_url' => (string) ($info['url'] ?? ''),
                'headers' => $this->parseLastResponseHeaders($rawHeaders),
                'body' => $body,
            ];
        }

        curl_multi_close($mh);
        return $results;
    }

    /**
     * Parse final HTTP response block headers (after any redirects).
     */
    protected function parseLastResponseHeaders(string $rawHeaders): array
    {
        $blocks = preg_split("/\r?\n\r?\n/", trim($rawHeaders));
        $lastBlock = end($blocks) ?: '';
        $parsed = [];

        foreach (explode("\n", $lastBlock) as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = explode(':', $line, 2);
            $key = strtolower(trim($k));
            $val = trim($v);
            if ($key !== '') {
                $parsed[$key] = isset($parsed[$key]) ? $parsed[$key] . ', ' . $val : $val;
            }
        }

        return $parsed;
    }

    /**
     * Extract SEO metadata, internal links, documents, images, and videos from HTML.
     */
    protected function parseHtmlSignals(string $html, string $pageUrl, string $rootDomain, array $options): array
    {
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new DOMXPath($doc);

        $title = '';
        $titleNodes = $xpath->query('//title');
        if ($titleNodes && $titleNodes->length > 0) {
            $title = trim((string) $titleNodes->item(0)->textContent);
        }

        $canonical = null;
        $canNodes = $xpath->query('//link[contains(translate(@rel,"CANONICAL","canonical"),"canonical")]/@href');
        if ($canNodes && $canNodes->length > 0) {
            $canonical = $this->resolveUrl((string) $canNodes->item(0)->nodeValue, $pageUrl);
        }

        $hasNoindex = false;
        $robotsNodes = $xpath->query('//meta[translate(@name,"ROBOTS","robots")="robots" or translate(@name,"GOOGLEBOT","googlebot")="googlebot"]/@content');
        if ($robotsNodes) {
            foreach ($robotsNodes as $node) {
                if (stripos((string) $node->nodeValue, 'noindex') !== false) {
                    $hasNoindex = true;
                }
            }
        }

        // Detect type hints from OpenGraph / schema / article tag
        $detectedType = null;
        $ogTypeNodes = $xpath->query('//meta[@property="og:type"]/@content');
        if ($ogTypeNodes && $ogTypeNodes->length > 0) {
            $ogType = strtolower(trim((string) $ogTypeNodes->item(0)->nodeValue));
            if (in_array($ogType, ['article', 'blog'], true)) {
                $detectedType = 'post';
            }
        }

        // Extract authentic lastmod from article:modified_time / og:updated_time
        $lastmod = null;
        $modNodes = $xpath->query('//meta[@property="article:modified_time" or @property="og:updated_time" or @name="last-modified"]/@content');
        if ($modNodes && $modNodes->length > 0) {
            $lastmod = $this->formatW3cDatetime((string) $modNodes->item(0)->nodeValue);
        }

        // Extract internal hyperlinks & documents
        $links = [];
        $seenLinks = [];
        $excludeParams = !empty($options['exclude_query_params']);
        $aNodes = $xpath->query('//a[@href]');
        if ($aNodes) {
            foreach ($aNodes as $a) {
                $href = trim((string) $a->getAttribute('href'));
                if ($href === '' || str_starts_with($href, '#') || str_starts_with(strtolower($href), 'mailto:') || str_starts_with(strtolower($href), 'tel:') || str_starts_with(strtolower($href), 'javascript:')) {
                    continue;
                }
                $resolved = $this->resolveUrl($href, $pageUrl);
                if (!$resolved) {
                    continue;
                }
                if (!$this->isSameSiteUrl($resolved, $rootDomain)) {
                    continue;
                }
                $cleaned = $this->cleanQueueUrl($resolved, $excludeParams);
                if (!$cleaned || isset($seenLinks[$cleaned])) {
                    continue;
                }
                $seenLinks[$cleaned] = true;
                $links[] = $cleaned;
            }
        }

        // Extract images
        $images = [];
        $seenImgs = [];
        $imgNodes = $xpath->query('//img[@src] | //meta[@property="og:image"]/@content');
        if ($imgNodes) {
            foreach ($imgNodes as $node) {
                $rawSrc = $node->nodeName === 'img' ? $node->getAttribute('src') : $node->nodeValue;
                $rawSrc = trim((string) $rawSrc);
                if ($rawSrc === '' || str_starts_with($rawSrc, 'data:')) {
                    continue;
                }
                $resolvedImg = $this->resolveUrl($rawSrc, $pageUrl);
                if (!$resolvedImg || isset($seenImgs[$resolvedImg])) {
                    continue;
                }
                $seenImgs[$resolvedImg] = true;
                $alt = $node->nodeName === 'img' ? trim((string) $node->getAttribute('alt')) : $title;
                $images[] = [
                    'loc' => $resolvedImg,
                    'title' => $alt ?: basename((string) parse_url($resolvedImg, PHP_URL_PATH)),
                    'caption' => $alt ?: null,
                ];
            }
        }

        // Extract videos (<video>, <source>, YouTube/Vimeo iframes)
        $videos = [];
        $seenVids = [];
        $videoNodes = $xpath->query('//video[@src] | //video/source[@src]');
        if ($videoNodes) {
            foreach ($videoNodes as $vn) {
                $vSrc = $this->resolveUrl((string) $vn->getAttribute('src'), $pageUrl);
                if (!$vSrc || isset($seenVids[$vSrc])) {
                    continue;
                }
                $seenVids[$vSrc] = true;
                $poster = $vn->nodeName === 'video' ? $this->resolveUrl((string) $vn->getAttribute('poster'), $pageUrl) : null;
                $videos[] = [
                    'content_loc' => $vSrc,
                    'player_loc' => null,
                    'thumbnail_loc' => $poster ?: ($images[0]['loc'] ?? ''),
                    'title' => $title ?: basename((string) parse_url($vSrc, PHP_URL_PATH)),
                    'description' => $title ?: 'Embedded HTML5 video',
                ];
            }
        }

        $iframeNodes = $xpath->query('//iframe[@src]');
        if ($iframeNodes) {
            foreach ($iframeNodes as $iframe) {
                $src = trim((string) $iframe->getAttribute('src'));
                if (preg_match('#(?:youtube\.com/embed/|youtu\.be/)([a-zA-Z0-9_-]{6,})#i', $src, $ym)) {
                    $vidId = $ym[1];
                    $pUrl = "https://www.youtube.com/embed/{$vidId}";
                    if (!isset($seenVids[$pUrl])) {
                        $seenVids[$pUrl] = true;
                        $videos[] = [
                            'content_loc' => null,
                            'player_loc' => $pUrl,
                            'thumbnail_loc' => "https://i.ytimg.com/vi/{$vidId}/hqdefault.jpg",
                            'title' => trim((string) $iframe->getAttribute('title')) ?: ($title ?: "YouTube Video {$vidId}"),
                            'description' => $title ?: 'Embedded YouTube video',
                        ];
                    }
                } elseif (preg_match('#player\.vimeo\.com/video/(\d+)#i', $src, $vm)) {
                    $pUrl = "https://player.vimeo.com/video/{$vm[1]}";
                    if (!isset($seenVids[$pUrl])) {
                        $seenVids[$pUrl] = true;
                        $videos[] = [
                            'content_loc' => null,
                            'player_loc' => $pUrl,
                            'thumbnail_loc' => $images[0]['loc'] ?? '',
                            'title' => trim((string) $iframe->getAttribute('title')) ?: ($title ?: "Vimeo Video {$vm[1]}"),
                            'description' => $title ?: 'Embedded Vimeo video',
                        ];
                    }
                }
            }
        }

        return [
            'title' => $title,
            'canonical' => $canonical,
            'has_noindex' => $hasNoindex,
            'detected_type' => $detectedType,
            'lastmod' => $lastmod,
            'links' => $links,
            'images' => $images,
            'videos' => $videos,
        ];
    }

    /**
     * Recursively read XML sitemap seeds (up to depth 2).
     */
    protected function collectUrlsFromXmlSitemap(string $url, string $domain, int $maxLinks, array &$collected, int $depth): void
    {
        if ($depth > 2 || count($collected) >= $maxLinks) {
            return;
        }

        $xmlString = $this->fetchSingleText($url, 6);
        if (!$xmlString || !str_contains($xmlString, '<')) {
            return;
        }

        libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($xmlString);
        libxml_clear_errors();
        if (!$xml) {
            return;
        }

        if (isset($xml->sitemap)) {
            foreach ($xml->sitemap as $child) {
                if (count($collected) >= $maxLinks) {
                    break;
                }
                $loc = trim((string) $child->loc);
                if ($loc !== '' && $this->isSameSiteUrl($loc, $domain)) {
                    $this->collectUrlsFromXmlSitemap($loc, $domain, $maxLinks, $collected, $depth + 1);
                }
            }
        }

        if (isset($xml->url)) {
            foreach ($xml->url as $u) {
                if (count($collected) >= $maxLinks) {
                    break;
                }
                $loc = trim((string) $u->loc);
                if ($loc !== '' && $this->isSameSiteUrl($loc, $domain)) {
                    $collected[] = [
                        'url' => $loc,
                        'lastmod' => !empty($u->lastmod) ? $this->formatW3cDatetime((string) $u->lastmod) : null,
                    ];
                }
            }
        }
    }

    /**
     * Classify URL into Post, Page, Category, Tag, Image, Video, Document, or Other.
     */
    public function classifyUrl(string $url, string $contentType = ''): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (str_starts_with($contentType, 'application/pdf') || str_starts_with($contentType, 'application/msword')) {
            return 'document';
        }
        if (str_starts_with($contentType, 'image/')) {
            return 'image';
        }
        if (str_starts_with($contentType, 'video/')) {
            return 'video';
        }

        foreach (self::DOCUMENT_EXTENSIONS as $ext) {
            if (str_ends_with($path, $ext)) {
                return 'document';
            }
        }
        foreach (self::IMAGE_EXTENSIONS as $ext) {
            if (str_ends_with($path, $ext)) {
                return 'image';
            }
        }
        foreach (self::VIDEO_EXTENSIONS as $ext) {
            if (str_ends_with($path, $ext)) {
                return 'video';
            }
        }

        if (preg_match('#^/(category|categories|topic|topics|cat|product-category)(/|$)#', $path)) {
            return 'category';
        }
        if (preg_match('#^/(tag|tags|label|labels|product-tag)(/|$)#', $path)) {
            return 'tag';
        }
        if (preg_match('#^/(author|archive|feed)(/|$)#', $path)) {
            return 'other';
        }
        if (preg_match('#^/(blog|posts?|article|articles|news|tutorials?|guides?)/.+#', $path) || preg_match('#^/\d{4}/\d{2}/#', $path)) {
            return 'post';
        }

        return 'page';
    }

    protected function cleanQueueUrl(string $url, bool $excludeQueryParams = true): ?string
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

        $lowerPath = strtolower($path);
        $skipAssets = ['.css', '.js', '.mjs', '.map', '.json', '.xml', '.woff', '.woff2', '.ttf', '.eot', '.ico'];
        foreach ($skipAssets as $ext) {
            if (str_ends_with($lowerPath, $ext)) {
                return null;
            }
        }

        if (
            str_starts_with($lowerPath, '/admin') ||
            str_starts_with($lowerPath, '/wp-admin') ||
            str_starts_with($lowerPath, '/wp-login') ||
            str_starts_with($lowerPath, '/login') ||
            str_starts_with($lowerPath, '/logout') ||
            str_starts_with($lowerPath, '/cart') ||
            str_starts_with($lowerPath, '/checkout')
        ) {
            return null;
        }

        if ($excludeQueryParams && $this->hasTrapQueryParams($url)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';

        return "{$scheme}://{$host}{$port}{$path}{$query}";
    }

    protected function hasTrapQueryParams(string $url): bool
    {
        $query = (string) parse_url($url, PHP_URL_QUERY);
        if ($query === '') {
            return false;
        }
        return (bool) preg_match('/(^|&)(utm_|fbclid=|gclid=|replytocom=|add-to-cart=|s=|search=|sort=|filter|sessionid)/i', $query);
    }

    protected function fetchSingleText(string $url, int $timeout = 6): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'ShrawanozSitemapGenerator/1.0 (+https://shrawaneffects.com/tools/sitemap-generator)',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code < 200 || $code >= 400) {
            return null;
        }

        return (string) $body;
    }

    protected function resolveUrl(string $href, string $baseUrl): ?string
    {
        $href = trim($href);
        if ($href === '') {
            return null;
        }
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
        $segments = explode('/', $dir . $href);
        $stack = [];
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.') {
                continue;
            }
            if ($seg === '..') {
                array_pop($stack);
            } else {
                $stack[] = $seg;
            }
        }
        return $origin . '/' . implode('/', $stack);
    }

    protected function urlsDifferMeaningfully(string $a, string $b): bool
    {
        $normA = rtrim(strtolower(preg_replace('/^https?:\/\/(www\.)?/i', '', $a)), '/');
        $normB = rtrim(strtolower(preg_replace('/^https?:\/\/(www\.)?/i', '', $b)), '/');
        return $normA !== $normB;
    }

    protected function isSameSiteUrl(string $url, string $rootDomain): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '') {
            return false;
        }
        return preg_replace('/^www\./', '', $host) === preg_replace('/^www\./', '', strtolower($rootDomain));
    }

    protected function formatW3cDatetime(?string $raw): ?string
    {
        if (!$raw || trim($raw) === '') {
            return null;
        }
        $ts = strtotime(trim($raw));
        if ($ts === false) {
            return null;
        }
        return gmdate('Y-m-d\TH:i:s+00:00', $ts);
    }

    protected function xmlSafeString(string $text, int $maxLength = 250): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', strip_tags($text));
        $clean = trim(preg_replace('/\s+/', ' ', (string) $clean));
        return mb_substr($clean, 0, $maxLength);
    }

    protected function sanitizeIncludeTypes(array $types): array
    {
        $valid = array_keys(self::ENTITY_TYPES);
        $clean = array_values(array_intersect($types, $valid));
        return !empty($clean) ? $clean : $valid;
    }

    protected function normalizeOptions(array $options): array
    {
        return [
            'architecture' => ($options['architecture'] ?? 'modular') === 'combined' ? 'combined' : 'modular',
            'include_lastmod' => array_key_exists('include_lastmod', $options) ? (bool) $options['include_lastmod'] : true,
            'include_legacy_tags' => !empty($options['include_legacy_tags']),
            'embed_images' => array_key_exists('embed_images', $options) ? (bool) $options['embed_images'] : true,
            'embed_videos' => array_key_exists('embed_videos', $options) ? (bool) $options['embed_videos'] : true,
            'strict_indexable' => array_key_exists('strict_indexable', $options) ? (bool) $options['strict_indexable'] : true,
            'exclude_query_params' => array_key_exists('exclude_query_params', $options) ? (bool) $options['exclude_query_params'] : true,
            'include_xsl' => array_key_exists('include_xsl', $options) ? (bool) $options['include_xsl'] : true,
        ];
    }

    protected function emptyTypeCounts(): array
    {
        $counts = [];
        foreach (array_keys(self::ENTITY_TYPES) as $key) {
            $counts[$key] = 0;
        }
        return $counts;
    }

    protected function assertSafeHost(string $host, ?string $appHost = null): void
    {
        if (!$this->isSafeHost($host, $appHost)) {
            throw new \InvalidArgumentException("Target host '{$host}' is restricted for security reasons.");
        }
    }

    protected function isSafeHost(string $host, ?string $appHost = null): bool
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
