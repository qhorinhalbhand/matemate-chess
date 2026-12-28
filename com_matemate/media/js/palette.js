// Delegation also covers newly added dates, exceptions and copied match days.
document.addEventListener('input', ({target}) => {
    const paint=target.closest('[data-cc-paint]');
    if (!paint) return;
    const field=paint.querySelector('[type=text]');
    const picker=paint.querySelector('[type=color]');
    if (target===picker) field.value=picker.value;
    const value=field.value.toLowerCase();
    picker.value=/^#[0-9a-f]{6}$/.test(value) ? value : paint.dataset.fallback;
    for (const b of paint.querySelectorAll('button'))
        b.setAttribute('aria-pressed',String((b.dataset.preset || '')===value));
});
document.addEventListener('click', ({target}) => {
    const btn=target.closest('[data-cc-paint] button');
    if (!btn) return;
    const field=btn.closest('[data-cc-paint]').querySelector('[type=text]');
    field.value=btn.dataset.preset || '';
    field.dispatchEvent(new Event('input',{bubbles:true}));
    field.dispatchEvent(new Event('change',{bubbles:true}));
});
