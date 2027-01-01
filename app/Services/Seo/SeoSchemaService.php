<?php

namespace App\Services\Seo;

use App\Models\Post;
use App\Models\Setting;

class SeoSchemaService
{
    /**
     * Generate complete Schema.org JSON-LD scripts for a post
     */
    public static function generate(Post $post): string
    {
        $siteName = Setting::get('site_name', 'Shrawan Effects');
        $siteLogo = Setting::getLogoUrl() ?? asset('storage/default.jpg');
        $seo = $post->seo_data;

        $schemaType = $seo->schema_type ?: ($post->schema_type ?: 'BlogPosting');
        $postUrl = preg_replace('/^http:/i', 'https:', route('blog.show', $post->slug));
        $imageUrl = preg_replace('/^http:/i', 'https:', $post->image_url);
        $imgDim = $post->image_dimensions;

        $authorName = $post->author ? $post->author->name : 'Editorial Staff';
        $authorUrl = $post->author ? preg_replace('/^http:/i', 'https:', route('blog.author', $post->author->id)) : preg_replace('/^http:/i', 'https:', route('home'));
        $authorSameAs = array_values(array_filter([
            Setting::get('twitter_url'),
            Setting::get('linkedin_url'),
            Setting::get('github_url'),
        ]));

        $authorNode = [
            '@type' => 'Person',
            '@id' => $authorUrl . '#author',
            'name' => $authorName,
            'url' => $authorUrl,
        ];
        if ($post->author && !empty($post->author->bio)) {
            $authorNode['description'] = trim(strip_tags($post->author->bio));
        }
        if ($post->author && !empty($post->author->avatar_url)) {
            $authorNode['image'] = preg_replace('/^http:/i', 'https:', $post->author->avatar_url);
        }
        if (!empty($authorSameAs)) {
            $authorNode['sameAs'] = $authorSameAs;
        }

        // Table of Contents / Table of Index parts (WebPageElements + ItemList)
        $tocItems = $post->enable_toc ? $post->table_of_contents : [];
        $hasPart = [];
        $tocListItems = [];
        $tocPos = 1;
        foreach ($tocItems as $item) {
            $sectionUrl = $postUrl . '#' . $item['id'];
            $hasPart[] = [
                '@type' => 'WebPageElement',
                'name' => $item['title'],
                'url' => $sectionUrl,
            ];
            $tocListItems[] = [
                '@type' => 'ListItem',
                'position' => $tocPos++,
                'name' => $item['title'],
                'url' => $sectionUrl,
            ];
        }

        // 1. WebPage + AIO Speakable node
        $webPageNode = [
            '@type' => 'WebPage',
            '@id' => $postUrl . '#webpage',
            'url' => $postUrl,
            'name' => $seo->effective_title,
            'description' => $seo->effective_description,
            'inLanguage' => 'en-US',
            'isAccessibleForFree' => true,
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                '@id' => $postUrl . '#primaryimage',
                'url' => $imageUrl,
                'width' => $imgDim['width'] ?? 1200,
                'height' => $imgDim['height'] ?? 675,
            ],
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', '.post-content > p:first-of-type', '.post-content h2', '#articleFaqs'],
            ],
        ];
        if (!empty($hasPart)) {
            $webPageNode['hasPart'] = $hasPart;
        }

        // 2. Main Article Schema (Article / BlogPosting / TechArticle / NewsArticle / AIO signals)
        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => $schemaType,
            '@id' => $postUrl . '#article',
            'mainEntityOfPage' => $webPageNode,
            'headline' => $seo->effective_title,
            'description' => $seo->effective_description,
            'inLanguage' => 'en-US',
            'isAccessibleForFree' => true,
            'image' => [
                '@type' => 'ImageObject',
                'url' => $imageUrl,
                'width' => $imgDim['width'] ?? 1200,
                'height' => $imgDim['height'] ?? 675,
            ],
            'thumbnailUrl' => $imageUrl,
            'datePublished' => $post->published_at ? $post->published_at->toIso8601String() : $post->created_at->toIso8601String(),
            'dateModified' => $post->updated_at ? $post->updated_at->toIso8601String() : $post->created_at->toIso8601String(),
            'author' => $authorNode,
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => preg_replace('/^http:/i', 'https:', $siteLogo),
                ],
            ],
            'articleSection' => $post->category ? $post->category->name : 'General',
            'wordCount' => str_word_count(strip_tags($post->content ?? '')),
            'timeRequired' => 'PT' . ($post->reading_time ?: 1) . 'M',
            'speakable' => [
                '@type' => 'SpeakableSpecification',
                'cssSelector' => ['h1', '.post-content > p:first-of-type', '.post-content h2', '#articleFaqs'],
            ],
        ];

        $aboutEntities = [];
        if ($post->category) {
            $aboutEntities[] = ['@type' => 'Thing', 'name' => $post->category->name];
        }
        $tagNames = $post->tags ? $post->tags->pluck('name')->filter()->values()->all() : [];
        $keywordsList = array_values(array_unique(array_filter(array_merge([$seo->primary_keyword], $tagNames))));
        if (!empty($keywordsList)) {
            $articleSchema['keywords'] = implode(', ', $keywordsList);
            foreach (array_slice($keywordsList, 0, 5) as $kw) {
                $aboutEntities[] = ['@type' => 'Thing', 'name' => $kw];
            }
        }
        if (!empty($aboutEntities)) {
            $articleSchema['about'] = $aboutEntities;
        }

        $scripts = '<script type="application/ld+json">' . "\n" . json_encode($articleSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';

        // 3. BreadcrumbList Schema
        $breadcrumbElements = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => preg_replace('/^http:/i', 'https:', rtrim(route('home'), '/') . '/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Articles',
                'item' => preg_replace('/^http:/i', 'https:', route('blog.index')),
            ],
        ];

        $pos = 3;
        if ($post->category) {
            $breadcrumbElements[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $post->category->name,
                'item' => preg_replace('/^http:/i', 'https:', route('blog.category', $post->category->slug)),
            ];
        }

        $breadcrumbElements[] = [
            '@type' => 'ListItem',
            'position' => $pos,
            'name' => $post->title,
            'item' => $postUrl,
        ];

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbElements,
        ];

        $scripts .= "\n" . '<script type="application/ld+json">' . "\n" . json_encode($breadcrumbSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';

        // 4. Table of Contents ItemList Schema
        if (!empty($tocListItems)) {
            $tocSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                '@id' => $postUrl . '#toc',
                'name' => 'Table of Contents',
                'numberOfItems' => count($tocListItems),
                'itemListElement' => $tocListItems,
            ];
            $scripts .= "\n" . '<script type="application/ld+json">' . "\n" . json_encode($tocSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
        }

        // 3. Optional FAQPage Schema if article has FAQs
        if (!empty($post->faqs) && is_array($post->faqs)) {
            $validFaqs = array_filter($post->faqs, function ($item) {
                return !empty($item['question']) && !empty($item['answer']);
            });

            if (count($validFaqs) > 0) {
                $faqEntities = [];
                foreach ($validFaqs as $faq) {
                    $faqEntities[] = [
                        '@type' => 'Question',
                        'name' => $faq['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq['answer'],
                        ],
                    ];
                }

                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqEntities,
                ];

                $scripts .= "\n" . '<script type="application/ld+json">' . "\n" . json_encode($faqSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
            }
        }

        return $scripts;
    }

    /**
     * Generate complete Schema.org JSON-LD Knowledge Graph for Homepage & Agentic AI Crawlers
     */
    public static function generateHomepageSchema(): string
    {
        $siteName = Setting::get('site_name', 'Shrawan Effects');
        $siteLogo = Setting::getLogoUrl() ?? asset('storage/default.jpg');
        $siteUrl = rtrim(config('app.url', url('/')), '/');
        $twitterUrl = Setting::get('twitter_url', 'https://twitter.com');
        $githubUrl = Setting::get('github_url', 'https://github.com');
        $linkedinUrl = Setting::get('linkedin_url', 'https://linkedin.com');
        $contactEmail = Setting::get('contact_email', 'shrawaneffects@gmail.com');

        $sameAs = array_values(array_filter([
            $twitterUrl,
            $githubUrl,
            $linkedinUrl,
        ]));

        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'WebSite',
                    '@id' => $siteUrl . '/#website',
                    'url' => $siteUrl . '/',
                    'name' => $siteName,
                    'alternateName' => 'Shrawan Effects Tech & AI Innovations',
                    'description' => 'Cutting-edge fullstack web development, Laravel 12 & React architecture, AI automation solutions, and expert technology insights.',
                    'inLanguage' => 'en-US',
                    'publisher' => [
                        '@id' => $siteUrl . '/#organization',
                    ],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => [
                            '@type' => 'EntryPoint',
                            'urlTemplate' => $siteUrl . '/blog?search={search_term_string}',
                        ],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
                [
                    '@type' => 'Organization',
                    '@id' => $siteUrl . '/#organization',
                    'name' => $siteName,
                    'url' => $siteUrl . '/',
                    'logo' => [
                        '@type' => 'ImageObject',
                        '@id' => $siteUrl . '/#logo',
                        'url' => $siteLogo,
                        'caption' => $siteName,
                    ],
                    'image' => [
                        '@id' => $siteUrl . '/#logo',
                    ],
                    'description' => 'A premier fullstack software engineering and AI automation platform delivering modern web architectures, OpenSEO intelligence, and enterprise technology publications.',
                    'email' => $contactEmail,
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => 'House No. 1049, Jeevan Nagar, Gounchhi',
                        'addressLocality' => 'Faridabad',
                        'addressRegion' => 'Haryana',
                        'postalCode' => '121004',
                        'addressCountry' => 'IN',
                    ],
                    'sameAs' => $sameAs,
                ],
                [
                    '@type' => 'ProfessionalService',
                    '@id' => $siteUrl . '/#service',
                    'name' => $siteName . ' Development & AI Solutions',
                    'url' => $siteUrl . '/',
                    'parentOrganization' => [
                        '@id' => $siteUrl . '/#organization',
                    ],
                    'priceRange' => '$$',
                    'areaServed' => 'Worldwide',
                    'knowsAbout' => [
                        'Fullstack Web Development',
                        'Laravel 12 Architecture',
                        'React & Vue Frontend Engineering',
                        'Artificial Intelligence & Agentic Workflows',
                        'Technical SEO & OpenSEO Suite',
                        'REST & GraphQL APIs',
                        'Performance Optimization & Core Web Vitals',
                    ],
                ],
            ],
        ];

        return '<script type="application/ld+json">' . "\n" . json_encode($graph, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
    }

    /**
     * Reusable BreadcrumbList Schema generator
     */
    public static function generateBreadcrumbSchema(array $items): string
    {
        if (empty($items)) {
            return '';
        }

        $elements = [];
        $pos = 1;
        foreach ($items as $item) {
            if (empty($item['name']) || empty($item['url'])) {
                continue;
            }
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $item['name'],
                'item' => preg_replace('/^http:/i', 'https:', $item['url']),
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];

        return '<script type="application/ld+json">' . "\n" . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
    }

    /**
     * CollectionPage + BreadcrumbList Schema for archives (Blog, Category, Tag, Author)
     */
    public static function generateCollectionSchema(string $name, string $description, string $url, $posts, array $breadcrumbs = []): string
    {
        $siteUrl = rtrim(preg_replace('/^http:/i', 'https:', config('app.url', url('/'))), '/');
        $cleanUrl = preg_replace('/^http:/i', 'https:', $url);

        $itemList = [];
        $pos = 1;
        foreach ($posts as $p) {
            $itemList[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'url' => preg_replace('/^http:/i', 'https:', route('blog.show', $p->slug)),
                'name' => $p->title,
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => strip_tags($description),
            'url' => $cleanUrl,
            'inLanguage' => 'en-US',
            'isPartOf' => ['@id' => $siteUrl . '/#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => $itemList,
            ],
        ];

        $out = '<script type="application/ld+json">' . "\n" . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
        if (!empty($breadcrumbs)) {
            $out .= "\n" . self::generateBreadcrumbSchema($breadcrumbs);
        }
        return $out;
    }

    /**
     * FAQPage JSON-LD Schema generator
     */
    public static function generateFaqSchema(array $faqs): string
    {
        $entities = [];
        foreach ($faqs as $faq) {
            if (!empty($faq['question']) && !empty($faq['answer'])) {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => trim(strip_tags($faq['question'])),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => trim(strip_tags($faq['answer'])),
                    ],
                ];
            }
        }

        if (empty($entities)) {
            return '';
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];

        return '<script type="application/ld+json">' . "\n" . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
    }

    /**
     * WebPage / WebApplication / Service + Breadcrumb Schema generator
     */
    public static function generatePageSchema(string $pageType, string $name, string $description, string $url, array $breadcrumbs = []): string
    {
        $siteUrl = rtrim(preg_replace('/^http:/i', 'https:', config('app.url', url('/'))), '/');
        $cleanUrl = preg_replace('/^http:/i', 'https:', $url);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $pageType,
            'name' => $name,
            'description' => strip_tags($description),
            'url' => $cleanUrl,
            'inLanguage' => 'en-US',
            'isPartOf' => ['@id' => $siteUrl . '/#website'],
            'publisher' => ['@id' => $siteUrl . '/#organization'],
        ];

        if ($pageType === 'WebApplication') {
            $schema['applicationCategory'] = 'UtilitiesApplication';
            $schema['operatingSystem'] = 'Any';
        }

        $out = '<script type="application/ld+json">' . "\n" . json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n" . '</script>';
        if (!empty($breadcrumbs)) {
            $out .= "\n" . self::generateBreadcrumbSchema($breadcrumbs);
        }
        return $out;
    }
}
