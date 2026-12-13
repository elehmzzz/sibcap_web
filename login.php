<?php
session_start();

// Si ya inició sesión, no tiene caso volver a mostrar el login
if (isset($_SESSION['rol'])) {
    header('Location: ./privado/panel.php');
    exit;
}

require_once __DIR__ . '/includes/verificar_clave_lector.php';

require_once 'config2/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if ($usuario === '' || $contrasena === '') {
        $error = 'Escribe tu usuario y contraseña.';
    } else {

        // 1) Buscar en bibliotecario
        $sql = "SELECT Id_Bibliotecario, Nombres, Contrasenia, Id_Tipo_Usuario, Estado FROM bibliotecario WHERE Nombre_Usuario = ?";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('s', $usuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($fila && verificar_clave_lector($contrasena, (string) $fila['Contrasenia'])) {
            if ($fila['Estado'] !== 'activo') {
                $error = 'Tu cuenta está ' . $fila['Estado'] . '. Acude con el administrador.';
            } else {
                session_regenerate_id(true);
                $_SESSION['id']     = $fila['Id_Bibliotecario'];
                $_SESSION['nombre'] = $fila['Nombres'];
                $_SESSION['rol'] = ($fila['Id_Tipo_Usuario'] == 1) ? 'Administrador' : 'Empleado';
                header('Location: ./privado/panel.php');
                exit;
            }
        } else {

            // 2) Si no es bibliotecario, buscar en lector
            $sql = "SELECT Id_Lector, Nombres, Contrasenia, Estado FROM lector WHERE Nombre_Usuario = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param('s', $usuario);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($fila && verificar_clave_lector($contrasena, (string) $fila['Contrasenia'])) {
                if ($fila['Estado'] !== 'activo') {
                    $error = 'Tu cuenta está ' . $fila['Estado'] . '. Acude a la biblioteca.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['id']     = $fila['Id_Lector'];
                    $_SESSION['nombre'] = $fila['Nombres'];
                    $_SESSION['rol']    = 'Lector';
                    header('Location: ./privado/panel.php');
                    exit;
                }
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP - Iniciar sesión</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
    <!-- INPUT GROUP -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>
    
    <!-- ALTERTA DE INICIO DE SESION -->
    <!--
    <?php if (isset($_SESSION['rol'])): ?>
        <div class="alert alert-success">
            Sesión iniciada: <?= htmlspecialchars($_SESSION['nombre']) ?> (<?= htmlspecialchars($_SESSION['rol']) ?>)
        </div>
    <?php endif; ?>
    -->
    

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container py-5">
        <h2 class="fw-bold titulo">Iniciar sesión</h2>
        <p class="texto-secundario mb-4">Acceso a SIBCAP</p>

        <div class="row">
            <!-- COLUMNA IZQUIERDA: FORMULARIO -->
            <div class="col-md-6 col-lg-5">
                <div class="tarjeta-login p-4">
                    <form method="POST" action="login.php">
                        <?php if (isset($_GET['registro']) && $_GET['registro'] === 'ok'): ?>
                            <div class="alert alert-success py-2">Cuenta creada. Ya puedes iniciar sesión.</div>
                        <?php endif; ?>
                        <?php if (isset($_GET['recuperada']) && $_GET['recuperada'] === 'ok'): ?>
                            <div class="alert alert-success py-2">Contraseña actualizada. Ya puedes iniciar sesión.</div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="usuario" class="form-label fw-bold texto-secundario">Usuario o correo</label>
                            <input type="text" name="usuario" id="usuario" class="form-control campo-login" required>
                        </div>
                            <!-- AQUÍ va lo nuevo, en lugar del campo de contraseña viejo -->
                        <label for="contrasena" class="form-label fw-bold texto-secundario" >Contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control campo-login" id="contrasena" name="contrasena" required>
                            <button class="btn btn-outline-secondary" type="button" id="verContrasena" aria-label="Mostrar contraseña">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <button type="submit" class="btn boton-verde px-5 mt-3">Iniciar sesión</button>
                        <p class="mt-3 mb-0">
                            <a href="recuperar_contrasena.php" class="enlace-verde">¿Olvidaste tu contraseña?</a>
                        </p>                    </form>
                    <p class="mt-4 mb-0">
                        ¿No tienes cuenta? <a href="registro.php" class="fw-bold enlace-verde">Regístrate como lector</a>
                    </p>
                    
                </div>
            </div>
            
            <!-- COLUMNA DERECHA: IMAGEN -->
            <div class="col-md-6 col-lg-7 d-none d-md-flex align-items-center justify-content-center">
                <img src="img/login_img_derecho.svg" alt="Ilustración de inicio de sesión" class="img-fluid imagen-login">            </div>
        </div>
    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>


    <!-- script para ver la contraseña -->
    <script>
        const campo = document.getElementById('contrasena');
        const boton = document.getElementById('verContrasena');
        const icono = boton.querySelector('i');

        boton.addEventListener('click', function () {
            const oculta = campo.type === 'password';
            campo.type = oculta ? 'text' : 'password';
            icono.className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
            boton.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    </script>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html>