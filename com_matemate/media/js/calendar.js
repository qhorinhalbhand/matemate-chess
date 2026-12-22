(() => {
    'use strict';
    document.querySelectorAll('.mm-cc').forEach(root => {
        let index = 10000;
        const search = root.querySelector('[data-cc-search]');
        const feed = root.querySelector('[data-cc-feed]');
        function filter() {
            const url = feed && new URL(feed.defaultValue);
            const groups = new Map();
            for (const box of root.querySelectorAll('[data-cc-group]:checked')) {
                const group = box.dataset.ccGroup;
                if (!groups.has(group)) groups.set(group, []);
                groups.get(group).push(box.value);
                if (url) url.searchParams.append('category[]', box.value);
            }
            const query = search?.value.trim().toLocaleLowerCase() || '';
            let visible = 0;
            for (const item of root.querySelectorAll('[data-cc-item]')) {
                const ids = (item.dataset.ccIds || '').split(',');
                item.hidden = !item.textContent.toLocaleLowerCase().includes(query)
                    || [...groups.values()].some(set => !set.some(id => ids.includes(id)));
                if (!item.hidden) visible++;
            }
            const empty = root.querySelector('[data-cc-empty]');
            if (empty) empty.hidden = visible > 0;
            if (url) {
                if (query) url.searchParams.set('q', query);
                feed.value = url.href;
                root.querySelector('[data-cc-download]').href = url.href;
            }
        }
        root.addEventListener('input', filter);
        root.addEventListener('click', async event => {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-cc-confirm') && !confirm(root.dataset.ccConfirmLabel + ' ' + button.dataset.ccConfirm)) event.preventDefault();
            if (button.hasAttribute('data-cc-remove')) button.closest('fieldset').remove();
            if (button.hasAttribute('data-cc-add')) {
                const node = button.parentElement.querySelector('template').content.cloneNode(true);
                index++;
                node.querySelectorAll('[name]').forEach(field => field.name = field.name.replace('[INDEX]', '[' + index + ']'));
                button.before(node);
                button.previousElementSibling.querySelector('input:not([type=hidden])')?.focus();
            }
            if (button.hasAttribute('data-cc-copy')) {
                feed.select();
                try { await navigator.clipboard.writeText(feed.value); } catch { feed.focus(); }
            }
        });
        filter();
    });
})();
