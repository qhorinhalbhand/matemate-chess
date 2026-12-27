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
    const confirmation = 'mm-registration-' + form.elements.tournament_id.value;
    try {
        if (sessionStorage.getItem(confirmation)) {
            sessionStorage.removeItem(confirmation);
            status.textContent = labels.done;
            query.focus();
        }
    } catch { /* Browser storage is optional. */ }

    async function request(data, signal) {
        const response = await fetch(form.action, {
            method: 'POST', body: data, signal, mode: 'same-origin', cache: 'no-store'
        });
        if (!response.ok || response.redirected) throw new Error();
        return response.json();
    }

    async function register(row) {
        if (saving) return;
        saving = true;
        panel.setAttribute('aria-busy', 'true');
        const data = new FormData(form);
        data.set('matemate_task', 'registration_submit');
        for (const key of ['source', 'key', 'revision']) data.set(key, row[key]);
        try {
            const result = await request(data);
            if (result.ok) {
                status.textContent = labels.done;
                try { sessionStorage.setItem(confirmation, '1'); } catch { /* optional */ }
                // Refresh the roster, entry revisions and draw controls after a successful write.
                location.reload();
                return;
            }
            status.textContent = result.error || labels.error;
        } catch {
            status.textContent = labels.error;
        }
        panel.removeAttribute('aria-busy');
        saving = false;
        query.focus();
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
