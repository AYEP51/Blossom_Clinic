document.addEventListener('DOMContentLoaded', () => {
    const TARGET_SELECTOR = '[data-live-results], .table-wrap, .timeline, .doctor-queue-list, .expense-ledger-groups';

    const localTargetsFor = (form) => {
        const panel = form.closest('section.panel, article.panel') || form.parentElement;
        const inside = panel ? [...panel.querySelectorAll(TARGET_SELECTOR)] : [];
        if (inside.length) return inside;
        const main = form.closest('.main-content') || document;
        return [...main.querySelectorAll(TARGET_SELECTOR)];
    };

    const syncActiveFilterClasses = (scope) => {
        if (!scope) return;
        scope.querySelectorAll('select').forEach((sel) => {
            const val = String(sel.value || '').trim();
            const isDefault = val === '' || val === 'all' || (sel.name === 'sort' && val === 'id');
            sel.classList.toggle('is-filter-active', !isDefault);
        });
        scope.querySelectorAll('input[type="date"], input[type="month"]').forEach((inp) => {
            const active = String(inp.value || '').trim() !== '';
            inp.classList.toggle('is-filter-active', active);
            const wrap = inp.closest('.filter-date-field');
            if (wrap) wrap.classList.toggle('is-filter-active', active);
        });
        scope.querySelectorAll('.search-input-wrap').forEach((wrap) => {
            const inp = wrap.querySelector('input');
            const active = !!(inp && String(inp.value || '').trim() !== '');
            wrap.classList.toggle('is-filter-active', active);
        });
    };

    const filterRowsLocally = (containers, rawQuery) => {
        const tokens = String(rawQuery || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
        let matched = 0;

        containers.forEach((container) => {
            const rows = container.querySelectorAll('tbody tr, .doctor-queue-row, [data-searchable-row]');
            rows.forEach((row) => {
                if (row.hasAttribute('data-empty-row') || row.querySelector('td[colspan]')) {
                    return;
                }
                if (!tokens.length) {
                    row.hidden = false;
                    row.style.display = '';
                    matched++;
                    return;
                }
                const haystack = (row.textContent || '').toLowerCase();
                const hit = tokens.every((tok) => haystack.includes(tok));
                row.hidden = !hit;
                row.style.display = hit ? '' : 'none';
                if (hit) matched++;
            });
        });

        return matched;
    };

    // Instant visual active feedback when clicking slot pills or service-type filter links
    document.querySelectorAll('.slot-cap-pill').forEach((pill) => {
        pill.addEventListener('click', () => {
            const strip = pill.closest('.slot-capacity-strip');
            if (!strip) return;
            strip.querySelectorAll('.slot-cap-pill').forEach((other) => {
                const active = other === pill;
                other.classList.toggle('is-active', active);
                other.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        });
    });
    document.querySelectorAll('.panel-title .action-bar a.btn').forEach((btn) => {
        const href = btn.getAttribute('href') || '';
        if (!href.includes('service_type=') && !/^(All|Outpatient|Medical Checkup)/i.test(btn.textContent.trim())) return;
        btn.addEventListener('click', () => {
            const bar = btn.closest('.action-bar');
            if (!bar) return;
            bar.querySelectorAll('a.btn').forEach((other) => {
                const txt = other.textContent.trim();
                const isFilterBtn = (other.getAttribute('href') || '').includes('service_type=') || /^(All|Outpatient|Medical Checkup)/i.test(txt);
                if (!isFilterBtn) return;
                other.classList.toggle('btn-primary', other === btn);
                other.classList.toggle('btn-secondary', other !== btn);
            });
        });
    });

    // 1. Standalone instant local search inputs (e.g. Staff Station live queue tables).
    document.querySelectorAll('input[data-instant-search]').forEach((input) => {
        const targetSel = input.getAttribute('data-search-target') || '';
        const applyFilter = () => {
            const wrap = input.closest('.search-input-wrap');
            const active = String(input.value || '').trim() !== '';
            if (wrap) wrap.classList.toggle('is-filter-active', active);
            input.classList.toggle('is-filter-active', active);

            const targets = targetSel ? [...document.querySelectorAll(targetSel)] : [];
            const tokens = String(input.value || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            let shown = 0;
            targets.forEach((target) => {
                target.querySelectorAll('tr, [data-searchable-row]').forEach((row) => {
                    if (row.querySelector('td[colspan]')) return;
                    const hit = !tokens.length || tokens.every((tok) => (row.textContent || '').toLowerCase().includes(tok));
                    row.hidden = !hit;
                    row.style.display = hit ? '' : 'none';
                    if (hit) shown++;
                });
            });
            const badgeId = input.getAttribute('data-count-target');
            if (badgeId) {
                const badge = document.getElementById(badgeId);
                if (badge) badge.textContent = tokens.length ? `${shown} match${shown === 1 ? '' : 'es'}` : 'All shown';
            }
        };
        input.addEventListener('input', applyFilter);
        input.addEventListener('search', applyFilter);
        applyFilter();
        // Re-apply whenever Staff polling re-renders tbody rows.
        if (targetSel) {
            const observer = new MutationObserver(() => {
                if (input.value.trim()) applyFilter();
            });
            document.querySelectorAll(targetSel).forEach((el) => observer.observe(el, { childList: true }));
        }
    });

    // 2. All GET search forms across Patient, Doctor, Staff & Admin: 0ms local + instant server sync.
    document.querySelectorAll('.main-content form.search-form[method="GET"]').forEach((form) => {
        const inputs = [...form.querySelectorAll('input[name="search"], input[name="user_name"], input[type="search"]')];
        const filterControls = [...form.querySelectorAll('select, input[type="date"], input[type="month"]')];
        if (!inputs.length && !filterControls.length) return;

        syncActiveFilterClasses(form);

        const status = document.createElement('span');
        status.className = 'live-search-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.append(status);

        let timer;
        let controller;
        let sequence = 0;

        const getAllForms = (doc = document) => [...doc.querySelectorAll('.main-content form.search-form[method="GET"]')];

        const syncPrintAndResetLinks = (filterPanel, incomingPanel, url) => {
            if (!filterPanel) return;
            // Update print launcher links inside the filter panel so they carry active query params.
            filterPanel.querySelectorAll('a[href*="print"]').forEach((link) => {
                const nextUrl = new URL(link.href, window.location.href);
                nextUrl.search = url.search;
                link.href = nextUrl.toString();
            });
            // Keep Clear / Reset link href pointing to clean base URL if present (single Reset button stays visible).
            const curRow = form.querySelector('.search-primary-row');
            const nextRow = incomingPanel?.querySelector('.search-primary-row');
            if (curRow && nextRow) {
                const curClear = curRow.querySelector('a.text-link:not([data-reset-filters])');
                const nextClear = nextRow.querySelector('a.text-link:not([data-reset-filters])');
                if (nextClear && !curClear) {
                    curRow.append(document.importNode(nextClear, true));
                } else if (!nextClear && curClear) {
                    curClear.remove();
                } else if (nextClear && curClear) {
                    curClear.href = nextClear.href;
                }
            }
        };

        const replaceSiblingResultPanels = (filterPanel, incomingFilterPanel) => {
            const container = filterPanel?.parentElement;
            const incomingContainer = incomingFilterPanel?.parentElement;
            if (!container || !incomingContainer) return false;

            const siblingsAfter = (node) => {
                const list = [];
                let cur = node.nextElementSibling;
                while (cur) {
                    list.push(cur);
                    cur = cur.nextElementSibling;
                }
                return list;
            };

            const oldSiblings = siblingsAfter(filterPanel);
            const newSiblings = siblingsAfter(incomingFilterPanel);
            oldSiblings.forEach((el) => el.remove());
            newSiblings.forEach((el) => container.append(document.importNode(el, true)));
            return true;
        };

        const syncWithServer = async () => {
            controller?.abort();
            controller = new AbortController();
            const current = ++sequence;
            const url = new URL(form.action || window.location.href, window.location.href);
            url.search = '';
            new FormData(form).forEach((value, key) => {
                const trimmed = String(value).trim();
                if (trimmed !== '') url.searchParams.set(key, trimmed);
            });

            status.textContent = 'Updating…';
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: controller.signal,
                });
                if (!response.ok) throw new Error('Search unavailable');
                const incomingDoc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const formIdx = getAllForms(document).indexOf(form);
                const incomingForm = getAllForms(incomingDoc)[formIdx];
                if (!incomingForm || current !== sequence) return;

                const filterPanel = form.closest('section.panel, article.panel') || form.parentElement;
                const incomingFilterPanel = incomingForm.closest('section.panel, article.panel') || incomingForm.parentElement;
                const isSiblingScope = filterPanel && filterPanel.querySelectorAll(TARGET_SELECTOR).length === 0;

                if (isSiblingScope && incomingFilterPanel) {
                    replaceSiblingResultPanels(filterPanel, incomingFilterPanel);
                } else {
                    const currentTargets = localTargetsFor(form);
                    const incomingTargets = localTargetsFor(incomingForm);
                    if (currentTargets.length && currentTargets.length === incomingTargets.length) {
                        currentTargets.forEach((t, i) => {
                            t.replaceChildren(...[...incomingTargets[i].childNodes].map((n) => document.importNode(n, true)));
                        });
                    }
                }

                // Update panel counter pills & live summary blocks if present.
                const curPill = filterPanel?.querySelector('.panel-title .status-pill');
                const nextPill = incomingFilterPanel?.querySelector('.panel-title .status-pill');
                if (curPill && nextPill) curPill.textContent = nextPill.textContent;

                syncPrintAndResetLinks(filterPanel, incomingFilterPanel, url);

                document.querySelectorAll('[data-live-summary]').forEach((el) => {
                    const key = el.getAttribute('data-live-summary');
                    const nextEl = incomingDoc.querySelector(`[data-live-summary="${key}"]`);
                    if (nextEl) el.replaceChildren(...[...nextEl.childNodes].map((n) => document.importNode(n, true)));
                });

                window.history.replaceState({}, '', url);
                const filtered = [...new FormData(form).values()].some((v) => String(v).trim() !== '');
                status.textContent = filtered ? 'Instant match' : 'All records';
                window.lucide?.createIcons();
            } catch (err) {
                if (err.name !== 'AbortError' && current === sequence) {
                    status.textContent = 'Offline filter active';
                }
            }
        };

        const onInstantType = (event) => {
            syncActiveFilterClasses(form);
            const activeVal = event.target?.value || '';
            const count = filterRowsLocally(localTargetsFor(form), activeVal);
            clearTimeout(timer);
            sequence++;
            controller?.abort();
            status.textContent = activeVal.trim() ? `${count} instant match${count === 1 ? '' : 'es'}` : 'All records';
            timer = setTimeout(syncWithServer, 160);
        };

        inputs.forEach((input) => {
            input.setAttribute('autocomplete', 'off');
            input.addEventListener('input', onInstantType);
            input.addEventListener('search', onInstantType);
        });

        filterControls.forEach((ctrl) => {
            ctrl.addEventListener('change', () => {
                syncActiveFilterClasses(form);
                clearTimeout(timer);
                syncWithServer();
            });
        });

        form.querySelectorAll('[data-reset-filters]').forEach((resetEl) => {
            resetEl.addEventListener('click', (e) => {
                e.preventDefault();
                clearTimeout(timer);
                form.querySelectorAll('input[type="text"], input[type="search"], input[type="date"], input[type="month"], input[name="search"], input[name="user_name"]').forEach((inp) => {
                    inp.value = '';
                });
                form.querySelectorAll('select').forEach((sel) => {
                    if (sel.name === 'role') sel.value = 'all';
                    else if (sel.name === 'sort') sel.value = 'id';
                    else sel.value = '';
                });
                syncActiveFilterClasses(form);
                filterRowsLocally(localTargetsFor(form), '');
                syncWithServer();
            });
        });
    });
});
