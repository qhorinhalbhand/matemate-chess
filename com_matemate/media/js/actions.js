(() => {
    'use strict';
    const pending = new WeakMap();
    const dirty = new WeakSet();
    for (const type of ['input', 'change']) {
        document.addEventListener(type, event => {
            const region = event.target.closest('#mm-event-detail');
            if (region) dirty.add(region);
        });
    }
    async function request(url, options) {
        const response = await fetch(url, {...options, mode: 'same-origin', cache: 'no-store', redirect: 'error'});
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response;
    }
    async function refresh(id) {
        const current = document.getElementById(id);
        if (!current) return;
        pending.get(current)?.abort();
        const controller = new AbortController();
        pending.set(current, controller);
        const response = await request(location.href, {signal: controller.signal});
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(id);
        if (dirty.has(current) || !next) throw new Error('Missing region');
        if (controller.signal.aborted || !current.isConnected) return;
        const open = [...current.querySelectorAll('details')].map(el => el.open);
        next.querySelectorAll('details').forEach((el,i) => {
            if (i < open.length) el.open = open[i];
        });
        const before = current.getBoundingClientRect().top;
        current.replaceWith(next);
        document.dispatchEvent(new CustomEvent('matemate:refresh', {detail: next}));
        window.scrollBy(0, next.getBoundingClientRect().top - before);
    }
    window.MateMateActions = {
        post: async (form, body, signal) => (await request(form.action, {method: 'POST', body, signal})).json(),
        refresh
    };
})();
