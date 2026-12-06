document.addEventListener('DOMContentLoaded', () => {
    const resultFor = (form) => form.parentElement.querySelector('[data-live-results]')
        || [...form.parentElement.children].find((element) => element.classList?.contains('table-wrap') || element.classList?.contains('timeline'));

    document.querySelectorAll('.main-content form.search-form[method="GET"]').forEach((form) => {
        const input = form.querySelector('input[name="search"]');
        const target = resultFor(form);
        if (!input || !target) return;

        const status = document.createElement('span');
        status.className = 'live-search-status';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.append(status);
        let timer;
        let controller;
        let sequence = 0;

        const search = async () => {
            controller?.abort();
            controller = new AbortController();
            const current = ++sequence;
            const url = new URL(form.action, window.location.href);
            new FormData(form).forEach((value, key) => url.searchParams.set(key, value));
            status.textContent = 'Searching…';
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                });
                if (!response.ok) throw new Error('Search unavailable');
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const forms = [...document.querySelectorAll('.main-content form.search-form[method="GET"]')];
                const incoming = page.querySelectorAll('.main-content form.search-form[method="GET"]')[forms.indexOf(form)];
                const replacement = incoming && resultFor(incoming);
                if (!replacement || current !== sequence) return;
                target.replaceChildren(...[...replacement.childNodes].map((node) => document.importNode(node, true)));
                const count = form.parentElement.querySelector('.panel-title .status-pill');
                const nextCount = incoming.parentElement.querySelector('.panel-title .status-pill');
                if (count && nextCount) count.textContent = nextCount.textContent;
                window.history.replaceState({}, '', url);
                const filtered = [...new FormData(form).values()].some(value => String(value).trim());
                status.textContent = filtered ? 'Results updated' : 'All records';
                window.lucide?.createIcons();
            } catch (error) {
                if (error.name !== 'AbortError' && current === sequence) status.textContent = 'Search unavailable. Press Search to retry.';
            }
        };
        const schedule = () => {
            clearTimeout(timer);
            // Invalidate the previous response as soon as typing changes, not after the debounce.
            sequence++;
            controller?.abort();
            status.textContent = 'Searching…';
            timer = setTimeout(search, 250);
        };
        input.addEventListener('input', schedule);
        form.querySelectorAll('select').forEach((select) => select.addEventListener('change', schedule));
    });
});
