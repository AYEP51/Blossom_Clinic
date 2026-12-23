document.addEventListener('DOMContentLoaded', () => {
    const TARGET_SELECTOR = '[data-live-results], .table-wrap, .timeline, .doctor-queue-list, .expense-ledger-groups';

    const localTargetsFor = (form) => {
        const inside = [...form.parentElement.querySelectorAll(TARGET_SELECTOR)];
        if (inside.length) return inside;
        const main = form.closest('.main-content') || document;
        return [...main.querySelectorAll(TARGET_SELECTOR)];
    };

    const filterRowsLocally = (containers, rawQuery) => {
        const tokens = String(rawQuery || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
        let matched = 0;

        containers.forEach((container) => {
            const rows = container.querySelectorAll('tbody tr, .doctor-queue-row, [data-searchable-row]');
            rows.forEach((row) => {
                if (row.hasAttribute('data-empty-row') || row.querySelector('td[colspan]')) {
                    if (tokens.length > 0 && row.querySelector('td[colspan]')) {
                        // Keep empty state row untouched during client preview; server fetch updates it.
                    }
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

    // 1. Standalone instant local search inputs (e.g. Staff Station live queue tables).
    document.querySelectorAll('input[data-instant-search]').forEach((input) => {
        const targetSel = input.getAttribute('data-search-target') || '';
        const applyFilter = () => {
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
        // Re-apply whenever Staff polling re-renders tbody rows.
        if (targetSel) {
            const observer = new MutationObserver(() => {
                if (input.value.trim()) applyFilter();
            });
            document.querySelectorAll(targetSel).forEach((el) => observer.observe(el, { childList: true }));
        }
    });

    // 2. All GET search forms across Patient, Doctor, Staff & Admin: 0ms local + 140ms server sync.
    document.querySelectorAll('.main-content form.search-form[method="GET"]').forEach((form) => {
        const inputs = [...form.querySelectorAll('input[name="search"], input[name="user_name"], input[type="search"]')];
        if (!inputs.length) return;

        const status = document.createElement('span');
        status.className = 'live-search-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.append(status);

        let timer;
        let controller;
        let sequence = 0;

        const getAllForms = (doc = document) => [...doc.querySelectorAll('.main-content form.search-form[method="GET"]')];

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

                const currentTargets = localTargetsFor(form);
                const incomingTargets = localTargetsFor(incomingForm);
                const isSiblingScope = form.parentElement.querySelectorAll(TARGET_SELECTOR).length === 0;

                if (isSiblingScope && incomingDoc.querySelector('.main-content')) {
                    const currentPanels = [...document.querySelectorAll('.main-content [data-live-panel]')];
                    const incomingPanels = [...incomingDoc.querySelectorAll('.main-content [data-live-panel]')];
                    if (currentPanels.length && currentPanels.length === incomingPanels.length) {
                        currentPanels.forEach((p, i) => p.replaceWith(document.importNode(incomingPanels[i], true)));
                    } else if (currentTargets.length && currentTargets.length === incomingTargets.length) {
                        currentTargets.forEach((t, i) => t.replaceChildren(...[...incomingTargets[i].childNodes].map((n) => document.importNode(n, true))));
                    }
                } else if (currentTargets.length && currentTargets.length === incomingTargets.length) {
                    currentTargets.forEach((t, i) => {
                        t.replaceChildren(...[...incomingTargets[i].childNodes].map((n) => document.importNode(n, true)));
                    });
                }

                // Update panel counter pills & live summary blocks if present.
                const curPill = form.parentElement.querySelector('.panel-title .status-pill');
                const nextPill = incomingForm.parentElement.querySelector('.panel-title .status-pill');
                if (curPill && nextPill) curPill.textContent = nextPill.textContent;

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
            const activeVal = event.target?.value || '';
            const count = filterRowsLocally(localTargetsFor(form), activeVal);
            clearTimeout(timer);
            sequence++;
            controller?.abort();
            status.textContent = activeVal.trim() ? `${count} instant match${count === 1 ? '' : 'es'}` : 'All records';
            timer = setTimeout(syncWithServer, 140);
        };

        inputs.forEach((input) => {
            input.setAttribute('autocomplete', 'off');
            input.addEventListener('input', onInstantType);
            input.addEventListener('search', onInstantType);
        });

        form.querySelectorAll('select, input[type="date"], input[type="month"]').forEach((ctrl) => {
            ctrl.addEventListener('change', () => {
                clearTimeout(timer);
                syncWithServer();
            });
        });
    });
});
