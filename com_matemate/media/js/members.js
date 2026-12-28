(() => {
    'use strict';
    const panel = document.querySelector('.mm-members');
    if (!panel) return;
    const filters = panel.querySelector('[data-member-filters]');
    if (filters) {
        const form = filters.closest('form');
        const notice = form.querySelector('[data-filter-notice]');
        // Between edits and submission, never present old rows as matches or export them.
        const check = () => {
            const changed = [...filters.querySelectorAll('input,select')].some(input => {
                if (input.type === 'checkbox') return input.checked !== input.defaultChecked;
                if (input.options) return input.value !== (input.querySelector('[selected]')?.value ?? '');
                return input.value !== input.defaultValue;
            });
            notice.hidden = !changed;
            form.querySelectorAll('table,details,[name=reg_page],[data-registered-count]').forEach(el => { el.hidden = changed; });
        };
        filters.addEventListener('input', check);
        filters.addEventListener('change', check);
        window.addEventListener('pageshow', check);
        return;
    }
    const group = panel.querySelector('[data-membership-period]')?.closest('fieldset');
    if (!group || group.disabled) return;
    const licence = panel.querySelector('[name="record[permit]"]');
    const status = panel.querySelector('[name="record[status]"]');
    let custom = !licence || licence.disabled || licence.matches(':disabled') || licence.value !== 'unknown'
        || !!group.querySelector('[data-persisted]');
    licence?.addEventListener('change', () => { custom = true; });
    const refresh = () => {
        const rows = [...group.querySelectorAll('[data-membership-period]')];
        const end = row => row.querySelector('[name$="[to]"]');
        const filled = row => [...row.querySelectorAll('input[type=date],select')].some(el => el.value || el.validity.badInput);
        const last = rows.at(-1);
        const complete = end(last).value && end(last).validity.valid;
        if (complete && rows.length < 500) {
            const next = last.cloneNode(true);
            next.removeAttribute('data-persisted');
            next.querySelector('input[type=checkbox]')?.closest('label').remove();
            for (const field of next.querySelectorAll('input,select')) {
                field.name = field.name.replace(/\[periods\]\[\d+\]/, '[periods][' + rows.length + ']');
                field.value = '';
            }
            group.append(next);
        } else if (rows.length > 1 && !last.hasAttribute('data-persisted') && !filled(last) && !end(rows.at(-2)).value) {
            last.remove();
        }
        const current = rows.filter(filled).at(-1);
        if (status) status.disabled = !!current;
        if (!custom) licence.value = ['passive', 'honorary'].includes(current?.querySelector('select').value) ? 'none' : 'unknown';
    };
    group.addEventListener('input', refresh);
    group.addEventListener('change', refresh);
})();
