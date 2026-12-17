document.querySelectorAll('form[data-club-import]').forEach(form => {
    const members = [...form.querySelectorAll('input[name="club_member[]"]')];
    form.querySelectorAll('[data-select]').forEach(button => {
        button.addEventListener('click', () => {
            members.forEach(box => { box.checked = button.dataset.select === 'all'; });
        });
    });
    // Avoid truncation by PHP max_input_vars, even for very large clubs.
    form.addEventListener('formdata', event => {
        event.formData.set('club_ids', members.filter(box => box.checked).map(box => box.value).join(','));
        event.formData.delete('club_member[]');
    });
});
