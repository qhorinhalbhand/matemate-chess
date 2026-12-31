(() => {
    'use strict';
    if (window.MateMateActions) return;
    document.addEventListener('submit',async event=>{
        const form=event.target, panel=form.closest('[data-signup]');
        if (!panel) return;
        event.preventDefault();
        if (panel.hasAttribute('aria-busy')) return;
        panel.setAttribute('aria-busy','true');
        const pending = new FormData(form,event.submitter);
        const snapshot = [...panel.querySelectorAll('input,select,textarea,button')].map(field=>[field,field.disabled]);
        for (const [field] of snapshot) field.disabled=true;
        const status=panel.querySelector('[role=status]');
        status.textContent='…';
        try {
            const result=await window.MateMateActions.post(form,pending);
            if (result.error) {status.textContent=result.error;return;}
            const next=new DOMParser().parseFromString(result.html,'text/html').querySelector('[data-signup]');
            if (!next) throw new Error();
            next.open=true;
            next.querySelector('[role=status]').textContent=result.message;
            panel.replaceWith(next);
        } catch {
            status.textContent=document.documentElement.lang.startsWith('de')?'Stand unklar. Bitte neu laden.':'State uncertain. Reload.';
        } finally {
            for (const [field,disabled] of snapshot) field.disabled=disabled;
            panel.removeAttribute('aria-busy');
        }
    });
    document.addEventListener('click', event => {
        const button=event.target.closest('[data-preview=balanced],[data-preview=random]');
        if (!button || !button.form?.elements.formation_count) return;
        const form=button.form, count=form.elements.formation_count;
        if (!count.reportValidity()) return;
        const n=Number(count.value);
        const pool=[...form.closest('#mm-event-detail').querySelectorAll('[data-pool-player]')]
            .filter(row=>Number(row.dataset.seed)>=0);
        if (button.dataset.preview==='random') {
            for(let i=pool.length-1;i>0;i--) {
                const j=Math.floor(Math.random()*(i+1));
                [pool[i],pool[j]]=[pool[j],pool[i]];
            }
        } else pool.sort((a,b)=>Number(b.dataset.seed)-Number(a.dataset.seed));
        const squads=Array.from({length:n},()=>[]);
        pool.forEach((row,i)=>squads[Math.floor(i/n)%2?n-1-i%n:i%n].push(row));
        const out=form.querySelector('[data-formation]');
        out.replaceChildren();
        squads.forEach((group,i)=>{
            const box=document.createElement('fieldset');
            box.dataset.squadPreview=i;
            const legend=document.createElement('legend');
            const known=group.map(row=>Number(row.dataset.seed)).filter(Boolean);
            legend.textContent='Team '+(i+1)+' · Ø '+(known.length?Math.round(known.reduce((a,b)=>a+b)/known.length):'–');
            box.append(legend);
            group.forEach(row=>{
                const line=document.createElement('div'),id=row.dataset.poolPlayer;
                line.textContent=row.querySelector('span').textContent;
                const input=document.createElement('input');
                input.type='hidden';
                input.name='groups114['+i+'][]';
                input.value=id;
                line.append(input);
                box.append(line);
            });
            out.append(box);
        });
        form.querySelector('button[value=formation]').hidden=false;
    });
    document.addEventListener('click', event => {
        const add = event.target.closest('[data-add-reserve]');
        if (!add) return;
        const copy = add.previousElementSibling.cloneNode(true);
        copy.firstChild.textContent = add.parentNode.querySelectorAll('label').length + 1;
        const input = copy.querySelector('input');
        input.value = '';
        add.before(copy);
        input.focus();
    });
    const pending = new WeakMap();
    const dirty = new WeakSet();
    const versions = new WeakMap();
    for (const type of ['input', 'change']) {
        document.addEventListener(type, event => {
            const filters=event.target.closest('[data-pool-filter]');
            if (filters) {
                const query=filters.querySelector('[name=pool_query]').value.trim().toLocaleLowerCase();
                const role=filters.querySelector('[name=pool_role]').value;
                const age=filters.querySelector('[name=pool_age]')?.value || 'all';
                for (const row of filters.nextElementSibling.children) {
                    row.hidden=!(row.textContent+' '+row.dataset.search).toLocaleLowerCase().includes(query)
                        || role!=='all' && !row.dataset.role.split(' ').includes(role)
                        || age!=='all' && !row.dataset.age.split(' ').includes(age);
                }
                return;
            }
            if (event.target.closest('.mm-result-filter')) return;
            const region = event.target.closest('#mm-results,#mm-event-detail,#mm-helper-detail,#mm-registration');
            if (region) {
                const form = event.target.form || region;
                dirty.add(form);
                versions.set(form,(versions.get(form)||0)+1);
            }
        });
    }
    async function request(url, options) {
        const response = await fetch(url, {...options, mode: 'same-origin', cache: 'no-store', redirect: 'error'});
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response;
    }
    async function refresh(id, background=false) {
        const current = document.getElementById(id);
        if (!current) return;
        pending.get(current)?.abort();
        const controller = new AbortController();
        pending.set(current, controller);
        const url = new URL(location.href);
        if (id === 'mm-results') {
            url.searchParams.set('mm_results','1');
            url.searchParams.set('tmpl','component');
        }
        const response = await request(url, {signal: controller.signal});
        const next = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById(id);
        if (!next || dirty.has(current) || [...current.querySelectorAll('form,#mm-results')].some(f=>dirty.has(f)))
            throw new Error('Stale region');
        if (controller.signal.aborted || !current.isConnected) throw new Error('Superseded');
        if (background && (current.contains(document.activeElement) || current.querySelector('[aria-busy=true], [role=status]'))) return;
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
        for (const el of current.querySelectorAll('[data-pool-filter] [name]')) {
            const field=next.querySelector('[data-pool-filter] [name="'+el.name+'"]');
            if (field && (field.tagName!=='SELECT' || [...field.options].some(o=>o.value===el.value))) field.value=el.value;
        }
        current.replaceWith(next);
        next.querySelector('[name=pool_query]')?.dispatchEvent(new Event('input',{bubbles:true}));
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
    const keyOf = form => form.elements.board_revision
        ? 'b'+form.elements.match_index.value+'-'+form.elements.board.value : form.elements.game_id ? 'g' + form.elements.game_id.value : 'm' + form.elements.match_id?.value;
    let generation = 0;
    const rosterTasks = new Set(['onsite_player','add_participants','remove_participant',
        'set_participant_active','withdraw_player','create_fixed_team','delete_team','set_team_name','set_start_numbers']);
    let rosterBusy = false;
    async function synchronize() {
        const region = document.getElementById('mm-results');
        if (!region || active.size || rosterBusy || document.hidden || region.contains(document.activeElement)
            || region.querySelector('[aria-busy=true], [role=status]') || dirty.has(region)
            || [...region.querySelectorAll('form')].some(form=>dirty.has(form))) return;
        try { await refresh(region.id,true); } catch { /* Leave local inputs intact. */ }
    }
    window.addEventListener('focus',synchronize);
    if (document.getElementById('mm-results')) setInterval(synchronize,30000);
    function waitMessage(form) {
        if (form.querySelector('[role=status]')) return;
        const note = document.createElement('span');
        note.setAttribute('role','status');
        note.textContent = de ? 'Bitte nach dem Speichern erneut versuchen.' : 'Please try again after saving.';
        form.append(note);
        setTimeout(()=>note.remove(),3000);
    }
    async function roster(form,submitter) {
        if (rosterBusy || active.size) return waitMessage(form);
        rosterBusy = true;
        const data = new FormData(form,submitter);
        data.set('event_feedback','1');
        const version = versions.get(form);
        const status = document.createElement('span');
        status.setAttribute('role','status');
        form.querySelector('[role=status]')?.remove();
        form.append(status);
        form.setAttribute('aria-busy','true');
        status.textContent = de ? 'Speichern …' : 'Saving …';
        let saved = false;
        try {
            const response = await window.MateMateActions.post(form,data);
            if (response.error) {
                status.textContent = response.error;
                return;
            }
            if (!response.id || Number(response.id)!==Number(data.get('return_id'))) throw new Error();
            saved = true;
            if (versions.get(form)===version) {
                dirty.delete(form);
                if (data.get('matemate_task')==='onsite_player') form.reset();
            }
            await refresh('mm-event-detail');
            if (!status.isConnected) document.getElementById('mm-event-detail')?.prepend(status);
            status.textContent = de ? '✓ Gespeichert' : '✓ Saved';
            setTimeout(()=>status.remove(),2500);
        } catch {
            status.textContent = saved ? (de?'Gespeichert. Ansicht veraltet.':'Saved. View outdated.')
                : (de?'Stand unklar. Bitte neu laden.':'State uncertain. Please refresh.');
        } finally {
            form.removeAttribute('aria-busy');
            rosterBusy = false;
        }
    }
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !event.submitter) return;
        const task = form.elements.matemate_task?.value;
        const region = form.closest('#mm-results,#mm-event-detail,#mm-helper-detail');
        const rosterBoard = task==='board_event' && ['team','formation','lineup'].includes(event.submitter.value);
        if ((rosterTasks.has(task) || rosterBoard) && form.elements.return_id && (region || form.closest('#mm-registration'))) {
            event.preventDefault();
            await roster(form,event.submitter);
            return;
        }
        if (!region) return;
        const board = task==='board_event' && form.elements.board_revision && event.submitter.value==='result';
        if (task==='board_event' && !board && active.size) {
            event.preventDefault();
            return waitMessage(form);
        }
        if (!board && !['single_result','single_correct','set_result','correct_result'].includes(task)) return;
        if (!form.elements.return_id || !board && !form.elements.game_id && !form.elements.match_id) return;
        event.preventDefault();
        const key = keyOf(form);
        if (active.has(key) || rosterBusy) return waitMessage(form);
        const version=versions.get(form);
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
                if (versions.get(form)===version) dirty.delete(form);
                if (board) status.dataset.committed = '1';
                else status.textContent = de ? '✓ Gespeichert' : '✓ Saved';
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
                if (notice.dataset.committed) notice.textContent = de ? '✓ Gespeichert' : '✓ Saved';
                target.append(notice);
                if (notice.textContent.startsWith('✓')) setTimeout(() => notice.remove(),2500);
            }
            notices.clear();
            active.clear();
        } catch {
            if (revision !== generation) return;
            active.clear();
            for (const notice of notices.values()) {
                if (notice.dataset.committed) notice.textContent = de ? '✓ Gespeichert' : '✓ Saved';
                notice.closest('form')?.removeAttribute('aria-busy');
                notice.textContent += de ? ' Ansicht veraltet. Bitte neu laden.' : ' View outdated. Please refresh.';
            }
            notices.clear();
        }
    });
})();
