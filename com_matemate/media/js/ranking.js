document.querySelectorAll('[data-ranking]').forEach(form => {
    const list = form.querySelector('[data-criteria]');
    const rows = [...list.children];
    let dragged;
    function refresh() {
        if (form.hasAttribute('data-strict')) {
            const points = list.querySelector('[data-key="points"]');
            if (list.firstElementChild !== points) list.prepend(points);
            points.querySelector('select').value = 'active';
            points.draggable = false;
            for (const o of points.querySelectorAll('option')) o.disabled = o.value !== 'active';
        }
        let n = 0, first;
        for (const row of list.children) {
            const active = row.querySelector('select').value === 'active';
            if (active && !first) first = row.dataset.key;
            row.querySelector('[data-priority]').textContent = active ? ++n + '.' : '–';
            row.querySelector('[data-up]').disabled = !row.previousElementSibling;
            row.querySelector('[data-down]').disabled = !row.nextElementSibling;
        }
        form.querySelector('[data-warning]').hidden = first === 'points';
        form.querySelector('.btn-primary').disabled = n === 0;
    }
    function preset(keys) {
        for (const row of rows) {
            row.querySelector('select').value = keys.includes(row.dataset.key) ? 'active' : 'off';
        }
        for (const key of [...keys].reverse()) list.prepend(rows.find(row => row.dataset.key === key));
        refresh();
    }
    for (const row of rows) {
        row.addEventListener('dragstart', e => {
            dragged = row;
            e.dataTransfer.setData('text/plain', row.dataset.key);
        });
        row.addEventListener('dragend', () => { dragged = null; });
        row.addEventListener('dragover', e => e.preventDefault());
        row.addEventListener('drop', e => {
            e.preventDefault();
            if (!dragged || dragged === row) return;
            if (dragged.compareDocumentPosition(row) & Node.DOCUMENT_POSITION_FOLLOWING) row.after(dragged);
            else row.before(dragged);
            refresh();
        });
        row.addEventListener('click', e => {
            if (e.target.matches('[data-up]')) row.previousElementSibling?.before(row);
            else if (e.target.matches('[data-down]')) row.nextElementSibling?.after(row);
            else return;
            refresh();
            (e.target.disabled ? row.querySelector('select') : e.target).focus();
        });
    }
    list.addEventListener('change', refresh);
    form.querySelector('[data-standard]').addEventListener('click', event => preset(event.currentTarget.dataset.standard.split(',')));
    form.querySelector('[data-simple]').addEventListener('click', () => preset(['points']));
    refresh();
});
