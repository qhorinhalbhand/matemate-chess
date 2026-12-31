document.addEventListener('click', event => {
    const button = event.target.closest('[data-mm-navigation] button[data-select]');
    if (!button) return;
    for (const box of button.closest('[data-mm-navigation]').querySelectorAll('input[type=checkbox]')) {
        box.checked = button.dataset.select === '1';
        box.dispatchEvent(new Event('change', {bubbles:true}));
    }
});
