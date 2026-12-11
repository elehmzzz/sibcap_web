<?php
// 1. Iniciar sesión y comprobar la cuenta conectada.
session_start();
header('Cache-Control: no-store');
require_once __DIR__ . '/../includes/verificar_clave_lector.php';
$idCuenta = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$idCuenta) {
    header('Location: login.php');
    exit;
}
// Elegir tabla y columna solo desde esta lista fija, nunca desde el formulario.
$rolCuenta = $_SESSION['rol'] ?? '';
if ($rolCuenta === 'Lector') {
    $tablaCuenta = 'lector';
    $columnaId = 'Id_Lector';
    $tipoCuenta = 'lector';
} elseif (in_array($rolCuenta, ['Empleado', 'Administrador'], true)) {
    $tablaCuenta = 'bibliotecario';
    $columnaId = 'Id_Bibliotecario';
    $tipoCuenta = 'bibliotecario';
} else {
    http_response_code(403);
    exit('El tipo de cuenta no permite esta operación.');
}

$errores = [];
$cuentaDisponible = false;
$conexionDisponible = false;
$exito = !empty($_SESSION['cambio_contrasena_exito']);
unset($_SESSION['cambio_contrasena_exito']);
if (empty($_SESSION['cambio_contrasena_csrf'])) {
    $_SESSION['cambio_contrasena_csrf'] = bin2hex(random_bytes(32));
}

// 2. Reutilizar la conexión MySQLi del equipo.
if (is_file(__DIR__ . '/config2/conexion.php')) {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/../config2/conexion.php';
        if (!isset($conexion) || !($conexion instanceof mysqli)) {
            throw new RuntimeException('La configuración debe crear $conexion con MySQLi.');
        }
        $stmt = $conexion->prepare("SELECT Nombres, Estado FROM $tablaCuenta WHERE $columnaId = ?");
        $stmt->bind_param('i', $idCuenta);
        $stmt->execute();
        $lector = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $conexionDisponible = true;
        if (!$lector || $lector['Estado'] !== 'activo') {
            http_response_code(403);
            exit('La cuenta no está activa. Consulta al personal de la biblioteca.');
        }
        $cuentaDisponible = true;
    } catch (Throwable $error) {
        http_response_code(503);
        $errores[] = 'No se pudo conectar con la cuenta. Intenta nuevamente más tarde.';
        error_log('SIBCAP cambio de contraseña: conexión no disponible.');
    }
} else {
    http_response_code(503);
    $errores[] = 'El cambio de contraseña todavía no está disponible. Consulta al responsable del sitio.';
}

// 3. Validar y guardar únicamente cuando se envía el formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['cambio_contrasena_csrf'], $csrf)) {
        http_response_code(403);
        $errores[] = 'La solicitud no es válida. Recarga la página e intenta de nuevo.';
    } elseif ($conexionDisponible && $cuentaDisponible) {
        // Las contraseñas se leen sin trim: los espacios pueden ser parte de ellas.
        $actual = is_string($_POST['actual'] ?? null) ? $_POST['actual'] : '';
        $nueva = is_string($_POST['nueva'] ?? null) ? $_POST['nueva'] : '';
        $confirmar = is_string($_POST['confirmar'] ?? null) ? $_POST['confirmar'] : '';
        if ($actual === '' || strlen($actual) > 255) $errores[] = 'Escribe tu contraseña actual.';
        if (preg_match_all('/./us', $nueva) < 8 || strlen($nueva) > 72) $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres y un máximo de 72 bytes.';
        if ($nueva !== $confirmar) $errores[] = 'La confirmación no coincide con la nueva contraseña.';
        if ($actual !== '' && $actual === $nueva) $errores[] = 'La nueva contraseña debe ser distinta de la actual.';

        if (!$errores) {
            $transaccionActiva = false;
            try {
                $conexion->begin_transaction();
                $transaccionActiva = true;
                $stmt = $conexion->prepare("SELECT Contrasenia, Estado FROM $tablaCuenta WHERE $columnaId = ? FOR UPDATE");
                $stmt->bind_param('i', $idCuenta);
                $stmt->execute();
                $cuenta = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$cuenta || $cuenta['Estado'] !== 'activo') {
                    $conexion->rollback();
                    $transaccionActiva = false;
                    http_response_code(403);
                    $errores[] = 'La cuenta ya no permite realizar esta operación.';
                } elseif (!verificar_clave_lector($actual, (string) $cuenta['Contrasenia'])) {
                    $conexion->rollback();
                    $transaccionActiva = false;
                    $errores[] = 'La contraseña actual no es correcta.';
                } else {
                    $hash = password_hash($nueva, PASSWORD_DEFAULT);
                    $stmt = $conexion->prepare("UPDATE $tablaCuenta SET Contrasenia = ? WHERE $columnaId = ?");
                    $stmt->bind_param('si', $hash, $idCuenta);
                    $stmt->execute();
                    $stmt->close();
                    // Cerrar tokens anteriores de esta misma cuenta, sin tocar otras.
                    $stmt = $conexion->prepare('DELETE FROM sesion WHERE Id_Usuario = ? AND Tipo_Usuario = ?');
                    $stmt->bind_param('is', $idCuenta, $tipoCuenta);
                    $stmt->execute();
                    $stmt->close();
                    $conexion->commit();
                    $transaccionActiva = false;
                    session_regenerate_id(true);
                    $_SESSION['cambio_contrasena_csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['cambio_contrasena_exito'] = true;
                    header('Location: cambiar_contrasena.php', true, 303);
                    exit;
                }
            } catch (Throwable $error) {
                if ($transaccionActiva) {
                    $conexion->rollback();
                    $transaccionActiva = false;
                }
                http_response_code(503);
                $errores[] = 'No se pudo guardar el cambio. Tu contraseña anterior se conserva.';
                error_log('SIBCAP cambio de contraseña: no se pudo completar la operación.');
            }
        }
    }
}

// 4. Mostrar la pantalla. Nunca rellenar campos con contraseñas enviadas antes.
function escapar_cambio($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar contraseña — SIBCAP</title>
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="stylesheet" href="css/cambiar_contrasena.css">
</head>
<body class="panel-body cambio-body">
    <a class="cambio-salto" href="#contenido">Saltar al contenido</a>
    <header class="cambio-cabecera">
        <a class="cambio-marca" href="index.php"><img src="img/cuenta/logo.png" alt=""><span>SIBCAP</span></a>
        <span class="cambio-usuario"><?= escapar_cambio($_SESSION['nombre'] ?? 'Lector') ?></span>
        <button class="btn cambio-menu-boton" type="button" data-bs-toggle="collapse" data-bs-target="#menu-cuenta" aria-controls="menu-cuenta" aria-expanded="false">Menú</button>
    </header>
    <div class="cambio-estructura">
        <nav class="cambio-menu collapse" id="menu-cuenta" aria-label="Navegación de la cuenta">
            <a href="catalogo.php"><img src="img/cuenta/catalogo.svg" alt=""><span>Catálogo</span></a>
            <a href="privado/panel.php"><img src="img/cuenta/prestamos.svg" alt=""><span>Panel principal</span></a>
            <a class="activo" href="cambiar_contrasena.php" aria-current="page"><span class="cambio-icono-perfil" aria-hidden="true"><img src="img/cuenta/perfil-cabeza.svg" alt=""><img src="img/cuenta/perfil-cuerpo.svg" alt=""></span><span>Cambiar contraseña</span></a>
        </nav>
        <main id="contenido" class="cambio-contenido" tabindex="-1">
            <h1>Cambiar contraseña</h1>
            <?php foreach ($errores as $error): ?><div class="alert alert-danger" role="alert"><?= escapar_cambio($error) ?></div><?php endforeach; ?>
            <?php if ($exito): ?><div class="alert alert-success" role="status" id="cambio-exito">Tu contraseña se cambió correctamente. Usa la nueva en tu próximo acceso.</div><?php endif; ?>
            <form method="post" class="cambio-formulario" id="form-cambiar-contrasena">
                <input type="hidden" name="csrf" value="<?= escapar_cambio($_SESSION['cambio_contrasena_csrf']) ?>">
                <div class="cambio-campos">
                    <?php foreach (['actual'=>'Contraseña actual','nueva'=>'Nueva contraseña','confirmar'=>'Confirmar nueva contraseña'] as $campo=>$etiqueta): ?>
                    <div>
                        <label for="<?= $campo ?>" class="form-label"><?= $etiqueta ?></label>
                        <div class="input-group">
                            <input class="form-control" type="password" id="<?= $campo ?>" name="<?= $campo ?>" autocomplete="<?= $campo === 'actual' ? 'current-password' : 'new-password' ?>" required <?= $campo === 'actual' ? 'maxlength="255"' : 'minlength="8" maxlength="72" aria-describedby="ayuda-contrasena"' ?> <?= !$cuentaDisponible ? 'disabled' : '' ?>>
                            <button class="btn btn-outline-secondary cambio-ver" type="button" data-campo="<?= $campo ?>" aria-controls="<?= $campo ?>" aria-label="Mostrar <?= strtolower($etiqueta) ?>" aria-pressed="false" <?= !$cuentaDisponible ? 'disabled' : '' ?>>Mostrar</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p class="cambio-ayuda" id="ayuda-contrasena">Utiliza al menos 8 caracteres para tu nueva contraseña.</p>
                <div class="cambio-acciones"><a class="btn btn-outline-secondary" href="privado/panel.php">Cancelar</a><button class="btn boton-verde" type="submit" <?= !$cuentaDisponible ? 'disabled' : '' ?>>Actualizar contraseña</button></div>
            </form>
        </main>
    </div>
    <div class="modal fade" id="confirmar-cambio" tabindex="-1" aria-labelledby="titulo-confirmar-cambio" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title" id="titulo-confirmar-cambio">¿Cambiar tu contraseña?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="mensaje-confirmar-cambio">Tu contraseña actual dejará de funcionar. ¿Deseas guardar la nueva?</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal" id="cancelar-cambio">Cancelar</button><button class="btn boton-verde" type="button" id="guardar-cambio">Cambiar contraseña</button></div></div></div></div>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="js/cambiar_contrasena.js"></script>
</body>
</html>
