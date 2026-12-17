// Native step validation would reject a manually entered quarter point.
for (const input of document.querySelectorAll('input[name="points"][data-step]')) {
    const adjust = direction => {
        const value = input.value.trim().replace(',', '.') || '0';
        if (!/^[+-]?(?:\d+(?:\.\d{0,2})?|\.\d{1,2})$/.test(value)) return;
        const cents = Math.round(Number(value) * 100) + direction * Number(input.dataset.step) * 100;
        if (Math.abs(cents) > 10000) return;
        input.value = String(cents / 100).replace('.', input.value.includes(',') ? ',' : '.');
        input.dispatchEvent(new Event('input', {bubbles:true}));
    };
    input.addEventListener('keydown', event => {
        if (!['ArrowUp','ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        adjust(event.key === 'ArrowUp' ? 1 : -1);
    });
    for (const button of input.form.querySelectorAll('[data-adjust]')) {
        button.addEventListener('click', () => adjust(Number(button.dataset.adjust)));
    }
}
