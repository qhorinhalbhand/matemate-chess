(() => {
    'use strict';
    // Search aliases only. Keep the original variant name editable.
    const aliases = [
        ["Queen's Gambit", 'Damengambit'],
        ['Ruy Lopez', 'Spanische Partie Spanisch'],
        ['Italian Game', 'Italienische Partie Italienisch'],
        ['French Defense', 'Französische Verteidigung Französisch'],
        ['Sicilian Defense', 'Sizilianische Verteidigung Sizilianisch'],
        ['Caro-Kann Defense', 'Caro-Kann-Verteidigung'],
    ];
    const normalize = value => value.toLowerCase().normalize('NFD')
        .replace(/\p{M}/gu, '').replace(/[’']/g, '').replace(/[^\p{L}\p{N}]+/gu, ' ').trim();
    for (const picker of document.querySelectorAll('[data-eco-picker]')) {
        const editor = picker.closest('[data-openings]').querySelector('[data-opening-editor]');
        const input = picker.querySelector('[data-eco-search]');
        const list = picker.querySelector('[data-eco-results]');
        const count = picker.querySelector('[data-eco-count]');
        const prev = picker.querySelector('[data-eco-prev]');
        const next = picker.querySelector('[data-eco-next]');
        const rows = JSON.parse(picker.querySelector('template').content.textContent).map(([code, name, moves]) => {
            const alias = aliases.find(([family]) => name.startsWith(family))?.[1] || '';
            return {code, name, moves, text: normalize(name + ' ' + alias)};
        });
        const size = 5;
        let matches, start;
        function render() {
            list.replaceChildren();
            prev.disabled = start === 0;
            next.disabled = start + size >= matches.length;
            count.textContent = matches.length ? (start+1)+'–'+Math.min(start+size,matches.length)+' / '+matches.length : '0';
            for (const {code, name, moves} of matches.slice(start, start+size)) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action text-start';
                const title = document.createElement('strong');
                title.textContent = code + ' · ' + name;
                button.append(title, document.createElement('br'), moves);
                button.addEventListener('click', () => {
                    editor.elements.eco.value = code;
                    editor.elements.opening_name.value = name;
                    editor.elements.notation.value = 'en';
                    editor.elements.opening_moves.value = moves;
                    editor.elements.opening_moves.dispatchEvent(new Event('input', {bubbles: true}));
                    picker.open = false;
                    editor.elements.opening_name.focus();
                });
                list.append(button);
            }
        }
        function search() {
            start = 0;
            const query = normalize(input.value);
            const eco = /^[a-e]\d{0,2}$/.test(query);
            matches = rows.filter(row => eco ? row.code.startsWith(query.toUpperCase()) : row.text.includes(query));
            if (query && !eco) matches.sort((a,b) =>
                Number(b.text.startsWith(query)) - Number(a.text.startsWith(query)) || a.moves.length - b.moves.length);
            render();
        }
        input.addEventListener('input', search);
        prev.addEventListener('click', () => { start -= size; render(); });
        next.addEventListener('click', () => { start += size; render(); });
        search();
    }
})();
