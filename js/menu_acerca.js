// Mantener el clic y teclado nativos; añadir apertura con el cursor en computadora.
document.querySelectorAll('.menu-acerca').forEach(function (menu) {
    const usaMouse = window.matchMedia('(hover: hover) and (pointer: fine)');
    menu.addEventListener('pointerenter', function () {
        if (usaMouse.matches) menu.open = true;
    });
    menu.addEventListener('pointerleave', function () {
        if (usaMouse.matches && !menu.contains(document.activeElement)) menu.open = false;
    });
    menu.addEventListener('focusout', function (evento) {
        if (!menu.contains(evento.relatedTarget)) menu.open = false;
    });
    menu.addEventListener('keydown', function (evento) {
        if (evento.key === 'Escape') {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    document.addEventListener('click', function (evento) {
        if (!menu.contains(evento.target)) menu.open = false;
    });
});
