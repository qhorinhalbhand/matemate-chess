(() => {
    'use strict';
    const fold = window.MateMateFold;
    document.querySelectorAll('[data-venues]').forEach(root => {
        const mode = root.querySelector('[name="venue[mode]"]');
        const search = root.querySelector('[data-venue-search]');
        const items = Array.from(root.querySelectorAll('[data-venue-item]'));
        const refresh = () => {
            const terms = fold(search.querySelector('input').value).split(/\s+/);
            items.forEach(item => {
                const text = fold(item.textContent);
                item.hidden = !item.selected && !terms.every(term => text.includes(term));
            });
        };
        search.addEventListener('input', refresh);
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter') event.preventDefault();
        });
        search.hidden = false;
        if (!mode) return;
        const update = () => {
            search.hidden = mode.value !== 'saved';
            for (const key of ['saved', 'custom']) {
                const group = root.querySelector('[data-' + key + ']');
                if (!group) continue;
                group.hidden = mode.value !== key;
                group.querySelectorAll('input,textarea,select').forEach(field => {
                    field.disabled = group.hidden;
                    field.required = !group.hidden && ['venue[id]', 'venue[name]'].includes(field.name);
                });
            }
        };
        mode.addEventListener('change', update);
        update();
    });
})();
