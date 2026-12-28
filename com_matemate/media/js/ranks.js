// Membership and age bands are supplied by the authorised PHP projection.
(() => {
    const de = document.documentElement.lang.startsWith('de');
    for (const table of document.querySelectorAll('[data-squads] [data-rank-start]')) {
        const form = table.closest('form'), field = form.elements;
        const rows = [...table.tBodies[0].rows];
        const selected = row => row.querySelector('input[type=checkbox]').checked;
        const input = row => row.querySelector('input[type=number]');
        const rank = row => Number(input(row).value) || Infinity;
        const compare = key => (a,b) => (key === 'rank' ? rank(a)-rank(b)
            : key === 'dwz' ? b.dataset.dwz-a.dataset.dwz : 0) || a.dataset.person.localeCompare(b.dataset.person);
        function update() {
            const words = field.rankSearch.value.toLocaleLowerCase().trim().split(/\s+/);
            const status=field.rankStatus?.value;
            let found=0, count=0;
            for (const row of rows) {
                const data=row.dataset, picked=selected(row), role=row.querySelector('select');
                if (picked) count++;
                for (const el of row.querySelectorAll('input[type=number],select,button')) el.disabled=!picked;
                row.hidden=(!picked && field.selectedOnly.checked) ||
                    (!field.selectedOnly.checked && (
                        (row.hasAttribute('data-inactive') && !field.inactiveAlso?.checked) ||
                        (status==='licensed' ? data.status!=='member' || data.permit!=='active' : status && data.status!==status) ||
                        (field.rankAge?.value && !data.ages.split(' ').includes(field.rankAge.value)) ||
                        (field.rankGender?.value && data.gender!==field.rankGender.value) ||
                        (field.rankPermit?.value && data.permit!==field.rankPermit.value) ||
                        (field.rankRole.value && role.value!==field.rankRole.value) ||
                        (field.unassignedOnly.checked && row.hasAttribute('data-assigned'))
                    )) || !words.every(w=>data.person.toLocaleLowerCase().includes(w));
                if (!row.hidden) found++;
            }
            form.querySelector('[data-count]').textContent=(de?'Gefunden ':'Found ')+found+(de?' · Ausgewählt ':' · Selected ')+count;
        }
        function sort() {
            table.tBodies[0].append(...rows.slice().sort(compare(field.rankSort.value)));
        }
        function renumber(list) {
            const {rankStart,end,reserve}=table.dataset;
            list.forEach((row,index)=>{
                const n=Number(rankStart)+index;
                input(row).value=n<=Number(end)?n:Number(reserve)+n-Number(end)-1;
            });
            field.rankSort.value='rank';
            sort();
            update();
        }
        form.addEventListener('input',update);
        field.rankSort.addEventListener('change',sort);
        form.querySelector('[data-propose]').addEventListener('click',()=>renumber(rows.filter(selected).sort(compare('dwz'))));
        table.addEventListener('click',event=>{
            const button=event.target.closest('[data-step]');
            if (!button) return;
            const list=rows.filter(selected).sort(compare('rank')), row=button.closest('tr');
            const i=list.indexOf(row), j=i+Number(button.dataset.step);
            if (i<0 || !list[j]) return;
            [list[i],list[j]]=[list[j],list[i]];
            renumber(list);
            button.focus();
        });
        update();
    }
    for (const box of document.querySelectorAll('[data-board-list]')) {
        const fields=()=>[...box.querySelectorAll('input[type=checkbox]')];
        function preview() {
            const slots=box.querySelector('[data-slots]'), chosen=fields().filter(c=>c.checked);
            slots.replaceChildren();
            for (let i=0;i<Number(box.dataset.limit);i++) {
                const li=document.createElement('li');
                li.textContent=chosen[i]?.dataset.label || (de?'Unbesetzt':'Vacant');
                slots.append(li);
            }
            for (const c of fields()) c.disabled=!c.checked && chosen.length>=Number(box.dataset.limit);
        }
        box.addEventListener('change',preview);
        box.addEventListener('click',e=>{
            if (e.target.closest('[data-repeat-line]')) {
                const old=fields().filter(c=>c.hasAttribute('data-previous'));
                const blocked=old.filter(c=>c.hasAttribute('data-blocked')).map(c=>c.dataset.label);
                if (blocked.length && !confirm((de?'Verhindert. Trotzdem übernehmen?\n':'Unavailable. Copy anyway?\n')+blocked.join('\n'))) return;
                for (const c of fields()) c.checked=old.includes(c);
            }
            const up=e.target.closest('[data-up]');
            if (up) {
                const row=up.parentElement;
                row.previousElementSibling?.before(row);
                up.focus();
            }
            preview();
        });
        preview();
    }
})();
