// SIBCAP - Apartado de Gestión
// Ventanas de confirmación, vista previa de portada y filtros automáticos.

document.addEventListener('DOMContentLoaded', function () {

    // ---------- 1) Ventana de confirmación antes de enviar un formulario ----------
    // Uso: <form data-confirmar="¿Título?" data-mensaje="Texto con {campo}" data-boton="Confirmar" data-peligro="1">
    var modal = document.createElement('div');
    modal.className = 'gs-modal';
    modal.innerHTML =
        '<div class="gs-modal-caja" role="dialog" aria-modal="true" aria-labelledby="gsModalTitulo">' +
        '  <h2 id="gsModalTitulo"></h2>' +
        '  <p id="gsModalTexto"></p>' +
        '  <div class="gs-modal-botones">' +
        '    <button type="button" class="gs-btn gs-btn-borde" id="gsModalCancelar">Cancelar</button>' +
        '    <button type="button" class="gs-btn" id="gsModalAceptar">Confirmar</button>' +
        '  </div>' +
        '</div>';
    document.body.appendChild(modal);

    var formularioPendiente = null;
    var botonAceptar = document.getElementById('gsModalAceptar');

    // Cambia {nombre_campo} por el valor escrito (o la opción elegida) en el formulario
    function rellenar(texto, form) {
        return texto.replace(/\{([a-z_]+)\}/g, function (todo, nombre) {
            var campo = form.elements[nombre];
            if (!campo) return '';
            if (campo.tagName === 'SELECT') return campo.options[campo.selectedIndex].text.trim();
            if (campo.length && campo[0] && campo[0].type === 'radio') {
                for (var i = 0; i < campo.length; i++) {
                    if (campo[i].checked) return campo[i].dataset.texto || campo[i].value;
                }
                return '';
            }
            return campo.value.trim();
        });
    }

    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmado === '1') return;   // ya se confirmó
            e.preventDefault();
            formularioPendiente = form;
            document.getElementById('gsModalTitulo').textContent = form.dataset.confirmar;
            document.getElementById('gsModalTexto').textContent = rellenar(form.dataset.mensaje || '', form);
            botonAceptar.textContent = form.dataset.boton || 'Confirmar';
            botonAceptar.className = form.dataset.peligro ? 'gs-btn gs-btn-peligro' : 'gs-btn';
            modal.classList.add('abierto');
            botonAceptar.focus();
        });
    });

    document.getElementById('gsModalCancelar').addEventListener('click', function () {
        modal.classList.remove('abierto');
        formularioPendiente = null;
    });

    botonAceptar.addEventListener('click', function () {
        if (!formularioPendiente) return;
        formularioPendiente.dataset.confirmado = '1';
        botonAceptar.disabled = true;
        formularioPendiente.submit();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('abierto')) {
            modal.classList.remove('abierto');
            formularioPendiente = null;
        }
    });

    // ---------- 2) Desplegables que filtran al cambiar ----------
    document.querySelectorAll('select[data-auto]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    // ---------- 3) Portada del libro: elegir, ver y quitar ----------
    var archivo = document.getElementById('portada');
    if (archivo) {
        var caja = document.getElementById('portadaCaja');
        var textoVacio = caja.dataset.vacio;
        var original = caja.innerHTML;
        var quitar = document.getElementById('eliminar_portada');

        document.querySelectorAll('[data-elegir-portada]').forEach(function (b) {
            b.addEventListener('click', function () { archivo.click(); });
        });

        archivo.addEventListener('change', function () {
            if (!archivo.files.length) return;
            var lector = new FileReader();
            lector.onload = function (ev) {
                caja.innerHTML = '<img src="' + ev.target.result + '" alt="Vista previa de la portada">';
            };
            lector.readAsDataURL(archivo.files[0]);
            if (quitar) quitar.value = '0';
        });

        document.querySelectorAll('[data-quitar-portada]').forEach(function (b) {
            b.addEventListener('click', function () {
                archivo.value = '';
                caja.textContent = textoVacio;
                if (quitar) quitar.value = '1';
            });
        });

        // Si el usuario cancela la eliminación recargando, se queda la original
        caja.dataset.original = original;
    }

    // ---------- 4) Registrar ejemplar: sugerir el siguiente código ----------
    var libroSel = document.getElementById('id_libro');
    var codigo = document.getElementById('codigo');
    if (libroSel && codigo) {
        var editado = false;
        codigo.addEventListener('input', function () { editado = true; });
        libroSel.addEventListener('change', function () {
            var op = libroSel.options[libroSel.selectedIndex];
            if (!editado && op.dataset.sugerido) codigo.value = op.dataset.sugerido;
        });
    }

    // ---------- 5) Guardar lo escrito del libro al ir a registrar autor/editorial/género ----------
    var formLibro = document.getElementById('formLibro');
    if (formLibro) {
        var clave = 'sibcap_' + formLibro.dataset.clave;
        var guardado = sessionStorage.getItem(clave);
        if (guardado) {
            try {
                var datos = JSON.parse(guardado);
                Object.keys(datos).forEach(function (n) {
                    var c = formLibro.elements[n];
                    if (c && c.type !== 'file' && datos[n] !== '') c.value = datos[n];
                });
            } catch (err) { /* nada */ }
            sessionStorage.removeItem(clave);
        }
        document.querySelectorAll('[data-guardar-libro]').forEach(function (a) {
            a.addEventListener('click', function () {
                var datos = {};
                ['titulo', 'isbn', 'autor', 'editorial', 'id_categoria', 'sinopsis'].forEach(function (n) {
                    if (formLibro.elements[n]) datos[n] = formLibro.elements[n].value;
                });
                sessionStorage.setItem(clave, JSON.stringify(datos));
            });
        });
    }
});
