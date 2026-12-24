(() => {
    const root = document.documentElement;
    const themeKey = 'blossom-theme';
    const sidebarKey = 'blossom-sidebar-collapsed';

    const setTheme = (theme) => {
        const dark = theme === 'dark';
        root.dataset.theme = dark ? 'dark' : 'light';
        try { localStorage.setItem(themeKey, dark ? 'dark' : 'light'); } catch (_) { /* Keep the selected theme for this page even if storage is unavailable. */ }

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', String(dark));
            button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
            button.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
            button.innerHTML = `<i data-lucide="${dark ? 'sun' : 'moon'}"></i><span>${dark ? 'Light mode' : 'Dark mode'}</span>`;
        });

        window.lucide?.createIcons();
    };

    // Theme controls are temporarily hidden; keep the implementation for later use.
    setTheme('light');
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));
    });

    const loader = document.createElement('div');
    loader.className = 'blossom-page-loader';
    loader.setAttribute('role', 'status');
    loader.setAttribute('aria-label', 'Loading Blossom Clinic');
    const flowers = [[88,100,.95,.7],[142,65,1.12,1.2],[193,88,.82,1.7],[205,37,.65,2.2],[53,65,.6,1.6]];
    const blossoms = flowers.map(([x,y,scale,delay]) => `<g transform="translate(${x} ${y}) scale(${scale})"><g class="loading-blossom" style="--bloom-delay:${delay}s">${[0,72,144,216,288].map((angle,index) => `<g transform="rotate(${angle})"><path class="loading-petal" style="--petal-delay:${delay + index * .16}s" d="M0 2 C-15 -2 -21 -15 -12 -23 C-6 -29 -1 -24 0 -20 C3 -28 12 -27 16 -20 C22 -9 9 0 0 2Z" fill="url(#loading-pink)" stroke="#d3829e" stroke-width=".45"/></g>`).join('')}<circle class="loading-pollen" r="4" fill="#b85c79"/>${[0,60,120,180,240,300].map(angle=>`<g transform="rotate(${angle})"><path d="M0 0L0 -9" stroke="#b96b7c" stroke-width=".6"/><circle cy="-9" r="1.2" fill="#d5a359"/></g>`).join('')}</g></g>`).join('');
    loader.innerHTML = `<div class="bloom-loader-content"><svg class="bloom-loader-art" viewBox="0 0 280 210" aria-hidden="true"><defs><radialGradient id="loading-pink" cx="45%" cy="80%" r="85%"><stop stop-color="#ce7496"/><stop offset=".5" stop-color="#efadc3"/><stop offset="1" stop-color="#ffe8ee"/></radialGradient></defs><g fill="none" stroke-linecap="round"><path class="loading-stem" pathLength="1" d="M37 192Q67 145 93 126T146 94Q177 64 211 36" stroke="#87665f" stroke-width="5"/><path class="loading-twig" pathLength="1" d="M80 141Q80 116 88 100M125 108Q137 88 142 65M152 88Q179 88 193 88M73 153Q53 106 53 65" stroke="#a08070" stroke-width="2.5"/></g><path class="loading-leaf" d="M108 116Q93 89 113 96Q122 108 108 116" fill="#a6ad83"/>${blossoms}<path class="falling-petal" d="M218 128q-12 -18 -18 -6q-3 13 18 6" fill="#efb1c7"/></svg><strong>Blossom Clinic</strong><span>Getting things ready for you…</span></div>`;
    loader.hidden = true;
    document.body.append(loader);
    let loaderTimer;
    let loaderSafetyTimer;
    const loadingMessage = loader.querySelector('.bloom-loader-content > span');
    const hideLoader = () => {
        clearTimeout(loaderTimer);
        clearTimeout(loaderSafetyTimer);
        loader.hidden = true;
    };
    const showLoader = () => {
        clearTimeout(loaderTimer);
        loaderTimer = window.setTimeout(() => {
            loader.hidden = false;
            loadingMessage.textContent = 'Getting things ready for you…';
            loader.classList.remove('is-leaving');
            clearTimeout(loaderSafetyTimer);
            // A slow response must not expose the outgoing page mid-navigation.
            loaderSafetyTimer = window.setTimeout(() => {
                loadingMessage.textContent = 'This is taking longer than usual. Still loading…';
            }, 20000);
        }, 250);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', hideLoader, { once: true });
    else hideLoader();
    window.addEventListener('pageshow', hideLoader);
    window.addEventListener('beforeprint', hideLoader);
    window.addEventListener('afterprint', hideLoader);

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download') || link.hasAttribute('data-no-loader')) return;
        const url = new URL(link.href, location.href);
        if (/\/download(\/|$)/i.test(url.pathname)) return;
        if (url.origin === location.origin && (url.pathname !== location.pathname || url.search !== location.search)) {
            queueMicrotask(() => { if (!event.defaultPrevented) showLoader(); });
        }
    });
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form.target || form.method === 'dialog') return;
        // Let AJAX handlers finish cancelling the native submission first.
        queueMicrotask(() => { if (!event.defaultPrevented) showLoader(); });
    });

    const shell = document.querySelector('[data-app-shell]:not(.settings-only)');
    const sidebarButton = document.querySelector('[data-sidebar-toggle]');
    const mobileToggle = document.querySelector('[data-mobile-nav-toggle]');
    const mobileClose = document.querySelector('[data-mobile-nav-close]');
    const backdrop = document.querySelector('[data-mobile-nav-backdrop]');

    if (shell && mobileToggle) {
        const setMobileNav = (open) => {
            shell.classList.toggle('mobile-nav-open', open);
            mobileToggle.setAttribute('aria-expanded', String(open));
            if (backdrop) backdrop.hidden = !open;
            document.body?.classList?.toggle('mobile-nav-locked', open);
        };
        mobileToggle.addEventListener('click', () => setMobileNav(!shell.classList.contains('mobile-nav-open')));
        mobileClose?.addEventListener('click', () => setMobileNav(false));
        backdrop?.addEventListener('click', () => setMobileNav(false));
        shell.querySelectorAll?.('.sidebar .nav-link')?.forEach?.((link) => {
            link.addEventListener('click', () => setMobileNav(false));
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && shell.classList.contains('mobile-nav-open')) setMobileNav(false);
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024 && shell.classList.contains('mobile-nav-open')) setMobileNav(false);
        });
    }

    if (!shell || !sidebarButton) return;

    let collapsed = false;
    try { collapsed = localStorage.getItem(sidebarKey) === 'true'; } catch (_) { /* Sidebar still works for this page. */ }

    const setSidebar = (isCollapsed) => {
        collapsed = isCollapsed;
        shell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarButton.setAttribute('aria-expanded', String(!collapsed));
        sidebarButton.setAttribute('aria-label', collapsed ? 'Expand navigation' : 'Collapse navigation');
        sidebarButton.setAttribute('title', collapsed ? 'Expand navigation' : 'Collapse navigation');
        sidebarButton.innerHTML = `<i data-lucide="${collapsed ? 'panel-left-open' : 'panel-left-close'}"></i><span>${collapsed ? 'Expand' : 'Collapse'}</span>`;
        try { localStorage.setItem(sidebarKey, String(collapsed)); } catch (_) { /* The sidebar can still be toggled for this page. */ }
        window.lucide?.createIcons();
    };

    setSidebar(collapsed);
    sidebarButton.addEventListener('click', () => setSidebar(!collapsed));
})();

// Reapply semantic colours after live search and station status updates.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('.main-content');
    if (!root) return;
    const colour = (scope) => {
        const pills = [...(scope.matches?.('.status-pill') ? [scope] : []), ...(scope.querySelectorAll?.('.status-pill') || [])];
        pills.forEach(pill => {
            if (pill.hasAttribute('data-lock-tone') || pill.closest('.settings-shell')) {
                delete pill.dataset.statusTone;
                return;
            }
            const text = pill.textContent.trim().toLowerCase().replaceAll('_', ' ');
            const tone = /abnormal/.test(text) ? 'danger'
                : /complete\s*[·-]\s*normal/.test(text) || /^(completed?|paid|success|successful|height saved|saved|ready|checked in|confirmed|queue clear)$/.test(text) ? 'success'
                : /^(cancelled|canceled|failed|expired|rejected|missed)/.test(text) ? 'danger'
                : /^(pending|waiting|unpaid|payment required|awaiting|no active)/.test(text) ? 'warning'
                : /^(called|in consultation|booked|active|measuring|processing)/.test(text) ? 'info' : '';
            if (tone) pill.dataset.statusTone = tone;
            else delete pill.dataset.statusTone;
        });
    };
    colour(root);
    new MutationObserver(changes => changes.forEach(change => {
        if (change.type === 'characterData') colour(change.target.parentElement);
        else { colour(change.target); }
    })).observe(root, { childList: true, characterData: true, subtree: true });

    const syncDateEmpty = (input) => {
        input.dataset.emptyDate = input.value ? '0' : '1';
    };
    document.querySelectorAll('input[type="date"], input[type="month"]').forEach((input) => {
        syncDateEmpty(input);
        input.addEventListener('input', () => syncDateEmpty(input));
        input.addEventListener('change', () => syncDateEmpty(input));
    });

    const dashShell = document.querySelector('[data-app-shell]');
    const dashUrl = dashShell?.dataset.dashboardUrl || '';
    const isDash = dashShell?.dataset.isDashboard === '1';
    const backBtn = document.getElementById('dashboard-back-btn');
    const DASH_ORIGIN_KEY = 'blossom_from_dashboard';
    try {
        if (isDash) {
            sessionStorage.removeItem(DASH_ORIGIN_KEY);
            document.querySelector('.main-content')?.addEventListener('click', (e) => {
                const link = e.target.closest?.('a[href]');
                if (!link || link.hasAttribute('download')) return;
                const href = link.getAttribute('href') || '';
                if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                    sessionStorage.setItem(DASH_ORIGIN_KEY, dashUrl);
                }
            });
        }
        document.querySelector('.sidebar')?.addEventListener('click', (e) => {
            if (e.target.closest?.('a')) sessionStorage.removeItem(DASH_ORIGIN_KEY);
        });
        if (!isDash && backBtn && dashUrl) {
            const fromQuery = new URLSearchParams(window.location.search).get('from') === 'dashboard';
            if (sessionStorage.getItem(DASH_ORIGIN_KEY) === dashUrl || fromQuery) {
                backBtn.hidden = false;
            }
            backBtn.addEventListener('click', () => {
                sessionStorage.removeItem(DASH_ORIGIN_KEY);
            });
        }
    } catch (_) {}
});
