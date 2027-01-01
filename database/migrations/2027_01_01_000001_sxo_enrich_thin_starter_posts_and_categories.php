<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $starterUpdates = [
            'laravel-13-update-now-with-ai' => [
                'meta_title' => 'AI-Assisted Workflows in Modern Laravel Applications | Shrawan Effects',
                'meta_description' => 'Learn how to integrate structured AI workflows, job queues, clean service boundaries, and predictable validation into modern Laravel applications.',
                'excerpt' => 'A practical overview of designing reliable AI-assisted features inside modern Laravel applications using clean service layers, queues, and strict output validation.',
                'content' => <<<'HTML'
<p>Integrating AI capabilities into modern Laravel backends requires more than calling an external model endpoint from a controller. Production reliability comes from keeping prompts modular, validating outputs strictly, and isolating slow API calls onto asynchronous queue workers.</p>

<h2>Architectural Principles for AI Features in Laravel</h2>
<p>Rather than scattering HTTP calls across controllers, wrap model interactions inside dedicated service classes under <code>app/Services</code>. This follows the same clean separation covered in our guide on <a href="/blog/getting-started-with-laravel-12-modern-architecture">Laravel 12 modern architecture</a>.</p>

<h3>Asynchronous Queues and Rate Limiting</h3>
<p>Because language-model APIs can take several seconds to respond, dispatch heavy classification, summarization, or enrichment tasks onto Laravel queue jobs with exponential backoff and explicit timeouts. Keeping web requests responsive directly protects server responsiveness and user experience.</p>

<h3>Input Validation and Security Boundaries</h3>
<p>Treat all generated outputs and third-party payloads as untrusted data. Combine Laravel Form Requests, parameterized Eloquent queries, and output escaping alongside our <a href="/blog/10-essential-security-practices-backend-development">essential backend security practices</a> to prevent injection and credential leaks.</p>

<h2>Next Steps for Deployment and Observability</h2>
<p>Before shipping AI-enabled routes to production, package workers cleanly using our <a href="/blog/containerizing-laravel-with-docker-and-nginx">Laravel Docker and Nginx deployment guide</a> and audit crawlable frontend routes with the <a href="/shrawanoz-audit-seo">SHRAWANOZ AUDIT SEO tool</a>.</p>
HTML,
            ],
            'how-to-build-an-impactful-tech-portfolio' => [
                'meta_title' => 'How to Build an Impactful Tech Portfolio for Software Engineers',
                'meta_description' => 'Structure your developer portfolio with concrete project case studies, clean UX, live demos, and strong technical SEO fundamentals.',
                'excerpt' => 'Build an engineering portfolio that highlights real architecture decisions, clear problem framing, accessible UI, and verifiable work samples.',
                'content' => <<<'HTML'
<p>An impactful software engineering portfolio proves how you think through constraints rather than merely listing frameworks. Hiring managers and clients typically spend less than a minute scanning the landing fold before deciding whether to inspect a repository or reach out.</p>

<h2>Lead With Real Architecture Case Studies</h2>
<p>Pick three to four representative projects and explain the core problem, system design tradeoffs, database schema choices, and how you tested edge cases. Link directly to clean READMEs and working demos whenever possible.</p>

<h3>Prioritize Accessible UI and Clean Typography</h3>
<p>Your portfolio itself is a frontend work sample. Use semantic HTML landmarks, readable typography, keyboard-accessible controls, and responsive grids following <a href="/blog/mastering-modern-web-ui-with-bootstrap-5">modern Bootstrap 5 UI best practices</a>.</p>

<h2>Connect Technical Writing and Deployment Skill</h2>
<p>Pairing project write-ups with focused technical guides—such as <a href="/blog/getting-started-with-laravel-12-modern-architecture">Laravel backend architecture</a> or <a href="/blog/containerizing-laravel-with-docker-and-nginx">containerized Docker workflows</a>—demonstrates depth and helps recruiters evaluate communication clarity.</p>

<h3>Optimize Discoverability and Contact Paths</h3>
<p>Ensure every portfolio page includes unique meta descriptions, descriptive headings, clean canonical URLs, and a straightforward <a href="/contact">contact workflow</a> so opportunities convert cleanly.</p>
HTML,
            ],
            'containerizing-laravel-with-docker-and-nginx' => [
                'meta_title' => 'Containerizing Laravel with Docker and Nginx: Production Checklist',
                'meta_description' => 'Step-by-step guide to running Laravel PHP-FPM, Nginx, queues, and environment configuration cleanly inside Docker containers.',
                'excerpt' => 'Learn how to separate PHP-FPM and Nginx containers for Laravel applications while keeping builds reproducible, cached, and secure.',
                'content' => <<<'HTML'
<p>Running Laravel inside Docker eliminates environment drift between local development, staging, and production hosts. Separating the application runtime (PHP-FPM) from the web server (Nginx) keeps each container focused and easy to scale.</p>

<h2>Core Multi-Container Topology</h2>
<p>A practical Laravel Docker stack separates concerns into dedicated services managed via <code>compose.yaml</code>:</p>
<ul>
  <li><strong>app (PHP-FPM):</strong> Executes PHP application logic, Composer dependencies, and Artisan commands.</li>
  <li><strong>web (Nginx):</strong> Serves static files under <code>public/</code> directly and proxies PHP requests over FastCGI to PHP-FPM.</li>
  <li><strong>worker:</strong> Runs <code>php artisan queue:work</code> so background jobs do not block HTTP workers.</li>
  <li><strong>db &amp; cache:</strong> Dedicated database and Redis services with persistent volumes.</li>
</ul>

<h2>Production Build and Security Hygiene</h2>
<p>Never bake live <code>.env</code> secrets or debug mode into container images. Review our <a href="/blog/10-essential-security-practices-backend-development">backend security checklist</a> and warm Blade, config, and route caches during startup inside your <a href="/blog/getting-started-with-laravel-12-modern-architecture">Laravel architecture workflow</a>.</p>

<h3>Verify Routing and Sitemaps After Deployment</h3>
<p>Once Nginx proxies live traffic cleanly over HTTPS, verify 301 canonical redirects, static asset headers, and XML sitemaps using the <a href="/tools/sitemap-generator">XML Sitemap Generator</a> and <a href="/shrawanoz-audit-seo">SHRAWANOZ AUDIT SEO crawler</a>.</p>
HTML,
            ],
            '10-essential-security-practices-backend-development' => [
                'meta_title' => '10 Essential Security Practices for Backend Development | Shrawan Effects',
                'meta_description' => 'Practical backend security fundamentals covering CSRF protection, strict validation, parameterized queries, least privilege, and security headers.',
                'excerpt' => 'Protect web backends against common vulnerabilities using strict input validation, ORM parameterization, CSRF tokens, security headers, and dependency hygiene.',
                'content' => <<<'HTML'
<p>Strong backend security is built into everyday architectural habits rather than bolted on before launch. Whether you build REST APIs or server-rendered Laravel platforms, consistent defaults dramatically reduce common attack surfaces.</p>

<h2>Core Request &amp; Data Protection Controls</h2>
<ol>
  <li><strong>Validate Every Request Payload:</strong> Enforce strict types, lengths, and allow-lists at controller boundaries with Form Requests before business logic runs.</li>
  <li><strong>Use Parameterized Queries:</strong> Rely on ORM query bindings instead of concatenating user input into raw SQL.</li>
  <li><strong>Protect State-Changing Forms with CSRF Tokens:</strong> Keep CSRF verification active on session-authenticated routes and forms.</li>
  <li><strong>Harden Password Hashing &amp; Sessions:</strong> Store passwords using strong one-way hashing (bcrypt/Argon2) and enforce <code>HttpOnly</code>, <code>Secure</code>, and <code>SameSite</code> cookie flags.</li>
  <li><strong>Enforce Role &amp; Ownership Authorization:</strong> Verify policies on every resource read/write rather than relying only on hidden UI links.</li>
</ol>

<h2>Infrastructure, Headers &amp; Secret Management</h2>
<ol start="6">
  <li><strong>Keep Secrets Out of Git:</strong> Store API credentials strictly in server environment variables, never committed code.</li>
  <li><strong>Send Security Headers:</strong> Include <code>X-Content-Type-Options: nosniff</code>, <code>X-Frame-Options</code>, <code>Referrer-Policy</code>, and HTTPS HSTS headers.</li>
  <li><strong>Rate-Limit Auth &amp; Public Endpoints:</strong> Apply throttling on login, OTP, contact, and search endpoints to block brute-force bursts.</li>
  <li><strong>Restrict File Uploads Safely:</strong> Validate MIME types, enforce size caps, and store user uploads outside executable PHP paths.</li>
  <li><strong>Audit Dependencies &amp; Logs:</strong> Keep runtime packages patched and log authentication/permission failures without recording secrets.</li>
</ol>

<p>Pair these controls with clean <a href="/blog/getting-started-with-laravel-12-modern-architecture">Laravel 12 service architecture</a> and reproducible <a href="/blog/containerizing-laravel-with-docker-and-nginx">Docker + Nginx container setups</a>.</p>
HTML,
            ],
            'the-rise-of-autonomous-ai-agents' => [
                'meta_title' => 'Designing Practical Autonomous AI Agents for Engineering Workflows',
                'meta_description' => 'Understand tool-calling loops, memory boundaries, human-in-the-loop guardrails, and predictable architectures for AI agents.',
                'excerpt' => 'How modern software teams structure autonomous AI agents with explicit tool schemas, bounded permissions, and deterministic verification steps.',
                'content' => <<<'HTML'
<p>Autonomous AI agents move beyond single-turn prompt responses by combining language models with structured tool calls, execution state, and iterative verification. Instead of treating an agent as an opaque black box, reliable systems enforce clear architectural boundaries.</p>

<h2>Core Components of an Agentic Loop</h2>
<h3>Structured Tool Contracts</h3>
<p>Each capability exposed to an agent—database lookup, HTTP check, or code edit—should use strongly typed input schemas and clear error messages so failures trigger recovery rather than silent corruption.</p>

<h3>Scoped State &amp; Human-in-the-Loop Checkpoints</h3>
<p>High-impact operations such as database migrations, billing actions, or production deployments benefit from explicit approval checkpoints, audit logs, and least-privilege credentials aligned with <a href="/blog/10-essential-security-practices-backend-development">backend security standards</a>.</p>

<h2>Integrating Agents With Backend Services</h2>
<p>In web applications, combine queue-driven execution from <a href="/blog/laravel-13-update-now-with-ai">AI-assisted Laravel workflows</a> with <a href="/blog/getting-started-with-laravel-12-modern-architecture">modular Laravel service layers</a> so automated jobs stay observable and recoverable.</p>
HTML,
            ],
            'mastering-modern-web-ui-with-bootstrap-5' => [
                'meta_title' => 'Mastering Modern Web UI with Bootstrap 5.3 and CSS Theme Tokens',
                'meta_description' => 'Build clean Light & Dark Bento interfaces with Bootstrap 5.3 CSS variables, responsive grids, accessible contrast, and smooth UX.',
                'excerpt' => 'Use Bootstrap 5.3 CSS custom properties, semantic color tokens, responsive Bento layouts, and keyboard focus styling to ship clean modern UIs.',
                'content' => <<<'HTML'
<p>Modern Bootstrap 5.3 enables cohesive Light and Dark interfaces using native <code>data-bs-theme</code> CSS custom properties instead of brittle CSS overrides or duplicated stylesheets.</p>

<h2>Structuring Light &amp; Dark Theme Tokens</h2>
<p>Define core brand surfaces, text contrast pairs, borders, and focus outlines inside root custom properties. Keeping contrast ratios accessible across cards, badges, tables, and form inputs ensures readability in both lighting modes without layout flicker.</p>

<h3>Clean Bento Grids Without Horizontal Overflow</h3>
<p>Pair CSS Grid auto-spanning classes with constrained containers, explicit image <code>width</code> and <code>height</code> attributes, and accessible spacing so pages achieve near-zero Cumulative Layout Shift across desktop and mobile viewports.</p>

<h2>Combining Clean UI With Technical SXO</h2>
<p>Fast visual hierarchy complements backend stability. Explore how UI craftsmanship pairs with <a href="/blog/how-to-build-an-impactful-tech-portfolio">developer portfolios</a>, <a href="/blog/getting-started-with-laravel-12-modern-architecture">Laravel templating</a>, and free <a href="/tools">developer &amp; SEO tools</a>.</p>
HTML,
            ],
            'getting-started-with-laravel-12-modern-architecture' => [
                'meta_title' => 'Getting Started with Laravel 12: Modern Architecture and Key Patterns',
                'meta_description' => 'Learn Laravel 12 streamlined bootstrap architecture, thin controllers, dedicated Services, typed casts, and SEO-friendly Blade rendering.',
                'excerpt' => 'Organize Laravel 12 applications with thin controllers, reusable Service classes, clean Eloquent casts, and modular Blade layouts.',
                'content' => <<<'HTML'
<p>Laravel 12 streamlines application structure with leaner configuration defaults, strong PHP typing, and expressive request lifecycles. Keeping codebases maintainable as traffic grows relies on putting responsibilities in the right layer from day one.</p>

<h2>Streamlined Project Structure</h2>
<h3>Thin Controllers &amp; Form Request Validation</h3>
<p>Controllers should coordinate HTTP input validation, delegate domain logic, and return views or JSON responses. Moving validation rules into dedicated Form Requests keeps endpoints readable and consistent.</p>

<h3>Dedicated Service &amp; Query Scopes</h3>
<p>Encapsulate reusable business workflows—such as structured Schema.org generation, sitemap building, or external DNS lookups—inside clean classes under <code>app/Services</code>, and extract shared filtering rules into Eloquent scopes.</p>

<h2>Security, Containers &amp; Production Readiness</h2>
<p>Strengthen your Laravel 12 foundation by pairing modular architecture with <a href="/blog/10-essential-security-practices-backend-development">10 essential backend security practices</a>, <a href="/blog/containerizing-laravel-with-docker-and-nginx">Docker + Nginx containerization</a>, and <a href="/blog/mastering-modern-web-ui-with-bootstrap-5">Bootstrap 5.3 UI theming</a>.</p>
HTML,
            ],
        ];

        foreach ($starterUpdates as $slug => $data) {
            $post = DB::table('posts')->where('slug', $slug)->first();
            if (!$post) {
                continue;
            }
            $currentWc = str_word_count(strip_tags($post->content ?? ''));
            if ($currentWc < 260) {
                $newContent = trim($data['content']);
                DB::table('posts')->where('id', $post->id)->update([
                    'content' => $newContent,
                    'excerpt' => $data['excerpt'],
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'reading_time' => max(2, (int) ceil(str_word_count(strip_tags($newContent)) / 200)),
                    'updated_at' => now(),
                ]);

                $existingSeo = DB::table('post_seo')->where('post_id', $post->id)->first();
                if ($existingSeo) {
                    DB::table('post_seo')->where('id', $existingSeo->id)->update([
                        'seo_title' => !empty($existingSeo->seo_title) && strlen($existingSeo->seo_title) >= 40 ? $existingSeo->seo_title : $data['meta_title'],
                        'meta_description' => !empty($existingSeo->meta_description) && strlen($existingSeo->meta_description) >= 110 ? $existingSeo->meta_description : $data['meta_description'],
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        $categoryDescriptions = [
            'samsung' => 'Latest Samsung Galaxy smartphones, One UI software updates, processor benchmarks, camera specs, and release timelines.',
            'gaming' => 'Console and PC gaming news, next-gen hardware comparisons, performance modes, compatibility breakdowns, and launch updates.',
            'digital-marketing' => 'Actionable technical SEO strategies, Core Web Vitals optimization, sitemap architecture, and organic search growth guides.',
            'apple' => 'Apple iPhone hardware reports, iOS feature breakdowns, iCloud service updates, and silicon performance insights.',
            'oppo-mobiles' => 'Upcoming OPPO Reno and flagship smartphone specifications, ColorOS updates, camera hardware, and pricing insights.',
        ];

        foreach ($categoryDescriptions as $catSlug => $desc) {
            $cat = DB::table('categories')->where('slug', $catSlug)->first();
            if ($cat && strlen(trim((string) $cat->description)) < 20) {
                DB::table('categories')->where('id', $cat->id)->update([
                    'description' => $desc,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Guarded content enrichment migration intentionally does not destroy updated articles.
    }
};
