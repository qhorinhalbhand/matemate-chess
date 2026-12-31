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
        if (!element) return;
        const colors = options.theme === 'light' ? palettes.light : palettes.dark;
        for (const [field, values] of Object.entries({...colors, heading:colors.accent})) {
            const index = Number(options[field]);
            element.style.setProperty('--' + field, values[index] || values[0]);
        }
    }
    const defaults = {layout:'auto', density:'normal', scale:'100'};
    const remote = root.classList.contains('mm-controls');
    const fields = [...root.querySelectorAll('[name]')];
    function syncLayout(options) {
        for (const f of fields) {
            if (!(f.name in defaults)) continue;
            f.value = options[f.name] ?? defaults[f.name];
            if (!f.value) f.value = defaults[f.name];
            if (f.name === 'scale') root.querySelector('[data-scale]').textContent = f.value + '%';
        }
    }
    function updateLayout(patch) {
        const options = {...read(), ...patch, step:0, changed:Date.now()};
        syncLayout(options);
        localStorage.setItem(key, JSON.stringify(options));
        if (!remote) { settings = options; draw(); }
    }
    syncLayout(read());
    for (const field of fields.filter(f => f.name in defaults)) {
        field.addEventListener(field.type === 'range' ? 'input' : 'change', () => {
            updateLayout({layout:'manual', [field.name]:field.value});
        });
    }
    for (const b of root.querySelectorAll('[data-default]')) {
        b.addEventListener('click', () => {
            const field = b.dataset.default;
            updateLayout(field === 'all' ? defaults : {[field]:defaults[field]});
        });
    }
    if (remote) {
        window.addEventListener('storage', e => { if (e.key === key) syncLayout(read()); });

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
            if (f.name in defaults) continue;
            if (f.type === 'checkbox') f.checked = initial[f.name] == null ? f.defaultChecked : initial[f.name] === 1;
            else if (f.name === 'screenImage') f.value = initial[f.name] || '';
            else if (f.options && [...f.options].some(o => o.value === initial[f.name])) f.value = initial[f.name];
            f.addEventListener('change', () => save(0));
        }
        lock();
        design(root.querySelector('.mm-preview'), initial);
        root.querySelector('[data-reset]')?.addEventListener('click', () => {
            for (const field of root.querySelectorAll('[data-color],[name=theme]')) field.selectedIndex = 0;
            save(0);
        });
        for (const b of root.querySelectorAll('[data-step]')) b.addEventListener('click', () => save(Number(b.dataset.step)));
        return;
    }

    const grid = root.querySelector('.mm-columns');
    const warning = root.querySelector('[role=alert]');
    function preferences() {
        const options = read();
        if (data?.design !== false) return options;
        const {mode, round, ratings, step} = options;
        return {mode, round, ratings, step};
    }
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
        if (step && renderPage) { renderPage(step); return; }
        const manual = settings.layout === 'manual';
        const density = manual ? settings.density : 'normal';
        const scale = manual ? Math.max(70, Math.min(150, Number(settings.scale) || 100)) : 100;
        const summary = data.panels.find(p => p.summary)?.summary;
        root.querySelector('header span').textContent = data.meta + (summary ? ' · ' + summary : '');
        // Fit tries the largest readable type first. Manual mode never overrides the director.
        const attempts = [[scale,density]];
        if (settings.layout === 'fit') {
            for (let size = 100; size >= 70; size -= 5) attempts.push([size,'compact']);
        }
        for (const [size,spacing] of attempts) {
            grid.style.fontSize = 'max(14px, ' + size + '%)';
            grid.dataset.density = spacing;
            const layout = measure();
            renderPage = layout.render;
            pages = layout.pages;
            if (pages === 1) break;
        }
        renderPage(0);
    }

    let renderPage;
    function compactTree(panel) {
        const size = parseFloat(getComputedStyle(grid).fontSize);
        const limit = Math.max(1,Math.floor((grid.clientHeight - 2*size)/(9*size)));
        const pages = Math.ceil(panel.branches.length/limit);
        function node(tag, label) {
            const element = document.createElement(tag);
            element.textContent = label;
            return element;
        }
        function card([first,second,score]) {
            const el = document.createElement('article');
            el.append(node('span',first),node('span',second),node('strong',score));
            return el;
        }
        return {pages,render(step) {
            page = step ? (page + step + pages) % pages : Math.min(page,pages-1);
            const tree = document.createElement('div');
            tree.className = 'mm-compact-tree';
            tree.append(node('b',panel.title),node('b',panel.nextTitle));
            for (const branch of panel.branches.slice(page*limit,(page+1)*limit)) {
                const left = document.createElement('div');
                left.append(...branch.current.map(card));
                tree.append(left,card(branch.next));
            }
            grid.replaceChildren(tree);
            root.querySelector('output').textContent = (page+1)+' / '+pages;
        }};
    }

    function measure() {
        const panels = data.panels;
        if (panels[0]?.branches?.length) return compactTree(panels[0]);
        const ceremony = panels[0]?.awards && panels.length > 1;
        const style = getComputedStyle(grid);
        const em = parseFloat(style.fontSize);
        const gap = parseFloat(style.rowGap);
        const space = grid.clientHeight - 1;
        const stacked = ceremony && settings.mode === 'final' && space >= 18 * em;
        const wide = panels.some(p => p.head.length >= 4 && !p.ranking);
        // Keep the square board out of table width measurement and row pagination.
        const pinned = data.board && panels.length && settings.pinBoard !== 0 &&
            grid.clientWidth >= 48 * em;
        const side = pinned ? Math.min(grid.clientWidth * .42, space) : grid.clientWidth;
        const available = grid.clientWidth - (pinned ? side + gap : 0);
        const columns = !ceremony && available >= (wide ? 76 : 62) * em + gap ? 2 : 1;
        const separate = !stacked && panels.length > columns;
        const split = columns === 2 && panels.length === 1;
        const width = (available - gap * (columns - 1)) / columns;
        grid.classList.toggle('mm-narrow', width < 30 * em);
        grid.classList.toggle('mm-stacked', Boolean(stacked));
        grid.replaceChildren();
        let figure;
        if (data.board) {
            figure = node('figure', '');
            figure.className = 'mm960';
            figure.style.width = side + 'px';
            const {number, position, pending} = data.board;
            const label = settings.boardNumber === 0 ? 'Chess960' : 'Chess960 #' + number;
            const opening = 'moves' in data.board;
            if (opening) {
                figure.classList.add('mm-screen-opening');
                const caption = node('figcaption', data.board.title);
                caption.append(node('strong', data.board.turn));
                figure.append(caption, node('div', data.board.moves));
            } else figure.append(node('figcaption', pending || label));
            if (position) {
                const board = node('div', '');
                board.dataset.diagram = '';
                board.dataset.position = position;
                board.setAttribute('role','img');
                const size = Math.max(70, Math.min(100, Number(settings.boardSize) || 100));
                board.style.width = Math.max(0, Math.min(side, space - (opening ? 6 : 2) * em)) * size / 100 + 'px';
                board.classList.toggle('mm-no-axes', settings.axes === 0);
                window.mmDrawPosition(board, position);
                figure.append(board);
            }
        }
        // Measure complete tables at their final width. Freeze column widths before
        // removing off-page rows, so late results and short pages don't resize names.
        const deck = panels.map(panel => {
            const table = document.createElement('table');
            table.style.width = width + 'px';
            if (panel.awards) table.className = 'mm-awards';
            table.append(node('caption', panel.title));
            const header = table.createTHead().insertRow();
            panel.head.forEach((name,i) => {
                const th = node('th', name);
                const compact = panel.awards ? i >= 2 : i === 0 || (i > 1 && (panel.ranking || i === panel.head.length - 1));
                if (compact) th.className = 'mm-value';
                header.append(th);
            });
            const body = table.createTBody();
            for (const values of panel.rows) {
                const row = body.insertRow();
                values.forEach((value,i) => {
                    const cell = row.insertCell();
                    cell.className = header.cells[i].className;
                    cell.append(node('span', value));
                });
            }
            if (!panel.rows.length) {
                const cell = body.insertRow().insertCell();
                cell.colSpan = panel.head.length;
                cell.textContent = panel.empty;
            }
            grid.append(table);
            return {table,header,rows:[...body.rows]};
        });
        for (const {table,header} of deck) {
            const ratio = Math.min(1, width / table.getBoundingClientRect().width);
            const widths = [...header.cells].map(cell => cell.getBoundingClientRect().width * ratio);
            table.style.tableLayout = 'fixed';
            widths.forEach((w,i) => header.cells[i].style.width = w + 'px');
        }
        for (const d of deck) {
            const body = d.table.tBodies[0].getBoundingClientRect();
            d.heading = d.table.getBoundingClientRect().height - body.height;
            d.heights = d.rows.map(row => row.getBoundingClientRect().height);
            d.total = body.height;
        }
        const shared = stacked ? space - gap - deck[0].heading - deck[1].heading : 0;
        const awards = stacked ? Math.min(deck[0].total, Math.max(shared / 2, shared - deck[1].total)) : 0;
        const lengths = deck.map((d,i) => {
            const capacity = stacked ? (i ? shared - awards : awards) : space - d.heading;
            d.chunks = [];
            let remaining = 0;
            d.rows.forEach((row,index) => {
                if (!index || d.heights[index] > remaining) {
                    d.chunks.push([]);
                    remaining = capacity;
                }
                d.chunks.at(-1).push(row);
                remaining -= d.heights[index];
            });
            d.table.tBodies[0].replaceChildren();
            d.tables = split ? [d.table, d.table.cloneNode(true)] : [d.table];
            return Math.ceil(d.chunks.length / d.tables.length);
        });
        const boardPage = figure && !pinned ? 1 : 0;
        // Keep adjacent pool tables side by side. A long table retains its lane
        // until its final page, even when its neighbour has fewer rows.
        const starts = [];
        let pages = boardPage;
        const lanes = separate ? columns : Math.max(1, deck.length);
        for (let i = 0; i < deck.length; i += lanes) {
            const batch = lengths.slice(i, i + lanes);
            batch.forEach(() => starts.push(pages));
            pages += Math.max(...batch);
        }
        return {pages, render(step) {
            page = step ? (page + step + pages) % pages : Math.min(page, pages - 1);
            grid.replaceChildren();
            deck.forEach(({tables,chunks},i) => {
                if (page < boardPage) return;
                const local = separate ? page - starts[i] : (page - boardPage) % lengths[i];
                tables.forEach((table,j) => {
                    const chunk = chunks[local * tables.length + j];
                    if (!chunk) return;
                    table.tBodies[0].replaceChildren(...chunk);
                    grid.append(table);
                });
            });
            if (pinned || page < boardPage) grid.append(figure);
            root.querySelector('output').textContent = (page + 1) + ' / ' + pages;
        }};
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
                data = renderPage = null;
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
            if (warning.textContent && !next.revision) { warning.textContent = ''; draw(); }
            warning.textContent = '';
            if (next.revision) {
                if (next.scene !== data?.scene) page = 0;
                if (next.logo !== data?.logo) {
                    if (next.logo) logo.src = next.logo;
                    else logo.removeAttribute('src');
                }
                data = next;
                const previousSeconds = settings.seconds;
                settings = preferences();
                if (previousSeconds !== settings.seconds) rotate();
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
        const previous = settings;
        settings = preferences();
        syncLayout(settings);
        if (previous.seconds !== settings.seconds) rotate();
        draw(Number(settings.step) || 0);
        if (['mode','round','ratings','screenImage'].some(k => settings[k] !== previous[k])) poll();
    });
    new ResizeObserver(() => draw()).observe(grid);
    document.addEventListener('fullscreenchange', () => draw());
    document.fonts.ready.then(() => draw());
    window.addEventListener('keydown', e => {
        if (e.target.closest?.('input,select')) return;
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') draw(e.key === 'ArrowRight' ? 1 : -1);
    });
    root.querySelector('button').addEventListener('click', () =>
        document.fullscreenElement ? document.exitFullscreen() : root.requestFullscreen());
    draw();
    rotate();
    poll();
})();
