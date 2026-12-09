// The organizer's own entry is retained when the discipline changes.
for (const select of document.querySelectorAll('.tandem-admin select[name="discipline"]')) {
    const field = select.form.elements.namedItem('time_control');
    const list = field?.list;
    if (!list) continue;
    const suggestions = Array.from(list.options);
    const refresh = () => {
        const option = suggestions.find(item => item.dataset.discipline === select.value);
        if (!option) return;
        list.replaceChildren(option);
        field.placeholder = option.value;
    };
    select.addEventListener('change', refresh);
    refresh();
}
