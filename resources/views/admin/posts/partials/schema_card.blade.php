@php
    $schemaPost = isset($post) ? $post : null;
    $schemaTypeVal = old('schema_type', $schemaPost->schema_type ?? 'BlogPosting');
    $customSchemaVal = old('custom_schema', $schemaPost->custom_schema ?? '');
    $authorNameVal = $schemaPost && $schemaPost->author ? $schemaPost->author->name : (auth()->user()->name ?? 'Shrawan Choudhary');
    $authorUrlVal = $schemaPost && $schemaPost->author ? route('blog.author', $schemaPost->author->id) : (auth()->check() ? route('blog.author', auth()->id()) : url('/'));
    $authorBioVal = $schemaPost && $schemaPost->author && $schemaPost->author->bio ? $schemaPost->author->bio : (auth()->user()->bio ?? '');
    $authorAvatarVal = $schemaPost && $schemaPost->author ? $schemaPost->author->avatar_url : (auth()->check() ? auth()->user()->avatar_url : asset('storage/default.jpg'));
    $siteNameVal = \App\Models\Setting::get('site_name', 'Shrawan Effects');
    $siteLogoVal = \App\Models\Setting::getLogoUrl() ?? asset('storage/default.jpg');
    $publishedIsoVal = ($schemaPost && $schemaPost->published_at) ? \Carbon\Carbon::parse($schemaPost->published_at)->toIso8601String() : now()->toIso8601String();
    $modifiedIsoVal = ($schemaPost && $schemaPost->updated_at) ? \Carbon\Carbon::parse($schemaPost->updated_at)->toIso8601String() : now()->toIso8601String();
    $schemaStaticMeta = [
        'siteUrl' => preg_replace('/^http:/i', 'https:', rtrim(url('/'), '/')),
        'siteName' => $siteNameVal,
        'siteLogo' => preg_replace('/^http:/i', 'https:', $siteLogoVal),
        'blogBase' => preg_replace('/^http:/i', 'https:', url('/blog')),
        'catBase' => preg_replace('/^http:/i', 'https:', url('/category')),
        'authorName' => $authorNameVal,
        'authorUrl' => preg_replace('/^http:/i', 'https:', $authorUrlVal),
        'authorBio' => trim(strip_tags((string) $authorBioVal)),
        'authorAvatar' => preg_replace('/^http:/i', 'https:', $authorAvatarVal),
        'datePublished' => $publishedIsoVal,
        'dateModified' => $modifiedIsoVal,
    ];
@endphp

<!-- Schema.org Structured Data Card -->
<div class="card border-0 shadow-sm p-4 rounded-4 bg-body mb-4" id="autoSchemaCard">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                <i class="bi bi-diagram-3-fill me-2 text-primary"></i> Schema.org Structured Data (Auto &amp; AIO)
            </h5>
            <p class="text-body-secondary small mb-0">
                Automatically stays synced with Article, BreadcrumbList, Author, Table of Contents (Index), FAQs, Featured Image, and AIO Speakable signals.
            </p>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="autoSyncSchemaToggle" {{ empty($customSchemaVal) || str_contains($customSchemaVal, '"@graph"') ? 'checked' : '' }}>
                <label class="form-check-label fw-semibold small" for="autoSyncSchemaToggle">Auto-Update Schema</label>
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="btnRegenerateSchema">
                <i class="bi bi-arrow-repeat me-1"></i> Regenerate
            </button>
        </div>
    </div>

    <!-- Live Schema Coverage Badges -->
    <div class="d-flex flex-wrap gap-2 mb-3" id="schemaEntityBadges">
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaArticle"><i class="bi bi-check-circle-fill me-1"></i> Article</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaBreadcrumb"><i class="bi bi-check-circle-fill me-1"></i> Breadcrumb</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaAuthor"><i class="bi bi-check-circle-fill me-1"></i> Author ({{ $authorNameVal }})</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaImage"><i class="bi bi-image me-1"></i> Featured Image</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaToc"><i class="bi bi-list-nested me-1"></i> Table of Index (0)</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaFaqs"><i class="bi bi-question-circle me-1"></i> FAQs (0)</span>
        <span class="badge bg-primary-subtle text-primary border rounded-pill px-3 py-1" id="badgeSchemaAio"><i class="bi bi-stars me-1"></i> AIO / Speakable</span>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Schema Type</label>
        <select name="schema_type" id="schemaTypeSelect" class="form-select rounded-pill">
            <option value="BlogPosting" {{ $schemaTypeVal === 'BlogPosting' ? 'selected' : '' }}>BlogPosting (Standard blog post)</option>
            <option value="Article" {{ $schemaTypeVal === 'Article' ? 'selected' : '' }}>Article (General news or technical article)</option>
            <option value="TechArticle" {{ $schemaTypeVal === 'TechArticle' ? 'selected' : '' }}>TechArticle (Developer tutorials, API guides)</option>
            <option value="NewsArticle" {{ $schemaTypeVal === 'NewsArticle' ? 'selected' : '' }}>NewsArticle (Time-sensitive news)</option>
            <option value="HowTo" {{ $schemaTypeVal === 'HowTo' ? 'selected' : '' }}>HowTo (Step-by-step guides)</option>
            <option value="FAQPage" {{ $schemaTypeVal === 'FAQPage' ? 'selected' : '' }}>FAQPage (Question &amp; Answer pages)</option>
        </select>
    </div>

    <div class="mb-0">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <label class="form-label fw-semibold mb-0">Live JSON-LD Structured Data (@graph)</label>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="insertFaqTemplate()">+ FAQ Snippet</button>
                <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="insertHowToTemplate()">+ HowTo Snippet</button>
            </div>
        </div>
        <textarea name="custom_schema" id="customSchemaTextarea" class="form-control font-monospace rounded-3" rows="10" placeholder="// Auto-generated JSON-LD Schema appears here...">{{ $customSchemaVal }}</textarea>
        <span class="text-muted small d-block mt-1">Updates live when Title, Slug, Featured Image, Category, TOC headings, FAQs, or Keywords change.</span>
    </div>
</div>

<script>
window.SCHEMA_STATIC_META = {!! json_encode($schemaStaticMeta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!};

window.buildFullArticleSchemaGraph = function () {
    const m = window.SCHEMA_STATIC_META;
    const title = (document.getElementById('postMetaTitle')?.value.trim()) || (document.getElementById('postTitle')?.value.trim()) || 'Untitled Article';
    const headline = document.getElementById('postTitle')?.value.trim() || title;
    const desc = (document.getElementById('postMetaDescription')?.value.trim()) || (document.querySelector('textarea[name="excerpt"]')?.value.trim()) || '';
    const slug = (document.getElementById('postSlug')?.value.trim()) || 'article-slug';
    const canonInput = document.getElementById('postCanonicalUrl')?.value.trim();
    const articleUrl = canonInput || (m.blogBase + '/' + slug);
    const schemaType = document.getElementById('schemaTypeSelect')?.value || 'BlogPosting';

    const catSelect = document.querySelector('select[name="category_id"]');
    const catOption = catSelect && catSelect.selectedIndex >= 0 ? catSelect.options[catSelect.selectedIndex] : null;
    const catName = (catOption && catOption.value) ? catOption.textContent.trim() : 'General';
    const catSlug = catName.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'general';

    const primaryKw = document.getElementById('seoPrimaryKeyword')?.value.trim() || '';
    const checkedTags = Array.from(document.querySelectorAll('input[name="tags[]"]:checked')).map(el => {
        const lbl = document.querySelector('label[for="' + el.id + '"]');
        return lbl ? lbl.textContent.trim() : '';
    }).filter(Boolean);
    const newTags = (document.querySelector('input[name="new_tags"]')?.value || '').split(',').map(s => s.trim()).filter(Boolean);
    const allKeywords = Array.from(new Set([primaryKw, ...checkedTags, ...newTags].filter(Boolean)));

    const rawFeaturedUrl = (typeof window.getActiveFeaturedImageUrl === 'function') ? window.getActiveFeaturedImageUrl() : '';
    const featuredUrl = (rawFeaturedUrl && !rawFeaturedUrl.startsWith('data:')) ? rawFeaturedUrl : (m.siteUrl + '/storage/posts/' + slug + '.jpg');
    const hasFeaturedThumb = Boolean(rawFeaturedUrl);

    // Editor content: wordCount + TOC headings
    let editorHtml = '';
    try {
        if (window.jQuery && $('#summernoteEditor').data('summernote')) {
            editorHtml = $('#summernoteEditor').summernote('code') || '';
        } else {
            editorHtml = document.getElementById('summernoteEditor')?.value || '';
        }
    } catch (e) {
        editorHtml = document.getElementById('summernoteEditor')?.value || '';
    }
    const tmp = document.createElement('div');
    tmp.innerHTML = editorHtml;
    const textOnly = (tmp.textContent || tmp.innerText || '').trim();
    const wordCount = textOnly ? textOnly.split(/\s+/).length : 0;
    const readMinutes = Math.max(1, Math.ceil(wordCount / 200));

    const enableToc = document.getElementById('enableTocCheck') ? document.getElementById('enableTocCheck').checked : true;
    const tocParts = [];
    const tocList = [];
    const usedIds = {};
    if (enableToc) {
        tmp.querySelectorAll('h2, h3').forEach(function (h) {
            const hText = (h.textContent || '').trim();
            if (!hText) return;
            let baseId = hText.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'heading';
            let id = baseId;
            let idx = 1;
            while (usedIds[id]) { id = baseId + '-' + (idx++); }
            usedIds[id] = true;
            const anchorUrl = articleUrl + '#' + id;
            tocParts.push({ '@type': 'WebPageElement', 'name': hText, 'url': anchorUrl });
            tocList.push({ '@type': 'ListItem', 'position': tocList.length + 1, 'name': hText, 'url': anchorUrl });
        });
    }

    // Collect FAQs from repeater
    const faqEntities = [];
    document.querySelectorAll('#faqsContainer .faq-item').forEach(function (row) {
        const q = row.querySelector('input[type="text"]')?.value.trim() || '';
        const a = row.querySelector('textarea')?.value.trim() || '';
        if (q && a) {
            faqEntities.push({
                '@type': 'Question',
                'name': q,
                'acceptedAnswer': { '@type': 'Answer', 'text': a }
            });
        }
    });

    // Update UI status badges
    const tocBadge = document.getElementById('badgeSchemaToc');
    const faqBadge = document.getElementById('badgeSchemaFaqs');
    const imgBadge = document.getElementById('badgeSchemaImage');
    if (tocBadge) tocBadge.innerHTML = '<i class="bi bi-list-nested me-1"></i> Table of Index (' + tocList.length + ')';
    if (faqBadge) faqBadge.innerHTML = '<i class="bi bi-question-circle me-1"></i> FAQs (' + faqEntities.length + ')';
    if (imgBadge) imgBadge.innerHTML = hasFeaturedThumb
        ? '<i class="bi bi-check-circle-fill me-1"></i> Featured Image'
        : '<i class="bi bi-image me-1"></i> Featured Image (Default)';

    const authorObj = {
        '@type': 'Person',
        '@id': m.authorUrl + '#author',
        'name': m.authorName,
        'url': m.authorUrl
    };
    if (m.authorBio) authorObj.description = m.authorBio;
    if (m.authorAvatar) authorObj.image = m.authorAvatar;

    const webPageNode = {
        '@type': 'WebPage',
        '@id': articleUrl + '#webpage',
        'url': articleUrl,
        'name': title,
        'description': desc,
        'inLanguage': 'en-US',
        'isAccessibleForFree': true,
        'primaryImageOfPage': {
            '@type': 'ImageObject',
            'url': featuredUrl
        },
        'speakable': {
            '@type': 'SpeakableSpecification',
            'cssSelector': ['h1', '.post-content > p:first-of-type', '.post-content h2', '#articleFaqs']
        }
    };
    if (tocParts.length > 0) {
        webPageNode.hasPart = tocParts;
    }

    const articleNode = {
        '@type': schemaType,
        '@id': articleUrl + '#article',
        'mainEntityOfPage': { '@id': articleUrl + '#webpage' },
        'headline': headline,
        'description': desc,
        'inLanguage': 'en-US',
        'isAccessibleForFree': true,
        'image': {
            '@type': 'ImageObject',
            'url': featuredUrl
        },
        'thumbnailUrl': featuredUrl,
        'datePublished': m.datePublished,
        'dateModified': new Date().toISOString(),
        'author': authorObj,
        'publisher': {
            '@type': 'Organization',
            'name': m.siteName,
            'logo': { '@type': 'ImageObject', 'url': m.siteLogo }
        },
        'articleSection': catName,
        'wordCount': wordCount,
        'timeRequired': 'PT' + readMinutes + 'M',
        'speakable': {
            '@type': 'SpeakableSpecification',
            'cssSelector': ['h1', '.post-content > p:first-of-type', '.post-content h2', '#articleFaqs']
        }
    };
    if (allKeywords.length > 0) {
        articleNode.keywords = allKeywords.join(', ');
        articleNode.about = allKeywords.slice(0, 5).map(k => ({ '@type': 'Thing', 'name': k }));
    }

    const breadcrumbNode = {
        '@type': 'BreadcrumbList',
        '@id': articleUrl + '#breadcrumb',
        'itemListElement': [
            { '@type': 'ListItem', 'position': 1, 'name': 'Home', 'item': m.siteUrl + '/' },
            { '@type': 'ListItem', 'position': 2, 'name': 'Articles', 'item': m.siteUrl + '/blog' },
            { '@type': 'ListItem', 'position': 3, 'name': catName, 'item': m.catBase + '/' + catSlug },
            { '@type': 'ListItem', 'position': 4, 'name': headline, 'item': articleUrl }
        ]
    };

    const graph = [webPageNode, articleNode, breadcrumbNode];

    if (tocList.length > 0) {
        graph.push({
            '@type': 'ItemList',
            '@id': articleUrl + '#toc',
            'name': 'Table of Contents',
            'numberOfItems': tocList.length,
            'itemListElement': tocList
        });
    }

    if (faqEntities.length > 0) {
        graph.push({
            '@type': 'FAQPage',
            '@id': articleUrl + '#faq',
            'mainEntity': faqEntities
        });
    }

    return {
        ['@' + 'context']: 'https://schema.org',
        '@graph': graph
    };
};

window.updateAutoSchema = function (force = false) {
    const toggle = document.getElementById('autoSyncSchemaToggle');
    const textarea = document.getElementById('customSchemaTextarea');
    if (!textarea) return;
    const graphObj = window.buildFullArticleSchemaGraph();
    if (force || (toggle && toggle.checked)) {
        textarea.value = JSON.stringify(graphObj, null, 2);
    }
};

document.addEventListener('DOMContentLoaded', function () {
    const textarea = document.getElementById('customSchemaTextarea');
    const toggle = document.getElementById('autoSyncSchemaToggle');
    const regenBtn = document.getElementById('btnRegenerateSchema');

    if (textarea && toggle) {
        textarea.addEventListener('input', function () {
            toggle.checked = false;
        });
    }
    if (regenBtn) {
        regenBtn.addEventListener('click', function () {
            if (toggle) toggle.checked = true;
            window.updateAutoSchema(true);
        });
    }
    if (toggle) {
        toggle.addEventListener('change', function () {
            if (toggle.checked) window.updateAutoSchema(true);
        });
    }

    // Watch all relevant inputs for automatic Schema refresh
    let schemaDebounce = null;
    const triggerSchemaUpdate = function () {
        clearTimeout(schemaDebounce);
        schemaDebounce = setTimeout(function () {
            window.updateAutoSchema(false);
        }, 180);
    };

    const watchIds = [
        'postTitle', 'postSlug', 'postMetaTitle', 'postMetaDescription',
        'postCanonicalUrl', 'seoTitleInput', 'seoDescInput', 'seoPrimaryKeyword',
        'schemaTypeSelect', 'enableTocCheck'
    ];
    watchIds.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', triggerSchemaUpdate);
            el.addEventListener('change', triggerSchemaUpdate);
        }
    });

    ['textarea[name="excerpt"]', 'select[name="category_id"]', 'input[name="image_url"]', 'input[name="featured_image"]', 'input[name="new_tags"]'].forEach(function (sel) {
        const el = document.querySelector(sel);
        if (el) {
            el.addEventListener('input', triggerSchemaUpdate);
            el.addEventListener('change', triggerSchemaUpdate);
        }
    });

    document.querySelectorAll('input[name="tags[]"]').forEach(function (cb) {
        cb.addEventListener('change', triggerSchemaUpdate);
    });

    const faqsContainer = document.getElementById('faqsContainer');
    if (faqsContainer) {
        faqsContainer.addEventListener('input', triggerSchemaUpdate);
        const obs = new MutationObserver(triggerSchemaUpdate);
        obs.observe(faqsContainer, { childList: true, subtree: true });
    }

    if (window.jQuery) {
        $('#summernoteEditor').on('summernote.change', triggerSchemaUpdate);
    }

    setTimeout(function () {
        window.updateAutoSchema(false);
    }, 650);
});
</script>
