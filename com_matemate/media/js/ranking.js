document.querySelectorAll('[data-ranking]').forEach(form => {
    const list = form.querySelector('[data-criteria]');
    const rows = [...list.children];
    let dragged;
    function refresh() {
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
    form.querySelector('[data-standard]').addEventListener('click', () => preset(['points','buchholz','sb']));
    form.querySelector('[data-simple]').addEventListener('click', () => preset(['points']));
    refresh();
});
