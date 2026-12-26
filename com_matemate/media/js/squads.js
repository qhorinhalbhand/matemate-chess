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
