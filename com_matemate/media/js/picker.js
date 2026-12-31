(() => {
    'use strict';
    const fold = window.MateMateFold;
    const collator = new Intl.Collator(document.documentElement.lang || undefined, {sensitivity: 'base', numeric: true});
    const bind = scope => scope.querySelectorAll('[data-picker]').forEach(root => {
        const tools = root.querySelector('[data-picker-tools]');
        const controls = Array.from(tools.querySelectorAll('[data-filter]'));
        const action = key => root.querySelector('[data-action="' + key + '"]');
        const groups = Array.from(root.querySelectorAll('tbody'), body => {
            const rows = Array.from(body.querySelectorAll('[data-player]'), row => {
                const data = row.dataset;
                const name = fold([data.first, data.last, data.nick].join(' '));
                return {row, data, name, ages: data.age.split(' '), box: row.querySelector('input[type="checkbox"][name="player_ids[]"], input[form="mm-visibility"]')};
            });
            return {body, rows};
        });
        const rows = groups.flatMap(group => group.rows);
        const add = action('add');
        let previousSort;

        function updateCounts() {
            const counts = {found: 0, selected: 0, hidden: 0};
            const hidden = document.createDocumentFragment();
            for (const {row, box} of rows) {
                if (!row.hidden) counts.found++;
                if (box?.checked) {
                    counts.selected++;
                    if (row.hidden) {
                        counts.hidden++;
                        const item = document.createElement('li');
                        item.textContent = row.cells[0].textContent;
                        hidden.append(item);
                    }
                }
            }
            tools.querySelectorAll('[data-count]').forEach(node => {
                node.textContent = counts[node.dataset.count];
            });
            tools.querySelector('[data-empty]').hidden = counts.found > 0;
            const list = tools.querySelector('[data-hidden-list]');
            if (list) {
                list.hidden = !counts.hidden;
                list.querySelector('ul').replaceChildren(hidden);
            }
            if (add) {
                add.disabled = !counts.selected;
                add.querySelector('[data-total]').textContent = ' (' + counts.selected + ')';
                action('clear').disabled = !counts.selected;
                action('all').disabled = !counts.found;
            }
        }

        function refresh() {
            const f = Object.fromEntries(controls.map(el => [el.dataset.filter, el.value]));
            const terms = fold(f.search).split(/\s+/);
            const order = f.sort + f.direction;
            const sign = f.direction === 'desc' ? -1 : 1;
            for (const {body, rows} of groups) {
                if (order !== previousSort) {
                    rows.sort(({data: a}, {data: b}) => {
                        const diff = ['last','first','club'].includes(f.sort)
                            ? collator.compare(a[f.sort], b[f.sort]) : Number(a[f.sort]) - Number(b[f.sort]);
                        return sign * diff || collator.compare(a.last,b.last) || collator.compare(a.first,b.first)
                            || Number(a.player) - Number(b.player);
                    });
                    for (const {row} of rows) body.append(row);
                }
                for (const {row, data, name, ages} of rows) {
                    row.hidden = !(terms.every(term => name.includes(term))
                        && (!f.age || ages.includes(f.age))
                        && (!f.gender || f.gender === data.gender)
                        && (!f.club || f.club === data.club)
                        && ['membership','permit','activity','directory','ranking','dsb','fide'].every(key => !f[key] || f[key] === data[key])
                        && (!f.min || Number(data.born) >= Number(f.min))
                        && (!f.max || Number(data.born) <= Number(f.max))
                        && (!(f.min || f.max) || !ages.includes('unknown')));
                }
                body.hidden = !rows.some(({row}) => !row.hidden);
            }
            previousSort = order;
            updateCounts();
        }

        tools.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target.matches('input')) event.preventDefault();
        });
        tools.addEventListener('input', refresh);
        action('reset').addEventListener('click', () => {
            for (const el of controls) {
                if (el.options) el.selectedIndex = 0;
                else el.value = '';
            }
            refresh();
        });
        if (!add) root.addEventListener('change', updateCounts);
        if (add) {
            // Avoid PHP max_input_vars truncation. Without JS the trailing field
            // still lets the server detect a partial submission.
            root.closest('form').addEventListener('formdata', event => {
                const data = event.formData;
                data.set('picker_ids', data.getAll('player_ids[]').join(','));
                data.delete('player_ids[]');
            });
            action('all').addEventListener('click', () => {
                for (const {box, row} of rows) if (!row.hidden) box.checked = true;
                updateCounts();
            });
            action('clear').addEventListener('click', () => {
                for (const {box} of rows) box.checked = false;
                updateCounts();
            });
            root.addEventListener('change', event => {
                if (event.target.type === 'checkbox') updateCounts();
            });
            root.addEventListener('keydown', event => {
                if (event.key === 'Enter' && event.target.type === 'checkbox') event.preventDefault();
            });
        }
        tools.hidden = false;
        refresh();
    });
    bind(document);
    document.addEventListener('matemate:refresh', event => bind(event.detail));
})();
