(() => {
    'use strict';
    for (const root of document.querySelectorAll('[data-plan],[data-plan-manage]')) {
        const get = name => root.querySelector('[data-' + name + ']');
        const config = root.hasAttribute('data-plan');
        const labels = root.dataset, form = root.form, search = get('filter');
        const source = get('source'), method = get('method'), frequency = get('frequency');
        const selected = new Set(), limits = new Map(), cache = new Map();
        const value = name => get(name).value;
        const button = (text, run) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-outline-secondary text-start text-break';
            b.textContent = text;
            b.addEventListener('click',run);
            return b;
        };
        let rows = config ? [] : JSON.parse(get('pool').value);
        let current, pool = [], manual = {}, page = 40, request = 0;
        const line = row => [row.eco,row.name,row.moves].filter(Boolean).join(' · ');
        const length = row => Math.min(row.steps.length,Math.max(1,Math.trunc((limits.get(row.id) ?? +value('limit')) || row.steps.length)));
        const key = row => row.steps[length(row)-1]?.[2];
        function preview(row) {
            current = row;
            get('preview').hidden = !row;
            if (!row) return;
            const ply = config ? length(row) : row.ply;
            const fen = config ? row.steps[ply-1][1] : row.fen;
            const moves = config ? row.steps.slice(0,ply).map(step=>step[0]).join('') : row.moves;
            get('title').textContent = row.eco + ' ' + row.name;
            get('line').textContent = [moves, ply + ' ' + labels.ply, fen.split(' ')[1]==='w' ? labels.white : labels.black].join(' · ');
            window.mmDrawPosition(get('preview').querySelector('[data-diagram]'),fen);
            if (config) {
                get('prev').disabled = ply===1;
                get('next').disabled = ply===row.steps.length;
            } else {
                for (const b of root.querySelectorAll('[data-set]')) {
                    b.form.elements.plan_id.value = row.id;
                    b.disabled = row.reserved;
                }
            }
        }
        function list() {
            const items = get('list'), words = search.value.toLowerCase().trim().split(/\s+/);
            const select = config && source.value==='selected';
            const matches = (select && !get('selected').checked ? rows : pool)
                .filter(row => words.every(word => line(row).toLowerCase().includes(word)));
            items.replaceChildren();
            if (!matches.length) items.textContent = labels.empty;
            for (const row of matches.slice(0,page)) {
                const item = document.createElement('div');
                if (select) {
                    const box = document.createElement('input');
                    box.type = 'checkbox';
                    box.setAttribute('aria-label',line(row));
                    box.checked = selected.has(row.id);
                    box.addEventListener('change',()=>{
                        if (box.checked) selected.add(row.id);
                        else selected.delete(row.id);
                        current = row;
                        sync(false);
                        if (get('selected').checked) list();
                    });
                    item.append(box);
                }
                item.append(button(line(row)+(row.reserved?' · '+labels.unavailable:''),()=>{
                    preview(row);
                    if (config) sync(false);
                }));
                items.append(item);
            }
            get('more').hidden = matches.length<=page;
        }
        search.addEventListener('input',()=>{page=40;list();});
        get('more').addEventListener('click',()=>{page+=40;list();});
        if (!config) {
            pool=rows;
            list();
            continue;
        }
        const count = get('count-text'), payload = form.elements.opening_config;
        const rounds = form.elements.rounds, ranges = get('ranges');
        function sync(refresh = true) {
            const fixed = frequency.value==='fixed', select = source.value==='selected';
            const range = ['eco','catalog'].includes(source.value);
            const slots = fixed ? 1 : Math.max(1,Math.min(30,+labels.plan || +rounds?.value || 1));
            const unique = !fixed && get('unique').checked;
            get('unique').parentNode.hidden = fixed;
            get('selected').parentNode.hidden = !select;
            ranges.parentNode.hidden = !range;
            const codes = ranges.value.toUpperCase().split(/[,;\n]+/).map(x=>x.trim().split(/\s*[-–]\s*/));
            pool = rows.filter(row => range ? codes.some(([a,b=a])=>a && a<=row.eco && row.eco<=b)
                : !select || selected.has(row.id));
            const ids = new Map(pool.map(row=>[row.id,row]));
            if (!current || (!ids.has(current.id) && !select)) current = pool[0] || (select && rows[0]);
            const distinct = new Set(pool.map(key)).size;
            let error = !pool.length || (unique && distinct<slots) ? labels.shortage : '';
            const used = new Set(), settings = {};
            get('slots').replaceChildren();
            if (method.value!=='random') {
                for (let i=1;i<=slots;i++) {
                    const item = document.createElement('div'), entry = ids.get(manual[i]);
                    item.textContent = (fixed ? frequency.selectedOptions[0].text : labels.roundlabel+' '+i) + ' · ';
                    if (entry) {
                        settings[i] = entry.id;
                        if (unique && used.has(key(entry))) error = labels.duplicate;
                        used.add(key(entry));
                        item.append(button(entry.name,()=>preview(entry)),button(labels.clear,()=>{delete manual[i];sync(false);}));
                    } else if (method.value==='manual' && !error) error = labels.missing;
                    const add = button(labels.assign,()=>{manual[i]=current.id;sync(false);});
                    add.disabled = !ids.has(current?.id);
                    item.append(add);
                    get('slots').append(item);
                }
            }
            count.textContent = pool.length+' · '+distinct+' '+labels.count+(error?' · '+error:'');
            count.classList.toggle('fw-bold',!!error);
            search.setCustomValidity(error);
            payload.value = JSON.stringify({source:source.value, selected:select?[...selected]:[], ranges:ranges.value,
                frequency:frequency.value, method:method.value, release:value('release'), manual:settings,
                unique, limit:+value('limit'), limits:Object.fromEntries([...limits].filter(([id])=>ids.has(id)))});
            if (refresh) list();
            preview(current);
        }
        async function load() {
            const revision = ++request;
            root.hidden = root.disabled = !+labels.plan && form.elements.discipline?.value!=='opening';
            if (root.hidden) return;
            const type = source.value==='catalog'?'catalog':'club';
            current = undefined;
            rows = [];
            sync();
            count.textContent = labels.loading;
            try {
                if (!cache.has(type)) {
                    const body = new FormData(form);
                    body.set('matemate_task','plan_preview');
                    body.set('source',type);
                    const response = await fetch(form.action || location.href,{method:'POST',body});
                    const data = await response.json();
                    if (!response.ok || !Array.isArray(data)) throw new Error();
                    cache.set(type,data);
                }
                if (revision===request) {rows=cache.get(type);sync();}
            } catch {
                if (revision===request) count.textContent=labels.failed;
            }
        }
        for (const [action,delta] of [['prev',-1],['next',1],['full',0]]) {
            get(action).addEventListener('click',()=>{
                limits.set(current.id,delta ? length(current)+delta : 0);
                sync(false);
            });
        }
        get('limit').addEventListener('input',()=>{limits.clear();sync(false);});
        for (const control of [frequency,method,get('release'),get('unique'),get('selected'),ranges,rounds]) {
            control?.addEventListener('input',()=>sync());
            control?.addEventListener('change',()=>sync());
        }
        source.addEventListener('change',load);
        form.elements.discipline?.addEventListener('change',load);
        form.elements.youth_event?.addEventListener('change',load);
        const details = root.closest('details');
        if (+labels.plan && details) details.addEventListener('toggle',()=>{if(details.open)load();});
        else load();
    }
})();
