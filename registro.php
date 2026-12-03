<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) Leer y limpiar
    $nombres          = trim($_POST['nombres'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $correo           = trim($_POST['correo'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $municipio        = trim($_POST['municipio'] ?? '');
    $colonia          = trim($_POST['colonia'] ?? '');
    $cp               = trim($_POST['cp'] ?? '');
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');
    $contrasena       = $_POST['contrasena'] ?? '';
    $confirmar        = $_POST['confirmar'] ?? '';

    // Los opcionales vacíos se guardan como NULL
    $apellido_materno = ($apellido_materno === '') ? null : $apellido_materno;
    $telefono         = ($telefono === '') ? null : $telefono;

    // 2) Validar
    if ($nombres === '' || $apellido_paterno === '' || $correo === '' || $fecha_nacimiento === ''
        || $municipio === '' || $colonia === '' || $cp === '' || $nombre_usuario === '' || $contrasena === '') {
        $error = 'Llena todos los campos obligatorios.';
    } elseif (!preg_match('/^[\p{L} ]+$/u', $nombres) || !preg_match('/^[\p{L} ]+$/u', $apellido_paterno)
              || ($apellido_materno !== null && !preg_match('/^[\p{L} ]+$/u', $apellido_materno))) {
        $error = 'El nombre y los apellidos solo pueden llevar letras.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($telefono !== null && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $error = 'El teléfono debe tener 10 dígitos.';
    } elseif (!preg_match('/^[0-9]{5}$/', $cp)) {
        $error = 'El código postal debe tener 5 dígitos.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $fecha_nacimiento) || $fecha_nacimiento > date('Y-m-d')) {
        $error = 'La fecha de nacimiento no es válida.';
    } elseif (strlen($contrasena) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($contrasena !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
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

    // 5) Guardar
    if ($error === '') {
        // Hashear la contraseña ANTES de guardarla
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);

        $sql = "INSERT INTO lector
                    (Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Municipio, Colonia, CP,
                     Fecha_Nacimiento, Correo, Nombre_Usuario, Contrasenia, Estado, Fecha_Registro)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo', NOW())";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('sssssssssss',
            $nombres, $apellido_paterno, $apellido_materno, $telefono, $municipio, $colonia, $cp,
            $fecha_nacimiento, $correo, $nombre_usuario, $hash);
        $stmt->execute();
        $stmt->close();

        header('Location: login.php?registro=ok');
        exit;
    }
}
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
                            <input type="text" name="nombres" id="nombres" class="form-control campo-login" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Juan Pérez" maxlength="60" required>
                        </div>
                        <div class="col-md-6">
                            <label for="correo" class="form-label registro-label">Correo electrónico</label>
                            <input type="email" name="correo" id="correo" class="form-control campo-login" placeholder="correo@ejemplo.com" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label for="apellido_paterno" class="form-label registro-label">Apellido paterno</label>
                            <input type="text" name="apellido_paterno" id="apellido_paterno" class="form-control campo-login" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Hernández" maxlength="60" required>
                        </div>
                        <div class="col-md-6">
                            <label for="telefono" class="form-label registro-label">Teléfono</label>
                            <input type="tel" name="telefono" id="telefono" class="form-control campo-login" inputmode="numeric" title="Solo 10 números" data-solo="numeros" placeholder="10 dígitos" pattern="[0-9]{10}" maxlength="10">
                        </div>
                        <div class="col-md-6">
                            <label for="apellido_materno" class="form-label registro-label">Apellido materno</label>
                            <input type="text" name="apellido_materno" id="apellido_materno" class="form-control campo-login" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Gutiérrez" maxlength="60">
                        </div>
                        <div class="col-md-6">
                            <label for="fecha_nacimiento" class="form-label registro-label">Fecha de nacimiento</label>
                            <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control campo-login registro-fecha" required>
                        </div>
                    </div>
                </div>

                <!-- DATOS DE UBICACIÓN -->
                <p class="registro-seccion">Datos de tu ubicación</p>
                <div class="registro-grupo mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="municipio" class="form-label registro-label">Municipio</label>
                            <input type="text" name="municipio" id="municipio" class="form-control campo-login" placeholder="Huejutla" maxlength="60" required>
                        </div>
                        <div class="col-md-6">
                            <label for="colonia" class="form-label registro-label">Colonia</label>
                            <input type="text" name="colonia" id="colonia" class="form-control campo-login" placeholder="Providencia" maxlength="60" required>
                        </div>
                        <div class="col-md-6">
                            <label for="cp" class="form-label registro-label">CP</label>
                            <input type="text" name="cp" id="cp" class="form-control campo-login" inputmode="numeric" data-solo="numeros" placeholder="Ej. 43000" pattern="[0-9]{5}" maxlength="5" required>
                        </div>
                    </div>
                </div>

                <!-- DATOS DE ACCESO -->
                <p class="registro-seccion">Datos de acceso</p>
                <div class="registro-grupo mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombre_usuario" class="form-label registro-label">Nombre de usuario</label>
                            <input type="text" name="nombre_usuario" id="nombre_usuario" class="form-control campo-login" placeholder="Ej. Juanito123" maxlength="50" required>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-6">                        
                            <label for="contrasena" class="form-label registro-label">Contraseña</label>
                            <div class="input-group">
                                <input type="password" name="contrasena" id="contrasena" class="form-control campo-login" minlength="6" required>
                                <button class="btn btn-outline-secondary btn-ver" type="button" data-campo="contrasena" aria-label="Mostrar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="w-100"></div>
                        <div class="col-md-6">
                            <label for="confirmar" class="form-label registro-label">Confirmar contraseña</label>
                            <div class="input-group">
                                <input type="password" name="confirmar" id="confirmar" class="form-control campo-login" minlength="6" required>
                                <button class="btn btn-outline-secondary btn-ver" type="button" data-campo="confirmar" aria-label="Mostrar contraseña">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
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
    
    <!-- script para ver las contraseñas y filtrar campos -->
    <script>
        document.querySelectorAll('.btn-ver').forEach(function (boton) {
            boton.addEventListener('click', function () {
                const campo  = document.getElementById(boton.dataset.campo);
                const icono  = boton.querySelector('i');
                const oculta = campo.type === 'password';

                campo.type = oculta ? 'text' : 'password';
                icono.className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
                boton.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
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

</body>
</html>