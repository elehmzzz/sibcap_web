<?php
session_start();

// Candado: solo Administrador
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Administrador') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombres   = trim(preg_replace('/\s+/', ' ', $_POST['nombres'] ?? ''));
    $paterno   = trim(preg_replace('/\s+/', ' ', $_POST['apellido_paterno'] ?? ''));
    $materno   = trim(preg_replace('/\s+/', ' ', $_POST['apellido_materno'] ?? ''));
    $telefono  = trim($_POST['telefono'] ?? '');
    $correo    = trim($_POST['correo'] ?? '');
    $usuario   = trim($_POST['usuario'] ?? '');
    $clave     = $_POST['contrasena'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';
    $tipo      = (int) ($_POST['tipo'] ?? 2);

    if ($nombres === '' || $paterno === '' || $correo === '' || $usuario === '' || $clave === '') {
        $error = 'Llena los campos obligatorios: nombre(s), apellido paterno, correo, contraseña y usuario.';
    } elseif (!solo_letras($nombres) || !solo_letras($paterno) || ($materno !== '' && !solo_letras($materno))) {
        $error = 'El nombre y los apellidos solo pueden llevar letras.';
    } elseif (mb_strlen($nombres) < 2 || mb_strlen($paterno) < 2 || ($materno !== '' && mb_strlen($materno) < 2)) {
        $error = 'El nombre y los apellidos deben tener al menos 2 letras.';
    } elseif (mb_strlen($nombres) > 50 || mb_strlen($paterno) > 50 || mb_strlen($materno) > 50) {
        $error = 'El nombre y cada apellido deben tener máximo 50 caracteres.';
    } elseif (mb_strlen($correo) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($telefono !== '' && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $error = 'El teléfono debe tener 10 dígitos.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $usuario)) {
        $error = 'El usuario debe tener de 4 a 50 caracteres (letras, números, punto, guion o guion bajo).';
    } elseif (strlen($clave) < 6 || strlen($clave) > 72) {
        $error = 'La contraseña debe tener de 6 a 72 caracteres.';
    } elseif (!preg_match('/\p{L}/u', $clave) || !preg_match('/[0-9]/', $clave)) {
        $error = 'La contraseña debe llevar al menos una letra y un número.';
    } elseif (preg_match('/\s/', $clave)) {
        $error = 'La contraseña no puede llevar espacios.';
    } elseif ($clave !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } elseif ($tipo !== 1 && $tipo !== 2) {
        $error = 'Elige el tipo de permiso.';
    }

    // El usuario no se puede repetir nunca: ni con otro trabajador ni con un lector
    // (sin importar mayúsculas, porque comparten el inicio de sesión)
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM bibliotecario WHERE LOWER(Nombre_Usuario) = LOWER(?)
                                           UNION ALL
                                           SELECT 1 FROM lector WHERE LOWER(Nombre_Usuario) = LOWER(?)");
        mysqli_stmt_bind_param($stmt, "ss", $usuario, $usuario);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'El usuario "' . $usuario . '" ya existe. Escribe otro.';
        }
    }

    // El correo tampoco se puede repetir entre el personal
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM bibliotecario WHERE LOWER(Correo) = LOWER(?)");
        mysqli_stmt_bind_param($stmt, "s", $correo);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ese correo ya está registrado en otra cuenta del personal.';
        }
    }

    if ($error === '') {
        $maternoBD  = ($materno === '') ? null : $materno;
        $telefonoBD = ($telefono === '') ? null : $telefono;
        $hash       = password_hash($clave, PASSWORD_DEFAULT);   // igual que registro.php

        $stmt = mysqli_prepare($conexion, "INSERT INTO bibliotecario
                                               (Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Correo, Nombre_Usuario, Contrasenia, Id_Tipo_Usuario, Estado)
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activo')");
        mysqli_stmt_bind_param($stmt, "sssssssi", $nombres, $paterno, $maternoBD, $telefonoBD, $correo, $usuario, $hash, $tipo);
        mysqli_stmt_execute($stmt);

        header('Location: personal_registrar.php?ok=1');
        exit;
    }
}

$v_tipo = (int) ($_POST['tipo'] ?? 2);

$titulo  = 'Registrar personal';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('personal.php', 'Gestionar personal'); ?>
    <h1 class="gs-titulo mb-3">Registrar personal</h1>
    <h2 class="gs-subtitulo mt-0">Nuevo trabajador</h2>
    <p class="mb-3" style="font-size:17px">Captura los datos y asigna el tipo de permiso.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="personal_registrar.php" class="gs-tarjeta py-4" data-validar novalidate
          data-confirmar="¿Registrar personal?"
          data-mensaje="¿Confirmas crear la cuenta del trabajador con el tipo de permiso seleccionado?">
        <div class="gs-rejilla-2 mb-3">
            <div>
                <label for="nombres" class="gs-etiqueta">Nombre(s)</label>
                <input type="text" name="nombres" id="nombres" class="gs-campo" placeholder="Nombre(s)" minlength="2" maxlength="50" pattern="[\p{L} ]+" data-solo="letras" data-msg="Solo letras." value="<?= e($_POST['nombres'] ?? '') ?>" required>
            </div>
            <div>
                <label for="apellido_paterno" class="gs-etiqueta">Apellido paterno</label>
                <input type="text" name="apellido_paterno" id="apellido_paterno" class="gs-campo" placeholder="Apellido paterno" minlength="2" maxlength="50" pattern="[\p{L} ]+" data-solo="letras" data-msg="Solo letras." value="<?= e($_POST['apellido_paterno'] ?? '') ?>" required>
            </div>
            <div>
                <label for="apellido_materno" class="gs-etiqueta">Apellido materno</label>
                <input type="text" name="apellido_materno" id="apellido_materno" class="gs-campo" placeholder="Apellido materno" minlength="2" maxlength="50" pattern="[\p{L} ]+" data-solo="letras" data-msg="Solo letras." value="<?= e($_POST['apellido_materno'] ?? '') ?>">
            </div>
            <div>
                <label for="telefono" class="gs-etiqueta">Teléfono</label>
                <input type="tel" name="telefono" id="telefono" class="gs-campo" placeholder="10 dígitos" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" data-solo="numeros" data-msg="El teléfono debe tener 10 dígitos." value="<?= e($_POST['telefono'] ?? '') ?>">
            </div>
            <div>
                <label for="correo" class="gs-etiqueta">Correo electrónico</label>
                <input type="email" name="correo" id="correo" class="gs-campo" placeholder="Correo electrónico" data-unico="verificar_usuario.php?campo=correo" data-msg-ocupado="Ese correo ya está registrado en otra cuenta del personal." maxlength="100" value="<?= e($_POST['correo'] ?? '') ?>" required>
            </div>
            <div>
                <label for="contrasena" class="gs-etiqueta">Contraseña inicial</label>
                <input type="password" name="contrasena" id="contrasena" class="gs-campo" placeholder="Contraseña inicial" data-ver-clave minlength="6" maxlength="72" pattern="\S+" data-msg="La contraseña no puede llevar espacios." data-letra-numero autocomplete="new-password" required>
            </div>
            <div>
                <label for="confirmar" class="gs-etiqueta">Confirmar contraseña</label>
                <input type="password" name="confirmar" id="confirmar" class="gs-campo" placeholder="Confirmar contraseña" data-ver-clave data-igual="contrasena" data-msg-igual="Las contraseñas no coinciden." autocomplete="new-password" required>
            </div>
            <div>
                <label for="usuario" class="gs-etiqueta">Usuario</label>
                <input type="text" name="usuario" id="usuario" class="gs-campo" placeholder="Escribe el nombre de usuario" data-unico="verificar_usuario.php?campo=usuario" data-msg-ocupado="Ese usuario ya existe. Escribe otro." autocomplete="off" minlength="4" maxlength="50" pattern="[A-Za-z0-9._\-]+" data-msg="Solo letras sin acento, números, punto, guion o guion bajo." value="<?= e($_POST['usuario'] ?? '') ?>" required>
            </div>
        </div>

        <p class="gs-etiqueta" style="font-size:16px">Tipo de permiso</p>
        <div class="gs-permisos" style="gap:22px">
            <label class="gs-permiso py-2">
                <input type="radio" name="tipo" value="2" <?= $v_tipo === 2 ? 'checked' : '' ?>>
                <b style="margin-bottom:8px">Bibliotecario</b>
                <small>Consultar catálogo y ejemplares.</small>
            </label>
            <label class="gs-permiso py-2">
                <input type="radio" name="tipo" value="1" <?= $v_tipo === 1 ? 'checked' : '' ?>>
                <b style="margin-bottom:8px">Administrador</b>
                <small>Acceso completo al sistema.</small>
            </label>
        </div>

        <div class="d-flex justify-content-between align-items-center" style="margin-top:-8px">
            <p class="gs-nota">La cuenta se registra activa, con el permiso asignado.</p>
            <button type="submit" class="gs-btn gs-btn-ancho">Registrar personal</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Personal registrado', 'La cuenta del trabajador se creó correctamente con el permiso asignado.', 'Volver a Gestionar personal', 'personal.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
