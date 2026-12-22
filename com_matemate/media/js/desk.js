(() => {
 'use strict';
 const de=document.documentElement.lang.startsWith('de');
 const find=(box,key)=>box.querySelector('[data-mm-'+key+']');
 for (const list of document.querySelectorAll('[data-mm-list]')) {
    const body=list.querySelector('tbody'), pages=find(list,'pages'), search=find(list,'search'), size=find(list,'size');
    if (!body || !pages || !search || !size) continue;
    const rows=[...body.rows];
    const fold=s=>s.toLocaleLowerCase().normalize('NFD').replace(/\p{M}/gu,'');
    const collator=new Intl.Collator(undefined,{numeric:true,sensitivity:'base'});
    let page=0, sort=-1, direction=1;
    const action=(title,delta,disabled)=>{
        const b=document.createElement('button');
        b.type='button'; b.className='btn btn-secondary'; b.textContent=title; b.disabled=disabled;
        b.onclick=()=>{page+=delta;render();search.focus()};
        pages.append(b);
    };
    function render(){
        const term=fold(search.value.trim()), limit=Number(size.value)||10;
        let found=0;
        for (const row of rows) {
            const match=fold(row.textContent+' '+(row.dataset.search||'')).includes(term);
            row.hidden=!match || Math.floor(found/limit)!==page;
            if(match) found++;
        }
        pages.replaceChildren();
        const count=Math.ceil(found/limit);
        if(count>1) action('←',-1,page===0);
        pages.append(found ? (page+1)+' / '+count+' · '+found : term ? (de?'Keine Treffer':'No matches') : '');
        if(count>1) action('→',1,page+1>=count);
        if(list.querySelector('input[type=checkbox],input[type=radio]'))
            pages.append(' · '+list.querySelectorAll('tbody input:checked').length+(de?' ausgewählt':' selected'));
    }
    for (const el of [size,search]) el.addEventListener('input',()=>{page=0;render()});
    body.addEventListener('change',render);
    for(const button of list.querySelectorAll('[data-mm-sort]')) button.onclick=()=>{
        const index=Number(button.dataset.mmSort);
        direction=index===sort?-direction:1;sort=index;
        rows.sort((a,b)=>direction*collator.compare(a.cells[index]?.textContent,b.cells[index]?.textContent));
        body.append(...rows);page=0;render();
    };
    render();
 }
 for(const tabs of document.querySelectorAll('[data-mm-tabs]')) {
    const buttons=[...tabs.querySelectorAll('[data-mm-tab]')];
    for(const b of buttons)b.onclick=()=>{
        for(const other of buttons) other.setAttribute('aria-selected',String(other===b));
        for(const el of tabs.querySelectorAll('[data-mm-pane]'))el.hidden=el.dataset.mmPane!==b.dataset.mmTab;
    };
    (buttons.find(b=>b.dataset.mmTab===tabs.dataset.mmTabs)||buttons[0])?.click();
 }
 for(const select of document.querySelectorAll('[data-mm-types]')){
    const update=()=>{for(const panel of select.parentElement.querySelectorAll('[data-mm-kind]'))panel.hidden=panel.dataset.mmKind!==select.value};
    select.onchange=update;update();
 }
 for(const b of document.querySelectorAll('[data-mm-move]')) b.onclick=()=>{
    const row=b.closest('li'), up=b.dataset.mmMove==='up', next=up?row.previousElementSibling:row.nextElementSibling;
    if(next) {if(up)next.before(row);else next.after(row);b.focus()}
 };
 for(const form of document.querySelectorAll('[data-mm-pattern]')){
    const show=()=>{
        const f=form.elements, d=new Date((f.event_date?.value||new Date().toISOString().slice(0,10))+'T12:00');
        if(!isFinite(d))return;
        const y=d.getFullYear(), start=y-(d.getMonth()<6?1:0);
        const replacements={Monat:d.toLocaleString(de?'de':'en',{month:'long'}),Jahr:y,Datum:d.toLocaleDateString('de-DE',{day:'2-digit',month:'2-digit',year:'numeric'}),Saison:start+'/'+String(start+1).slice(-2),Disziplin:f.discipline?.value||form.dataset.discipline,Nummer:f.number?.value||1,Serienname:f.series?.selectedOptions[0]?.dataset.title||'',Verein:form.dataset.club};
        form.querySelector('output').textContent=f.pattern.value.replace(/\{(\w+)\}/g,(m,k)=>replacements[k]??m);
    };
    form.addEventListener('input',show);show();
 }
})();
