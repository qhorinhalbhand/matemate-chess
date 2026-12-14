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
    const refresh = () => {
        field.disabled = ['rr_fixed','rr_random','single_rr','single_rr_double','team_ko','single_ko','single_ko_double'].includes(select.value);
        field.parentElement.hidden = field.disabled;
    };
    select.addEventListener('change', refresh);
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
        field('stages').value = stages.length ? JSON.stringify(stages) : '';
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
    const show = () => {
        panel.querySelector('fieldset').disabled = panel.hidden = !['single_ko','single_ko_double'].includes(format.value);
        field('games').placeholder = format.value === 'single_ko_double' ? '2' : '1';
    };
    format.addEventListener('change', show);
    show();
    panel.querySelector('[data-ko-add]').addEventListener('click', () => {
        const last = list.lastElementChild;
        if (last) last.querySelector('[data-key="repeat"]').checked = false;
        append(sudden);
    });
    list.addEventListener('input', sync);
    list.addEventListener('change', sync);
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
            if (mainTime) mainTime.value = '3+2';
        }
        field('rating').value = preset === 'blitzcup' ? 'blitz' : 'event';
        field('placements').value = preset === 'playoffs' ? 'all' : '0';
        field('overrides').value = '';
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
    const sync = () => { panel.disabled = panel.hidden = format.value !== 'team_ko'; };
    format.addEventListener('change',sync);
    sync();
}
