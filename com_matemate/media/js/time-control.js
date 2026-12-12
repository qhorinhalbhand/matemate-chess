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
            field.hidden = field.dataset.ratingDiscipline !== select.value;
            const source = field.querySelector('select');
            if (source) source.disabled = field.hidden;
        }
    };
    select.addEventListener('change', refreshRatingFields);
    refreshRatingFields();
}
