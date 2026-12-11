<?php
session_start();
require_once __DIR__ . '/config2/conexion.php';
require_once __DIR__ . '/includes/gestion_funciones.php';

$MAX_INTENTOS = 5;
$BLOQUEO_SEG  = 15 * 60;

// Volver a empezar (cambiar de cuenta)
if (isset($_GET['reiniciar'])) {
    unset($_SESSION['recuperar']);
    header('Location: recuperar_contrasena.php');
    exit;
}

$bloqueado = time() < ($_SESSION['recuperar_bloqueo'] ?? 0);
$errores   = [];
$usuario   = '';
$paso      = isset($_SESSION['recuperar']) ? 2 : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {

    if ($paso === 1) {
        // ---------- PASO 1: buscar la cuenta ----------
        $usuario = trim($_POST['usuario'] ?? '');

        if ($usuario === '') {
            $errores['usuario'] = 'Escribe tu usuario o correo.';
        } else {
            $cuenta = null;
            // Igual que el login: primero bibliotecario, luego lector
            foreach ([['bibliotecario', 'Id_Bibliotecario'], ['lector', 'Id_Lector']] as [$tabla, $campoId]) {
                $sql = "SELECT c.$campoId AS id, c.Estado, c.Respuesta_Recuperacion_Hash, p.Pregunta
                        FROM $tabla c
                        LEFT JOIN pregunta_recuperacion p ON p.Id_Pregunta = c.Id_Pregunta
                        WHERE c.Nombre_Usuario = ? OR c.Correo = ?";
                $stmt = mysqli_prepare($conexion, $sql);
                mysqli_stmt_bind_param($stmt, "ss", $usuario, $usuario);
                mysqli_stmt_execute($stmt);
                $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                if ($fila) {
                    $cuenta = $fila + ['tabla' => $tabla, 'campoId' => $campoId];
                    break;
                }
            }

            if (!$cuenta) {
                $errores['usuario'] = 'No encontramos una cuenta con ese usuario o correo.';
            } elseif ($cuenta['Estado'] !== 'activo') {
                $errores['usuario'] = 'Tu cuenta está ' . $cuenta['Estado'] . '. Acude a la biblioteca.';
            } elseif ($cuenta['Pregunta'] === null || $cuenta['Respuesta_Recuperacion_Hash'] === null) {
                $errores['usuario'] = 'Esta cuenta no tiene pregunta secreta. Acude a la biblioteca para recuperar tu acceso.';
            } else {
                // Se guarda en la sesión, nunca en un campo oculto
                $_SESSION['recuperar'] = [
                    'tabla'    => $cuenta['tabla'],
                    'campoId'  => $cuenta['campoId'],
                    'id'       => (int) $cuenta['id'],
                    'pregunta' => $cuenta['Pregunta'],
                ];
                header('Location: recuperar_contrasena.php');
                exit;
            }
        }

    } else {
        // ---------- PASO 2: responder y cambiar ----------
        $r = $_SESSION['recuperar'];

        $respuesta = $_POST['respuesta'] ?? '';
        $nueva     = $_POST['nueva'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';

        // Se vuelve a leer por si la cuenta cambió entre un paso y otro
        $stmt = mysqli_prepare($conexion, "SELECT Respuesta_Recuperacion_Hash, Estado FROM {$r['tabla']} WHERE {$r['campoId']} = ?");
        mysqli_stmt_bind_param($stmt, "i", $r['id']);
        mysqli_stmt_execute($stmt);
        $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$fila || $fila['Estado'] !== 'activo' || $fila['Respuesta_Recuperacion_Hash'] === null) {
            unset($_SESSION['recuperar']);
            $errores['general'] = 'La cuenta ya no permite esta operación. Acude a la biblioteca.';
        } else {
            if (trim($respuesta) === '') {
                $errores['respuesta'] = 'Escribe tu respuesta.';
            } elseif (!password_verify(normalizar_respuesta($respuesta), $fila['Respuesta_Recuperacion_Hash'])) {
                $errores['respuesta'] = 'La respuesta no es correcta.';
                $_SESSION['recuperar_intentos'] = ($_SESSION['recuperar_intentos'] ?? 0) + 1;

                if ($_SESSION['recuperar_intentos'] >= $MAX_INTENTOS) {
                    $_SESSION['recuperar_bloqueo']  = time() + $BLOQUEO_SEG;
                    $_SESSION['recuperar_intentos'] = 0;
                    unset($_SESSION['recuperar']);
                    $bloqueado = true;
                    $errores = [];
                }
            }

            if (!preg_match('/^(?=.*[A-Za-z])(?=.*[0-9]).{8,72}$/', $nueva)) {
                $errores['nueva'] = 'De 8 a 72 caracteres, con al menos una letra y un número.';
            }
            if ($confirmar !== $nueva) {
                $errores['confirmar'] = 'Las contraseñas no coinciden.';
            }

            if (!$errores && !$bloqueado) {
                $hash = password_hash($nueva, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conexion, "UPDATE {$r['tabla']} SET Contrasenia = ? WHERE {$r['campoId']} = ?");
                mysqli_stmt_bind_param($stmt, "si", $hash, $r['id']);
                mysqli_stmt_execute($stmt);

                // Cierra las sesiones abiertas en la app móvil ('lector' o 'bibliotecario')
                $stmt = mysqli_prepare($conexion, "DELETE FROM sesion WHERE Id_Usuario = ? AND Tipo_Usuario = ?");
                mysqli_stmt_bind_param($stmt, "is", $r['id'], $r['tabla']);
                mysqli_stmt_execute($stmt);

                unset($_SESSION['recuperar'], $_SESSION['recuperar_intentos']);
                header('Location: login.php?recuperada=ok');
                exit;
            }
        }
    }
}

$paso = isset($_SESSION['recuperar']) ? 2 : 1;

function errorCampo($errores, $campo) {
    return isset($errores[$campo]) ? '<div class="text-danger small mt-1">' . e($errores[$campo]) . '</div>' : '';
}
function claseError($errores, $campo) {
    return isset($errores[$campo]) ? 'campo-error' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP - Recuperar contraseña</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <link href="css/estilos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

    <?php include __DIR__ . '/includes/header.php'; ?>

    <main class="container py-5">
        <h2 class="fw-bold titulo">Recuperar contraseña</h2>
        <p class="texto-secundario mb-4">
            <?= $paso === 1 ? 'Escribe tu usuario o correo para buscar tu cuenta.' : 'Responde tu pregunta secreta y elige una nueva contraseña.' ?>
        </p>

        <div class="row">
            <div class="col-md-6 col-lg-5">
                <div class="tarjeta-login p-4">

                    <?php if ($bloqueado): ?>
                        <div class="alert alert-danger py-2">
                            Demasiados intentos incorrectos. Espera 15 minutos e intenta de nuevo.
                        </div>
                    <?php endif; ?>
                    <?php if (isset($errores['general'])): ?>
                        <div class="alert alert-danger py-2"><?= e($errores['general']) ?></div>
                    <?php endif; ?>

                    <?php if ($paso === 1): ?>
                        <!-- PASO 1 -->
                        <form method="POST" action="recuperar_contrasena.php">
                            <div class="mb-3">
                                <label for="usuario" class="form-label fw-bold texto-secundario">Usuario o correo</label>
                                <input type="text" name="usuario" id="usuario" required maxlength="100"
                                       class="form-control campo-login <?= claseError($errores, 'usuario') ?>"
                                       value="<?= e($usuario) ?>" <?= $bloqueado ? 'disabled' : '' ?>>
                                <?= errorCampo($errores, 'usuario') ?>
                            </div>
                            <button type="submit" class="btn boton-verde px-5" <?= $bloqueado ? 'disabled' : '' ?>>Continuar</button>
                        </form>

                    <?php else: ?>
                        <!-- PASO 2 -->
                        <form method="POST" action="recuperar_contrasena.php">
                            <div class="mb-3">
                                <label for="respuesta" class="form-label fw-bold texto-secundario">
                                    <?= e($_SESSION['recuperar']['pregunta']) ?>
                                </label>
                                <input type="text" name="respuesta" id="respuesta" required maxlength="100" autocomplete="off"
                                       class="form-control campo-login <?= claseError($errores, 'respuesta') ?>">
                                <?= errorCampo($errores, 'respuesta') ?>
                            </div>

                            <div class="mb-3">
                                <label for="nueva" class="form-label fw-bold texto-secundario">Nueva contraseña</label>
                                <div class="input-group">
                                    <input type="password" name="nueva" id="nueva" required minlength="8" maxlength="72"
                                           autocomplete="new-password"
                                           class="form-control campo-login <?= claseError($errores, 'nueva') ?>">
                                    <button class="btn btn-outline-secondary ver-contrasena" type="button" data-campo="nueva" aria-label="Mostrar contraseña">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <?= errorCampo($errores, 'nueva') ?>
                            </div>

                            <div class="mb-2">
                                <label for="confirmar" class="form-label fw-bold texto-secundario">Confirmar nueva contraseña</label>
                                <div class="input-group">
                                    <input type="password" name="confirmar" id="confirmar" required minlength="8" maxlength="72"
                                           autocomplete="new-password"
                                           class="form-control campo-login <?= claseError($errores, 'confirmar') ?>">
                                    <button class="btn btn-outline-secondary ver-contrasena" type="button" data-campo="confirmar" aria-label="Mostrar contraseña">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <?= errorCampo($errores, 'confirmar') ?>
                            </div>
                            <p class="small text-muted mb-3">De 8 a 72 caracteres, con al menos una letra y un número.</p>

                            <button type="submit" class="btn boton-verde px-5">Cambiar contraseña</button>
                        </form>
                        <p class="mt-3 mb-0 small">
                            ¿No es tu cuenta? <a href="recuperar_contrasena.php?reiniciar=1" class="enlace-verde">Buscar otra</a>
                        </p>
                    <?php endif; ?>

                    <p class="mt-4 mb-0">
                        <a href="login.php" class="fw-bold enlace-verde">Volver a iniciar sesión</a>
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-7 d-none d-md-flex align-items-center justify-content-center">
                <img src="img/login_img_derecho.svg" alt="" class="img-fluid imagen-login">
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
        // Ojito (mismo código que en perfil_contrasena.php)
        document.querySelectorAll('.ver-contrasena').forEach(function (boton) {
            boton.addEventListener('click', function () {
                const campo  = document.getElementById(boton.dataset.campo);
                const oculta = campo.type === 'password';
                campo.type = oculta ? 'text' : 'password';
                boton.querySelector('i').className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
                boton.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>