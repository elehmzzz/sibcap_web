// SIBCAP - Apartado de Gestión
// Ventanas de confirmación, buscador en desplegables, vista previa de portada y filtros automáticos.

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

    // ---------- 2) Desplegable con buscador ----------
    // Uso: <select data-buscar="Buscar ..."> — se escribe y se filtran las opciones
    document.querySelectorAll('select[data-buscar]').forEach(function (sel) {
        var caja = document.createElement('div');
        var campo = document.createElement('input');
        var lista = document.createElement('ul');
        caja.className = 'gs-buscador';
        lista.className = 'gs-buscador-lista';
        campo.type = 'text';
        campo.id = sel.id + '_buscar';
        campo.className = sel.className;
        campo.placeholder = sel.dataset.buscar;
        campo.autocomplete = 'off';
        campo.required = sel.required;
        if (sel.value) campo.value = sel.options[sel.selectedIndex].text.trim();

        sel.required = false;
        sel.hidden = true;
        sel.parentNode.insertBefore(caja, sel);
        caja.append(campo, lista, sel);
        var etiqueta = document.querySelector('label[for="' + sel.id + '"]');
        if (etiqueta) etiqueta.htmlFor = campo.id;

        function elegir(op) {
            sel.value = op.value;
            campo.value = op.text.trim();
            campo.setCustomValidity('');
            lista.classList.remove('abierta');
            sel.dispatchEvent(new Event('change'));
        }

        function mostrar() {
            var texto = campo.value.trim().toLowerCase();
            lista.innerHTML = '';
            Array.prototype.forEach.call(sel.options, function (op) {
                if (op.value === '' || op.disabled || op.text.toLowerCase().indexOf(texto) === -1) return;
                var li = document.createElement('li');
                li.textContent = op.text.trim();
                li.addEventListener('mousedown', function (e) { e.preventDefault(); elegir(op); });
                lista.appendChild(li);
            });
            if (!lista.children.length) {
                lista.innerHTML = '<li class="vacio">Sin resultados</li>';
            }
            lista.classList.add('abierta');
        }

        campo.addEventListener('focus', mostrar);
        campo.addEventListener('blur', function () { lista.classList.remove('abierta'); });
        campo.addEventListener('input', function () {
            if (sel.value !== '') {
                sel.value = '';
                sel.dispatchEvent(new Event('change'));
            }
            campo.setCustomValidity(campo.value ? 'Elige una opción de la lista.' : '');
            mostrar();
        });
        // Enter elige el primer resultado
        campo.addEventListener('keydown', function (e) {
            var primero = lista.querySelector('li:not(.vacio)');
            if (e.key === 'Enter' && sel.value === '' && primero) {
                e.preventDefault();
                primero.dispatchEvent(new Event('mousedown'));
            }
        });
    });

    // ---------- 3) Desplegables y opciones que envían el formulario al cambiar ----------
    document.querySelectorAll('[data-auto]').forEach(function (campo) {
        campo.addEventListener('change', function () {
            if (campo.dataset.buscar && campo.value === '') return;   // en el buscador, solo al elegir
            campo.form.submit();
        });
    });

    // ---------- 4) Portada del libro: elegir, ver y quitar ----------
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

    // ---------- 5) Registrar ejemplar: sugerir el siguiente código ----------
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

    // ---------- 6) Guardar lo escrito del libro al ir a registrar autor/editorial/género ----------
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

    // ---------- 7) Campos que solo aceptan letras o solo números ----------
    // Uso: <input data-solo="letras"> o <input data-solo="numeros">
    document.querySelectorAll('[data-solo]').forEach(function (campo) {
        var quitar = campo.dataset.solo === 'numeros' ? /[^0-9]/g : /[^\p{L} ]/gu;
        campo.addEventListener('input', function () {
            var limpio = campo.value.replace(quitar, '');
            if (limpio !== campo.value) campo.value = limpio;
        });
    });
});
