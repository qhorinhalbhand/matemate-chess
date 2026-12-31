(() => {
    'use strict';
    if (window.MateMateActions) return;
    const pending = new WeakMap();
    const dirty = new WeakSet();
    for (const type of ['input', 'change']) {
        document.addEventListener(type, event => {
            if (event.target.closest('.mm-result-filter')) return;
            const region = event.target.closest('#mm-event-detail,#mm-helper-detail');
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
        const focused = document.activeElement;
        const game = focused.closest('[data-game]')?.dataset.game;
        const anchor = game ? focused.closest('[data-game]') : current;
        const before = anchor.getBoundingClientRect().top;
        filters(next, current);
        const replacement = game && next.querySelector('[data-game="'+game+'"]');
        if (current.querySelector('.mm-result-filter select:has(option:checked:not([value="0"]))')) {
            // A second click must not land on the board that just moved up.
            const guard = event => {
                if (event.detail && next.contains(event.target) && event.target.closest('button')) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            };
            document.addEventListener('click',guard,true);
            setTimeout(() => document.removeEventListener('click',guard,true),350);
        }
        current.replaceWith(next);
        document.dispatchEvent(new CustomEvent('matemate:refresh', {detail: next}));
        if (replacement && !replacement.hidden) {
            replacement.tabIndex = -1;
            replacement.focus({preventScroll:true});
            window.scrollBy(0, replacement.getBoundingClientRect().top - before);
        }
    }
    window.MateMateActions = {
        post: async (form, body, signal) => (await request(form.action, {method: 'POST', body, signal})).json(),
        refresh
    };

    const de = document.documentElement.lang.startsWith('de');
    function filters(scope, previous) {
        const old = previous?.querySelectorAll('.mm-result-filter');
        scope.querySelectorAll('.matemate-round').forEach((round,index) => {
            const games = [...round.querySelectorAll('.matemate-single-game[data-game]')];
            if (!games.length) return;
            const bar = document.createElement('div');
            bar.className = 'mm-result-filter';
            const search = document.createElement('input');
            search.type = 'search';
            search.placeholder = de ? 'Brett oder Name' : 'Board or name';
            search.setAttribute('aria-label', search.placeholder);
            const mode = document.createElement('select');
            mode.setAttribute('aria-label', de ? 'Ergebnisse' : 'Results');
            const choices = de ? ['Alle','Offen','Abgeschlossen','Stichkampf'] : ['All','Open','Completed','Playoff'];
            if (!games[0].closest('.mm-duel')) choices.pop();
            choices.forEach((text,i) => mode.add(new Option(text,String(i))));
            const count = document.createElement('output');
            search.value = old?.[index]?.querySelector('input').value || '';
            mode.value = old?.[index]?.querySelector('select').value || '0';
            bar.append(search,mode,count);
            (games[0].closest('.mm-duel') || games[0]).before(bar);
            const fold = value => value.toLocaleLowerCase().normalize('NFD').replace(/\p{M}/gu,'');
            const names = games.map(g => fold(g.firstElementChild.textContent));
            const open = games.filter(g => g.dataset.open === '1').length;
            function filter() {
                const term = fold(search.value.trim());
                let hits = 0;
                games.forEach((g,i) => {
                    const duel = g.closest('.mm-duel');
                    const done = duel ? duel.dataset.decided === '1' : g.dataset.open !== '1';
                    g.hidden = (mode.value==='1' && done) || (mode.value==='2' && !done)
                        || (mode.value==='3' && duel?.dataset.tiebreak!=='1') || !names[i].includes(term);
                    if (!g.hidden) hits++;
                });
                const duels = [...round.querySelectorAll('.mm-duel')];
                for (const duel of duels) duel.hidden = !duel.querySelector('[data-game]:not([hidden])');
                const decided = duels.filter(d => d.dataset.decided === '1').length;
                count.textContent = (duels.length ? decided+'/'+duels.length+(de?' Duelle · ':' duels · ') : '') + (games.length-open)+' / '+games.length+(de?' gemeldet · ':' reported · ')+hits+(de?' sichtbar':' visible');
            }
            bar.addEventListener('input',filter);
            filter();
        });
    }
    const detail = document.getElementById('mm-event-detail');
    if (detail) filters(detail);
    const active = new Set();
    const notices = new Map();
    const keyOf = form => form.elements.game_id ? 'g' + form.elements.game_id.value : 'm' + form.elements.match_id?.value;
    let generation = 0;
    document.addEventListener('submit', async event => {
        const form = event.target;
        const region = form.closest('#mm-event-detail,#mm-helper-detail');
        if (!region || event.defaultPrevented || !event.submitter) return;
        const task = form.elements.matemate_task?.value;
        if (!['single_result','single_correct','set_result','correct_result'].includes(task)) return;
        if (!form.elements.return_id || !form.elements.game_id && !form.elements.match_id) return;
        event.preventDefault();
        const key = keyOf(form);
        if (active.has(key)) return;
        active.add(key);
        ++generation;
        pending.get(region)?.abort();
        const data = new FormData(form, event.submitter);
        data.set('event_feedback', '1');
        const status = document.createElement('span');
        status.setAttribute('role','status');
        status.textContent = de ? 'Speichern …' : 'Saving …';
        form.querySelector('[role=status]')?.remove();
        form.append(status);
        form.setAttribute('aria-busy','true');
        try {
            const result = await window.MateMateActions.post(form,data);
            if (result.error) {
                status.textContent = result.error;
            } else if (Number(result.id) === Number(data.get('return_id')) && result.id) {
                status.textContent = de ? '✓ Gespeichert' : '✓ Saved';
            } else throw new Error();
        } catch {
            status.textContent = de ? 'Speicherstatus unklar. Ergebnis prüfen.' : 'Save uncertain. Check the result.';
        }
        notices.set(key,status);
        // Keep this game locked until the authoritative state has arrived.
        if (notices.size !== active.size) return;
        const revision = generation;
        try {
            await refresh(region.id);
            if (revision !== generation) return;
            const updated = document.getElementById(region.id);
            for (const [id,notice] of notices) {
                const target = [...updated.querySelectorAll('form')].find(f => keyOf(f) === id)
                    || updated.querySelector('[data-game="'+id.slice(1)+'"]') || updated;
                target.append(notice);
                if (notice.textContent.startsWith('✓')) setTimeout(() => notice.remove(),2500);
            }
            notices.clear();
            active.clear();
        } catch {
            if (revision !== generation) return;
            for (const notice of notices.values()) {
                notice.textContent += de ? ' Ansicht veraltet. Bitte neu laden.' : ' View outdated. Please refresh.';
            }
        }
    });
})();
