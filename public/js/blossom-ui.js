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

    setTheme(root.dataset.theme === 'dark' ? 'dark' : 'light');
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark'));
    });

    const shell = document.querySelector('[data-app-shell]:not(.settings-only)');
    const sidebarButton = document.querySelector('[data-sidebar-toggle]');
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
