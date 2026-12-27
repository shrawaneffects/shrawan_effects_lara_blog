(function () {
    'use strict';

    const cfg = window.SHRAWANOZ_AUDIT_CONFIG || {};
    let currentRunId = cfg.activeRunId || null;
    let isCrawling = false;
    let stopRequested = false;

    let issuesPage = 1;
    let pagesPage = 1;
    let categoryChart = null;
    let statusChart = null;
    let cachedPagesList = [];

    const startForm = document.getElementById('shzStartForm');
    const startBtn = document.getElementById('shzStartBtn');
    const stopBtn = document.getElementById('shzStopBtn');
    const progressBox = document.getElementById('shzProgressBox');
    const progressText = document.getElementById('shzProgressStatusText');
    const progressNums = document.getElementById('shzProgressNumbers');
    const progressBar = document.getElementById('shzProgressBar');
    const alertBox = document.getElementById('shzAlertBox');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function showError(msg) {
        if (!alertBox) return;
        alertBox.textContent = msg;
        alertBox.classList.remove('d-none');
    }

    function hideError() {
        if (!alertBox) return;
        alertBox.classList.add('d-none');
    }

    function updateExportsLinks(runId) {
        const dropBtn = document.getElementById('exportDropdownBtn');
        const issuesLink = document.getElementById('exportIssuesLink');
        const pagesLink = document.getElementById('exportPagesLink');
        if (!runId) return;
        if (dropBtn) dropBtn.removeAttribute('disabled');
        if (issuesLink) issuesLink.href = `${cfg.baseUrl}/${runId}/export-csv?type=issues`;
        if (pagesLink) pagesLink.href = `${cfg.baseUrl}/${runId}/export-csv?type=pages`;
    }

    function updateKpis(run) {
        if (!run) return;
        const el = (id, val) => {
            const node = document.getElementById(id);
            if (node) node.textContent = val;
        };

        el('kpiHealthScore', (run.health_score ?? 100) + '%');
        el('kpiRunStatus', (run.status || 'READY').toUpperCase());
        el('kpiCrawled', run.total_crawled ?? 0);
        el('kpiDiscovered', (run.total_discovered ?? 0) + ' discovered');
        el('kpiErrors', run.total_errors ?? 0);
        el('kpiWarnings', run.total_warnings ?? 0);
        el('kpiNotices', run.total_notices ?? 0);
        el('kpiAvgLoad', (run.avg_load_time_ms ?? 0) + 'ms');
        el('tabIssuesCount', run.total_issues ?? 0);
        el('tabPagesCount', run.total_crawled ?? 0);

        const summary = run.issue_summary || {};
        document.querySelectorAll('.shz-tile-count[data-count-key]').forEach((span) => {
            const k = span.getAttribute('data-count-key');
            const cnt = Number(summary[k] || 0);
            span.textContent = cnt;
            if (cnt === 0) {
                span.classList.remove('text-danger', 'text-warning', 'text-info');
                span.classList.add('text-success');
            }
        });
    }

    function updateCharts(data) {
        if (typeof Chart === 'undefined') return;

        const catData = data.category_breakdown || {};
        const catLabels = Object.keys(catData);
        const catValues = Object.values(catData);

        const catCanvas = document.getElementById('shzCategoryChart');
        if (catCanvas) {
            if (categoryChart) categoryChart.destroy();
            categoryChart = new Chart(catCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: catLabels,
                    datasets: [{
                        label: 'Issues Found',
                        data: catValues,
                        backgroundColor: 'rgba(0, 255, 102, 0.45)',
                        borderColor: '#00ff66',
                        borderWidth: 1.5,
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0, color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,0.12)' } },
                        x: { ticks: { color: '#94a3b8', font: { size: 11 } }, grid: { display: false } }
                    }
                }
            });
        }

        const st = data.status_distribution || {};
        const stCanvas = document.getElementById('shzStatusChart');
        if (stCanvas) {
            if (statusChart) statusChart.destroy();
            statusChart = new Chart(stCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['2xx OK', '3xx Redirects', '4xx Client Errors', '5xx / Failed'],
                    datasets: [{
                        data: [st.ok_2xx || 0, st.redirect_3xx || 0, st.client_4xx || 0, st.server_5xx || 0],
                        backgroundColor: ['#22c55e', '#f59e0b', '#ef4444', '#a855f7'],
                        borderWidth: 0,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: '#94a3b8', padding: 14 }
                        }
                    }
                }
            });
        }
    }

    function renderIssuesTable(paginated) {
        const tbody = document.getElementById('shzIssuesTableBody');
        if (!tbody) return;
        const rows = paginated?.data || [];

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-body-secondary">No issues matching the current filters.</td></tr>';
        } else {
            tbody.innerHTML = rows.map((row) => {
                const sevBadge = row.severity === 'critical'
                    ? '<span class="badge bg-danger bg-opacity-25 text-danger border border-danger border-opacity-50 font-mono">CRITICAL</span>'
                    : (row.severity === 'warning'
                        ? '<span class="badge bg-warning bg-opacity-25 text-warning border border-warning border-opacity-50 font-mono">WARNING</span>'
                        : '<span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50 font-mono">NOTICE</span>');

                const statusCls = row.status_code >= 400 || row.status_code === 0 ? 'text-danger' : (row.status_code >= 300 ? 'text-warning' : 'text-success');

                return `
                    <tr>
                        <td>${sevBadge}</td>
                        <td>
                            <div class="fw-bold">${escapeHtml(row.issue_label)}</div>
                            <small class="text-body-secondary">${escapeHtml(row.category)}</small>
                        </td>
                        <td>
                            <a href="${escapeHtml(row.page_url)}" target="_blank" class="font-mono text-decoration-none d-block text-truncate" style="max-width: 280px;">
                                ${escapeHtml(row.page_url)} <i class="bi bi-box-arrow-up-right small"></i>
                            </a>
                            ${row.found_on_url ? `<small class="text-body-secondary d-block text-truncate" style="max-width: 280px;">Found on: ${escapeHtml(row.found_on_url)}</small>` : ''}
                        </td>
                        <td class="text-center font-mono">
                            <span class="badge bg-dark ${statusCls} border border-secondary border-opacity-50">${escapeHtml(row.status_code ?? '-')}</span>
                        </td>
                        <td>
                            <div class="fw-semibold">${escapeHtml(row.details)}</div>
                            <small class="text-success"><i class="bi bi-wrench me-1"></i>${escapeHtml(row.recommendation)}</small>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        renderPagination('issuesPaginationInfo', 'issuesPaginationControls', paginated, (p) => {
            issuesPage = p;
            fetchDashboardData();
        });
    }

    function renderPagesTable(paginated) {
        const tbody = document.getElementById('shzPagesTableBody');
        if (!tbody) return;
        const rows = paginated?.data || [];
        cachedPagesList = rows;

        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-body-secondary">No crawled pages match the filter.</td></tr>';
        } else {
            tbody.innerHTML = rows.map((p, idx) => {
                const statusCls = p.status_code >= 400 || p.status_code === 0 ? 'text-danger' : (p.status_code >= 300 || p.redirect_hops > 0 ? 'text-warning' : 'text-success');
                const issueCls = p.issues_count > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success';

                return `
                    <tr>
                        <td>
                            <a href="${escapeHtml(p.url)}" target="_blank" class="font-mono text-decoration-none d-block text-truncate" style="max-width: 260px;">
                                ${escapeHtml(p.url)}
                            </a>
                        </td>
                        <td class="text-center font-mono">
                            <span class="badge bg-dark ${statusCls} border border-secondary border-opacity-50">${escapeHtml(p.status_code ?? 0)}</span>
                        </td>
                        <td class="text-end font-mono ${p.load_time_ms > 1500 ? 'text-warning fw-bold' : ''}">${p.load_time_ms ?? 0}ms</td>
                        <td>
                            <div class="text-truncate" style="max-width: 240px;" title="${escapeHtml(p.title || '')}">
                                ${p.title ? escapeHtml(p.title) : '<span class="text-danger fst-italic">Missing Title</span>'}
                            </div>
                            <small class="text-body-secondary">${p.title_length || 0} chars</small>
                        </td>
                        <td class="text-end font-mono">${p.word_count ?? 0}</td>
                        <td class="text-center font-mono">${p.h1_count ?? 0}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill ${issueCls}">${p.issues_count ?? 0}</span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-2 py-0 shz-inspect-page" data-idx="${idx}">
                                <i class="bi bi-eye"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.shz-inspect-page').forEach((btn) => {
                btn.addEventListener('click', function () {
                    const p = cachedPagesList[Number(this.getAttribute('data-idx'))];
                    if (p) openPageModal(p);
                });
            });
        }

        renderPagination('pagesPaginationInfo', 'pagesPaginationControls', paginated, (p) => {
            pagesPage = p;
            fetchDashboardData();
        });
    }

    function renderRedirectsTable(rows) {
        const tbody = document.getElementById('shzRedirectsTableBody');
        if (!tbody) return;
        const list = rows || [];

        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center py-4 text-body-secondary">Zero redirects or 4xx/5xx URLs discovered.</td></tr>';
            return;
        }

        tbody.innerHTML = list.map((r) => {
            const chain = Array.isArray(r.redirect_chain) ? r.redirect_chain : [];
            const chainHtml = chain.length > 0
                ? chain.map((h) => `<span class="badge bg-warning text-dark me-1">${h.status}</span> <span class="font-mono small">${escapeHtml(h.location)}</span>`).join(' &rarr; ')
                : `<span class="font-mono small">${escapeHtml(r.final_url || r.url)}</span>`;
            const statusCls = r.status_code >= 400 || r.status_code === 0 ? 'text-danger' : 'text-warning';

            return `
                <tr>
                    <td><a href="${escapeHtml(r.url)}" target="_blank" class="font-mono d-block text-truncate" style="max-width: 240px;">${escapeHtml(r.url)}</a></td>
                    <td class="text-center"><span class="badge bg-dark ${statusCls}">${escapeHtml(r.status_code ?? 0)}</span></td>
                    <td class="text-center font-mono">${r.redirect_hops ?? 0}</td>
                    <td>${chainHtml}</td>
                    <td><small class="text-body-secondary d-block text-truncate" style="max-width: 220px;">${escapeHtml(r.found_on_url || '-')}</small></td>
                </tr>
            `;
        }).join('');
    }

    function openPageModal(p) {
        const body = document.getElementById('shzPageInspectorBody');
        if (!body) return;

        body.innerHTML = `
            <div class="mb-3">
                <span class="text-body-secondary small d-block">Inspected URL</span>
                <a href="${escapeHtml(p.url)}" target="_blank" class="font-mono fw-bold text-break">${escapeHtml(p.url)}</a>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3"><div class="p-2 rounded border"><small class="text-body-secondary d-block">HTTP Status</small><strong class="font-mono">${escapeHtml(p.status_code ?? 0)}</strong></div></div>
                <div class="col-6 col-md-3"><div class="p-2 rounded border"><small class="text-body-secondary d-block">Load Time</small><strong class="font-mono">${p.load_time_ms ?? 0} ms</strong></div></div>
                <div class="col-6 col-md-3"><div class="p-2 rounded border"><small class="text-body-secondary d-block">Word Count</small><strong class="font-mono">${p.word_count ?? 0}</strong></div></div>
                <div class="col-6 col-md-3"><div class="p-2 rounded border"><small class="text-body-secondary d-block">Issues</small><strong class="font-mono text-danger">${p.issues_count ?? 0}</strong></div></div>
            </div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item bg-transparent"><strong>Title (${p.title_length || 0} chars, ${p.title_count || 0} tag):</strong><br><span class="text-body-secondary">${escapeHtml(p.title || 'Missing')}</span></li>
                <li class="list-group-item bg-transparent"><strong>Meta Description (${p.description_length || 0} chars):</strong><br><span class="text-body-secondary">${escapeHtml(p.meta_description || 'Missing')}</span></li>
                <li class="list-group-item bg-transparent"><strong>Primary H1 (${p.h1_count || 0} tag):</strong><br><span class="text-body-secondary">${escapeHtml(p.h1_text || 'Missing')}</span></li>
                <li class="list-group-item bg-transparent"><strong>Canonical Tag:</strong><br><span class="font-mono small text-break text-body-secondary">${escapeHtml(p.canonical_url || 'Missing')}</span></li>
                <li class="list-group-item bg-transparent"><strong>Meta Robots:</strong> <span class="font-mono">${escapeHtml(p.meta_robots || 'None')}</span></li>
                <li class="list-group-item bg-transparent"><strong>X-Robots-Tag Header:</strong> <span class="font-mono">${escapeHtml(p.x_robots_tag || 'None')}</span></li>
                <li class="list-group-item bg-transparent"><strong>Meta Refresh:</strong> <span class="font-mono">${p.has_meta_refresh ? 'Yes' : 'No'}</span></li>
                <li class="list-group-item bg-transparent"><strong>Final URL (${p.redirect_hops || 0} hops):</strong><br><span class="font-mono small text-break">${escapeHtml(p.final_url || p.url)}</span></li>
            </ul>
        `;

        if (typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(document.getElementById('shzPageInspectorModal')).show();
        }
    }

    function renderPagination(infoId, ctrlId, pag, onPageClick) {
        const info = document.getElementById(infoId);
        const ctrl = document.getElementById(ctrlId);
        if (!pag || !ctrl) return;

        if (info) {
            info.textContent = `Showing ${pag.from || 0}-${pag.to || 0} of ${pag.total || 0}`;
        }

        const current = pag.current_page || 1;
        const last = pag.last_page || 1;
        if (last <= 1) {
            ctrl.innerHTML = '';
            return;
        }

        let html = '';
        const addBtn = (label, p, active = false, disabled = false) => {
            html += `<li class="page-item ${active ? 'active' : ''} ${disabled ? 'disabled' : ''}">
                <a class="page-link" href="#" data-p="${p}">${label}</a>
            </li>`;
        };

        addBtn('&laquo;', Math.max(1, current - 1), false, current <= 1);
        const start = Math.max(1, current - 2);
        const end = Math.min(last, current + 2);
        for (let i = start; i <= end; i++) {
            addBtn(i, i, i === current, false);
        }
        addBtn('&raquo;', Math.min(last, current + 1), false, current >= last);

        ctrl.innerHTML = html;
        ctrl.querySelectorAll('a.page-link').forEach((a) => {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                const targetP = Number(this.getAttribute('data-p'));
                if (targetP >= 1 && targetP <= last && targetP !== current) {
                    onPageClick(targetP);
                }
            });
        });
    }

    async function fetchDashboardData() {
        if (!currentRunId) return;

        const params = new URLSearchParams({
            issue_key: document.getElementById('filterIssueKey')?.value || '',
            severity: document.getElementById('filterIssueSeverity')?.value || '',
            category: document.getElementById('filterIssueCategory')?.value || '',
            issue_search: document.getElementById('filterIssueSearch')?.value || '',
            issues_page: issuesPage,
            status_group: document.getElementById('filterPageStatus')?.value || '',
            page_search: document.getElementById('filterPageSearch')?.value || '',
            pages_page: pagesPage,
        });

        try {
            const resp = await fetch(`${cfg.baseUrl}/${currentRunId}/data?${params.toString()}`);
            const data = await resp.json();
            if (!data.ok) return;

            updateKpis(data.run);
            updateCharts(data);
            renderIssuesTable(data.issues);
            renderPagesTable(data.pages);
            renderRedirectsTable(data.redirects_and_errors);
            updateExportsLinks(currentRunId);
        } catch (err) {
            console.error('Failed to fetch dashboard data:', err);
        }
    }

    async function runCrawlLoop(runId, batchSize) {
        isCrawling = true;
        stopRequested = false;

        if (progressBox) progressBox.classList.remove('d-none');
        if (startBtn) startBtn.setAttribute('disabled', 'disabled');
        if (stopBtn) stopBtn.classList.remove('d-none');

        try {
            while (!stopRequested) {
                const resp = await fetch(`${cfg.baseUrl}/${runId}/crawl-batch`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ batch_size: batchSize }),
                });

                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    showError(data.message || 'Batch crawl encountered an error.');
                    break;
                }

                const r = data.run;
                updateKpis(r);

                const pct = r.total_discovered > 0
                    ? Math.min(100, Math.round((r.total_crawled / Math.min(r.max_pages, Math.max(r.total_discovered, 1))) * 100))
                    : 5;

                if (progressBar) progressBar.style.width = `${Math.max(5, pct)}%`;
                if (progressNums) progressNums.textContent = `${r.total_crawled} / ${r.total_discovered} discovered (${r.total_issues} issues)`;
                if (progressText) {
                    progressText.innerHTML = r.status === 'completed'
                        ? '<i class="bi bi-check-circle-fill me-2"></i> Full Website Crawl Completed!'
                        : '<span class="spinner-border spinner-border-sm me-2"></span> Crawling pages &amp; analyzing SEO checks...';
                }

                await fetchDashboardData();

                if (r.status === 'completed' || r.status === 'stopped') {
                    break;
                }
            }

            if (stopRequested) {
                await fetch(`${cfg.baseUrl}/${runId}/stop`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': cfg.csrfToken, 'Accept': 'application/json' },
                });
                await fetchDashboardData();
            }
        } catch (err) {
            showError('Network error while crawling: ' + err.message);
        } finally {
            isCrawling = false;
            if (startBtn) startBtn.removeAttribute('disabled');
            if (stopBtn) stopBtn.classList.add('d-none');
            if (progressBar) progressBar.classList.remove('progress-bar-animated');
        }
    }

    if (startForm) {
        startForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (isCrawling) return;
            hideError();

            const targetUrl = document.getElementById('shzTargetUrl').value.trim();
            const maxPages = Number(document.getElementById('shzMaxPages').value || 250);
            const batchSize = Number(document.getElementById('shzBatchSize').value || 5);

            if (progressBox) progressBox.classList.remove('d-none');
            if (progressBar) {
                progressBar.classList.add('progress-bar-animated');
                progressBar.style.width = '5%';
            }
            if (progressText) {
                progressText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Discovering sitemap &amp; root URLs...';
            }
            if (startBtn) startBtn.setAttribute('disabled', 'disabled');

            try {
                const resp = await fetch(cfg.startUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ target_url: targetUrl, max_pages: maxPages }),
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    showError(data.message || 'Unable to start crawl.');
                    if (startBtn) startBtn.removeAttribute('disabled');
                    return;
                }

                currentRunId = data.run.run_id;
                issuesPage = 1;
                pagesPage = 1;
                updateKpis(data.run);
                updateExportsLinks(currentRunId);

                await runCrawlLoop(currentRunId, batchSize);
            } catch (err) {
                showError('Request failed: ' + err.message);
                if (startBtn) startBtn.removeAttribute('disabled');
            }
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', function () {
            stopRequested = true;
            if (progressText) progressText.textContent = 'Stopping crawl & finalizing analysis...';
        });
    }

    // Issue matrix tile clicks filter tab 1
    document.querySelectorAll('.shz-issue-tile').forEach((tile) => {
        tile.addEventListener('click', function () {
            const key = this.getAttribute('data-issue-key');
            document.querySelectorAll('.shz-issue-tile').forEach((t) => t.classList.remove('active'));
            this.classList.add('active');

            const sel = document.getElementById('filterIssueKey');
            if (sel) sel.value = key;
            issuesPage = 1;

            const tabBtn = document.getElementById('tab-issues-btn');
            if (tabBtn && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            }
            fetchDashboardData();
        });
    });

    const clearTileBtn = document.getElementById('shzClearIssueTileFilter');
    if (clearTileBtn) {
        clearTileBtn.addEventListener('click', function () {
            document.querySelectorAll('.shz-issue-tile').forEach((t) => t.classList.remove('active'));
            const sel = document.getElementById('filterIssueKey');
            const sev = document.getElementById('filterIssueSeverity');
            const cat = document.getElementById('filterIssueCategory');
            const search = document.getElementById('filterIssueSearch');
            if (sel) sel.value = '';
            if (sev) sev.value = '';
            if (cat) cat.value = '';
            if (search) search.value = '';
            issuesPage = 1;
            fetchDashboardData();
        });
    }

    // Filter controls
    let filterTimer = null;
    ['filterIssueKey', 'filterIssueSeverity', 'filterIssueCategory', 'filterPageStatus'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', () => {
                issuesPage = 1;
                pagesPage = 1;
                fetchDashboardData();
            });
        }
    });
    ['filterIssueSearch', 'filterPageSearch'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', () => {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(() => {
                    issuesPage = 1;
                    pagesPage = 1;
                    fetchDashboardData();
                }, 300);
            });
        }
    });

    // Render initial charts immediately without waiting for network round-trip
    if (cfg.initialAnalytics) {
        updateCharts(cfg.initialAnalytics);
    } else {
        updateCharts({
            category_breakdown: {
                'Redirects & HTTP': 0,
                'Titles': 0,
                'Meta & Descriptions': 0,
                'Headings & Canonical': 0,
                'Content Quality': 0,
                'Indexability & Robots': 0,
                'URL & Performance': 0,
            },
            status_distribution: { ok_2xx: 0, redirect_3xx: 0, client_4xx: 0, server_5xx: 0 }
        });
    }

    // Initial load of active run
    if (currentRunId) {
        fetchDashboardData();
    }
})();
