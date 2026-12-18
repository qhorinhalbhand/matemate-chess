(() => {
    'use strict';
    const form = document.querySelector('form[data-mm-directory]');
    if (!form) return;
    const results = document.querySelector('[data-mm-results]');
    const status = document.querySelector('[data-mm-status]');
    const initial = new URLSearchParams(location.search);
    let sort = initial.get('mm_sort');
    let direction = initial.get('mm_dir');
    let timer;
    let pending;

    function update(delay = 0) {
        clearTimeout(timer);
        pending?.abort();
        results.setAttribute('aria-busy', 'true');
        timer = setTimeout(refresh, delay);
    }

    async function refresh() {
        const request = new AbortController();
        pending = request;
        // Keep Joomla's current menu path, language and non-SEF routing parameters.
        const url = new URL(location.href);
        const params = url.searchParams;
        for (const key of [...params.keys()]) {
            if (key.startsWith('mm_') || key === 'task') params.delete(key);
        }
        for (const [key, value] of new FormData(form)) {
            if (key.startsWith('mm_') && value) params.set(key, value);
        }
        if (sort) {
            params.set('mm_sort', sort);
            params.set('mm_dir', direction || 'desc');
        }
        try {
            const response = await fetch(url, {signal: request.signal, mode: 'same-origin', cache: 'no-store'});
            if (!response.ok) throw new Error();
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.querySelector('[data-mm-results]');
            if (!next) throw new Error();
            if (request.signal.aborted) return;

            const headers = [...results.querySelectorAll('[data-mm-sort]')];
            const index = headers.indexOf(document.activeElement);
            results.replaceChildren(...next.childNodes);
            if (index >= 0) results.querySelectorAll('[data-mm-sort]')[index]?.focus({preventScroll: true});
            status.classList.add('visually-hidden');
            status.textContent = [...results.querySelectorAll('section')].map(section =>
                section.querySelector('h2').textContent + ' · ' + section.querySelector('[data-mm-count]').textContent
            ).join('. ');
            history.replaceState(history.state, '', url);
        } catch {
            if (request.signal.aborted) return;
            status.classList.remove('visually-hidden');
            status.textContent = status.dataset.error;
        } finally {
            if (!request.signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    form.elements.mm_q.addEventListener('input', () => update(200));
    form.addEventListener('change', event => {
        if (event.target !== form.elements.mm_q) update();
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        update();
    });
    function plainClick(event) {
        return !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0;
    }
    form.querySelector('[data-mm-reset]').addEventListener('click', event => {
        if (!plainClick(event)) return;
        event.preventDefault();
        for (const control of form.querySelectorAll('[name^="mm_"]')) {
            if (control.type === 'checkbox') control.checked = false;
            else control.value = '';
        }
        sort = direction = '';
        update();
    });
    results.addEventListener('click', event => {
        const link = event.target.closest('[data-mm-sort]');
        if (!link || !plainClick(event)) return;
        event.preventDefault();
        sort = link.dataset.mmSort;
        direction = link.dataset.mmDir;
        update();
    });
})();
