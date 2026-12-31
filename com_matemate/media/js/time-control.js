(() => {
function initializeMateMateEditor(scope) {
const lifecycle = new AbortController();
for (const el of scope.querySelectorAll('[data-team-names]')) {
    const allow=el.querySelector('[name=team_alias]');
    const refresh=()=>{
        for (const child of el.querySelectorAll(':scope > label,:scope > fieldset'))
            child.hidden=!child.contains(allow) && !allow.checked;
    };
    allow.addEventListener('change',refresh,{signal:lifecycle.signal});
    refresh();
}
for (const el of scope.querySelectorAll('[data-count-themes]')) {
    const mode=el.closest('form')?.elements.nickname_only;
    const visibility=()=>el.hidden=mode?.value==='2';
    mode?.addEventListener('change',visibility,{signal:lifecycle.signal});
    visibility();
    const groups=JSON.parse(el.dataset.countThemes);
    const count=()=> {
        const chosen=new Set([...el.querySelectorAll('[name="topics[]"]:checked')].map(e=>Number(e.value)));
        el.querySelector('output').value=groups.filter(ids=>ids.some(id=>chosen.has(id))).length;
    };
    el.addEventListener('change',count,{signal:lifecycle.signal});
    count();
}
// The organizer's own entry is retained when the discipline changes.
for (const select of scope.querySelectorAll('.matemate-admin select[name="discipline"]')) {
    const field = select.form.elements.namedItem('time_control');
    const list = field?.list;
    if (!list) continue;
    const suggestions = Array.from(list.options);
    const refresh = () => {
        const options = suggestions.filter(item => item.dataset.discipline === select.value);
        if (!options.length) return;
        list.replaceChildren(...options);
        field.placeholder = options[0].value;
    };
    select.addEventListener('change', refresh);
    refresh();
}

for (const select of scope.querySelectorAll('.matemate-admin select[name="format"]')) {
    const names=select.form.querySelector('[data-team-names]');
    if (names) {
        const toggle=()=>names.hidden=!['rr_fixed','rr_fixed_double','swiss_fixed','team_ko'].includes(select.value);
        select.addEventListener('change',toggle,{signal:lifecycle.signal});
        toggle();
    }
    const field = select.form.elements.namedItem('rounds');
    if (!field) continue;
    const bye = select.form.elements.namedItem('bye_points');
    const shortened = select.form.elements.namedItem('whist_short');
    let prior;
    const refresh = () => {
        if (bye) {
            const whist = select.value === 'monster_whist';
            const monster = select.value.startsWith('monster_');
            if (prior !== select.value) bye.value = monster ? '0.5' : '1';
            prior = select.value;
            shortened.disabled = shortened.parentElement.hidden = !whist;
            const repeats = select.form.elements.namedItem('allow_repeats');
            repeats.disabled = repeats.parentElement.hidden = !monster || whist;
            for (const hint of select.form.querySelectorAll('[data-rotation-hint]')) {
                hint.hidden = hint.dataset.rotationHint !== select.value;
            }
        }
        field.disabled = ['rr_fixed','rr_fixed_double','rr_random','single_rr','single_rr_double','team_ko','team_ko_random','single_ko','single_ko_double'].includes(select.value) || (select.value === 'monster_whist' && !shortened?.checked);
        field.parentElement.hidden = field.disabled;
    };
    select.addEventListener('change', refresh);
    shortened?.addEventListener('change', refresh);
    refresh();
}

for (const select of scope.querySelectorAll('.matemate-admin select[name="discipline"]')) {
    const refreshRatingFields = () => {
        for (const field of select.form.querySelectorAll('[data-rating-discipline]')) {
            field.hidden = field.dataset.ratingDiscipline !== (select.value === 'opening' ? 'classic' : select.value);
            const source = field.querySelector('select');
            if (source) source.disabled = field.hidden;
        }
    };
    select.addEventListener('change', refreshRatingFields);
    refreshRatingFields();
}

for (const discipline of scope.querySelectorAll('.matemate-admin select[name="discipline"]')) {
    const format = discipline.form.elements.namedItem('format');
    const hint = discipline.form.querySelector('[data-opening-hint]');
    if (!format) continue;
    const sync = () => {
        const opening = discipline.value === 'opening';
        if (hint) hint.hidden = !opening;
        for (const option of format.options) {
            option.disabled = option.hidden = opening && !['single_swiss','single_swiss_double'].includes(option.value);
        }
        if (format.selectedOptions[0]?.disabled) {
            format.value = 'single_swiss';
            format.dispatchEvent(new Event('change', {bubbles:true}));
        }
    };
    discipline.addEventListener('change',sync);
    sync();
}

// A compact stage editor. Submit one JSON field to avoid PHP max_input_vars truncation.
for (const panel of scope.querySelectorAll('[data-duel]')) {
    const form = panel.closest('form');
    const format = form.elements.namedItem('format');
    const field = key => form.elements.namedItem('ko_rules[' + key + ']');
    const template = panel.querySelector('[data-ko-template]');
    const list = panel.querySelector('[data-ko-stages]');
    const sudden = {mode:'sudden',repeat:true};
    const stageEditor = (list,add,save) => {
        const sync = () => {
            const stages = [];
            for (const [index,row] of Array.from(list.children).entries()) {
                row.querySelector('legend span').textContent = String(index + 1);
                const mode = row.querySelector('[data-key="mode"]').value;
                const arm = mode === 'armageddon';
                const decision = mode === 'decision';
                for (const select of row.querySelectorAll(':scope > label select:not([data-key="mode"])')) {
                    select.closest('label').hidden = select.disabled = decision;
                }
                for (const selector of ['[data-normal]', '[data-arm]']) {
                    const group = row.querySelector(selector);
                    group.hidden = decision || (selector === '[data-arm]' ? !arm : arm);
                    for (const input of group.querySelectorAll('[data-key]')) input.disabled = group.hidden;
                }
                const color = row.querySelector('[data-key="color"]');
                for (const option of color.options) {
                    option.disabled = arm ? option.value === 'same' : ['manual','higher','lower','bid'].includes(option.value);
                }
                if (color.selectedOptions[0].disabled) color.value = 'alternate';
                const odds = row.querySelector('[data-key="odds"]');
                if (arm && color.value === 'bid') odds.value = 'black';
                odds.disabled = !arm || color.value === 'bid';
                const stage = {};
                for (const input of row.querySelectorAll('[data-key]')) {
                    if (!input.disabled) stage[input.dataset.key] = input.type === 'checkbox' ? input.checked : input.value;
                }
                stages.push(stage);
            }
            save(stages);
        };
        const append = spec => {
            const row = template.content.firstElementChild.cloneNode(true);
            for (const [key,value] of Object.entries({rating:'none',...spec})) {
                const input = row.querySelector('[data-key="' + key + '"]');
                if (input.type === 'checkbox') input.checked = value;
                else input.value = value;
            }
            row.querySelector('[data-ko-remove]').addEventListener('click', () => { row.remove(); sync(); });
            list.append(row);
            sync();
        };
        add.addEventListener('click', () => {
            const last = list.lastElementChild;
            if (last) last.querySelector('[data-key="repeat"]').checked = false;
            append(sudden);
        });
        list.addEventListener('input', sync);
        list.addEventListener('change', sync);
        return {append,sync};
    };
    const {append,sync} = stageEditor(list,panel.querySelector('[data-ko-add]'),stages => {
        field('stages').value = stages.length ? JSON.stringify(stages) : '';
    });
    const custom = panel.querySelector('[data-ko-custom]');
    const source = panel.querySelector('[data-ko-source]');
    const target = panel.querySelector('[data-ko-target]');
    const rules = {};
    const serialize = () => { field('overrides').value = JSON.stringify(rules); };
    const keys = ['games','time','rating','discipline','early'];
    const values = input => input.type === 'checkbox' ? input.checked : input.value;
    panel.querySelector('[data-ko-copy]').addEventListener('click', () => {
        const phase = target.value;
        const spec = source.value ? JSON.parse(JSON.stringify(rules[source.value])) :
            {...Object.fromEntries(keys.map(key => [key,values(field(key))])),stages:JSON.parse(field('stages').value || '[]')};
        if (!spec.stages.length) spec.stages = [sudden];
        const old = custom.querySelector('[data-phase="'+phase+'"]');
        if (old) old.remove();
        else source.add(new Option(target.selectedOptions[0].text,phase));
        rules[phase] = spec;
        const box = document.createElement('fieldset');
        box.dataset.phase = phase;
        box.className = 'border p-2 mt-2';
        const title = document.createElement('legend');
        title.textContent = target.selectedOptions[0].text;
        box.append(title);
        for (const key of keys) {
            const label = field(key).closest('label').cloneNode(true);
            const input = label.querySelector('input,select');
            input.removeAttribute('name');
            if (input.type === 'checkbox') input.checked = spec[key];
            else input.value = spec[key];
            input.addEventListener('input', () => { spec[key] = values(input); serialize(); });
            box.append(label);
        }
        const stages = document.createElement('div');
        const add = panel.querySelector('[data-ko-add]').cloneNode(true);
        const reset = add.cloneNode(true);
        reset.removeAttribute('data-ko-add');
        reset.textContent = custom.dataset.reset;
        reset.addEventListener('click', () => {
            delete rules[phase];
            source.querySelector('option[value="'+phase+'"]').remove();
            box.remove();
            serialize();
        });
        box.append(stages,add,reset);
        custom.append(box);
        const editor = stageEditor(stages,add,items => { spec.stages = items; serialize(); });
        for (const item of spec.stages) editor.append(item);
    });
    const show = () => {
        panel.querySelector('fieldset').disabled = panel.hidden = !['single_ko','single_ko_double'].includes(format.value);
        field('games').placeholder = format.value === 'single_ko_double' ? '2' : '1';
    };
    format.addEventListener('change', show);
    show();
    form.addEventListener('submit', sync);
    panel.querySelector('[data-ko-preset]').addEventListener('change', event => {
        const preset = event.target.value;
        if (preset === 'custom') return;
        field('games').value = ['world','pair'].includes(preset) ? 2 : 1;
        field('early').checked = false;
        field('double').value = preset === 'de' ? 'reset' : '';
        field('qualification').value = preset === 'blitzcup' ? 'swiss' : '';
        field('qualification').dispatchEvent(new Event('change'));
        if (preset === 'blitzcup') {
            field('qual_time').value = '3+2';
            const mainTime = form.elements.namedItem('time_control');
            if (mainTime) {
                mainTime.value = '3+2';
                mainTime.dispatchEvent(new Event('input'));
            }
        }
        field('discipline').value = 'auto';
        field('rating').value = preset === 'blitzcup' ? 'blitz' : 'event';
        field('placements').value = preset === 'playoffs' ? 'all' : '0';
        custom.replaceChildren();
        source.options.length = 1;
        for (const phase of Object.keys(rules)) delete rules[phase];
        serialize();
        list.replaceChildren();
        if (preset === 'world') {
            for (const time of ['15+10','10+10','5+3','3+2']) {
                append({games:2,time,rating:time.endsWith('+10')?'rapid':'blitz'});
            }
            append({mode:'armageddon',color:'random'});
        } else if (preset === 'daehne') {
            append({games:2,time:'5+0',rating:'blitz'});
            append({...sudden,time:'5+0',rating:'blitz'});
        } else append(preset === 'blitzcup' ? {...sudden,time:'3+2',rating:'blitz'} : sudden);
    });
    append(sudden);
}

for (const panel of scope.querySelectorAll('[data-team-ko]')) {
    const format = panel.closest('form').elements.namedItem('format');
    const sync = () => { panel.disabled = panel.hidden = !['team_ko','team_ko_random'].includes(format.value); };
    format.addEventListener('change',sync);
    sync();
}

for (const panel of scope.querySelectorAll('[data-rules]')) {
    const form = panel.closest('form'), matrix = JSON.parse(panel.dataset.rules);
    const mode = form.elements.namedItem('rule_mode'), format = form.elements.namedItem('format');
    const discipline = form.elements.namedItem('discipline'), check = form.elements.namedItem('rules_confirm');
    function syncRules() {
        const strict = mode.value === 'strict';
        check.required = strict || !format;
        check.closest('label').hidden = !check.required;
        if (!format) return;
        for (const o of discipline.options) o.disabled = strict && !Object.values(matrix).flat().includes(o.value);
        if (discipline.selectedOptions[0].disabled) {
            discipline.value = 'classic';
            discipline.dispatchEvent(new Event('change'));
        }
        for (const o of format.options) {
            const allowed = strict ? matrix[o.value]?.includes(discipline.value) :
                discipline.value !== 'opening' || ['single_swiss','single_swiss_double'].includes(o.value);
            o.disabled = o.hidden = !allowed;
        }
        if (format.selectedOptions[0]?.disabled) format.value = Object.keys(matrix)[0];
        format.dispatchEvent(new Event('change'));
    }
    mode.addEventListener('change',syncRules);
    discipline?.addEventListener('change',syncRules);
    syncRules();
}

for (const panel of scope.querySelectorAll('details[data-prizes]')) {
    const refresh = () => {
        const used = new Set();
        let count = 0;
        for (const priority of panel.querySelectorAll('[data-priority]')) {
            const active = priority.valueAsNumber > 0;
            if (active) count++;
            const check = (input,group) => {
                const key = group + input.valueAsNumber;
                const enabled = active && input.valueAsNumber > 0;
                input.setCustomValidity(enabled && used.has(key) ? panel.dataset.duplicate : '');
                if (enabled) used.add(key);
            };
            check(priority,'priority');
            const limit = priority.closest('.row').querySelector('input[type=number]:not([data-priority])');
            if (limit) {
                limit.required = active;
                // Separate age groups by type. Rating ceilings need not be unique.
                if (!limit.name.endsWith('_limit]')) check(limit,limit.name.split('_').at(-1));
            }
        }
        panel.querySelector('[data-prize-count]').textContent = count;
    };
    panel.addEventListener('input',refresh);
    panel.addEventListener('change',refresh);
    panel.addEventListener('invalid',()=>{ panel.open=true; },true);
    refresh();
}

// A custom order is submitted in document order, independently of saved presets.
for (const box of scope.querySelectorAll('[data-order]')) {
    const form=box.closest('form'), f=form.elements;
    const available=JSON.parse(box.dataset.order);
    const list=box.querySelector('fieldset'), custom=box.querySelector('[data-custom-order]');
    const preset=f.ranking_template;
    const rows=[...list.children];
    let last='';
    const update=()=>{
        const strict=f.rule_mode?.value==='strict';
        const mode=strict?'strict':f.format.value;
        const keys=available[mode]||[];
        box.disabled=box.hidden=!keys.length;
        for (const option of preset.querySelectorAll('[data-profile]')) {
            option.hidden=option.disabled=option.dataset.profile!==(strict?'berger-1':'club') ||
                !option.dataset.formats.split(' ').includes(f.format.value);
        }
        if (preset.selectedOptions[0]?.disabled) preset.value='';
        preset.disabled=custom.checked;
        list.hidden=list.disabled=!custom.checked;
        if (last===mode) return;
        last=mode;
        for (const row of rows) {
            const key=row.dataset.key, select=row.querySelector('select');
            row.hidden=select.disabled=!keys.includes(key);
            select.value=(strict?['points','sb']:['points','buchholz','sb']).includes(key)?'active':'off';
            for (const opt of select.options) opt.disabled=strict && key==='points' && opt.value!=='active';
            list.append(row);
        }
    };
    list.onclick=e=>{
        const dir=e.target.dataset.orderMove;
        if (!dir) return;
        const row=e.target.closest('[data-key]');
        const visible=[...list.children].filter(el=>!el.hidden);
        const other=visible[visible.indexOf(row)+(dir==='up'?-1:1)];
        if (!other || (f.rule_mode?.value==='strict' && [row,other].includes(visible[0]))) return;
        if (dir==='up') other.before(row); else other.after(row);
        e.target.focus();
    };
    custom.onchange=update;
    f.format.addEventListener('change',update);
    update();
}

for (const panel of scope.querySelectorAll('[data-review]')) {
    const form=panel.closest('form'), f=form.elements;
    const labels=JSON.parse(panel.dataset.review);
    const selected=field=>field?.selectedOptions?.[0]?.text;
    const name=key=>f.namedItem(key);
    const clock=d=>d.toISOString().slice(0,16).replace('T',' ');
    function review() {
        const date=f.event_date.value, time=f.event_time.value;
        const start=new Date(date+'T'+time+'Z');
        const mode=name('venue[mode]');
        const venue=mode?.value==='saved'?selected(name('venue[id]')):mode?.value==='custom'?name('venue[name]').value:
            labels.place || selected(mode);
        const rated=f.rating_mode?f.rating_mode.value!=='unrated':labels.rated;
        const source=[
            f.title?.value, selected(f.format),
            labels.venue+' · '+(venue||'–'),
            Number(f.registration_minutes.value)>0?labels.REG+' · '+date+' '+time:'',
            labels.START+' · '+(isFinite(start)?clock(new Date(+start+Number(f.registration_minutes.value)*60000)):date),
            (selected(f.discipline)||labels.discipline||'Tandem')+' · '+labels.rounds+' '+(f.rounds.disabled && !labels.discipline?labels.AUTO:f.rounds.value || labels.AUTO),
            labels.CLOCK+' · '+(f.time_control.value||'–'),
            (rated?labels.RATED:labels.UNRATED)+' · '+(f.published?.checked?labels.PUBLISH:labels.DRAFT)
        ];
        panel.replaceChildren(...source.filter(Boolean).map(text=>{
            const line=document.createElement('div');
            line.textContent=text;
            return line;
        }));
    }
    let dirty=false;
    form.addEventListener('input',()=>{ dirty=true; review(); });
    form.addEventListener('change',review);
    for (const link of form.querySelectorAll('[data-switch]')) {
        link.onclick=e=>{ if (dirty && !confirm(labels.CHANGE)) e.preventDefault(); };
    }
    const root=form.closest('[data-event-setup]');
    if (root) root.addEventListener('click',e=>{
        if (dirty && e.target.closest('summary') && !form.contains(e.target) &&
            !e.target.closest('details').open && !confirm(labels.CHANGE)) e.preventDefault();
    });
    let altered=false;
    form.addEventListener('input',e=>{
        if (e.target.closest('[data-duel],[data-team-ko],[data-order]') || e.target.name==='bye_points') altered=true;
    });
    for (const select of [f.format,f.rule_mode,f.discipline].filter(x=>x?.options)) {
        let prior=select.value;
        select.addEventListener('change',e=>{
            if (altered && select.value!==prior && !confirm(labels.CHANGE)) {
                select.value=prior;
                e.stopImmediatePropagation();
                review();
                return;
            }
            if (select.value!==prior) altered=false;
            prior=select.value;
        },true);
    }
    if (f.discipline) {
        const update=()=>{form.querySelector('[data-960]').hidden=f.discipline.value!=='960';};
        f.discipline.addEventListener('change',update);
        update();
    }
    review();
}

for (const q of scope.querySelectorAll('[name="ko_rules[qualification]"]')) {
    const fields=q.closest('details'), tie=fields?.querySelector('[name="ko_rules[tie]"]');
    if (!tie) continue;
    function update(){
        for (const el of fields.querySelectorAll('input,select')) {
            if (el===q) continue;
            const key=el.name.slice(9,-1);
            el.closest('label').hidden=el.disabled=!q.value || (key==='qual_rounds' && q.value==='rr') ||
                (['play_games','play_time','extra','finish'].includes(key) && !tie.value.startsWith('play_'));
        }
    }
    q.addEventListener('change',update);
    tie.addEventListener('change',update);
    update();
}

for (const form of scope.querySelectorAll('form[data-event-new],.mm-event-times form')) {
    let section;
    for (const child of [...form.children]) {
        if (child.matches('.mm-event-special')) {
            section=null;
            continue;
        }
        const nested=form.hasAttribute('data-event-new') && ['VENUE','CLOCK'].includes(child.dataset.eventSection);
        if (!nested && child.matches('[data-event-section],h3')) {
            section=document.createElement('section');
            form.insertBefore(section,child);
        }
        if (form.closest('.mm-event-times') && child.tagName==='BUTTON') {
            section=document.createElement('footer');
            form.insertBefore(section,child);
        }
        if (section) section.append(child);
    }
}
// Capture invalid before the browser tries to focus a control inside closed details.
for (const form of scope.querySelectorAll('.matemate-admin form')) {
    const settings=form.closest('.mm-event-settings');
    if (!settings && !document.querySelector('.matemate-tournament-overview,.matemate-admin [data-event-setup]')) continue;
    const task=form.elements.namedItem('matemate_task')?.value;
    if (!['create_tournament','template_create','change_event_details','change_format','change_prizes','change_ranking','change_venue','rename_event'].includes(task)) continue;
    const reveal=field=>{
        for (let p=field.parentElement;p;p=p.parentElement) if (p.tagName==='DETAILS') p.open=true;
    };
    form.addEventListener('invalid',e=>reveal(e.target),true);
    form.classList.add('mm-editor','mm-event-editor');
    if (settings) {
        const de=document.documentElement.lang.startsWith('de');
        const close=document.createElement('button'), cancel=document.createElement('button');
        close.name='close_event';
        close.value='1';
        close.className='btn btn-secondary';
        close.textContent=de?'Speichern und schließen':'Save and close';
        cancel.type='button';
        cancel.className='btn btn-link';
        cancel.textContent=de?'Abbrechen':'Cancel';
        cancel.onclick=()=>location.reload();
        (form.querySelector('footer')||form).append(close,cancel);
    }
    let busy=false;
    const alert=document.createElement('p');
    alert.className='alert alert-danger';
    alert.setAttribute('role','alert');
    alert.tabIndex=-1;
    let active;
    form.addEventListener('input',e=>{active=e.target;alert.remove();});
    // Wait for the schedule and knockout editors to serialize or cancel at the target.
    document.addEventListener('submit',async e=>{
        if (e.target!==form || e.defaultPrevented) return;
        e.preventDefault();
        if (busy) return;
        busy=true;
        const data=new FormData(form,e.submitter);
        data.set('event_feedback','1');
        const feedback=(message,target)=>{
            busy=false;
            alert.textContent=message;
            if (target && target.isConnected && !target.matches(':disabled,[type=hidden]')) {
                reveal(target);
                (target.closest('label')||target).after(alert);
                target.focus();
            } else {
                form.append(alert);
                alert.focus();
            }
        };
        try {
            const response=await fetch(form.action,{method:'POST',body:data,redirect:'error'});
            const result=await response.json();
            if (result.error) {
                const field=/e.?mail/i.test(result.error)?[...form.elements].find(el=>el.type==='email' && el.value)?.name:
                    /datum|date/i.test(result.error)?'event_date':
                    /anmeldung|registration/i.test(result.error)?'registration_minutes':
                    /wertungsreihenfolge|ranking|tie.break/i.test(result.error)?'ranking_template':
                    /time control|bedenkzeit|strict|regelprofil/i.test(result.error)?'time_control':
                    /venue|spielort/i.test(result.error)?'venue[mode]':'';
                feedback(result.error,form.elements.namedItem(field)||active);
                return;
            }
            if (!Number.isInteger(result.id) || result.id<=0) throw new Error();
            const overview=settings?.dataset.overviewUrl||'index.php?option=com_matemate&view=tournaments';
            if (data.has('close_event')) location.assign(overview);
            else if(settings) location.reload();
            else location.assign('index.php?option=com_matemate&view=tournaments&id='+result.id);
        } catch {
            feedback(JSON.parse(document.querySelector('[data-review]')?.dataset.review||'{}').RETRY||'⚠');
        }
    }, {signal:lifecycle.signal});
}
return lifecycle;
}
initializeMateMateEditor(document);
let refreshedEditor;
document.addEventListener('matemate:refresh', event => {
    if (event.detail.id !== 'mm-event-detail') return;
    refreshedEditor?.abort();
    refreshedEditor = initializeMateMateEditor(event.detail);
});

for (const form of document.querySelectorAll('form[data-seat-preview]')) {
    const fields = form.elements;
    const target = form.querySelector('output');
    const renderSeats = () => {
        if (fields.system) {
            const mode=fields.system.value;
            for (const [field,visible] of [[fields.rounds,mode==='swiss'],[fields.groups,mode.startsWith('group_')],
                [fields.quota,mode.startsWith('group_')],[fields.chain,mode==='ko'||mode==='group_ko'],
                [fields.custom,fields.pattern.value==='custom']]) {
                field.closest('label').hidden=!visible;
            }
        }
        target.replaceChildren();
        const n = Number(fields.boards.value);
        if (!Number.isInteger(n) || n<1 || n>1000) return;
        const custom = fields.custom.value.toUpperCase();
        if (fields.pattern.value==='custom' && (!/^[WB]+$/.test(custom) || custom.length!==n)) {
            target.textContent = n+' × W/B';
            return;
        }
        const seats = fields.seats.value;
        for (let seat=0;seat<n;seat++) {
            const i = seats==='mirror' ? n-1-seat : seat;
            const pattern = {alternating:i%2===0, reverse:i%2===1, blocks:i%4<2,
                half:i<Math.ceil(n/2),same:true,custom:custom[i]==='W'};
            const white = pattern[fields.pattern.value]!==fields.reverse.checked;
            const near = seats==='white'?white:seats==='alternating'?i%2===0:true;
            const a = white?'A ♔':'A ♚';
            const b = white?'B ♚':'B ♔';
            const card = document.createElement('span');
            card.className = 'border rounded p-2 text-center';
            card.style.whiteSpace = 'pre-line';
            card.textContent = [near?b:a,'#'+(i+1),near?a:b].join('\n');
            target.append(card);
        }
    };
    form.addEventListener('input',renderSeats);
    renderSeats();
}

})();
