(() => {
    'use strict';
    const root = document.querySelector('[data-screen-key]');
    if (!root) return;
    const key = root.dataset.screenKey;
    const read = () => {
        try { return JSON.parse(localStorage.getItem(key)) || {}; }
        catch { return {}; }
    };
    if (root.classList.contains('mm-controls')) {
        const fields = [...root.querySelectorAll('[name]')];
        const initial = read();
        const lock = () => {
            root.querySelector('[name=round]').disabled = root.querySelector('[name=mode]').value === 'auto';
        };
        const save = step => {
            lock();
            const options = {step, changed: Date.now()};
            for (const f of fields) options[f.name] = f.type === 'checkbox' ? Number(f.checked) : f.value;
            localStorage.setItem(key, JSON.stringify(options));
        };
        for (const f of fields) {
            if (f.type === 'checkbox') f.checked = initial[f.name] === 1;
            else if ([...f.options].some(o => o.value === initial[f.name])) f.value = initial[f.name];
            f.addEventListener('change', () => save(0));
        }
        lock();
        for (const b of root.querySelectorAll('[data-step]')) b.addEventListener('click', () => save(Number(b.dataset.step)));
        return;
    }

    const grid = root.querySelector('.mm-columns');
    const warning = root.querySelector('[role=alert]');
    let settings = read(), data, timer, rotation, request, page = 0, pages = 1;
    const node = (type, text) => {
        const element = document.createElement(type);
        element.textContent = text;
        return element;
    };

    function draw(step = 0) {
        root.classList.toggle('mm-light', settings.theme === 'light');
        if (!data) return;
        const long = data.panels.some(panel => panel.rows.some(row => row.some(value => String(value).length > 38)));
        const columns = grid.clientWidth >= 1500 && !(long && data.panels.length === 1) ? 2 : 1;
        grid.classList.toggle('mm-long', long && grid.clientWidth / columns < 1300);
        const separate = data.panels.length > columns;
        const perPanel = separate ? 1 : Math.floor(columns / data.panels.length);
        const deck = [];
        grid.replaceChildren();
        for (const panel of data.panels) {
            const tables = [];
            for (let i = 0; i < perPanel; i++) {
                const table = document.createElement('table');
                table.append(node('caption', panel.title));
                const header = table.createTHead().insertRow();
                for (const name of panel.head) header.append(node('th', name));
                table.createTBody();
                grid.append(table);
                tables.push(table);
            }
            deck.push({panel, tables});
        }
        // Measure the actual template font and heading, then reserve a constant row
        // height so the page boundaries stay put when a result arrives.
        const first = deck[0].tables[0];
        const row = first.tBodies[0].insertRow();
        row.insertCell().textContent = '1';
        const height = row.getBoundingClientRect().height;
        const count = Math.max(1, Math.floor((grid.clientHeight - first.offsetHeight + height - 2) / height));
        row.remove();
        const capacity = count * perPanel;
        const lengths = deck.map(d => Math.max(1, Math.ceil(d.panel.rows.length / capacity)));
        pages = separate ? lengths.reduce((a,b) => a+b) : Math.max(...lengths);
        page = (page + step + pages) % pages;
        let offset = 0;
        deck.forEach(({panel,tables}, index) => {
            const local = separate ? page - offset : page % lengths[index];
            offset += lengths[index];
            tables.forEach((table, i) => {
                if (local < 0 || local >= lengths[index]) { table.remove(); return; }
                const start = local * capacity + i * count;
                const body = table.tBodies[0];
                for (const values of panel.rows.slice(start, start + count)) {
                    const tr = body.insertRow();
                    for (const value of values) tr.insertCell().append(node('span', value));
                }
                if (!panel.rows.length && !i) {
                    const cell = body.insertRow().insertCell();
                    cell.colSpan = panel.head.length;
                    cell.textContent = panel.empty;
                } else if (!body.rows.length && i) table.remove();
            });
        });
        root.querySelector('output').textContent = (page + 1) + ' / ' + pages;
    }

    async function poll() {
        clearTimeout(timer);
        request?.abort();
        const current = request = new AbortController();
        const timeout = setTimeout(() => current.abort(), 9000);
        const url = new URL(root.dataset.url, location.href);
        for (const field of ['mode','round','ratings']) {
            if (settings[field] != null) url.searchParams.set(field, settings[field]);
        }
        url.searchParams.set('revision', data?.revision || '');
        try {
            const result = await fetch(url, {cache:'no-store', signal:current.signal});
            if (request !== current) return;
            if ([401,403,404].includes(result.status) || result.redirected) {
                data = null;
                grid.replaceChildren();
                root.querySelector('header strong').textContent = root.querySelector('header span').textContent = '';
                root.querySelector('output').textContent = '';
                warning.textContent = root.dataset.denied;
                return;
            }
            if (!result.ok) throw Error();
            const next = await result.json();
            if (current !== request) return;
            warning.textContent = '';
            if (next.revision) {
                if (next.scene !== data?.scene) page = 0;
                data = next;
                root.querySelector('header strong').textContent = data.title;
                root.querySelector('header span').textContent = data.meta;
                draw();
            }
        } catch {
            if (current === request) warning.textContent = root.dataset.stale;
        } finally {
            clearTimeout(timeout);
            if (current === request) timer = setTimeout(poll, 3000);
        }
    }

    function rotate() {
        clearInterval(rotation);
        const seconds = Number(settings.seconds ?? 10);
        if (seconds >= 5) rotation = setInterval(() => { if (pages > 1) draw(1); }, seconds * 1000);
    }
    window.addEventListener('storage', event => {
        if (event.key !== key) return;
        settings = read();
        rotate();
        draw(Number(settings.step) || 0);
        poll();
    });
    window.addEventListener('resize', () => draw());
    window.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') draw(e.key === 'ArrowRight' ? 1 : -1);
    });
    root.querySelector('button').addEventListener('click', () =>
        document.fullscreenElement ? document.exitFullscreen() : root.requestFullscreen());
    draw();
    rotate();
    poll();
})();
