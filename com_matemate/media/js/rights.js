(() => {
    'use strict';
    for (const root of document.querySelectorAll('[data-mm-settings]')) {
        for (const lookup of root.querySelectorAll('[data-lookup]')) {
            const field = lookup.querySelector('input');
            const select = lookup.querySelector('select');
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
