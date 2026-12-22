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
        const form = root.querySelector('[data-cc-editor]');
        function preview(output, first, rule, interval, count, through) {
            output.textContent = '';
            if (!first || !rule) return;
            const start = new Date(first + 'T00:00:00Z');
            const dates = [];
            if (Number.isInteger(interval) && interval >= 1 && interval <= 52 && count >= 1 && count <= 367) {
                for (let step = 0; dates.length < count; step += interval) {
                    const d = new Date(start);
                    if (rule === 'monthly' || rule === 'ordinal') {
                        d.setUTCMonth(start.getUTCMonth() + step, 1);
                        const month = d.getUTCMonth();
                        const offset = (start.getUTCDay() - d.getUTCDay() + 7) % 7;
                        d.setUTCDate(rule === 'monthly' ? start.getUTCDate() : 1 + offset + 7 * Math.floor((start.getUTCDate() - 1) / 7));
                        if (d.getUTCMonth() !== month) continue;
                    } else if (rule === 'annual') {
                        d.setUTCFullYear(start.getUTCFullYear() + step);
                        if (d.getUTCMonth() !== start.getUTCMonth()) continue;
                    } else {
                        d.setUTCDate(start.getUTCDate() + step * (rule === 'weekly' ? 7 : 14));
                    }
                    if (d.getUTCFullYear() > 9999) break;
                    const day = d.toISOString().slice(0, 10);
                    if (through && day > through) break;
                    dates.push(day);
                }
            }
            output.textContent = dates.length && dates.length <= 366 ? dates.join(' · ') : output.dataset.ccPreview;
        }
        function edit(event) {
            if (!form) return;
            const field = key => form.elements.namedItem('cc[' + key + ']');
            const panel = key => form.querySelector('[data-cc-panel="' + key + '"]');
            const source = Boolean(field('source')?.value);
            form.querySelector('[data-cc-origin]').hidden = !source;
            panel('dates').hidden = source;
            if (field('visibility')) panel('publication').querySelector('fieldset').hidden = field('visibility').value !== 'groups';
            for (const picker of form.querySelectorAll('.mm-cc-picker')) {
                const query = picker.querySelector('input[type=search]').value.toLocaleLowerCase().trim();
                for (const option of picker.querySelectorAll('input[type=checkbox]')) {
                    option.parentNode.hidden = !option.checked && !option.parentNode.textContent.toLocaleLowerCase().includes(query);
                }
            }
            for (const venue of form.querySelectorAll('select[name$="[venue]"]')) {
                const address = form.elements.namedItem(venue.name.slice(0, -7) + (venue.name === 'cc[venue]' ? '[location]' : '[place]'));
                address.parentNode.hidden = venue.value !== 'custom' && !(venue.value === 'keep' && address.defaultValue);
            }
            const starts = form.querySelectorAll('input[name$="[start]"]');
            for (const start of starts) {
                const part = start.closest('fieldset');
                const end = part.querySelector('input[name$="[end]"]');
                if (event?.target === end) end.dataset.manual = '1';
                if (!end.defaultValue && !end.dataset.manual) end.value = start.value;
                const all = part.querySelector('input[name$="[all_day]"]').checked;
                part.querySelector('[data-cc-times]').hidden = all;
                const remove = part.querySelector('[data-cc-remove]');
                if (remove) remove.hidden = starts.length === 1;
            }
            if (starts.length === 1 && !form.querySelector('[data-cc-part]')) panel('more_parts').open = true;
            const repeat = field('repeat');
            if (repeat) {
                repeat.parentNode.hidden = starts.length !== 1;
                panel('more_parts').hidden = !!repeat.value;
                form.querySelector('[data-cc-rule]').hidden = !repeat.value;
                const byDate = field('limit_mode').value === 'through';
                field('count').parentNode.hidden = byDate;
                field('through').parentNode.hidden = !byDate;
                const output = form.querySelector('output');
                preview(output, starts[0].value, repeat.value, Number(field('interval').value),
                    byDate ? 367 : Number(field('count').value), byDate ? field('through').value : '');
            }
        }
        edit();
        root.addEventListener('input', form ? edit : filter);
        if (form) form.addEventListener('change', edit);
        root.addEventListener('click', async event => {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-cc-confirm') && !confirm(root.dataset.ccConfirmLabel + ' ' + button.dataset.ccConfirm)) event.preventDefault();
            if (button.hasAttribute('data-cc-remove')) {
                button.closest('fieldset').remove();
                edit();
            }
            if (button.hasAttribute('data-cc-add')) {
                const node = button.parentElement.querySelector('template').content.cloneNode(true);
                index++;
                node.querySelectorAll('[name]').forEach(field => field.name = field.name.replace('[INDEX]', '[' + index + ']'));
                button.before(node);
                edit();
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
