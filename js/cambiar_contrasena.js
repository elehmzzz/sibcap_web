'use strict';
(() => {
    const form = document.getElementById('form-cambiar-contrasena');
    const modalElemento = document.getElementById('confirmar-cambio');
    const modal = bootstrap.Modal.getOrCreateInstance(modalElemento);
    const guardar = document.getElementById('guardar-cambio');
    let botonAnterior = null;
    document.querySelectorAll('.cambio-ver').forEach(boton => {
        boton.addEventListener('click', () => {
            const campo = document.getElementById(boton.dataset.campo);
            const mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            boton.textContent = mostrar ? 'Ocultar' : 'Mostrar';
            boton.setAttribute('aria-pressed', String(mostrar));
            const etiqueta = document.querySelector(`label[for="${campo.id}"]`).textContent.toLowerCase();
            boton.setAttribute('aria-label', `${mostrar ? 'Ocultar' : 'Mostrar'} ${etiqueta}`);
        });
    });
    form.addEventListener('input', () => {
        form.elements.confirmar.setCustomValidity(form.elements.confirmar.value !== form.elements.nueva.value ? 'Las contraseñas nuevas no coinciden.' : '');
        form.elements.nueva.setCustomValidity(form.elements.nueva.value && form.elements.nueva.value === form.elements.actual.value ? 'Elige una contraseña distinta de la actual.' : '');
    });
    form.addEventListener('submit', event => {
        if (form.dataset.confirmado === '1') return;
        event.preventDefault();
        if (!form.reportValidity()) return;
        botonAnterior = event.submitter;
        modal.show();
    });
    guardar.addEventListener('click', () => {
        form.dataset.confirmado = '1';
        guardar.disabled = true;
        form.requestSubmit(botonAnterior || undefined);
    });
    modalElemento.addEventListener('hidden.bs.modal', () => {
        botonAnterior?.focus();
    });
    if (document.getElementById('cambio-exito')) {
        document.getElementById('titulo-confirmar-cambio').textContent = 'Operación realizada';
        document.getElementById('mensaje-confirmar-cambio').textContent = 'Tu contraseña se cambió correctamente. Usa la nueva en tu próximo acceso.';
        document.getElementById('cancelar-cambio').textContent = 'Entendido';
        guardar.hidden = true;
        modalElemento.addEventListener('hidden.bs.modal', () => {
            document.getElementById('titulo-confirmar-cambio').textContent = '¿Cambiar tu contraseña?';
            document.getElementById('mensaje-confirmar-cambio').textContent = 'Tu contraseña actual dejará de funcionar. ¿Deseas guardar la nueva?';
            document.getElementById('cancelar-cambio').textContent = 'Cancelar';
            guardar.hidden = false;
        }, {once:true});
        modal.show();
    }
})();
