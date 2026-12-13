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
            if (campo.form.hasAttribute('data-filtro-vivo')) return;   // ese formulario filtra sin recargar (ver abajo)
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
        libroSel.addEventListener('change', function () {
            var op = libroSel.options[libroSel.selectedIndex];
            // Al elegir un libro se pone solo el siguiente código (se puede cambiar a mano)
            codigo.value = op && op.dataset.sugerido ? op.dataset.sugerido : '';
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

    // ---------- 8) Validación de formularios con mensajes debajo de cada campo ----------
    // Uso: <form data-validar novalidate>. Además de required, pattern, minlength, min, max, etc.:
    //   data-msg="..."          mensaje cuando el formato no es correcto
    //   data-igual="id"         debe ser igual a otro campo (confirmar contraseña)
    //   data-letra-numero       debe llevar al menos una letra y un número
    //   data-isbn               ISBN de 10 o 13 dígitos
    //   data-max-mb="2"         tamaño máximo del archivo
    //   data-tipos="jpg,png"    extensiones permitidas del archivo
    //   data-menor-igual="id"   no puede ser mayor que otro campo (números o fechas)
    //   data-msg-menor="..."    mensaje para la regla anterior
    //   data-en-lista="..."     el texto debe ser una de las opciones de su <datalist>
    //   data-contador           muestra cuántos caracteres lleva (usa maxlength)
    //   data-unico="url"        revisa en el servidor que no exista ya (usuario, correo)
    //   data-msg-ocupado="..."  mensaje cuando ya existe
    //   data-ver-clave          agrega el botón del ojito para ver u ocultar la contraseña

    // ISBN: solo números y guiones, con 10 o 13 dígitos
    function isbnValido(texto) {
        if (!/^[0-9-]+$/.test(texto)) return false;
        var isbn = texto.replace(/-/g, '');
        return isbn.length === 10 || isbn.length === 13;
    }

    // Revisa las reglas extra y las deja como error personalizado del campo
    function reglasExtra(campo) {
        var valor = (campo.value || '').trim();
        var error = '';
        var otro;

        if (campo.type === 'file' && campo.files && campo.files.length) {
            var archivo = campo.files[0];
            var ext = archivo.name.split('.').pop().toLowerCase();
            if (campo.dataset.tipos && campo.dataset.tipos.split(',').indexOf(ext) === -1) {
                error = 'El archivo debe ser ' + campo.dataset.tipos.toUpperCase().replace(/,/g, ', ') + '.';
            } else if (campo.dataset.maxMb && archivo.size > parseFloat(campo.dataset.maxMb) * 1024 * 1024) {
                error = 'El archivo debe pesar máximo ' + campo.dataset.maxMb + ' MB.';
            }
        } else if (valor !== '') {
            if (campo.dataset.isbn !== undefined && !isbnValido(valor)) {
                error = 'El ISBN debe tener 10 o 13 dígitos (puede llevar guiones).';
            }
            if (!error && campo.dataset.enLista !== undefined && campo.list) {
                var existe = Array.prototype.some.call(campo.list.options, function (op) {
                    return op.value.toLowerCase() === valor.toLowerCase();
                });
                if (!existe) error = campo.dataset.enLista || 'Elige una opción de la lista.';
            }
            if (!error && campo.dataset.ocupado === '1') {
                error = campo.dataset.msgOcupado || 'Ya está registrado.';
            }
            if (!error && campo.dataset.letraNumero !== undefined && !(/\p{L}/u.test(valor) && /[0-9]/.test(valor))) {
                error = 'Debe llevar al menos una letra y un número.';
            }
            if (!error && campo.dataset.igual) {
                otro = document.getElementById(campo.dataset.igual);
                if (otro && otro.value !== campo.value) error = campo.dataset.msgIgual || 'No coincide.';
            }
            if (!error && campo.dataset.menorIgual) {
                otro = document.getElementById(campo.dataset.menorIgual);
                if (otro && otro.value !== '') {
                    var a = campo.value, b = otro.value;
                    var mayor = (campo.type === 'number') ? parseFloat(a) > parseFloat(b) : a > b;
                    if (mayor) error = campo.dataset.msgMenor || 'El valor es mayor de lo permitido.';
                }
            }
        }

        if (campo.dataset.reglas === '1' || error) {
            campo.dataset.reglas = '1';     // este campo usa reglas extra
            campo.setCustomValidity(error);
        }
    }

    // Mensaje en español según lo que falle
    function mensajeDe(campo) {
        var v = campo.validity;
        var vacio = (campo.type !== 'file' && campo.type !== 'checkbox' && campo.type !== 'radio' && campo.value.trim() === '');
        if (campo.required && (v.valueMissing || vacio)) {
            if (campo.tagName === 'SELECT' || campo.closest('.gs-buscador')) return 'Selecciona una opción.';
            return 'Este campo es obligatorio.';
        }
        if (v.badInput) return 'Escribe un número válido.';
        if (v.typeMismatch) return campo.type === 'email' ? 'Escribe un correo válido, por ejemplo nombre@correo.com.' : 'El formato no es válido.';
        if (v.patternMismatch) return campo.dataset.msg || campo.title || 'El formato no es válido.';
        if (v.tooShort) return 'Debe tener al menos ' + campo.minLength + ' caracteres.';
        if (v.tooLong) return 'Debe tener máximo ' + campo.maxLength + ' caracteres.';
        if (v.rangeUnderflow || v.rangeOverflow) {
            if (campo.min !== '' && campo.max !== '') return 'Escribe un valor de ' + campo.min + ' a ' + campo.max + '.';
            return v.rangeUnderflow ? 'El valor mínimo es ' + campo.min + '.' : 'El valor máximo es ' + campo.max + '.';
        }
        if (v.stepMismatch) return (campo.step === '1' || campo.step === '') ? 'Escribe un número entero.' : 'Usa máximo 2 decimales.';
        if (v.customError) return campo.validationMessage;
        return '';
    }

    // Lugar donde se pone el mensaje (debajo del campo o de su caja)
    function cajaDe(campo) {
        return campo.closest('.gs-campo-dinero, .gs-buscador, .gs-clave') || campo;
    }

    function mostrarError(campo, texto) {
        var caja = cajaDe(campo);
        var aviso = caja.nextElementSibling;
        if (!aviso || !aviso.classList.contains('gs-error-campo')) {
            aviso = document.createElement('div');
            aviso.className = 'gs-error-campo';
            aviso.setAttribute('role', 'alert');
            caja.insertAdjacentElement('afterend', aviso);
        }
        aviso.textContent = texto;
        caja.classList.add('invalido');
        campo.setAttribute('aria-invalid', 'true');
    }

    function quitarError(campo) {
        var caja = cajaDe(campo);
        var aviso = caja.nextElementSibling;
        if (aviso && aviso.classList.contains('gs-error-campo')) aviso.remove();
        caja.classList.remove('invalido');
        campo.removeAttribute('aria-invalid');
    }

    function validarCampo(campo) {
        if (!campo.willValidate || campo.type === 'hidden' || campo.type === 'submit' || campo.type === 'button') return true;
        if (campo.hidden && campo.type !== 'file') return true;      // ej. el <select> oculto del buscador
        if (campo.type === 'file' && campo.hidden && !(campo.dataset.maxMb || campo.dataset.tipos)) return true;
        reglasExtra(campo);
        var texto = mensajeDe(campo);
        if (texto) {
            mostrarError(campo, texto);
            return false;
        }
        quitarError(campo);
        return true;
    }

    // Se revisa antes que la ventana de confirmación (fase de captura)
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.hasAttribute || !form.hasAttribute('data-validar') || form.dataset.confirmado === '1') return;
        var primero = null;
        Array.prototype.forEach.call(form.elements, function (campo) {
            if (!validarCampo(campo) && !primero) primero = campo;
        });
        if (primero) {
            e.preventDefault();
            e.stopImmediatePropagation();
            var foco = (primero.type === 'file' && primero.hidden) ? form.querySelector('[data-elegir-portada]') : primero;
            if (foco) foco.focus();
        }
    }, true);

    document.querySelectorAll('form[data-validar]').forEach(function (form) {
        Array.prototype.forEach.call(form.elements, function (campo) {
            // Al escribir se quita el error en cuanto el dato ya es correcto
            campo.addEventListener('input', function () {
                if (campo.getAttribute('aria-invalid') === 'true' || cajaDe(campo).classList.contains('invalido')) validarCampo(campo);
            });
            // Al salir del campo se revisa si ya escribió algo
            campo.addEventListener('blur', function () {
                if (campo.value !== '' && campo.type !== 'file') validarCampo(campo);
            });
            campo.addEventListener('change', function () {
                if (campo.type === 'file' || campo.tagName === 'SELECT') validarCampo(campo);
                // Si cambia un campo del que depende otro (confirmar, hasta), se revisa el otro
                form.querySelectorAll('[data-igual="' + campo.id + '"], [data-menor-igual="' + campo.id + '"]').forEach(function (dep) {
                    if (dep.value !== '') validarCampo(dep);
                });
            });
        });
    });

    // Contador de caracteres (descripción del libro)
    document.querySelectorAll('[data-contador]').forEach(function (campo) {
        var contador = document.createElement('div');
        contador.className = 'gs-contador';
        campo.insertAdjacentElement('afterend', contador);
        function contar() { contador.textContent = campo.value.length + ' / ' + campo.maxLength; }
        campo.addEventListener('input', contar);
        contar();
    });

    // Ojito para ver u ocultar la contraseña
    var ojoAbierto = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var ojoCerrado = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.1 10.1 0 0 1 12 19c-7 0-11-7-11-7a18.5 18.5 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.1 9.1 0 0 1 12 4c7 0 11 7 11 7a18.6 18.6 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
    document.querySelectorAll('input[data-ver-clave]').forEach(function (campo) {
        var caja = document.createElement('div');
        caja.className = 'gs-clave';
        campo.parentNode.insertBefore(caja, campo);
        caja.appendChild(campo);

        var boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'gs-ojo';
        boton.innerHTML = ojoAbierto;
        boton.setAttribute('aria-label', 'Mostrar contraseña');
        boton.title = 'Mostrar contraseña';
        caja.appendChild(boton);

        boton.addEventListener('click', function () {
            var ver = campo.type === 'password';
            campo.type = ver ? 'text' : 'password';
            boton.innerHTML = ver ? ojoCerrado : ojoAbierto;
            boton.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
            boton.title = ver ? 'Ocultar contraseña' : 'Mostrar contraseña';
            campo.focus();
        });
    });

    // Revisa en el servidor, mientras escribe, si el usuario o el correo ya existen
    document.querySelectorAll('[data-unico]').forEach(function (campo) {
        var espera = null;
        function revisar() {
            var valor = campo.value.trim();
            if (valor === '') return;
            fetch(campo.dataset.unico + '&valor=' + encodeURIComponent(valor), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (campo.value.trim() !== valor) return;   // ya escribió otra cosa
                    campo.dataset.ocupado = d.existe ? '1' : '0';
                    validarCampo(campo);
                })
                .catch(function () { /* si falla, lo revisa el servidor al guardar */ });
        }
        campo.addEventListener('input', function () {
            campo.dataset.ocupado = '0';
            clearTimeout(espera);
            espera = setTimeout(revisar, 400);
        });
        campo.addEventListener('blur', revisar);
        if (campo.value.trim() !== '') revisar();
    });

    // En el ISBN solo se pueden escribir números y guiones
    document.querySelectorAll('[data-isbn]').forEach(function (campo) {
        campo.addEventListener('input', function () {
            var limpio = campo.value.replace(/[^0-9-]/g, '');
            if (limpio !== campo.value) {
                var pos = campo.selectionStart - (campo.value.length - limpio.length);
                campo.value = limpio;
                campo.setSelectionRange(pos, pos);
            }
        });
    });

    // Los códigos de ejemplar se escriben en mayúsculas
    document.querySelectorAll('[data-mayusculas]').forEach(function (campo) {
        campo.addEventListener('input', function () {
            var pos = campo.selectionStart;
            campo.value = campo.value.toUpperCase();
            campo.setSelectionRange(pos, pos);
        });
    });

    // ---------- 9) Filtro en vivo y paginación sin recargar la página ----------
    // Uso: <form method="GET" data-filtro-vivo="#resultados"> y la lista dentro de <div id="resultados">.
    // Al escribir en el buscador (o cambiar un desplegable o fecha) se pide la misma página
    // con los filtros y solo se cambia la lista. Sin JavaScript el formulario funciona normal.
    document.querySelectorAll('form[data-filtro-vivo]').forEach(function (form) {
        var selector = form.dataset.filtroVivo;
        var destino = document.querySelector(selector);
        if (!destino) return;
        var espera = null;
        var ultima = 0;

        function cargar(url) {
            var numero = ++ultima;
            destino.classList.add('cargando');
            fetch(url, { credentials: 'same-origin' })
                .then(function (r) { return r.text(); })
                .then(function (html) {
                    if (numero !== ultima) return;          // llegó una búsqueda más nueva
                    var pagina = new DOMParser().parseFromString(html, 'text/html');
                    var nueva = pagina.querySelector(selector);
                    if (!nueva) { window.location.href = url; return; }
                    destino.innerHTML = nueva.innerHTML;
                    destino.classList.remove('cargando');
                    history.replaceState(null, '', url);     // la dirección queda con los filtros
                })
                .catch(function () { window.location.href = url; });
        }

        function filtrar() {
            // Si el formulario tiene validaciones (ej. fechas), no filtra hasta que estén bien
            if (form.hasAttribute('data-validar')) {
                var bien = true;
                Array.prototype.forEach.call(form.elements, function (campo) {
                    if (!validarCampo(campo)) bien = false;
                });
                if (!bien) return;
            }
            var datos = new URLSearchParams(new FormData(form));
            cargar((form.getAttribute('action') || '') + '?' + datos.toString());   // siempre vuelve a la página 1
        }

        // Al escribir: espera a que deje de teclear un momento
        form.addEventListener('input', function (e) {
            if (e.target.type === 'search' || e.target.type === 'text') {
                clearTimeout(espera);
                espera = setTimeout(filtrar, 350);
            }
        });
        // Desplegables, opciones y fechas: al momento
        form.addEventListener('change', function (e) {
            if (e.target.tagName === 'SELECT' || e.target.type === 'date' || e.target.type === 'radio') {
                if (e.target.dataset.buscar && e.target.value === '') return;
                filtrar();
            }
        });
        // Enter o botón "Filtrar"
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(espera);
            filtrar();
        });
        // Botones de páginas
        destino.addEventListener('click', function (e) {
            var enlace = e.target.closest('a.gs-pag');
            if (!enlace) return;
            e.preventDefault();
            cargar(enlace.href);
            if (destino.getBoundingClientRect().top < 0) destino.scrollIntoView({ behavior: 'smooth' });
        });
    });

    // ---------- 10) Filas que se abren para ver más detalles ----------
    // Uso: <button data-abrir="idFila" aria-expanded="false">Ver más</button> y <tr id="idFila" hidden>
    // Se escucha en todo el documento para que siga funcionando después del filtro en vivo
    document.addEventListener('click', function (e) {
        var boton = e.target.closest('[data-abrir]');
        if (!boton) return;
        var fila = document.getElementById(boton.dataset.abrir);
        fila.hidden = !fila.hidden;
        boton.setAttribute('aria-expanded', String(!fila.hidden));
        boton.textContent = fila.hidden ? 'Ver más' : 'Ver menos';
    });

    // ---------- 11) Atajos de fechas: llenan "Del día" y "Al día" ----------
    // Uso: <button type="button" data-rango="hoy|semana|mes" data-desde="idDesde" data-hasta="idHasta">
    function textoFecha(f) {
        return f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
    }
    document.querySelectorAll('[data-rango]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var desde = document.getElementById(boton.dataset.desde);
            var hasta = document.getElementById(boton.dataset.hasta);
            var hoy = new Date();
            var inicio = hoy;
            var fin = hoy;
            if (boton.dataset.rango === 'semana') {             // de lunes a domingo
                inicio = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() - (hoy.getDay() + 6) % 7);
                fin = new Date(inicio.getFullYear(), inicio.getMonth(), inicio.getDate() + 6);
            } else if (boton.dataset.rango === 'mes') {         // del día 1 al último del mes
                inicio = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
                fin = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);
            }
            desde.value = textoFecha(inicio);
            hasta.value = textoFecha(fin);
            hasta.dispatchEvent(new Event('change', { bubbles: true }));   // el filtro en vivo actualiza la lista
        });
    });
});
