for (const root of document.querySelectorAll('[data-squads]')) {
    for (const select of root.querySelectorAll('[data-cell]')) {
        const slot = root.querySelector('[data-slot="'+select.dataset.cell+'"]');
        if (slot) slot.replaceChildren(select.closest('label'));
    }
    for (const input of root.querySelectorAll('[data-find]')) {
        input.addEventListener('input', () => {
            for (const row of input.nextElementSibling.querySelectorAll('[data-person]'))
                row.hidden = !row.textContent.toLocaleLowerCase().includes(input.value.toLocaleLowerCase().trim());
        });
    }
    for (const button of root.querySelectorAll('[data-sort]')) {
        button.addEventListener('click', () => {
            const boards = [...button.form.querySelectorAll('select')];
            const order = boards.map(s => s.selectedIndex).filter(Boolean).sort((a,b) => a-b);
            boards.forEach((s,i) => {s.selectedIndex = order[i] || 0;});
        });
    }
    root.querySelector('[data-print]')?.addEventListener('click', () => window.print());
}

for (const root of document.querySelectorAll('[data-squads]')) {
    const de = document.documentElement.lang.startsWith('de');
    function button(text, fn) {
        const b = document.createElement('button');
        b.type='button';
        b.className='btn btn-sm btn-secondary';
        b.textContent=text;
        b.onclick=fn;
        return b;
    }
    for (const raw of root.querySelectorAll('textarea[name=links]')) {
        const container=document.createElement('div');
        raw.closest('label').after(container);
        raw.hidden=true;
        const add=(line='')=>{
            const row=document.createElement('div');
            const title=document.createElement('input'), url=document.createElement('input');
            title.placeholder=de?'Bezeichnung':'Label';
            url.placeholder='https://';
            title.name='linkLabel';
            url.name='linkUrl';
            url.type='url';
            if (line) {
                title.value=line.slice(0,line.indexOf('|')).trim();
                url.value=line.slice(line.indexOf('|')+1).trim();
            }
            row.append(title,url,button(de?'Entfernen':'Remove',()=>row.remove()));
            container.append(row);
        };
        raw.value.split('\n').forEach(add);
        container.after(button(de?'Link hinzufügen':'Add link',()=>add()));
        raw.form.addEventListener('submit',()=>{
            raw.value=[...container.children].map(r=>[...r.querySelectorAll('input')].map(i=>i.value.trim())).filter(pair=>pair.some(Boolean)).map(pair=>pair.join(' | ')).join('\n');
        });
    }
    for (const field of root.querySelectorAll('[name=duration]')) {
        const hours=document.createElement('output');
        field.after(hours);
        field.oninput=()=>hours.value=(field.value/60).toLocaleString()+(de?' Stunden':' hours');
        field.oninput();
    }
    for (const form of root.querySelectorAll('[data-op=entry],[data-op=settings]')) {
        const {system,profile,team,level,source,rulesDate}=form.elements;
        const update=()=>{
            for (const key of ['cap','extra','multi']) form.elements[key].closest('label').hidden=system.value!=='squad';
            form.elements.quota.closest('label').hidden=profile.value!=='custom';
        };
        system.onchange=update;
        profile.onchange=()=>{
            update();
            if (form.dataset.op==='entry') {
                source.value=profile.selectedOptions[0].textContent;
                if (profile.value==='regional') rulesDate.value='2026-07-04';
                if (profile.value==='nrw') rulesDate.value='2026-03-21';
            }
        };
        if (form.dataset.op==='entry') team.onchange=()=>level.value=team.selectedIndex+1;
        update();
    }
    for (const table of root.querySelectorAll('[data-picker]')) {
        const body=table.tBodies[0], rows=[...body.rows];
        const from=document.createElement('input'),to=document.createElement('input');
        from.type=to.type='number';
        from.placeholder=de?'DWZ von':'Min DWZ';
        to.placeholder=de?'DWZ bis':'Max DWZ';
        const search=table.parentElement.previousElementSibling;
        const filters = {};
        for (const [field,label] of Object.entries(de?
            {active:'Aktiv', member:'Mitglied', permit:'Spielrecht erfasst', assigned:'Zugeordnet', age:'Altersklasse'}:
            {active:'Active', member:'Member', permit:'Eligibility recorded', assigned:'Assigned', age:'Age class'})) {
            const select=document.createElement('select');
            select.setAttribute('aria-label',label);
            select.add(new Option(label,''));
            if (field==='age') {
                for (const item of ['u8','u10','u12','u14','u16','u18','u20','s50','s60','s65','adult','unknown'])
                    select.add(new Option(item==='adult'?(de?'Erwachsene':'Adults'):item==='unknown'?'?':item.toUpperCase(),item));
            } else {
                select.add(new Option(label+' ✓','1'));
                select.add(new Option(label+' ×','0'));
            }
            filters[field]=select;
            select.onchange=()=>filter();
            search.before(select);
        }
        search.before(from,to);
        const empty=document.createElement('p');
        empty.textContent=de?'Keine Treffer':'No matching players';
        empty.hidden=true;
        table.after(empty);
        const filter=()=>{rows.forEach(row=>{
            const rating=Number(row.cells[1].textContent)||0;
            row.hidden=Object.entries(filters).some(([field,select])=>select.value && !row.dataset[field].split(' ').includes(select.value)) ||rating<Number(from.value)||rating>Number(to.value||9999)||!row.textContent.toLowerCase().includes(search.value.trim().toLowerCase());
        });
        empty.hidden=rows.some(row=>!row.hidden);
        };
        filter();
        from.oninput=to.oninput=search.oninput=filter;
        table.querySelectorAll('th button').forEach((b,i)=>{
            let sign=1;
            b.onclick=()=>{
                const cells=row=>row.cells[i].textContent.trim();
                body.append(...[...body.rows].sort((a,c)=>sign*cells(a).localeCompare(cells(c),undefined,{numeric:true})));
                sign*=-1;
            };
        });
        table.closest('form').addEventListener('submit',()=>body.append(...rows));
    }
    const plan=root.querySelector('[data-plan]');
    if (!plan) continue;
    const lists=[...plan.querySelectorAll('ol')],free=lists.at(-1);
    let dragged,dirty=false;
    const render=()=>{
        const payload={},locks={};
        const mean=a=>{
            const values=a.map(li=>+li.dataset.rating).filter(Boolean);
            return values.length?Math.round(values.reduce((a,b)=>a+b)/values.length):'–';
        };
        for (const list of lists) {
            const rows=[...list.children],n=+list.dataset.boards;
            rows.forEach((row,i)=>{
                row.querySelector('b').textContent=!n?'':(i>=n && +list.dataset.offset?+list.dataset.offset+i-n+1:+list.dataset.first+i);
            });
            if (!n) continue;
            locks[list.dataset.team]=rows.filter(x=>x.querySelector('[data-lock]')?.checked || (!x.querySelector('[data-lock]') && +x.dataset.protected)).map(x=>x.dataset.id);
            payload[list.dataset.team]=rows.map(x=>x.dataset.id);
            list.previousElementSibling.value=Math.min(n,rows.length)+'/'+n+' + '+Math.max(0,rows.length-n)+' · Ø DWZ '+mean(rows.slice(0,n))+' / '+mean(rows)+' · – '+rows.filter(r=>!+r.dataset.rating).length;
        }
        plan.querySelector('[name=locks]').value=JSON.stringify(locks);
        plan.querySelector('[name=plan]').value=JSON.stringify(payload);
    };
    for (const list of lists.filter(l=>!l.hasAttribute('data-fixed'))) {
        list.ondragover=e=>e.preventDefault();
        list.ondrop=e=>{
            e.preventDefault();
            if (dragged) list.insertBefore(dragged,e.target.closest('li'));
            dirty=true;
            render();
        };
        for (const row of list.children) {
            const lock=document.createElement('input');
            lock.type='checkbox';
            lock.dataset.lock='1';
            lock.checked=!!Number(row.dataset.protected);
            lock.onchange=()=>{dirty=true;render();};
            const label=document.createElement('label');
            label.append(lock,de?' Platz schützen':' Protect position');
            const handle=document.createElement('span');
            handle.textContent='⠿ ';
            handle.dataset.drag='1';
            handle.title=de?'Zum Verschieben ziehen':'Drag to move';
            row.prepend(handle);
            row.append(label);
            handle.draggable=true;
            row.ondragstart=event=>{
                dragged=row;
                event.dataTransfer.effectAllowed='move';
                event.dataTransfer.setData('text/plain',row.dataset.id);
            };
            row.ondragend=()=>dragged=null;
            const target=document.createElement('select');
            target.setAttribute('aria-label',de?'Verschieben':'Move');
            target.add(new Option('→',''));
            lists.forEach((l,i)=>{if (!l.hasAttribute('data-fixed')) target.add(new Option(l.parentElement.querySelector('h4').textContent,i));});
            target.onchange=()=>{
                if (target.value==='') return;
                lists[target.value].append(row);
                target.value='';target.focus();
                dirty=true;
                render();
            };
            row.append(button('↑',()=>{row.previousElementSibling?.before(row);dirty=true;render();row.querySelector('button').focus();}),
                button('↓',()=>{row.nextElementSibling?.after(row);dirty=true;render();row.querySelectorAll('button')[1].focus();}),target);
        }
    }
    plan.querySelector('[data-suggest]').onclick=()=>{
        const pool=[...free.children].filter(x=>+x.dataset.ready).sort((a,b)=>b.dataset.rating-a.dataset.rating);
        for (const list of lists.filter(l=>!l.hasAttribute('data-fixed')))
            while (pool.length && list.children.length<+list.dataset.boards) list.append(pool.shift());
        dirty=true;
        render();
    };
    window.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue=true;}});
    plan.closest('form').addEventListener('submit',()=>{ dirty=false; });
    render();
}

for (const root of document.querySelectorAll('[data-squads]')) {
    const filters = root.querySelector('[data-filters]');
    if (filters) {
        const update = () => {
            const values = [...filters.querySelectorAll('select')].map(s=>s.value);
            for (const row of root.querySelectorAll('[data-team-row]'))
                row.hidden = row.dataset.teamRow.split(',').some((v,i)=>values[i]!=='0' && values[i]!==v);
        };
        filters.addEventListener('change',update);
        update();
    }
    const people = root.querySelector('[data-people]');
    if (people) {
        const query = root.querySelector('[data-name-query]');
        const inactive = root.querySelector('[data-show-inactive]');
        const filter = () => {
            const words = query.value.toLocaleLowerCase().trim().split(/\s+/);
            for (const p of people.children)
                p.hidden = (p.hasAttribute('data-inactive') && !inactive.checked && !p.querySelector('input').checked)
                    || !words.every(w=>p.dataset.person.toLocaleLowerCase().includes(w));
        };
        query.addEventListener('input',filter);
        inactive?.addEventListener('change',filter);
        root.querySelector('[data-order]').addEventListener('change',event=>{
            const alpha = event.target.selectedIndex;
            people.append(...[...people.children].sort((a,b)=>
                (alpha?0:b.dataset.dwz-a.dataset.dwz)||a.dataset.person.localeCompare(b.dataset.person)));
        });
        people.closest('form').addEventListener('formdata',e=>{
            for (const p of people.children) if (!p.querySelector('input').checked)
                for (const f of p.querySelectorAll('select,input[type=number]')) e.formData.delete(f.name);
        });
    }
    const days = root.querySelector('[data-days]');
    const control=(row,key)=>row.querySelector('[name$="['+key+']"]');
    const de=document.documentElement.lang.startsWith('de');
    const clocks=root.querySelector('#club-clocks');
    const rules=clocks ? JSON.parse(clocks.dataset.rules).map(r=>new RegExp(r)) : [];
    function estimate(control) {
        const text=control.toLowerCase().replace(/\s+/g,'');
        const simple=text.match(rules[0]);
        let minutes;
        if (simple) minutes=+simple[1]+Number(simple[2]||0)+Number(simple[3]||0);
        else {
            const stages=text.match(rules[1]);
            if (!stages) return '';
            minutes=Number(stages[3]||0);
            let moves=0;
            for (const stage of stages[1].split('+').filter(Boolean)) {
                const [base,limit]=stage.split('/').map(Number);
                if (moves<=60) minutes+=base;
                moves+=limit;
            }
            if (moves<=60) minutes+=Number(stages[2]);
        }
        return minutes<=720 ? 2*minutes : '';
    }
    // Calculate in the club's local calendar time, even when the browser is abroad.
    const calendar=days && new Intl.DateTimeFormat('sv-SE',{
        timeZone:days.dataset.zone,year:'numeric',month:'2-digit',day:'2-digit',
        hourCycle:'h23',hour:'2-digit',minute:'2-digit'
    });
    function preview(row) {
        const auto=control(row,'durationMode').value==='auto';
        const minutes=control(row,'duration');
        if (auto) minutes.value=estimate(control(row,'clock').value);
        const output=row.querySelector('[data-end]');
        const date=control(row,'date').value, time=control(row,'time').value;
        const label=auto?(de?'Automatisch':'Automatic'):(de?'Manuell':'Manual');
        output.value=label;
        if (auto && !minutes.value) output.value=de?'Dauer manuell eingeben':'Enter duration manually';
        if (!time || !date || !(+minutes.value>0 && +minutes.value<=1440)) return;
        const start=Date.parse(date+'T'+time+'Z');
        if (!Number.isFinite(start)) return;
        let instant=start;
        for (let i=0;i<3;i++) {
            const local=Date.parse(calendar.format(instant).replace(' ','T')+'Z');
            if (local===start) break;
            if (i===2 || !Number.isFinite(local)) return;
            instant+=start-local;
        }
        const end=calendar.format(instant+minutes.value*60000);
        output.value=label+(de?' · Ende ':' · End ')+end.slice(11,16)+(end.slice(0,10)!==date?(de?' am Folgetag':' next day'):'');
    }
    function suggestVenue(row) {
        const venue=control(row,'venue');
        if (venue.dataset.manual || control(row,'place').value || control(row,'newvenue')?.value) return;
        const away=control(row,'away').value==='1';
        const label=control(row,'title').value.trim().toLocaleLowerCase();
        const opponent=[...root.querySelector('#club-opponents').options].filter(o=>{
            const club=o.value.toLocaleLowerCase();
            return label===club || label.startsWith(club+' ');
        }).sort((a,b)=>b.value.length-a.value.length)[0];
        const ids=away && opponent ? opponent.dataset.venues.split(',').filter(Boolean) : [];
        const options=[...venue.options];
        for (const item of options) item.textContent=item.dataset.original||item.textContent;
        for (const id of ids) {
            const opt=options.find(o=>o.value===id);
            if (opt) {
                opt.dataset.original=opt.textContent;
                opt.textContent='★ '+opt.textContent;
                venue.add(opt,venue.options[ids.indexOf(id)+1]||null);
            }
        }
        venue.value=away?(ids.length===1?ids[0]:'0'):days.dataset.home;
        const unselected=venue.options[0];
        unselected.dataset.original ||= unselected.textContent;
        if (ids.length>1) unselected.textContent=de?'★ Ort auswählen':'★ Choose venue';
    }
    function addDay(source) {
        const row = (source || root.querySelector('[data-day-template]').content.firstElementChild).cloneNode(true);
        const round = Math.max(0,...[...days.querySelectorAll('[name$="[round]"]')].map(el=>Number(el.value)))+1;
        for (const f of row.querySelectorAll('[name]')) {
            if (source && f.tagName==='SELECT') f.value=source.querySelector('[name="'+f.name+'"]').value;
            f.name=f.name.replace(/^matches\[\d+\]/,'matches['+days.children.length+']');
            if (f.name.endsWith('[id]')) f.value='0';
            if (f.name.endsWith('[round]')) f.value=round;
            if (f.type==='checkbox') f.checked=false;
        }
        row.querySelector('[data-board-title]')?.remove();
        days.append(row);
        preview(row);
        if (source || days.children.length>1) row.querySelector('[type=date]').focus();
    }
    if (days) {
        root.querySelector('[data-add-day]').onclick=()=>addDay();
        if (!days.children.length) addDay();
        root.querySelector('[data-sort-days]').onclick=()=>{
            const key=r=>r.querySelector('[type=date]').value+r.querySelector('[type=time]').value;
            days.append(...[...days.children].sort((a,b)=>key(a).localeCompare(key(b))));
        };
        for (const row of days.querySelectorAll('[data-day]')) {
            if (control(row,'id').value!=='0') control(row,'venue').dataset.manual='1';
            preview(row);
        }
        days.addEventListener('input',({target:f})=>{
            const row=f.closest('[data-day]');
            if (!row) return;
            if (f.name.endsWith('[duration]')) control(row,'durationMode').value='manual';
            if (f.name.endsWith('[venue]')) f.dataset.manual='1';
            if (/\[(away|title)\]$/.test(f.name)) suggestVenue(row);
            if (/\[(time|clock|date|duration)\]$/.test(f.name)) preview(row);
        });
        days.addEventListener('click',({target:b})=>{
            if (!b.matches('[data-estimate]')) return;
            const row=b.closest('[data-day]');
            control(row,'durationMode').value='auto';
            preview(row);
        });
    }
    root.addEventListener('click',({target:b})=>{
        if (b.matches('[data-duplicate]')) return addDay(b.closest('[data-day]'));
        const box=b.closest('[data-links]');
        if (!box || !b.matches('[data-more-links],[data-link-action]')) return;
        const row=b.closest('[data-link]');
        const items=box.querySelectorAll('[data-link]');
        if (!row) {
            const added=items[0].cloneNode(true);
            added.querySelectorAll('input').forEach(el=>el.value='');
            b.before(added);
            added.querySelector('input').focus();
        } else if (b.dataset.linkAction==='remove') {
            if (items.length>1) row.remove();
            else row.querySelectorAll('input').forEach(el=>el.value='');
        } else if (b.dataset.linkAction==='up' && row!==items[0]) row.previousElementSibling.before(row);
        else if (b.dataset.linkAction==='down' && row!==items[items.length-1]) row.nextElementSibling.after(row);
        box.querySelectorAll('[data-link]').forEach((el,i)=>{
            for (const f of el.querySelectorAll('input')) f.name=f.name.replace(/\[\d+\](?=\[(label|url)\]$)/,'['+i+']');
        });
    });
}

// A workspace revision covers every fixture. Submit consecutive changes in order.
for (const root of document.querySelectorAll('[data-squads]')) {
    if (!window.MateMateActions) continue;
    const de = document.documentElement.lang.startsWith('de');
    let queue = Promise.resolve();
    let uncertain = false;
    for (const form of root.querySelectorAll('form[data-op=availability]')) {
        const status = document.createElement('span');
        status.setAttribute('role','status');
        form.append(status);
        let edits = 0;
        for (const field of form.elements) field.addEventListener('change', () => {
            ++edits;
            status.textContent = de ? 'Ungespeichert' : 'Unsaved';
        });
        form.addEventListener('submit', event => {
            event.preventDefault();
            if (form.hasAttribute('aria-busy')) return;
            const data = new FormData(form);
            const version = edits;
            form.setAttribute('aria-busy','true');
            status.textContent = de ? 'Speichern …' : 'Saving …';
            queue = queue.then(async () => {
                if (uncertain) throw new Error();
                data.set('mm_async','1');
                data.set('stamp',form.elements.stamp.value);
                const result = await window.MateMateActions.post(form,data);
                if (result.error) {
                    status.textContent = result.error;
                    return;
                }
                if (!result.stamp) throw new Error();
                for (const field of root.querySelectorAll('form[data-op=availability] input[name=stamp]')) {
                    field.value = result.stamp;
                }
                const summary = root.querySelector('[data-summary="'+form.elements.fixture.value+'"]');
                if (summary) {
                    const counts = [0,0,0,0];
                    for (const [name,value] of data) if (name.startsWith('available[')) counts[value]++;
                    const boards = Number(summary.dataset.boards);
                    summary.textContent = ' ✓ '+counts[1]+' / '+boards+' · × '+counts[2]+' · ≈ '+counts[3]+' · ? '+counts[0]
                        + (counts[1] < boards ? (de ? ' Unterbesetzt' : ' Understaffed') : '');
                }
                if (edits === version) status.textContent = de ? '✓ Gespeichert' : '✓ Saved';
            }).catch(() => {
                uncertain = true;
                status.textContent = de ? 'Stand unklar. Bitte neu laden.' : 'State uncertain. Please refresh.';
            }).finally(() => form.removeAttribute('aria-busy'));
        });
    }
}
