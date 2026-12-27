<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

echo "=== Running Database Deploy Updates ===\n";

try {
    // 1. Update canonical URLs in post_seo to have /blog/
    if (Schema::hasTable('posts') && Schema::hasTable('post_seo')) {
        $posts = DB::table("posts")->pluck("slug");
        $countSeo = 0;
        foreach ($posts as $slug) {
            $countSeo += DB::table("post_seo")
                ->where("canonical_url", "https://shrawaneffects.com/" . $slug)
                ->update([
                    "canonical_url" => "https://shrawaneffects.com/blog/" . $slug
                ]);
        }

        // 2. Update post content internal links to have /blog/
        foreach ($posts as $slug) {
            DB::table("posts")
                ->where("content", "LIKE", "%https://shrawaneffects.com/" . $slug . "%")
                ->where("content", "NOT LIKE", "%https://shrawaneffects.com/blog/" . $slug . "%")
                ->update([
                    "content" => DB::raw("REPLACE(content, 'https://shrawaneffects.com/" . $slug . "', 'https://shrawaneffects.com/blog/" . $slug . "')")
                ]);
        }
        echo "Updated $countSeo canonical URLs to /blog/ in database.\n";
    }

    // 3. Promote headings for vivo-x500-series
    if (Schema::hasTable('posts')) {
        $vivoPost = DB::table("posts")->where("slug", "vivo-x500-series")->first();
        if ($vivoPost) {
            $updated = preg_replace('/<h3(\s+[^>]*)?>/i', '<h2$1>', $vivoPost->content);
            $updated = preg_replace('/<\/h3>/i', '</h2>', $updated);
            $updated = preg_replace('/<h4(\s+[^>]*)?>/i', '<h3$1>', $updated);
            $updated = preg_replace('/<\/h4>/i', '</h3>', $updated);
            DB::table("posts")->where("id", $vivoPost->id)->update(["content" => $updated]);
            echo "Promoted vivo-x500-series headings to semantic H2 and H3.\n";
        }
    }

    // 4. Ensure 'tools' table exists
    if (!Schema::hasTable('tools')) {
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('url')->nullable();
            $table->string('route_name')->nullable();
            $table->string('category', 100)->nullable()->default('Utilities');
            $table->string('icon', 100)->nullable()->default('bi-tools');
            $table->string('badge', 50)->nullable();
            $table->text('summary')->nullable();
            $table->longText('content')->nullable();
            $table->boolean('enable_toc')->default(true);
            $table->json('faqs')->nullable();
            $table->json('related_tools')->nullable();
            $table->json('related_posts')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('canonical_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('order')->default(0);
            $table->string('type', 30)->default('frontend');
            $table->timestamps();
        });
        echo "Created 'tools' table successfully.\n";
    } else {
        // Ensure all required columns exist
        Schema::table('tools', function (Blueprint $table) {
            if (!Schema::hasColumn('tools', 'enable_toc')) {
                $table->boolean('enable_toc')->default(true)->after('content');
            }
            if (!Schema::hasColumn('tools', 'faqs')) {
                $table->json('faqs')->nullable()->after('enable_toc');
            }
            if (!Schema::hasColumn('tools', 'related_tools')) {
                $table->json('related_tools')->nullable()->after('faqs');
            }
            if (!Schema::hasColumn('tools', 'related_posts')) {
                $table->json('related_posts')->nullable()->after('related_tools');
            }
        });
        echo "Verified 'tools' table columns.\n";
    }

    // 5. Seed / Update Default Public Tools with Rich Guides, TOC Headings & FAQs
    $samplePostIds = [];
    if (Schema::hasTable('posts')) {
        $samplePostIds = DB::table('posts')->where('status', 'published')->limit(4)->pluck('id')->toArray();
    }

    // Tool 1: Bulk Website IP Checker
    $bulkIpContent = <<<HTML
<h2>Understanding High-Scale Bulk IP Resolution and DNS Architecture</h2>
<p>Resolving thousands of hostnames concurrently requires asynchronous DNS queries, low-latency socket pipelines, and robust fallback algorithms. Whether conducting technical SEO site migrations, cybersecurity footprint audits, or competitive infrastructure analysis, discovering where websites are hosted provides crucial architectural intelligence.</p>

<h2>Key Features and Analytical Capabilities</h2>
<p>Our Bulk Website IP Checker provides enterprise-grade infrastructure diagnostics directly in your browser:</p>

<h3>Instant IPv4 and IPv6 Dual-Stack Resolution</h3>
<p>Our engine queries A and AAAA DNS records concurrently to deliver accurate dual-stack addressing for modern web applications and cloud deployments.</p>

<h3>Infrastructure Classification (CDN, Cloud, Datacenter, ISP)</h3>
<p>Autonomous System Numbers (ASN) and IP ownership are cross-referenced to automatically tag cloud hyperscalers (such as Cloudflare, AWS CloudFront, Google Cloud, Fastly, Azure) versus bare-metal VPS hosts and traditional shared hosting servers.</p>

<h3>Same-IP & Class-C (/24) Subnet Cluster Detection</h3>
<p>Detect shared hosting configurations, private blog networks (PBNs), and reverse-proxy footprints across custom domain lists with intelligent grouping by /24 CIDR blocks.</p>

<h2>How to Use the Bulk IP Checker Tool</h2>
<p>1. Paste up to 10,000+ domains or upload a .txt / .csv file into the input area.<br>
2. Toggle deduplication and ASN enrichment according to your audit requirements.<br>
3. Choose your preferred batch size and worker concurrency, then click <strong>RUN BULK IP CHECK</strong>.<br>
4. Inspect live metrics, filter results by status or provider, and export clean CSV reports.</p>

<h2>Technical Specifications & Performance Benchmarks</h2>
<p>Optimized with streaming workers to achieve sub-second response times without blocking the browser thread. Results are processed in stateless batches to maintain zero-footprint privacy and lightning-fast execution.</p>
HTML;

    $bulkIpFaqs = [
        [
            'question' => 'How many domains can I check simultaneously?',
            'answer' => 'You can paste or upload up to 10,000+ domains per session. The browser coordinates batch requests in chunks of 30-50 domains to optimize DNS throughput and prevent network socket throttling.'
        ],
        [
            'question' => 'What is a Class-C (/24) subnet and why does it matter for SEO?',
            'answer' => 'A Class-C subnet represents the first three octets of an IPv4 address (e.g. 192.168.1.x). Websites sharing the same Class-C subnet often reside in the same data center or hosting provider, which helps identify shared hosting footprints and affiliate networks.'
        ],
        [
            'question' => 'Is this tool completely free and private?',
            'answer' => 'Yes, 100% free with no registration or credit card required. Queries are processed in real-time and domain lists are never logged, stored, or shared with third parties.'
        ],
        [
            'question' => 'Can I export the results to Excel or CSV?',
            'answer' => 'Yes! You can instantly export resolved IP addresses, ASN numbers, hosting organizations, and subnet clusters into clean CSV and JSON formats.'
        ]
    ];

    $bulkIpTool = DB::table('tools')->where('slug', 'bulk-website-ip-checker')->first();
    $bulkIpData = [
        'title' => 'Bulk Website IP Checker & Subnet Analyzer',
        'slug' => 'bulk-website-ip-checker',
        'url' => '/tools/bulk-website-ip-checker',
        'route_name' => 'tools.bulk-ip-checker',
        'type' => 'frontend',
        'category' => 'Network & Infrastructure',
        'icon' => 'bi-hdd-network',
        'badge' => 'POPULAR',
        'summary' => 'Asynchronously resolve up to 10,000+ domains into IPv4/IPv6, classify IP types (CDN, Cloud, Datacenter, ISP), and detect same-IP and Class-C shared hosting footprints.',
        'content' => $bulkIpContent,
        'enable_toc' => true,
        'faqs' => json_encode($bulkIpFaqs),
        'related_tools' => json_encode(['sitemap-generator', 'convertcase', 'shrawanoz-audit-seo']),
        'related_posts' => json_encode($samplePostIds),
        'meta_title' => 'Bulk Website IP Checker & Class-C Subnet Analyzer (10,000+ Domains) - Shrawan Effects',
        'meta_description' => 'Free Bulk Website IP Checker supporting 10,000+ domains. Resolve IPv4 & IPv6, detect CDN/Proxy/Cloud/Hosting IP types, find Same-IP & Class-C (/24) shared hosting footprints, and export CSV/JSON.',
        'canonical_url' => 'https://shrawaneffects.com/tools/bulk-website-ip-checker',
        'is_active' => true,
        'is_featured' => true,
        'order' => 1,
        'updated_at' => now(),
    ];

    if ($bulkIpTool) {
        DB::table('tools')->where('id', $bulkIpTool->id)->update($bulkIpData);
        echo "Updated 'bulk-website-ip-checker' with rich guide, TOC, and FAQs.\n";
    } else {
        $bulkIpData['created_at'] = now();
        DB::table('tools')->insert($bulkIpData);
        echo "Created 'bulk-website-ip-checker' with rich guide, TOC, and FAQs.\n";
    }

    // Tool 2: Convert Case
    $convertCaseContent = <<<HTML
<h2>Comprehensive Guide to Text Case Conversion & Capitalization Styles</h2>
<p>Accurate typography and standardized casing are vital for professional writing, code formatting, social media, and SEO headlines. Manually retyping text in different casing styles is tedious and error-prone. Our Convert Case utility provides an instant, intelligent capitalization suite that adapts your prose or code to industry-standard typographic conventions.</p>

<h2>Supported Letter Case Formats & Rules</h2>
<p>Explore the diverse letter transformation options available in this tool:</p>

<h3>1. Sentence case</h3>
<p>Automatically capitalizes the first letter of each sentence while preserving subsequent lowercase characters, properly handling standard sentence delimiters including periods, question marks, and exclamation points.</p>

<h3>2. lower case and UPPER CASE</h3>
<p>Transforms all characters to uniform lowercase or uppercase, ideal for normalizing identifiers, acronyms, SQL queries, or database inputs.</p>

<h3>3. Capitalized Case and Title Case</h3>
<p>Capitalized Case capitalizes the starting letter of every single word. Title Case conforms to major editorial style guides (such as APA, Chicago, and MLA), intelligently maintaining lowercase for short articles, prepositions, and conjunctions.</p>

<h3>4. aLtErNaTiNg cAsE and InVeRsE CaSe</h3>
<p>Generates stylized alternating letter casing for social memes and gaming handles, or flips every uppercase letter to lowercase and vice versa across your entire document.</p>

<h2>Productivity Features: Character, Word & Line Counters</h2>
<p>The integrated status HUD tracks total characters, characters excluding whitespace, total words, and paragraph lines in real time with zero latency.</p>

<h2>Privacy First: 100% Client-Side Processing</h2>
<p>Your text never leaves your browser. All casing transformations are computed locally using ultra-fast JavaScript algorithms, ensuring strict privacy for your confidential documents.</p>
HTML;

    $convertCaseFaqs = [
        [
            'question' => 'Does Convert Case send my text to a server?',
            'answer' => 'No. All conversions happen entirely inside your web browser via client-side JavaScript. Your confidential notes, emails, and code snippets remain 100% private and secure.'
        ],
        [
            'question' => 'What is the difference between Title Case and Capitalized Case?',
            'answer' => "Capitalized Case capitalizes the initial letter of every word without exception. Title Case conforms to editorial style guides by capitalizing major words while keeping short articles, conjunctions, and prepositions (like 'and', 'in', 'of') in lowercase."
        ],
        [
            'question' => 'Can I undo or redo changes?',
            'answer' => 'Yes! The tool includes full Undo (Ctrl+Z) and Redo (Ctrl+Y) history stacks with up to 40 revision steps.'
        ],
        [
            'question' => 'Is there a character limit on the text input?',
            'answer' => 'There is no strict limit. The high-performance editor easily handles hundreds of thousands of words and multiple megabytes of text without stutter.'
        ]
    ];

    $convertCaseTool = DB::table('tools')->where('slug', 'convertcase')->first();
    $convertCaseData = [
        'title' => 'Convert Case (Online Text Case Converter)',
        'slug' => 'convertcase',
        'url' => '/tools/convertcase',
        'route_name' => 'tools.convertcase',
        'type' => 'frontend',
        'category' => 'Text & Content Utilities',
        'icon' => 'bi-type',
        'badge' => 'TOOL',
        'summary' => 'Instantly transforms text into Sentence case, lower case, UPPER CASE, Capitalized Case, alternating case, Title Case, and InVeRsE CaSe with live character and word counters.',
        'content' => $convertCaseContent,
        'enable_toc' => true,
        'faqs' => json_encode($convertCaseFaqs),
        'related_tools' => json_encode(['sitemap-generator', 'bulk-website-ip-checker', 'shrawanoz-audit-seo']),
        'related_posts' => json_encode($samplePostIds),
        'meta_title' => 'Convert Case - Online Text Case Converter | Shrawan Effects',
        'meta_description' => 'Free online Convert Case tool. Instantly convert text between Sentence case, lower case, UPPER CASE, Capitalized Case, alternating case, Title Case, and InVeRsE CaSe with live character and word counters.',
        'canonical_url' => 'https://shrawaneffects.com/tools/convertcase',
        'is_active' => true,
        'is_featured' => true,
        'order' => 2,
        'updated_at' => now(),
    ];

    if ($convertCaseTool) {
        DB::table('tools')->where('id', $convertCaseTool->id)->update($convertCaseData);
        echo "Updated 'convertcase' with rich guide, TOC, and FAQs.\n";
    } else {
        $convertCaseData['created_at'] = now();
        DB::table('tools')->insert($convertCaseData);
        echo "Created 'convertcase' with rich guide, TOC, and FAQs.\n";
    }

    // 6. Ensure SHRAWANOZ AUDIT SEO database tables exist
    if (!Schema::hasTable('shrawanoz_audit_runs')) {
        Schema::create('shrawanoz_audit_runs', function (Blueprint $table) {
            $table->id();
            $table->string('target_url', 500);
            $table->string('domain', 255)->index();
            $table->string('status', 30)->default('crawling')->index();
            $table->integer('max_pages')->default(250);
            $table->integer('health_score')->default(100);
            $table->integer('total_discovered')->default(0);
            $table->integer('total_crawled')->default(0);
            $table->integer('total_errors')->default(0);
            $table->integer('total_warnings')->default(0);
            $table->integer('total_notices')->default(0);
            $table->integer('total_issues')->default(0);
            $table->integer('avg_load_time_ms')->default(0);
            $table->json('issue_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        echo "Created 'shrawanoz_audit_runs' table.\n";
    }

    if (!Schema::hasTable('shrawanoz_audit_pages')) {
        Schema::create('shrawanoz_audit_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('shrawanoz_audit_runs')->cascadeOnDelete();
            $table->string('url', 700);
            $table->char('url_hash', 40);
            $table->string('found_on_url', 700)->nullable();
            $table->boolean('is_crawled')->default(false)->index();
            $table->smallInteger('status_code')->nullable()->index();
            $table->string('final_url', 700)->nullable();
            $table->tinyInteger('redirect_hops')->default(0);
            $table->json('redirect_chain')->nullable();
            $table->integer('load_time_ms')->nullable();
            $table->string('title', 500)->nullable();
            $table->tinyInteger('title_count')->default(0);
            $table->smallInteger('title_length')->default(0);
            $table->text('meta_description')->nullable();
            $table->smallInteger('description_length')->default(0);
            $table->string('h1_text', 500)->nullable();
            $table->tinyInteger('h1_count')->default(0);
            $table->string('canonical_url', 700)->nullable();
            $table->string('meta_robots', 255)->nullable();
            $table->string('x_robots_tag', 255)->nullable();
            $table->boolean('has_meta_refresh')->default(false);
            $table->integer('word_count')->default(0);
            $table->char('content_hash', 40)->nullable()->index();
            $table->integer('internal_links_count')->default(0);
            $table->integer('external_links_count')->default(0);
            $table->integer('issues_count')->default(0);
            $table->string('error_message', 500)->nullable();
            $table->timestamp('crawled_at')->nullable();
            $table->timestamps();

            $table->unique(['run_id', 'url_hash']);
        });
        echo "Created 'shrawanoz_audit_pages' table.\n";
    }

    if (!Schema::hasTable('shrawanoz_audit_issues')) {
        Schema::create('shrawanoz_audit_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('shrawanoz_audit_runs')->cascadeOnDelete();
            $table->foreignId('page_id')->constrained('shrawanoz_audit_pages')->cascadeOnDelete();
            $table->string('issue_key', 64)->index();
            $table->string('issue_label', 100);
            $table->string('severity', 20)->index();
            $table->string('category', 50)->index();
            $table->string('page_url', 700);
            $table->string('found_on_url', 700)->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->text('details')->nullable();
            $table->text('recommendation')->nullable();
            $table->timestamps();
        });
        echo "Created 'shrawanoz_audit_issues' table.\n";
    }

    // 7. Seed Tool guide entry for SHRAWANOZ AUDIT SEO
    $shrawanozAuditContent = <<<HTML
<h2>Full-Website Crawling & 25-Point Technical SEO Inspection</h2>
<p><strong>SHRAWANOZ AUDIT SEO</strong> crawls your XML sitemaps and internal link graph recursively to audit every reachable page across your website. Unlike single-URL graders, it builds a site-wide snapshot to uncover structural bottlenecks, cross-page duplicates, broken redirect chains, and crawlability defects.</p>

<h2>All 25 SEO Issues Detected Automatically</h2>
<h3>HTTP Errors & Redirect Health</h3>
<p>Identifies <strong>4xx Error</strong> and <strong>5xx Error</strong> responses, <strong>Temporary Redirect</strong> (302/303/307) headers, multi-hop <strong>Redirect Chain</strong> sequences, and <strong>Redirect to 4xx</strong> dead ends.</p>

<h3>Title & Meta Description Diagnostics</h3>
<p>Audits every HTML document for <strong>Missing Title</strong>, <strong>Multiple Titles</strong>, <strong>Title Too Short</strong> (&lt;30 chars), <strong>Title Too Long</strong> (&gt;60 chars), <strong>Duplicate Titles</strong>, <strong>Missing Description</strong>, <strong>Description Too Short</strong> (&lt;70 chars), and <strong>Description Too Long</strong> (&gt;160 chars).</p>

<h3>Indexability, Headings & Canonical Directives</h3>
<p>Inspects DOM &amp; HTTP response headers for <strong>Meta Noindex</strong>, <strong>Meta Nofollow</strong>, <strong>Meta Refresh</strong>, <strong>X-Robots Noindex</strong>, <strong>X-Robots Nofollow</strong>, <strong>Missing Canonical Tag</strong>, and <strong>Missing or Invalid H1</strong>.</p>

<h3>Content Quality, URL Structure & Speed</h3>
<p>Detects <strong>Thin Content</strong> (&lt;300 words), cross-page <strong>Duplicate Content</strong>, <strong>URL Too Long</strong> (&gt;115 chars), <strong>Overly Dynamic URL</strong> parameters, and <strong>Slow Load Time</strong> (&gt;1,500 ms).</p>
HTML;

    $shrawanozAuditFaqs = [
        [
            'question' => 'How does SHRAWANOZ AUDIT SEO crawl every page on my site?',
            'answer' => 'It discovers URLs from your sitemap.xml and homepage, then recursively parses internal anchor links across every crawled HTML page in concurrent batches without timing out.'
        ],
        [
            'question' => 'How are Duplicate Titles and Duplicate Content checked?',
            'answer' => 'Once all pages are crawled, SHRAWANOZ AUDIT SEO compares normalized title strings and main-body content hashes across every HTTP 200 URL to identify exact duplicates across different URLs.'
        ],
        [
            'question' => 'Can I export the audit report for clients or developers?',
            'answer' => 'Yes. You can export both the full Discovered Issues list (including severity, status code, referrer URL, and fix recommendations) and the complete Crawled Pages spreadsheet as CSV.'
        ]
    ];

    $shrawanozTool = DB::table('tools')->where('slug', 'shrawanoz-audit-seo')->first();
    $shrawanozToolData = [
        'title' => 'SHRAWANOZ AUDIT SEO',
        'slug' => 'shrawanoz-audit-seo',
        'url' => '/shrawanoz-audit-seo',
        'route_name' => 'shrawanoz.audit',
        'type' => 'frontend',
        'category' => 'SEO & Audit',
        'icon' => 'bi-radar',
        'badge' => 'PRO',
        'summary' => 'Full-website technical SEO crawler and 25-point audit analyzer with visual analytics, redirect chain tracing, cross-page duplicate detection, and CSV exports.',
        'content' => $shrawanozAuditContent,
        'enable_toc' => true,
        'faqs' => json_encode($shrawanozAuditFaqs),
        'related_tools' => json_encode(['bulk-website-ip-checker', 'convertcase']),
        'related_posts' => json_encode($samplePostIds),
        'meta_title' => 'SHRAWANOZ AUDIT SEO - Full-Website Technical SEO Crawler & Issue Analyzer',
        'meta_description' => 'Crawl every page of your website with SHRAWANOZ AUDIT SEO to detect 25 technical SEO issues including Missing Title, Duplicate Content, Redirect Chains, and 4xx/5xx Errors.',
        'canonical_url' => 'https://shrawaneffects.com/shrawanoz-audit-seo',
        'is_active' => true,
        'is_featured' => true,
        'order' => 3,
        'updated_at' => now(),
    ];

    if ($shrawanozTool) {
        DB::table('tools')->where('id', $shrawanozTool->id)->update($shrawanozToolData);
    } else {
        $shrawanozToolData['created_at'] = now();
        DB::table('tools')->insert($shrawanozToolData);
    }

    // 8. Add SHRAWANOZ AUDIT SEO to Header Menu if DB menu items exist
    if (Schema::hasTable('menu_items')) {
        $hasMenuLink = DB::table('menu_items')
            ->where('location', 'header')
            ->where('url', 'LIKE', '%shrawanoz-audit-seo%')
            ->exists();
        if (!$hasMenuLink) {
            $maxOrder = (int) DB::table('menu_items')->where('location', 'header')->whereNull('parent_id')->max('order');
            DB::table('menu_items')->insert([
                'location' => 'header',
                'parent_id' => null,
                'title' => 'SHRAWANOZ AUDIT SEO',
                'url' => '/shrawanoz-audit-seo',
                'icon' => 'bi bi-radar',
                'target' => '_self',
                'order' => $maxOrder + 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            echo "Added 'SHRAWANOZ AUDIT SEO' link to header menu_items.\n";
        }
    }

    // 9. Fix Rupee symbol mojibake in services table (Γé╣ -> ₹)
    if (Schema::hasTable('services')) {
        $fixedServices = DB::table('services')
            ->where('pricing_starts_at', 'LIKE', '%Γé╣%')
            ->update([
                'pricing_starts_at' => DB::raw("REPLACE(pricing_starts_at, 'Γé╣', '₹')")
            ]);
        DB::table('services')
            ->where('short_description', 'LIKE', '%Γé╣%')
            ->update([
                'short_description' => DB::raw("REPLACE(short_description, 'Γé╣', '₹')")
            ]);
        DB::table('services')
            ->where('content', 'LIKE', '%Γé╣%')
            ->update([
                'content' => DB::raw("REPLACE(content, 'Γé╣', '₹')")
            ]);
        echo "Fixed Rupee currency encoding on {$fixedServices} service rows.\n";
    }

    // 10. Create XML Sitemap Generator database tables (up to 10,000 links)
    if (!Schema::hasTable('sitemap_generator_runs')) {
        Schema::create('sitemap_generator_runs', function (Blueprint $table) {
            $table->id();
            $table->string('target_url', 500);
            $table->string('domain', 255)->index();
            $table->string('mode', 30)->default('crawl');
            $table->string('status', 30)->default('crawling')->index();
            $table->integer('max_links')->default(2500);
            $table->integer('split_limit')->default(1000);
            $table->json('include_types')->nullable();
            $table->json('options')->nullable();
            $table->integer('total_discovered')->default(0);
            $table->integer('total_crawled')->default(0);
            $table->integer('total_indexable')->default(0);
            $table->integer('total_excluded')->default(0);
            $table->json('type_counts')->nullable();
            $table->json('excluded_summary')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        echo "Created 'sitemap_generator_runs' table.\n";
    }

    if (!Schema::hasTable('sitemap_generator_items')) {
        Schema::create('sitemap_generator_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('sitemap_generator_runs')->cascadeOnDelete();
            $table->string('url', 700);
            $table->char('url_hash', 40);
            $table->string('entity_type', 30)->default('page')->index();
            $table->string('found_on_url', 700)->nullable();
            $table->boolean('is_crawled')->default(false)->index();
            $table->boolean('is_indexable')->default(false)->index();
            $table->string('exclude_reason', 255)->nullable();
            $table->smallInteger('status_code')->nullable()->index();
            $table->string('title', 500)->nullable();
            $table->string('canonical_url', 700)->nullable();
            $table->string('lastmod', 40)->nullable();
            $table->string('content_type', 120)->nullable();
            $table->string('priority', 10)->nullable();
            $table->string('changefreq', 20)->nullable();
            $table->json('images')->nullable();
            $table->json('videos')->nullable();
            $table->timestamps();

            $table->unique(['run_id', 'url_hash']);
        });
        echo "Created 'sitemap_generator_items' table.\n";
    }

    // 11. Seed XML Sitemap Generator tool entry with Google/Yoast/AIOSEO/RankMath guide & FAQs
    $sitemapGuideContent = <<<HTML
<h2>Why XML Sitemaps Matter for Search Engine Crawling</h2>
<p>An XML sitemap acts as a clean blueprint of your indexable Posts, Pages, Categories, Tags, Images, Videos, and Documents. Adopting best practices from <strong>Google Search Central</strong> alongside leading WordPress SEO suites like <strong>Yoast SEO</strong>, <strong>Rank Math</strong>, and <strong>All in One SEO (AIOSEO)</strong> ensures search bots spend crawl budget strictly on canonical, high-value <code>200 OK</code> URLs.</p>

<h2>Key Standards Implemented in This Generator</h2>
<h3>Modular Sitemap Index Architecture (Yoast / Rank Math / AIOSEO)</h3>
<p>Instead of dumping thousands of mixed links into a single flat file, modular mode produces a master <code>sitemap_index.xml</code> linked to separated sub-sitemaps: <code>post-sitemap.xml</code>, <code>page-sitemap.xml</code>, <code>category-sitemap.xml</code>, <code>tag-sitemap.xml</code>, <code>image-sitemap.xml</code>, <code>video-sitemap.xml</code>, and <code>document-sitemap.xml</code>.</p>

<h3>Smart Splitting &amp; Pagination (1,000–10,000 Links)</h3>
<p>Google caps individual sitemaps at 50,000 URLs and 50 MB uncompressed, while Yoast SEO and Rank Math default to 1,000 URLs per file (and AIOSEO defaults to 2,000) to keep parsing lightweight. When any content type exceeds your selected split limit, numbered chunks (such as <code>post-sitemap2.xml</code>) are generated automatically.</p>

<h3>Clean Google Mode &amp; Honest W3C &lt;lastmod&gt;</h3>
<p>Google Search Central explicitly ignores <code>&lt;priority&gt;</code> and <code>&lt;changefreq&gt;</code> and evaluates only accurate W3C Datetime <code>&lt;lastmod&gt;</code> timestamps. Enable <strong>Google Clean Mode</strong> for lean XML or toggle legacy tags on for Bing and Yandex compatibility.</p>

<h3>Strict Indexability Filtering &amp; Media Extensions</h3>
<p>Redirects (3xx), broken links (4xx/5xx), <code>noindex</code> pages, non-self canonicals, and query parameter traps are filtered out automatically, while discovered media attaches official <code>xmlns:image</code> and <code>xmlns:video</code> extensions.</p>
HTML;

    $sitemapFaqs = [
        [
            'question' => 'How many links can I generate in a single sitemap run?',
            'answer' => 'You can crawl a website or paste/import up to 10,000 links in a single run, with automatic splitting into 1,000, 2,000, 5,000, or 10,000-URL sub-sitemaps inside a master sitemap_index.xml.'
        ],
        [
            'question' => 'Which content and media types are supported?',
            'answer' => 'The generator supports Posts/Articles, Static Pages, Categories, Tags, Images (image:image extensions + image-sitemap.xml), Videos (video:video extensions + video-sitemap.xml), Documents (.pdf, .docx, .xlsx, .pptx, etc.), and Archive/Other URLs.'
        ],
        [
            'question' => 'Why does Google Clean Mode omit <priority> and <changefreq>?',
            'answer' => 'Google Search Central documentation confirms Google ignores priority and changefreq tags because site owners often inflate them uniformly. You can uncheck Google Clean Mode anytime if you also want legacy tags for Bing or Yandex.'
        ],
        [
            'question' => 'Should I submit sitemap_index.xml or individual sub-sitemaps to Google Search Console?',
            'answer' => 'Following Yoast SEO, Rank Math, and AIOSEO best practices, upload all files from the ZIP package to your domain root and submit only your master sitemap_index.xml in Google Search Console and declare it inside robots.txt.'
        ]
    ];

    $smTool = DB::table('tools')->where('slug', 'sitemap-generator')->first();
    $smToolData = [
        'title' => 'XML Sitemap Generator (Up to 10,000 Links)',
        'slug' => 'sitemap-generator',
        'url' => '/tools/sitemap-generator',
        'route_name' => 'tools.sitemap-generator',
        'type' => 'frontend',
        'category' => 'SEO & Sitemaps',
        'icon' => 'bi-diagram-3',
        'badge' => 'NEW',
        'summary' => 'Crawl websites or paste up to 10,000 URLs to build Google Search Central, Yoast SEO, Rank Math, and AIOSEO compliant XML sitemaps for Posts, Pages, Categories, Tags, Images, Videos, and Documents.',
        'content' => $sitemapGuideContent,
        'enable_toc' => true,
        'faqs' => json_encode($sitemapFaqs),
        'related_tools' => json_encode(['shrawanoz-audit-seo', 'bulk-website-ip-checker', 'convertcase']),
        'related_posts' => json_encode($samplePostIds),
        'meta_title' => 'XML Sitemap Generator (10,000 Links) - Google, Yoast & Rank Math Standard | Shrawan Effects',
        'meta_description' => 'Generate Google Search Central, Yoast SEO, AIOSEO, and Rank Math compliant XML sitemaps for Posts, Pages, Categories, Tags, Images, Videos, and Documents up to 10,000 links.',
        'canonical_url' => 'https://shrawaneffects.com/tools/sitemap-generator',
        'is_active' => true,
        'is_featured' => true,
        'order' => 3,
        'updated_at' => now(),
    ];

    if ($smTool) {
        DB::table('tools')->where('id', $smTool->id)->update($smToolData);
        echo "Updated 'sitemap-generator' tool entry.\n";
    } else {
        $smToolData['created_at'] = now();
        DB::table('tools')->insert($smToolData);
        echo "Created 'sitemap-generator' tool entry.\n";
    }

    // 12. Convert header/footer menu item "Services" -> "Tools"
    if (Schema::hasTable('menu_items')) {
        $updatedMenu = DB::table('menu_items')
            ->where(function ($q) {
                $q->where('url', 'LIKE', '%/services%')
                  ->orWhere('title', 'Services')
                  ->orWhere('title', 'Our Services');
            })
            ->whereNull('parent_id')
            ->update([
                'title' => 'Tools',
                'url' => '/tools',
                'icon' => 'bi bi-tools',
                'updated_at' => now(),
            ]);
        echo "Updated {$updatedMenu} top-level Services menu item(s) to Tools.\n";
    }

    echo "=== Database Deploy Updates Completed Successfully ===\n";
} catch (\Throwable $e) {
    echo "Note / Error in deploy_updates: " . $e->getMessage() . "\n";
}
