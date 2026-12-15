<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';
require_once __DIR__ . '/includes/gestion_funciones.php';

// Usar el mismo catálogo y normalización que la recuperación existente.
$preguntas = $conexion->query(
    'SELECT Id_Pregunta, Pregunta FROM pregunta_recuperacion WHERE Activa = 1 ORDER BY Id_Pregunta'
)->fetch_all(MYSQLI_ASSOC);
$idsPreguntas = array_map('intval', array_column($preguntas, 'Id_Pregunta'));

$error = '';

// Devuelve lo que el usuario ya había escrito (para no vaciar el formulario si hay error)
function v($campo) {
    return htmlspecialchars($_POST[$campo] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Leer y limpiar
    $nombres          = trim($_POST['nombres'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $correo           = trim($_POST['correo'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $id_cp            = (int) ($_POST['id_cp'] ?? 0);
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');
    $contrasena       = $_POST['contrasena'] ?? '';
    $confirmar        = $_POST['confirmar'] ?? '';

    $id_pregunta = (int) ($_POST['id_pregunta'] ?? 0);
    $respuesta_recuperacion = normalizar_respuesta(
        is_string($_POST['respuesta_recuperacion'] ?? null) ? $_POST['respuesta_recuperacion'] : ''
    );

    // Los opcionales vacíos se guardan como NULL
    $apellido_materno = ($apellido_materno === '') ? null : $apellido_materno;
    $telefono         = ($telefono === '') ? null : $telefono;

    // 2) Validar
    if ($nombres === '' || $apellido_paterno === '' || $correo === '' || $fecha_nacimiento === ''
        || $id_cp === 0 || $nombre_usuario === '' || $contrasena === '') {
        $error = 'Llena todos los campos obligatorios.';
    } elseif (!preg_match('/^[\p{L} ]+$/u', $nombres) || !preg_match('/^[\p{L} ]+$/u', $apellido_paterno)
              || ($apellido_materno !== null && !preg_match('/^[\p{L} ]+$/u', $apellido_materno))) {
        $error = 'El nombre y los apellidos solo pueden llevar letras.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($telefono !== null && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $error = 'El teléfono debe tener 10 dígitos.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $fecha_nacimiento) || $fecha_nacimiento > date('Y-m-d')) {
        $error = 'La fecha de nacimiento no es válida.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $nombre_usuario)) {
        $error = 'El usuario debe tener de 4 a 50 caracteres (letras, números, punto, guion o guion bajo).';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*[0-9]).{8,72}$/', $contrasena)) {
        $error = 'La contraseña debe tener de 8 a 72 caracteres, con al menos una letra y un número.';
    } elseif ($contrasena !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    }

    // Validar la pregunta en el servidor, aunque se altere el formulario.
    if ($error === '' && !in_array($id_pregunta, $idsPreguntas, true)) {
        $error = 'Selecciona una pregunta de recuperación válida.';
    }
    if ($error === '' && (mb_strlen($respuesta_recuperacion, 'UTF-8') < 2
        || mb_strlen($respuesta_recuperacion, 'UTF-8') > 100
        || strlen($respuesta_recuperacion) > 72)) {
        $error = 'La respuesta debe tener de 2 a 100 caracteres y no superar 72 bytes.';
    }

    // 3) Revisar que el usuario no exista (ni en lector ni en bibliotecario)
    if ($error === '') {
        $sql = "SELECT 1 FROM lector WHERE Nombre_Usuario = ?
                UNION
                SELECT 1 FROM bibliotecario WHERE Nombre_Usuario = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ss', $nombre_usuario, $nombre_usuario);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Ese nombre de usuario ya está en uso. Elige otro.';
        }
        $stmt->close();
    }

    // 4) Revisar que el correo no exista
    if ($error === '') {
        $sql = "SELECT 1 FROM lector WHERE Correo = ?
                UNION
                SELECT 1 FROM bibliotecario WHERE Correo = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ss', $correo, $correo);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $error = 'Ese correo ya está registrado.';
        }
        $stmt->close();
    }

    // 4b) Obtener CP, colonia y municipio desde el catálogo
    if ($error === '') {
        $stmt = $conexion->prepare("SELECT cp, colonia, municipio FROM codigo_postal WHERE id_cp = ?");
        $stmt->bind_param('i', $id_cp);
        $stmt->execute();
        $ubicacion = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($ubicacion === null) {
            $error = 'Selecciona una colonia o localidad válida.';
        } else {
            $cp        = $ubicacion['cp'];
            $colonia   = $ubicacion['colonia'];
            $municipio = $ubicacion['municipio'];
        }
    }

    // 5) Guardar
    if ($error === '') {
        // Hashear la contraseña ANTES de guardarla
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);
        $hashRespuesta = password_hash($respuesta_recuperacion, PASSWORD_DEFAULT);

        $sql = "INSERT INTO lector
                    (Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Municipio, Colonia, CP,
                     Fecha_Nacimiento, Correo, Nombre_Usuario, Contrasenia, Id_Pregunta, Respuesta_Recuperacion_Hash, Estado, Fecha_Registro)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo', NOW())";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('sssssssssssis',
            $nombres, $apellido_paterno, $apellido_materno, $telefono, $municipio, $colonia, $cp,
            $fecha_nacimiento, $correo, $nombre_usuario, $hash, $id_pregunta, $hashRespuesta);
        $stmt->execute();
        $stmt->close();

        header('Location: login.php?registro=ok');
        exit;
    }
}

// Catálogo de ubicaciones para el formulario
$ubicaciones = $conexion
    ->query("SELECT id_cp, cp, colonia, municipio FROM codigo_postal ORDER BY colonia")
    ->fetch_all(MYSQLI_ASSOC);

// Lista de municipios sin repetir, en orden alfabético
$municipios = array_unique(array_column($ubicaciones, 'municipio'));
sort($municipios);


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP - Registro de cuenta</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
    <!-- Íconos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="container py-5">
        <h2 class="fw-bold titulo mb-4">Registro de cuenta</h2>

        <div class="registro-tarjeta p-4 p-md-5">

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">

                <!-- DATOS PERSONALES -->
                <p class="registro-seccion">Datos personales</p>
                <div class="registro-grupo mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombres" class="form-label registro-label">Nombre(s)</label>
                            <input type="text" name="nombres" id="nombres" value="<?= v('nombres') ?>" class="form-control campo-login solo-letras" placeholder="Juan" maxlength="60" required pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*" title="Solo letras y espacios.">                            
                        </div>
                        <div class="col-md-6">
                            <label for="correo" class="form-label registro-label">Correo electrónico</label>
                            <input type="email" name="correo" id="correo" value="<?= v('correo') ?>" class="form-control campo-login" placeholder="correo@ejemplo.com" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label for="apellido_paterno" class="form-label registro-label">Apellido paterno</label>
                            <input type="text" name="apellido_paterno" id="apellido_paterno" value="<?= v('apellido_paterno') ?>" class="form-control campo-login solo-letras" placeholder="Hernández" maxlength="60" required pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*" title="Solo letras y espacios.">
                        </div>
                        <div class="col-md-6">
                            <label for="telefono" class="form-label registro-label">Teléfono</label>
                            <input type="tel" name="telefono" id="telefono" value="<?= v('telefono') ?>" class="form-control campo-login" placeholder="10 dígitos" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" title="Escribe 10 dígitos, solo números.">
                        </div>
                        <div class="col-md-6">
                            <label for="apellido_materno" class="form-label registro-label">Apellido materno</label>
                            <input type="text" name="apellido_materno" id="apellido_materno" value="<?= v('apellido_materno') ?>" class="form-control campo-login solo-letras" placeholder="Gutiérrez" maxlength="60" pattern="[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+( [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*" title="Solo letras y espacios.">
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_nacimiento" class="form-label registro-label">Fecha de nacimiento</label>
                            <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" value="<?= v('fecha_nacimiento') ?>" class="form-control campo-login registro-fecha" required>
                        </div>
                    </div>
                </div>

                <!-- DATOS DE UBICACIÓN -->
                <p class="registro-seccion">Datos de tu ubicación</p>
                <div class="registro-grupo mb-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="cp" class="form-label registro-label">CP</label>
                            <input type="text" id="cp" class="form-control campo-login" placeholder="Ej. 43000"
                                   inputmode="numeric" pattern="[0-9]{5}" maxlength="5">
                        </div>
                        <div class="col-md-4">
                            <label for="municipio" class="form-label registro-label">Municipio</label>
                            <select id="municipio" class="form-select campo-login">
                                <option value="">Selecciona tu municipio</option>
                                    <?php foreach ($municipios as $m): ?>
                                        <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                                    <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="colonia" class="form-label registro-label">Colonia / Localidad</label>
                            <select name="id_cp" id="colonia" class="form-select campo-login" required>
                                <option value="">Primero escribe tu CP o elige tu municipio</option>
                            </select>
                            <div id="aviso-cp" class="form-text text-danger"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-text">
                                ¿No sabes tu código postal? Elige tu municipio y tu colonia o localidad, y se llenará solo.
                            </div>
                            <div class="form-text">
                                Fuente de códigos postales: Catálogo Nacional de Códigos Postales, Correos de México.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DATOS DE ACCESO -->
                <p class="registro-seccion">Datos de acceso</p>
                <div class="registro-grupo mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombre_usuario" class="form-label registro-label">Nombre de usuario</label>
                            <input type="text" name="nombre_usuario" id="nombre_usuario" value="<?= v('nombre_usuario') ?>" class="form-control campo-login" placeholder="Ej. Juanito123" maxlength="50" required>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-6">
                            <label for="contrasena" class="form-label registro-label">Contraseña</label>
                            <div class="input-group">
                                <input type="password" name="contrasena" id="contrasena" class="form-control campo-login" minlength="8" maxlength="72" required pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" title="Mínimo 8 caracteres, con al menos una letra y un número.">                                
                                    <button class="btn btn-outline-secondary btn-ver" type="button" data-campo="contrasena" aria-label="Mostrar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Mínimo 8 caracteres, con al menos una letra y un número.</div>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-6">
                            <label for="confirmar" class="form-label registro-label">Confirmar contraseña</label>
                            <div class="input-group">
                                <input type="password" name="confirmar" id="confirmar" class="form-control campo-login" minlength="8" maxlength="72" required>
                                <button class="btn btn-outline-secondary btn-ver" type="button" data-campo="confirmar" aria-label="Mostrar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recuperación: se configura al crear la cuenta -->
                <p class="registro-seccion">Recuperación de cuenta</p>
                <div class="registro-grupo mb-4">
                    <p class="form-text">Elige una pregunta y recuerda tu respuesta. Te permitirá recuperar el acceso si olvidas tu contraseña.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_pregunta" class="form-label registro-label">Pregunta de recuperación</label>
                            <select name="id_pregunta" id="id_pregunta" class="form-select campo-login" required>
                                <option value="">Selecciona una pregunta</option>
                                <?php foreach ($preguntas as $pregunta): ?>
                                    <option value="<?= (int) $pregunta['Id_Pregunta'] ?>"
                                        <?= (int) ($_POST['id_pregunta'] ?? 0) === (int) $pregunta['Id_Pregunta'] ? 'selected' : '' ?>>
                                        <?= e($pregunta['Pregunta']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="respuesta_recuperacion" class="form-label registro-label">Respuesta</label>
                            <div class="input-group">
                                <input type="password" name="respuesta_recuperacion" id="respuesta_recuperacion"
                                       class="form-control campo-login" minlength="2" maxlength="100" required
                                       autocomplete="off" aria-describedby="ayuda-respuesta">
                                <button class="btn btn-outline-secondary btn-ver" type="button"
                                        data-campo="respuesta_recuperacion" data-etiqueta="respuesta"
                                        aria-controls="respuesta_recuperacion" aria-pressed="false"
                                        aria-label="Mostrar respuesta">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div id="ayuda-respuesta" class="form-text">Escribe una respuesta breve que puedas recordar.</div>
                        </div>
                    </div>
                </div>

                <div class="text-center">
                    <button type="submit" class="btn boton-verde px-5">Crear cuenta</button>
                    <p class="mt-3 mb-0">
                        ¿Ya tienes cuenta? <a href="login.php" class="fw-bold enlace-verde">Inicia sesión</a>
                    </p>
                </div>

            </form>
        </div>
    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- script para ver las contraseñas -->
    <script>
        document.querySelectorAll('.btn-ver').forEach(function (boton) {
            boton.addEventListener('click', function () {
                const campo  = document.getElementById(boton.dataset.campo);
                const icono  = boton.querySelector('i');
                const oculta = campo.type === 'password';

                campo.type = oculta ? 'text' : 'password';
                icono.className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
                const etiqueta = boton.dataset.etiqueta || 'contraseña';
                boton.setAttribute('aria-label', (oculta ? 'Ocultar ' : 'Mostrar ') + etiqueta);
                boton.setAttribute('aria-pressed', String(oculta));
            });
        });

        // Campos que solo aceptan letras o solo números
        document.querySelectorAll('[data-solo]').forEach(function (campo) {
            const quitar = campo.dataset.solo === 'numeros' ? /[^0-9]/g : /[^\p{L} ]/gu;
            campo.addEventListener('input', function () {
                const limpio = campo.value.replace(quitar, '');
                if (limpio !== campo.value) campo.value = limpio;
            });
        });
    </script>
    <!-- script para CP, municipio y colonia -->
    <script>
        const ubicaciones = <?= json_encode($ubicaciones, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

        const inputCp = document.getElementById('cp');
        const selMun  = document.getElementById('municipio');
        const selCol  = document.getElementById('colonia');
        const avisoCp = document.getElementById('aviso-cp');

        // Llena el select de colonias con una lista de filas
        function llenarColonias(lista) {
            selCol.innerHTML = '';
            selCol.add(new Option(
                lista.length ? 'Selecciona tu colonia o localidad' : 'Primero escribe tu CP o elige tu municipio', ''
            ));
            lista.forEach(function (u) {
                const op = new Option(u.colonia + ' — ' + u.cp, u.id_cp);
                op.dataset.cp = u.cp;
                op.dataset.municipio = u.municipio;
                selCol.add(op);
            });
        }

        // Forma A: el lector escribe el CP
        inputCp.addEventListener('input', function () {
            inputCp.value = inputCp.value.replace(/\D/g, '');   // solo números
            avisoCp.textContent = '';
            selMun.value = '';
            llenarColonias([]);

            if (inputCp.value.length < 5) return;               // espera los 5 dígitos

            const lista = ubicaciones.filter(u => u.cp === inputCp.value);
            if (lista.length === 0) {
                avisoCp.textContent = 'Ese código postal no está disponible.';
                return;
            }
            selMun.value = lista[0].municipio;
            llenarColonias(lista);
        });

        // Forma B: el lector elige el municipio
        selMun.addEventListener('change', function () {
            inputCp.value = '';
            avisoCp.textContent = '';
            llenarColonias(ubicaciones.filter(u => u.municipio === selMun.value));
        });

        // Al elegir la colonia se rellenan CP y municipio
        selCol.addEventListener('change', function () {
            const op = selCol.selectedOptions[0];
            if (op.value) {
                inputCp.value = op.dataset.cp;
                selMun.value  = op.dataset.municipio;
            }
        });

        // Si hubo error, vuelve a dejar elegida la colonia que ya había seleccionado
        const idCpPrevio = '<?= (int) ($_POST['id_cp'] ?? 0) ?>';
        const previa = ubicaciones.find(u => String(u.id_cp) === idCpPrevio);
        if (previa) {
            inputCp.value = previa.cp;
            selMun.value  = previa.municipio;
            llenarColonias(ubicaciones.filter(u => u.cp === previa.cp));
            selCol.value  = previa.id_cp;
        }
    </script>
    <!-- script para filtrar letras y números -->
    <script>
        // Nombres y apellidos: solo letras y espacios
        document.querySelectorAll('.solo-letras').forEach(function (campo) {
            campo.addEventListener('input', function () {
                campo.value = campo.value
                    .replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]/g, '')  // quita lo que no sea letra o espacio
                    .replace(/ {2,}/g, ' ');                   // evita espacios dobles
            });
        });

        // Teléfono: solo números
        document.getElementById('telefono').addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '');
        });
    </script>

</body>
</html>