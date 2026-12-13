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
        field.disabled = ['rr_fixed','rr_random','single_rr','single_rr_double','single_ko','single_ko_double'].includes(select.value);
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

// Instant preview only. The PHP planner recalculates on save and on first draw.
for (const preview of document.querySelectorAll('.matemate-admin [data-calendar-preview]')) {
    const form = preview.closest('form');
    const format = form.elements.namedItem('format');
    const expected = form.elements.namedItem('expected_entries');
    const days = form.elements.namedItem('round_days');
    const rounds = form.elements.namedItem('rounds');
    if (!expected || !days) continue;
    const refresh = () => {
        const mode = format?.value || preview.dataset.format;
        const ko = ['single_ko','single_ko_double'].includes(mode);
        const rr = ['rr_fixed','rr_random','single_rr','single_rr_double'].includes(mode);
        expected.disabled = !ko && !rr;
        expected.closest('label').hidden = expected.disabled;
        const size = expected.valueAsNumber;
        const count = expected.disabled ? rounds?.valueAsNumber :
            !(size >= 2 && Number.isInteger(size)) ? null : ko ? Math.ceil(Math.log2(size)) :
            (size - 1 + size % 2) * (mode === 'single_rr_double' ? 2 : 1);
        const slots = days.value.split(/\r?\n/).reduce((sum, line) => {
            const match = /^\s*\d{2}-\d{2}-\d{4}\s+([1-9]\d{0,2})(?:\s|$)/.exec(line);
            return sum + (match ? Number(match[1]) : 0);
        }, 0);
        preview.textContent = (count ? preview.dataset.rounds + ' ' + count + ' · ' : '') +
            preview.dataset.slots + ' ' + slots;
    };
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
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
