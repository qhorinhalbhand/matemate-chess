(() => {
    'use strict';
    for (const root of document.querySelectorAll('[data-mm-settings]')) {
        for (const grid of root.querySelectorAll('[data-scopes]')) {
            const form = grid.closest('form');
            const role = form.querySelector('select[name=role]');
            const scopes = JSON.parse(grid.dataset.scopes);
            const show = () => {
                const visible = scopes[role.value] || [];
                for (const wrap of form.querySelectorAll('[data-scope]')) {
                    const key = wrap.dataset.scope;
                    const field = wrap.querySelector('select,input[type=checkbox]');
                    const retained = field && (field.checked || field.value);
                    wrap.hidden = !retained && !(role.value && (key === 'omit' || visible.includes(key)));
                    if (field) {
                        field.disabled = wrap.hidden;
                        if (['season','team'].includes(key)) field.required = visible.includes(key);
                    }
                }
            };
            role.addEventListener('change', show);
            show();
        }
        for (const lookup of root.querySelectorAll('[data-lookup]')) {
            const field = lookup.querySelector('input');
            const select = lookup.querySelector('select');
            if (select.multiple) {
                const tags = document.createElement('div');
                tags.setAttribute('aria-live', 'polite');
                lookup.append(tags);
                const refresh = () => {
                    tags.replaceChildren();
                    for (const item of select.selectedOptions) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'btn btn-outline-secondary m-1';
                        button.textContent = item.text + ' ×';
                        button.addEventListener('click', () => {
                            item.selected = false;
                            refresh();
                            field.focus();
                        });
                        tags.append(button);
                    }
                };
                select.addEventListener('mousedown', event => {
                    if (event.target.tagName !== 'OPTION' || event.button !== 0) return;
                    event.preventDefault();
                    select.focus();
                    event.target.selected = !event.target.selected;
                    refresh();
                });
                select.addEventListener('change', refresh);
                refresh();
            }
            field.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    select.focus();
                }
            });
            field.addEventListener('input', () => {
                const term = field.value.trim().toLocaleLowerCase();
                for (const option of select.options) {
                    option.hidden = !!option.value && !option.selected && !option.text.toLocaleLowerCase().includes(term);
                }
            });
        }
        for (const matrix of root.querySelectorAll('[data-matrix]')) {
            const filter = () => {
                const term = matrix.querySelector('[data-task-search]').value.trim().toLocaleLowerCase();
                const area = matrix.querySelector('[data-area]').value;
                const granted = matrix.querySelector('[data-granted]').checked;
                const changed = matrix.querySelector('[data-changed]').checked;
                for (const row of matrix.querySelectorAll('[data-section]')) {
                    const value = row.querySelector('select')?.value;
                    row.hidden = (area && row.dataset.section !== area)
                        || !row.querySelector('th').textContent.toLocaleLowerCase().includes(term)
                        || (granted && (!value || value === '-'))
                        || (changed && (!value || value === row.dataset.default));
                }
            };
            matrix.addEventListener('input', filter);
        }
    }
})();
