for (const root of document.querySelectorAll('[data-squads]')) {
    for (const select of root.querySelectorAll('[data-cell]')) {
        const slot = root.querySelector('[data-slot="'+select.dataset.cell+'"]');
        if (slot) slot.replaceChildren(select.closest('label'));
    }
    for (const input of root.querySelectorAll('[data-find]')) {
        input.addEventListener('input', () => {
            for (const row of input.nextElementSibling.querySelectorAll('[data-person]'))
                row.hidden = !row.textContent.toLocaleLowerCase().includes(input.value.toLocaleLowerCase().trim());
        });
    }
    for (const button of root.querySelectorAll('[data-sort]')) {
        button.addEventListener('click', () => {
            const boards = [...button.form.querySelectorAll('select')];
            const order = boards.map(s => s.selectedIndex).filter(Boolean).sort((a,b) => a-b);
            boards.forEach((s,i) => {s.selectedIndex = order[i] || 0;});
        });
    }
    root.querySelector('[data-print]')?.addEventListener('click', () => window.print());
}
