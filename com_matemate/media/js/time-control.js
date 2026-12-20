// The organizer's own entry is retained when the discipline changes.
for (const select of document.querySelectorAll('.matemate-admin select[name="discipline"]')) {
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

for (const select of document.querySelectorAll('.matemate-admin select[name="format"]')) {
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
        field.disabled = ['rr_fixed','rr_random','single_rr','single_rr_double','team_ko','team_ko_random','single_ko','single_ko_double'].includes(select.value) || (select.value === 'monster_whist' && !shortened?.checked);
        field.parentElement.hidden = field.disabled;
    };
    select.addEventListener('change', refresh);
    shortened?.addEventListener('change', refresh);
    refresh();
}

for (const select of document.querySelectorAll('.matemate-admin select[name="discipline"]')) {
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

for (const discipline of document.querySelectorAll('.matemate-admin select[name="discipline"]')) {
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
for (const panel of document.querySelectorAll('[data-duel]')) {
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
                const arm = row.querySelector('[data-key="mode"]').value === 'armageddon';
                for (const selector of ['[data-normal]', '[data-arm]']) {
                    const group = row.querySelector(selector);
                    group.hidden = selector === '[data-arm]' ? !arm : arm;
                    for (const input of group.querySelectorAll('input')) input.disabled = group.hidden;
                }
                const color = row.querySelector('[data-key="color"]');
                for (const option of color.options) {
                    option.disabled = arm ? option.value === 'same' : ['manual','higher','lower','bid'].includes(option.value);
                }
                if (color.selectedOptions[0].disabled) color.value = 'alternate';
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

for (const panel of document.querySelectorAll('[data-team-ko]')) {
    const format = panel.closest('form').elements.namedItem('format');
    const sync = () => { panel.disabled = panel.hidden = !['team_ko','team_ko_random'].includes(format.value); };
    format.addEventListener('change',sync);
    sync();
}

for (const panel of document.querySelectorAll('[data-rules]')) {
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

for (const panel of document.querySelectorAll('details[data-prizes]')) {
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
