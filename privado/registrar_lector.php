<?php
session_start();

// Candado: solo personal (Empleado o Administrador)
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Empleado' && $_SESSION['rol'] !== 'Administrador') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

// Nuevo lector o completar los datos de uno existente
$modo     = ($_POST['modo'] ?? $_GET['modo'] ?? '') === 'existente' ? 'existente' : 'nuevo';
$idLector = (int) ($_POST['id_lector'] ?? $_GET['id_lector'] ?? 0);

// Lectores para el buscador: id => "Nombre Apellidos (usuario)"
$lectores = [];
if ($modo === 'existente') {
    $res = mysqli_query($conexion, "SELECT Id_Lector, CONCAT(TRIM(CONCAT(Nombres, ' ', Apellido_Paterno, ' ', IFNULL(Apellido_Materno, ''))), ' (', Nombre_Usuario, ')') AS Texto
                                    FROM lector WHERE Estado <> 'baja' ORDER BY Nombres, Apellido_Paterno");
    while ($fila = mysqli_fetch_assoc($res)) {
        $lectores[$fila['Id_Lector']] = $fila['Texto'];
    }
    if (!isset($lectores[$idLector])) {
        $idLector = 0;
    }
}

// Campos del formulario que se guardan en la tabla lector
$campos = ['nombres', 'apellido_paterno', 'apellido_materno', 'fecha_nacimiento', 'correo', 'telefono', 'municipio', 'colonia', 'cp'];
$datos  = array_fill_keys($campos, '');
$error  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $c) {
        $datos[$c] = trim($_POST[$c] ?? '');
    }
    $usuario   = trim($_POST['nombre_usuario'] ?? '');
    $clave     = $_POST['contrasena'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    if ($modo === 'existente' && $idLector === 0) {
        $error = 'Elige un lector de la lista.';
    } elseif ($datos['nombres'] === '' || $datos['apellido_paterno'] === '' || $datos['correo'] === '' || $datos['fecha_nacimiento'] === ''
              || $datos['municipio'] === '' || $datos['colonia'] === '' || $datos['cp'] === '') {
        $error = 'Llena todos los campos obligatorios.';
    } elseif (!preg_match('/^[\p{L} ]+$/u', $datos['nombres']) || !preg_match('/^[\p{L} ]+$/u', $datos['apellido_paterno'])
              || ($datos['apellido_materno'] !== '' && !preg_match('/^[\p{L} ]+$/u', $datos['apellido_materno']))) {
        $error = 'El nombre y los apellidos solo pueden llevar letras.';
    } elseif (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($datos['telefono'] !== '' && !preg_match('/^[0-9]{10}$/', $datos['telefono'])) {
        $error = 'El teléfono debe tener 10 dígitos.';
    } elseif (!preg_match('/^[0-9]{5}$/', $datos['cp'])) {
        $error = 'El código postal debe tener 5 dígitos.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $datos['fecha_nacimiento']) || $datos['fecha_nacimiento'] > date('Y-m-d')) {
        $error = 'La fecha de nacimiento no es válida.';
    } elseif ($modo === 'nuevo' && !preg_match('/^[A-Za-z0-9._-]{4,50}$/', $usuario)) {
        $error = 'El usuario debe tener de 4 a 50 caracteres (letras, números, punto, guion o guion bajo).';
    } elseif ($modo === 'nuevo' && strlen($clave) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($modo === 'nuevo' && $clave !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    }

    // Usuario y correo no se repiten (lector y bibliotecario comparten el inicio de sesión)
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM lector WHERE (Nombre_Usuario = ? OR Correo = ?) AND Id_Lector <> ?
                                           UNION ALL
                                           SELECT 1 FROM bibliotecario WHERE Nombre_Usuario = ? OR Correo = ?");
        mysqli_stmt_bind_param($stmt, "ssiss", $usuario, $datos['correo'], $idLector, $usuario, $datos['correo']);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'El usuario o el correo ya pertenecen a otra cuenta.';
        }
    }

    if ($error === '') {
        $materno  = ($datos['apellido_materno'] === '') ? null : $datos['apellido_materno'];
        $telefono = ($datos['telefono'] === '') ? null : $datos['telefono'];

        if ($modo === 'nuevo') {
            $hash = password_hash($clave, PASSWORD_DEFAULT);   // igual que registro.php
            $stmt = mysqli_prepare($conexion, "INSERT INTO lector
                                                   (Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Municipio, Colonia, CP,
                                                    Fecha_Nacimiento, Correo, Nombre_Usuario, Contrasenia, Estado, Fecha_Registro)
                                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'activo', NOW())");
            mysqli_stmt_bind_param($stmt, "sssssssssss", $datos['nombres'], $datos['apellido_paterno'], $materno, $telefono,
                                   $datos['municipio'], $datos['colonia'], $datos['cp'], $datos['fecha_nacimiento'],
                                   $datos['correo'], $usuario, $hash);
        } else {
            $stmt = mysqli_prepare($conexion, "UPDATE lector
                                               SET Nombres = ?, Apellido_Paterno = ?, Apellido_Materno = ?, Telefono = ?, Municipio = ?,
                                                   Colonia = ?, CP = ?, Fecha_Nacimiento = ?, Correo = ?
                                               WHERE Id_Lector = ?");
            mysqli_stmt_bind_param($stmt, "sssssssssi", $datos['nombres'], $datos['apellido_paterno'], $materno, $telefono,
                                   $datos['municipio'], $datos['colonia'], $datos['cp'], $datos['fecha_nacimiento'],
                                   $datos['correo'], $idLector);
        }
        mysqli_stmt_execute($stmt);

        header('Location: registrar_lector.php?ok=' . $modo);
        exit;
    }
} elseif ($idLector > 0) {
    // Cargar los datos del lector elegido
    $stmt = mysqli_prepare($conexion, "SELECT Nombres AS nombres, Apellido_Paterno AS apellido_paterno, Apellido_Materno AS apellido_materno,
                                              Fecha_Nacimiento AS fecha_nacimiento, Correo AS correo, Telefono AS telefono,
                                              Municipio AS municipio, Colonia AS colonia, CP AS cp
                                       FROM lector WHERE Id_Lector = ?");
    mysqli_stmt_bind_param($stmt, "i", $idLector);
    mysqli_stmt_execute($stmt);
    $datos = array_map('strval', mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)));
}

$titulo  = 'Registrar lector';
$seccion = 'registrar_lector';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo mb-3">Registrar lector</h1>
    <p class="mb-3" style="font-size:17px">Crea una cuenta o completa los datos de un lector existente.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="GET" action="registrar_lector.php" class="mb-4">
        <label class="fw-bold me-4"><input type="radio" name="modo" value="nuevo" data-auto <?= $modo === 'nuevo' ? 'checked' : '' ?>> Nuevo lector</label>
        <label class="fw-bold"><input type="radio" name="modo" value="existente" data-auto <?= $modo === 'existente' ? 'checked' : '' ?>> Lector existente</label>

        <?php if ($modo === 'existente'): ?>
            <label for="id_lector" class="gs-etiqueta mt-3">Buscar por nombre o usuario</label>
            <select name="id_lector" id="id_lector" class="pr-campo" data-buscar="Buscar lector..." data-auto>
                <option value="">Seleccionar lector</option>
                <?php foreach ($lectores as $id => $texto): ?>
                    <option value="<?= $id ?>" <?= $id === $idLector ? 'selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </form>

    <?php if ($modo === 'nuevo' || $idLector > 0): ?>
        <form method="POST" action="registrar_lector.php" class="gs-tarjeta py-4"
              data-confirmar="<?= $modo === 'nuevo' ? '¿Registrar lector?' : '¿Guardar información?' ?>"
              data-mensaje="<?= $modo === 'nuevo' ? '¿Confirmas la creación de esta cuenta de lector con los datos capturados?' : '¿Confirmas guardar los datos de {nombres} {apellido_paterno}?' ?>">
            <input type="hidden" name="modo" value="<?= $modo ?>">
            <input type="hidden" name="id_lector" value="<?= $idLector ?>">

            <h2 class="gs-tarjeta-titulo mb-3">01. Datos personales</h2>
            <div class="gs-rejilla-2 mb-4">
                <div>
                    <label for="nombres" class="gs-etiqueta">Nombre(s)</label>
                    <input type="text" name="nombres" id="nombres" class="gs-campo" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Escribe aquí..." maxlength="50" value="<?= e($datos['nombres']) ?>" required>
                </div>
                <div>
                    <label for="apellido_paterno" class="gs-etiqueta">Apellido paterno</label>
                    <input type="text" name="apellido_paterno" id="apellido_paterno" class="gs-campo" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Escribe aquí..." maxlength="50" value="<?= e($datos['apellido_paterno']) ?>" required>
                </div>
                <div>
                    <label for="apellido_materno" class="gs-etiqueta">Apellido materno</label>
                    <input type="text" name="apellido_materno" id="apellido_materno" class="gs-campo" pattern="[\p{L} ]+" title="Solo letras" data-solo="letras" placeholder="Escribe aquí..." maxlength="50" value="<?= e($datos['apellido_materno']) ?>">
                </div>
                <div>
                    <label for="fecha_nacimiento" class="gs-etiqueta">Fecha de nacimiento</label>
                    <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="gs-campo" max="<?= date('Y-m-d') ?>" value="<?= e($datos['fecha_nacimiento']) ?>" required>
                </div>
                <div>
                    <label for="correo" class="gs-etiqueta">Correo electrónico</label>
                    <input type="email" name="correo" id="correo" class="gs-campo" placeholder="Escribe aquí..." maxlength="100" value="<?= e($datos['correo']) ?>" required>
                </div>
                <div>
                    <label for="telefono" class="gs-etiqueta">Teléfono</label>
                    <input type="tel" name="telefono" id="telefono" class="gs-campo" inputmode="numeric" title="Solo 10 números" data-solo="numeros" placeholder="10 dígitos" maxlength="10" pattern="[0-9]{10}" value="<?= e($datos['telefono']) ?>">
                </div>
            </div>

            <h2 class="gs-tarjeta-titulo mb-3">02. Datos de domicilio</h2>
            <div class="gs-rejilla-2 mb-4">
                <div>
                    <label for="municipio" class="gs-etiqueta">Municipio</label>
                    <input type="text" name="municipio" id="municipio" class="gs-campo" placeholder="Escribe aquí..." maxlength="50" value="<?= e($datos['municipio']) ?>" required>
                </div>
                <div>
                    <label for="colonia" class="gs-etiqueta">Colonia</label>
                    <input type="text" name="colonia" id="colonia" class="gs-campo" placeholder="Escribe aquí..." maxlength="50" value="<?= e($datos['colonia']) ?>" required>
                </div>
                <div>
                    <label for="cp" class="gs-etiqueta">Código postal</label>
                    <input type="text" name="cp" id="cp" class="gs-campo" inputmode="numeric" data-solo="numeros" placeholder="5 dígitos" maxlength="5" pattern="[0-9]{5}" value="<?= e($datos['cp']) ?>" required>
                </div>
            </div>

            <?php if ($modo === 'nuevo'): ?>
                <h2 class="gs-tarjeta-titulo mb-3">03. Datos de acceso</h2>
                <div class="gs-rejilla-2 mb-4">
                    <div>
                        <label for="nombre_usuario" class="gs-etiqueta">Nombre de usuario</label>
                        <input type="text" name="nombre_usuario" id="nombre_usuario" class="gs-campo" placeholder="Escribe aquí..." maxlength="50" value="<?= e($_POST['nombre_usuario'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label for="contrasena" class="gs-etiqueta">Contraseña</label>
                        <input type="password" name="contrasena" id="contrasena" class="gs-campo" minlength="6" autocomplete="new-password" required>
                    </div>
                    <div>
                        <label for="confirmar" class="gs-etiqueta">Confirmar contraseña</label>
                        <input type="password" name="confirmar" id="confirmar" class="gs-campo" minlength="6" autocomplete="new-password" required>
                    </div>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center">
                <p class="gs-nota">La cuenta nueva se registra activa. No se solicitan credenciales al completar una cuenta existente.</p>
                <button type="submit" class="gs-btn gs-btn-ancho"><?= $modo === 'nuevo' ? 'Guardar lector' : 'Guardar información' ?></button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php
if (($_GET['ok'] ?? '') === 'nuevo') {
    modal_exito('Lector registrado', 'La cuenta del lector se creó correctamente.', 'Volver a Registrar préstamo', 'prestamo_registrar.php');
} elseif (($_GET['ok'] ?? '') === 'existente') {
    modal_exito('Información guardada', 'Los datos del lector se actualizaron correctamente.', 'Volver a Registrar préstamo', 'prestamo_registrar.php');
}
?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
