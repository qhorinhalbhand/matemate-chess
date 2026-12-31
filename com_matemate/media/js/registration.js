(() => {
    'use strict';
    const panel = document.getElementById('mm-registration');
    if (!panel) return;
    const labels = JSON.parse(panel.dataset.labels);
    const form = panel.querySelector('form');
    const query = form.elements.query;
    const status = panel.querySelector('[role=status]');
    const body = panel.querySelector('tbody');
    const table = body.closest('div');
    let timer, pending, saving = false;
    const request = (data, signal) => window.MateMateActions.post(form, data, signal);
    panel.addEventListener('keydown', event => {
        if (saving || (event.target !== query && !body.contains(event.target))) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            query.value = '';
            search(0);
            query.focus({preventScroll:true});
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key)) return;
        const choices = [query, ...body.querySelectorAll('button')];
        event.preventDefault();
        const index = choices.indexOf(event.target) + (event.key === 'ArrowDown' ? 1 : -1);
        choices[(index + choices.length) % choices.length].focus();
    });

    async function register(row) {
        if (saving) return;
        saving = true;
        clearTimeout(timer);
        pending?.abort();
        query.readOnly = true;
        panel.setAttribute('aria-busy', 'true');
        const data = new FormData(form);
        data.set('matemate_task', 'registration_submit');
        for (const key of ['source', 'key', 'revision']) data.set(key, row[key]);
        try {
            const result = await request(data);
            if (result.ok) {
                query.value = '';
                body.replaceChildren();
                table.hidden = true;
                try {
                    await window.MateMateActions.refresh('mm-event-detail');
                    status.textContent = labels.done;
                } catch {
                    status.textContent = labels.done + ' · ' + labels.refresh;
                }
            } else status.textContent = result.error || labels.error;
        } catch {
            status.textContent = labels.error;
        }
        panel.removeAttribute('aria-busy');
        saving = false;
        query.readOnly = false;
        query.focus({preventScroll:true});
    }

    function show(row) {
        const tr = body.insertRow();
        for (const value of [row.name, row.club, row.dwz, row.elo, row.year,
            [row.source === 'internal' ? labels.internal : '', row.links].filter(Boolean).join(' · ')]) {
            tr.insertCell().textContent = value || '–';
        }
        const action = tr.insertCell();
        const headers = panel.querySelectorAll('thead th');
        Array.from(tr.cells).forEach((cell, index) => {
            cell.dataset.label = headers[index].textContent;
        });
        if (['take', 'register', 'linked_register'].includes(row.status)) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-primary';
            button.textContent = labels[row.status];
            button.addEventListener('click', () => register(row));
            action.append(button);
        } else {
            action.textContent = labels[row.status];
        }
    }

    function search(delay) {
        if (saving) return;
        clearTimeout(timer);
        pending?.abort();
        body.replaceChildren();
        table.hidden = true;
        status.textContent = '';
        if (query.value.trim().length < 2) return;
        timer = setTimeout(async () => {
            pending = new AbortController();
            const { signal } = pending;
            try {
                const result = await request(new FormData(form), signal);
                if (signal.aborted) return;
                if (result.error) {
                    status.textContent = result.error;
                    return;
                }
                result.rows.forEach(show);
                table.hidden = !result.rows.length;
                status.textContent = table.hidden ? labels.empty : labels.hits + ' ' + result.rows.length;
            } catch {
                if (!signal.aborted) status.textContent = labels.error;
            }
        }, delay);
    }
    query.addEventListener('input', () => search(300));
    form.elements.source.addEventListener('change', () => search(0));
    form.addEventListener('submit', event => { event.preventDefault(); search(0); });
})();
