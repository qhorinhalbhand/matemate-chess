(() => {
    'use strict';
    const root = document.querySelector('[data-screen-key]');
    if (!root) return;
    const key = root.dataset.screenKey;
    const read = () => {
        try { return JSON.parse(localStorage.getItem(key)) || {}; }
        catch { return {}; }
    };
    // Each column can be mixed independently within its contrast range.
    const palettes = {
        dark: {
            ink: ['#f7fbff','#d7ecff','#dcffe2','#fff0c4','#f4e3ff'],
            back: ['#071727','#071b37','#07221a','#241b0c','#1d1231'],
            stripe: ['#132c43','#173352','#153b2a','#3e3118','#352548'],
            accent: ['#7de8d2','#97cdff','#9ceaac','#ffdb76','#dbbaff']
        },
        light: {
            ink: ['#10223b','#072951','#113e23','#472c06','#381550'],
            back: ['#ffffff','#f2f8ff','#f4fff4','#fffbea','#fcf6ff'],
            stripe: ['#e7f0f7','#dbeaff','#d9efdf','#f6e8c1','#ebdef8'],
            accent: ['#005b56','#134e91','#16612a','#734700','#642789']
        }
    };
    function design(element, options) {
        const colors = options.theme === 'light' ? palettes.light : palettes.dark;
        for (const [field, values] of Object.entries({...colors, heading:colors.accent})) {
            const index = Number(options[field]);
            element.style.setProperty('--' + field, values[index] || values[0]);
        }
    }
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
            design(root.querySelector('.mm-preview'), options);
            localStorage.setItem(key, JSON.stringify(options));
        };
        for (const f of fields) {
            if (f.type === 'checkbox') f.checked = initial[f.name] == null ? f.defaultChecked : initial[f.name] === 1;
            else if (f.name === 'screenImage') f.value = initial[f.name] || '';
            else if ([...f.options].some(o => o.value === initial[f.name])) f.value = initial[f.name];
            f.addEventListener('change', () => save(0));
        }
        lock();
        design(root.querySelector('.mm-preview'), initial);
        root.querySelector('[data-reset]').addEventListener('click', () => {
            for (const field of root.querySelectorAll('[data-color],[name=theme]')) field.selectedIndex = 0;
            save(0);
        });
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

    const brand = root.querySelector('[data-brand]');
    const logo = root.querySelector('[data-logo]');
    function showImages() {
        brand.hidden = !data || settings.brand === 0 || !brand.naturalWidth;
        logo.hidden = !data?.logo || settings.logo === 0 || !logo.naturalWidth;
    }
    for (const image of [brand, logo]) {
        image.addEventListener('load', () => draw());
        image.addEventListener('error', () => draw());
    }
    function draw(step = 0) {
        design(root, settings);
        showImages();
        root.classList.toggle('mm-light', settings.theme === 'light');
        if (!data) return;
        const long = data.panels.some(panel => panel.rows.some(row => row.some(value => String(value).length > 38)));
        const ceremony = data.panels[0].awards && data.panels.length > 1;
        const stacked = ceremony && settings.mode === 'final' && grid.clientHeight >= (long ? 440 : 320);
        grid.classList.toggle('mm-stacked', Boolean(stacked));
        const columns = !ceremony && grid.clientWidth >= 1500 && !(long && data.panels.length === 1) ? 2 : 1;
        grid.classList.toggle('mm-long', long && grid.clientWidth / columns < 1300);
        const separate = !stacked && data.panels.length > columns;
        const perPanel = separate || stacked ? 1 : Math.floor(columns / data.panels.length);
        const deck = [];
        grid.replaceChildren();
        for (const panel of data.panels) {
            const tables = [];
            for (let i = 0; i < perPanel; i++) {
                const table = document.createElement('table');
                if (panel.awards) table.className = 'mm-awards';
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
        const heading = first.offsetHeight - height;
        const space = grid.clientHeight - heading - 2;
        const available = stacked ? space - heading - parseFloat(getComputedStyle(grid).rowGap) : space;
        const count = Math.max(1, Math.floor(available / height));
        row.remove();
        const awardCount = Math.min(deck[0].panel.rows.length, Math.max(1, Math.floor(count / 2)));
        const counts = stacked ? [awardCount, Math.max(1, count - awardCount)] : deck.map(() => count);
        const lengths = deck.map((d,i) => Math.max(1, Math.ceil(d.panel.rows.length / (counts[i] * perPanel))));
        pages = separate ? lengths.reduce((a,b) => a+b) : Math.max(...lengths);
        page = (page + step + pages) % pages;
        let offset = 0;
        deck.forEach(({panel,tables}, index) => {
            const local = separate ? page - offset : page % lengths[index];
            offset += lengths[index];
            tables.forEach((table, i) => {
                if (local < 0 || local >= lengths[index]) { table.remove(); return; }
                const count = counts[index];
                const start = (local * perPanel + i) * count;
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
        for (const field of ['mode','round','ratings','screenImage']) {
            if (settings[field] != null) url.searchParams.set(field, settings[field]);
        }
        url.searchParams.set('revision', data?.revision || '');
        try {
            const result = await fetch(url, {cache:'no-store', signal:current.signal});
            if (request !== current) return;
            if ([401,403,404].includes(result.status) || result.redirected) {
                data = null;
                logo.removeAttribute('src');
                showImages();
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
                if (next.logo !== data?.logo) {
                    if (next.logo) logo.src = next.logo;
                    else logo.removeAttribute('src');
                }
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
