(function () {
    'use strict';

    const cfg = window.SITEMAP_GEN_CONFIG || {};
    let currentRunId = cfg.activeRunId || null;
    let isRunning = false;
    let stopRequested = false;
    let activeFile = 'sitemap_index.xml';
    let currentPage = 1;

    const crawlForm = document.getElementById('smgCrawlForm');
    const listForm = document.getElementById('smgListForm');
    const targetUrlEl = document.getElementById('smgTargetUrl');
    const maxLinksEl = document.getElementById('smgMaxLinks');
    const splitLimitEl = document.getElementById('smgSplitLimit');
    const startBtn = document.getElementById('smgStartBtn');
    const stopBtn = document.getElementById('smgStopBtn');
    const listSubmitBtn = document.getElementById('smgListSubmitBtn');

    const urlListEl = document.getElementById('smgUrlList');
    const importFileEl = document.getElementById('smgImportFile');
    const importFileBtn = document.getElementById('smgImportFileBtn');
    const loadSampleBtn = document.getElementById('smgLoadSampleBtn');
    const listCountLabel = document.getElementById('smgListCountLabel');

    const progressBox = document.getElementById('smgProgressBox');
    const progressText = document.getElementById('smgProgressText');
    const progressCount = document.getElementById('smgProgressCount');
    const progressBar = document.getElementById('smgProgressBar');
    const alertBox = document.getElementById('smgAlertBox');

    const fileTabs = document.getElementById('smgFileTabs');
    const xmlPreview = document.getElementById('smgXmlPreview');
    const copyXmlBtn = document.getElementById('smgCopyXmlBtn');
    const downloadActiveXmlBtn = document.getElementById('smgDownloadActiveXmlBtn');
    const downloadZipBtn = document.getElementById('smgDownloadZipBtn');
    const downloadCombinedBtn = document.getElementById('smgDownloadCombinedBtn');
    const exportCsvBtn = document.getElementById('smgExportCsvBtn');

    const searchInput = document.getElementById('smgSearchInput');
    const typeFilter = document.getElementById('smgTypeFilter');
    const indexableFilter = document.getElementById('smgIndexableFilter');
    const itemsTbody = document.getElementById('smgItemsTbody');
    const paginationInfo = document.getElementById('smgPaginationInfo');
    const paginationBtns = document.getElementById('smgPaginationBtns');

    function showError(msg) {
        if (!alertBox) return;
        alertBox.textContent = msg;
        alertBox.classList.remove('d-none');
    }

    function clearError() {
        if (alertBox) alertBox.classList.add('d-none');
    }

    function selectedTypes() {
        const checked = [];
        document.querySelectorAll('.smg-type-checkbox:checked').forEach(cb => checked.push(cb.value));
        return checked;
    }

    function currentOptions() {
        return {
            architecture: document.getElementById('optArchitecture')?.value || 'modular',
            include_legacy_tags: !(document.getElementById('optGoogleCleanMode')?.checked ?? true),
            strict_indexable: document.getElementById('optStrictIndexable')?.checked ?? true,
            include_lastmod: document.getElementById('optIncludeLastmod')?.checked ?? true,
            embed_images: document.getElementById('optEmbedImages')?.checked ?? true,
            embed_videos: document.getElementById('optEmbedImages')?.checked ?? true,
            exclude_query_params: document.getElementById('optExcludeQueryParams')?.checked ?? true,
            include_xsl: document.getElementById('optIncludeXsl')?.checked ?? true,
        };
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function updateUrlListCounter() {
        if (!urlListEl || !listCountLabel) return;
        const count = urlListEl.value.split(/[\r\n,;]+/).map(s => s.trim()).filter(s => s && !s.startsWith('#')).length;
        listCountLabel.textContent = `${count.toLocaleString()} URLs detected (max 10,000)`;
    }

    function updateKpis(run) {
        if (!run) return;
        const counts = run.type_counts || {};
        const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = Number(v || 0).toLocaleString(); };
        set('kpiDiscovered', run.total_discovered);
        set('kpiIndexable', run.total_indexable);
        set('kpiPostsPages', (counts.post || 0) + (counts.page || 0));
        set('kpiTax', (counts.category || 0) + (counts.tag || 0));
        set('kpiMediaDocs', (counts.image || 0) + (counts.video || 0) + (counts.document || 0));
        set('kpiExcluded', run.total_excluded);

        if (currentRunId) {
            if (downloadZipBtn) {
                downloadZipBtn.href = `${cfg.baseRunUrl}/${currentRunId}/download-zip`;
                downloadZipBtn.classList.remove('disabled');
            }
            if (downloadCombinedBtn) {
                downloadCombinedBtn.href = `${cfg.baseRunUrl}/${currentRunId}/xml?file=sitemap.xml`;
                downloadCombinedBtn.classList.remove('disabled');
            }
            if (exportCsvBtn) {
                exportCsvBtn.href = `${cfg.baseRunUrl}/${currentRunId}/export-csv`;
                exportCsvBtn.classList.remove('disabled');
            }
            if (copyXmlBtn) copyXmlBtn.disabled = false;
            if (downloadActiveXmlBtn) {
                downloadActiveXmlBtn.href = `${cfg.baseRunUrl}/${currentRunId}/xml?file=${encodeURIComponent(activeFile)}`;
                downloadActiveXmlBtn.classList.remove('disabled');
            }
        }
    }

    function renderFileTabs(files) {
        if (!fileTabs) return;
        if (!files || !files.length) {
            fileTabs.innerHTML = '';
            return;
        }
        const exists = files.some(f => f.name === activeFile);
        if (!exists) activeFile = files[0].name;

        fileTabs.innerHTML = files.map(f => `
            <button type="button" class="smg-file-btn ${f.name === activeFile ? 'active' : ''}" data-file="${escapeHtml(f.name)}" title="${escapeHtml(f.label)}">
                ${escapeHtml(f.name)} <span class="badge bg-secondary bg-opacity-25 text-body ms-1">${Number(f.count || 0).toLocaleString()}</span>
            </button>
        `).join('');

        fileTabs.querySelectorAll('.smg-file-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                activeFile = btn.getAttribute('data-file');
                loadRunData(currentPage);
            });
        });
    }

    function renderItemsTable(items, pagination) {
        if (!itemsTbody) return;
        if (!items || !items.length) {
            itemsTbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-body-secondary">No matching URLs found.</td></tr>';
        } else {
            itemsTbody.innerHTML = items.map(item => {
                const imgCount = Array.isArray(item.images) ? item.images.length : 0;
                const vidCount = Array.isArray(item.videos) ? item.videos.length : 0;
                const statusBadge = item.is_indexable
                    ? '<span class="badge bg-success bg-opacity-25 text-success">INCLUDED</span>'
                    : `<span class="badge bg-danger bg-opacity-25 text-danger" title="${escapeHtml(item.exclude_reason || 'Excluded')}">${escapeHtml(item.exclude_reason || 'EXCLUDED')}</span>`;

                return `
                    <tr>
                        <td style="max-width: 340px;">
                            <div class="text-truncate font-mono small"><a href="${escapeHtml(item.url)}" target="_blank" rel="noopener" class="text-decoration-none">${escapeHtml(item.url)}</a></div>
                            ${item.title ? `<small class="text-body-secondary text-truncate d-block">${escapeHtml(item.title)}</small>` : ''}
                        </td>
                        <td><span class="badge bg-body-tertiary text-body border font-mono text-uppercase">${escapeHtml(item.entity_type)}</span></td>
                        <td class="font-mono small">${item.status_code ?? '--'}</td>
                        <td>${statusBadge}</td>
                        <td class="font-mono small text-body-secondary">${imgCount} img &bull; ${vidCount} vid</td>
                        <td class="font-mono small text-body-secondary">${escapeHtml(item.lastmod || '--')}</td>
                    </tr>
                `;
            }).join('');
        }

        if (pagination && paginationInfo && paginationBtns) {
            paginationInfo.textContent = `Page ${pagination.current_page} of ${pagination.last_page} (${Number(pagination.total).toLocaleString()} links)`;
            let btns = '';
            if (pagination.current_page > 1) {
                btns += `<button type="button" class="btn btn-outline-secondary" data-page="${pagination.current_page - 1}">Prev</button>`;
            }
            if (pagination.current_page < pagination.last_page) {
                btns += `<button type="button" class="btn btn-outline-secondary" data-page="${pagination.current_page + 1}">Next</button>`;
            }
            paginationBtns.innerHTML = btns;
            paginationBtns.querySelectorAll('button[data-page]').forEach(b => {
                b.addEventListener('click', () => loadRunData(Number(b.getAttribute('data-page'))));
            });
        }
    }

    async function loadRunData(page = 1) {
        if (!currentRunId) return;
        currentPage = page;
        const params = new URLSearchParams({
            file: activeFile,
            page: String(page),
            per_page: '25',
            entity_type: typeFilter?.value || '',
            indexable: indexableFilter?.value || '',
            search: searchInput?.value || '',
        });

        try {
            const resp = await fetch(`${cfg.baseRunUrl}/${currentRunId}/data?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();
            if (!data.ok) return;

            updateKpis(data.run);
            renderFileTabs(data.files);
            if (xmlPreview) {
                xmlPreview.textContent = data.preview_content || '';
            }
            renderItemsTable(data.items, data.pagination);
        } catch (err) {
            console.error(err);
        }
    }

    async function runCrawlLoop() {
        while (isRunning && !stopRequested && currentRunId) {
            try {
                const resp = await fetch(`${cfg.baseRunUrl}/${currentRunId}/crawl-batch`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ batch_size: 15 }),
                });
                const data = await resp.json();
                if (!data.ok) {
                    showError(data.message || 'Batch error while crawling.');
                    break;
                }

                const run = data.run;
                updateKpis(run);
                const pct = run.total_discovered > 0
                    ? Math.min(100, Math.max(5, Math.round((run.total_crawled / Math.max(run.total_discovered, 1)) * 100)))
                    : 15;
                if (progressBar) progressBar.style.width = `${pct}%`;
                if (progressCount) {
                    progressCount.textContent = `${Number(run.total_crawled).toLocaleString()} crawled / ${Number(run.total_discovered).toLocaleString()} discovered (cap ${Number(run.max_links).toLocaleString()})`;
                }

                if (run.status === 'completed' || run.status === 'stopped') {
                    isRunning = false;
                    if (progressText) progressText.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Sitemap generation completed!';
                    if (progressBar) progressBar.classList.remove('progress-bar-animated');
                    stopBtn?.classList.add('d-none');
                    startBtn.disabled = false;
                    await loadRunData(1);
                    break;
                }
            } catch (err) {
                showError('Network error during batch crawl. Click Generate or resume from History.');
                break;
            }
        }
        isRunning = false;
        startBtn.disabled = false;
        stopBtn?.classList.add('d-none');
    }

    if (crawlForm) {
        crawlForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearError();

            const types = selectedTypes();
            if (!types.length) {
                showError('Please select at least one content/media type to include.');
                return;
            }

            isRunning = true;
            stopRequested = false;
            startBtn.disabled = true;
            stopBtn?.classList.remove('d-none');
            progressBox?.classList.remove('d-none');
            if (progressBar) {
                progressBar.style.width = '8%';
                progressBar.classList.add('progress-bar-animated');
            }
            if (progressText) {
                progressText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Seeding robots.txt &amp; sitemaps...';
            }

            try {
                const resp = await fetch(cfg.startUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        target_url: targetUrlEl.value,
                        max_links: Number(maxLinksEl.value || 2500),
                        split_limit: Number(splitLimitEl.value || 1000),
                        include_types: types,
                        options: currentOptions(),
                    }),
                });
                const data = await resp.json();
                if (!data.ok) {
                    showError(data.message || 'Could not start crawl.');
                    isRunning = false;
                    startBtn.disabled = false;
                    stopBtn?.classList.add('d-none');
                    return;
                }

                currentRunId = data.run.run_id;
                activeFile = currentOptions().architecture === 'combined' ? 'sitemap.xml' : 'sitemap_index.xml';
                updateKpis(data.run);
                if (progressText) {
                    progressText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Crawling &amp; classifying website links...';
                }
                await loadRunData(1);
                await runCrawlLoop();
            } catch (err) {
                showError('Unexpected error starting sitemap generator.');
                isRunning = false;
                startBtn.disabled = false;
                stopBtn?.classList.add('d-none');
            }
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', async () => {
            stopRequested = true;
            isRunning = false;
            if (!currentRunId) return;
            await fetch(`${cfg.baseRunUrl}/${currentRunId}/stop`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
            });
            stopBtn.classList.add('d-none');
            startBtn.disabled = false;
            if (progressText) progressText.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Finalized with collected links!';
            await loadRunData(1);
        });
    }

    if (listForm) {
        listForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearError();

            const types = selectedTypes();
            if (!types.length) {
                showError('Please select at least one content/media type to include.');
                return;
            }

            listSubmitBtn.disabled = true;
            try {
                const resp = await fetch(cfg.listUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        url_list: urlListEl.value,
                        split_limit: Number(splitLimitEl?.value || 1000),
                        include_types: types,
                        options: currentOptions(),
                    }),
                });
                const data = await resp.json();
                if (!data.ok) {
                    showError(data.message || 'Failed to generate sitemaps from URL list.');
                    return;
                }
                currentRunId = data.run.run_id;
                activeFile = currentOptions().architecture === 'combined' ? 'sitemap.xml' : 'sitemap_index.xml';
                await loadRunData(1);
            } catch (err) {
                showError('Failed to process URL list.');
            } finally {
                listSubmitBtn.disabled = false;
            }
        });
    }

    document.getElementById('smgSelectAllTypes')?.addEventListener('click', () => {
        document.querySelectorAll('.smg-type-checkbox').forEach(cb => { cb.checked = true; });
    });
    document.getElementById('smgClearAllTypes')?.addEventListener('click', () => {
        document.querySelectorAll('.smg-type-checkbox').forEach(cb => { cb.checked = false; });
    });

    if (importFileBtn && importFileEl) {
        importFileBtn.addEventListener('click', () => importFileEl.click());
        importFileEl.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                if (urlListEl) {
                    urlListEl.value = String(ev.target?.result || '');
                    updateUrlListCounter();
                }
            };
            reader.readAsText(file);
        });
    }

    if (loadSampleBtn && urlListEl) {
        loadSampleBtn.addEventListener('click', () => {
            urlListEl.value = [
                'https://shrawaneffects.com/',
                'https://shrawaneffects.com/tools',
                'https://shrawaneffects.com/tools/sitemap-generator',
                'https://shrawaneffects.com/blog/laravel-13-update',
                'https://shrawaneffects.com/category/web-development',
                'https://shrawaneffects.com/tag/laravel',
                'https://shrawaneffects.com/media/architecture-overview.png',
                'https://shrawaneffects.com/videos/demo-walkthrough.mp4',
                'https://shrawaneffects.com/docs/technical-seo-checklist.pdf',
            ].join('\n');
            updateUrlListCounter();
        });
    }

    urlListEl?.addEventListener('input', updateUrlListCounter);

    copyXmlBtn?.addEventListener('click', async () => {
        if (!xmlPreview?.textContent) return;
        try {
            await navigator.clipboard.writeText(xmlPreview.textContent);
            const old = copyXmlBtn.innerHTML;
            copyXmlBtn.innerHTML = '<i class="bi bi-check2 me-1"></i> Copied!';
            setTimeout(() => { copyXmlBtn.innerHTML = old; }, 1800);
        } catch (err) {}
    });

    let searchTimer = null;
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadRunData(1), 300);
    });
    typeFilter?.addEventListener('change', () => loadRunData(1));
    indexableFilter?.addEventListener('change', () => loadRunData(1));

    if (currentRunId) {
        loadRunData(1).then(() => {
            if (cfg.activeStatus === 'crawling') {
                isRunning = true;
                progressBox?.classList.remove('d-none');
                stopBtn?.classList.remove('d-none');
                runCrawlLoop();
            }
        });
    }
})();
