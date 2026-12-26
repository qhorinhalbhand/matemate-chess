for (const button of document.querySelectorAll('.matemate-public [data-event-print]')) {
    button.addEventListener('click', () => {
        const closed = button.closest('.matemate-public').querySelectorAll('details.matemate-round:not([open])');
        closed.forEach(round => round.open = true);
        window.addEventListener('afterprint', () => closed.forEach(round => round.open = false), {once:true});
        window.print();
    });
}
