<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
// Esta página es solo para el personal (Empleado o Administrador); el lector tiene perfil_editar_lector.php
if ($_SESSION['rol'] === 'Lector') {
    header('Location: perfil_opciones.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) $_SESSION['id'];

// true si $valor ya lo usa OTRA cuenta (otro bibliotecario o cualquier lector)
function yaExiste($conexion, $columna, $valor, $id) {
    $sql = "SELECT 1 FROM bibliotecario WHERE $columna = ? AND Id_Bibliotecario <> ?
            UNION ALL
            SELECT 1 FROM lector WHERE $columna = ?";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $valor, $id, $valor);
    mysqli_stmt_execute($stmt);
    return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}

// Mensaje de error debajo de un campo y clase para marcarlo
function errorCampo($errores, $campo) {
    return isset($errores[$campo]) ? '<div class="text-danger small mt-1">' . e($errores[$campo]) . '</div>' : '';
}
function claseError($errores, $campo) {
    return isset($errores[$campo]) ? 'campo-error' : '';
}

$errores = [];   // un error por campo

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) Leer y limpiar
    $nombres          = trim($_POST['nombres'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $correo           = trim($_POST['correo'] ?? '');
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');

    // 2) Validar (mismas reglas que registro.php)
    $soloLetras = '/^[\p{L} ]+$/u';

    if ($nombres === '') {
        $errores['nombres'] = 'Escribe tu nombre.';
    } elseif (!preg_match($soloLetras, $nombres)) {
        $errores['nombres'] = 'Solo letras y espacios.';
    }

    if ($apellido_paterno === '') {
        $errores['apellido_paterno'] = 'Escribe tu apellido paterno.';
    } elseif (!preg_match($soloLetras, $apellido_paterno)) {
        $errores['apellido_paterno'] = 'Solo letras y espacios.';
    }

    if ($apellido_materno !== '' && !preg_match($soloLetras, $apellido_materno)) {
        $errores['apellido_materno'] = 'Solo letras y espacios.';
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'El correo electrónico no es válido.';
    }

    if ($telefono !== '' && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $errores['telefono'] = 'El teléfono debe tener 10 dígitos.';
    }

    if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $nombre_usuario)) {
        $errores['nombre_usuario'] = 'De 4 a 50 caracteres: letras, números, punto, guion o guion bajo.';
    }

    // 3) Repetidos (solo si el formato ya está bien)
    if (!isset($errores['nombre_usuario']) && yaExiste($conexion, 'Nombre_Usuario', $nombre_usuario, $id)) {
        $errores['nombre_usuario'] = 'Ese usuario ya pertenece a otra cuenta.';
    }
    if (!isset($errores['correo']) && yaExiste($conexion, 'Correo', $correo, $id)) {
        $errores['correo'] = 'Ese correo ya pertenece a otra cuenta.';
    }

    // 4) Guardar
    if (!$errores) {
        // Los opcionales vacíos se guardan como NULL
        $maternoBD  = ($apellido_materno === '') ? null : $apellido_materno;
        $telefonoBD = ($telefono === '') ? null : $telefono;

        $sql = "UPDATE bibliotecario SET
                    Nombres = ?, Apellido_Paterno = ?, Apellido_Materno = ?, Telefono = ?,
                    Correo = ?, Nombre_Usuario = ?
                WHERE Id_Bibliotecario = ?";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "ssssssi",
            $nombres, $apellido_paterno, $maternoBD, $telefonoBD,
            $correo, $nombre_usuario, $id);
        mysqli_stmt_execute($stmt);

        // El nombre que se ve en la barra superior
        $_SESSION['nombre'] = $nombres . ' ' . $apellido_paterno;

        header('Location: perfil_editar_personal.php?ok=1');
        exit;
    }
    // Si hubo errores, las variables conservan lo que escribió
} else {
    // Primera vez: se traen los datos actuales
    $stmt = mysqli_prepare($conexion, "SELECT Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Correo, Nombre_Usuario
                                       FROM bibliotecario WHERE Id_Bibliotecario = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $cuenta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $nombres          = $cuenta['Nombres'];
    $apellido_paterno = $cuenta['Apellido_Paterno'];
    $apellido_materno = (string) $cuenta['Apellido_Materno'];
    $telefono         = (string) $cuenta['Telefono'];
    $correo           = $cuenta['Correo'];
    $nombre_usuario   = $cuenta['Nombre_Usuario'];
}

$titulo  = 'Editar información personal';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo mb-3">Editar información personal</h1>
    <p class="mb-3" style="font-size:17px">Actualiza tus datos personales y de acceso.</p>

    <?php if ($errores): ?>
        <div class="gs-aviso gs-aviso-error">Revisa los campos marcados.</div>
    <?php endif; ?>

    <form method="POST" action="perfil_editar_personal.php" class="gs-tarjeta py-4"
          data-confirmar="¿Actualizar información?"
          data-mensaje="¿Confirmas guardar los cambios de tu información personal?">

        <!-- DATOS PERSONALES -->
        <p class="gs-etiqueta fw-bold mb-2">Datos personales</p>
        <div class="gs-rejilla-2 mb-4">
            <div>
                <label for="nombres" class="gs-etiqueta">Nombre(s)</label>
                <input type="text" name="nombres" id="nombres" maxlength="60" required
                       class="gs-campo solo-letras <?= claseError($errores, 'nombres') ?>"
                       value="<?= e($nombres) ?>">
                <?= errorCampo($errores, 'nombres') ?>
            </div>
            <div>
                <label for="apellido_paterno" class="gs-etiqueta">Apellido paterno</label>
                <input type="text" name="apellido_paterno" id="apellido_paterno" maxlength="60" required
                       class="gs-campo solo-letras <?= claseError($errores, 'apellido_paterno') ?>"
                       value="<?= e($apellido_paterno) ?>">
                <?= errorCampo($errores, 'apellido_paterno') ?>
            </div>
            <div>
                <label for="apellido_materno" class="gs-etiqueta">Apellido materno</label>
                <input type="text" name="apellido_materno" id="apellido_materno" maxlength="60"
                       class="gs-campo solo-letras <?= claseError($errores, 'apellido_materno') ?>"
                       value="<?= e($apellido_materno) ?>">
                <?= errorCampo($errores, 'apellido_materno') ?>
            </div>
            <div>
                <label for="telefono" class="gs-etiqueta">Teléfono</label>
                <input type="tel" name="telefono" id="telefono" placeholder="10 dígitos" maxlength="10"
                       pattern="[0-9]{10}" inputmode="numeric" title="Solo 10 números"
                       class="gs-campo <?= claseError($errores, 'telefono') ?>"
                       value="<?= e($telefono) ?>">
                <?= errorCampo($errores, 'telefono') ?>
            </div>
            <div>
                <label for="correo" class="gs-etiqueta">Correo electrónico</label>
                <input type="email" name="correo" id="correo" maxlength="100" required
                       class="gs-campo <?= claseError($errores, 'correo') ?>"
                       value="<?= e($correo) ?>">
                <?= errorCampo($errores, 'correo') ?>
            </div>
        </div>

        <!-- ACCESO -->
        <p class="gs-etiqueta fw-bold mb-2">Datos de acceso</p>
        <div class="gs-rejilla-2 mb-4">
            <div>
                <label for="nombre_usuario" class="gs-etiqueta">Usuario</label>
                <input type="text" name="nombre_usuario" id="nombre_usuario" maxlength="50" required
                       pattern="[A-Za-z0-9._\-]{4,50}"
                       title="De 4 a 50 caracteres: letras, números, punto, guion o guion bajo."
                       class="gs-campo <?= claseError($errores, 'nombre_usuario') ?>"
                       value="<?= e($nombre_usuario) ?>">
                <?= errorCampo($errores, 'nombre_usuario') ?>
            </div>
        </div>

        <div class="d-flex justify-content-between">
            <a href="perfil_opciones.php" class="gs-btn gs-btn-borde">Cancelar</a>
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar cambios</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Información actualizada', 'Tus datos se guardaron correctamente.', 'Volver a Mi perfil', 'perfil.php');
} ?>

<script>
    // Nombres y apellidos: solo letras y espacios
    document.querySelectorAll('.solo-letras').forEach(function (campo) {
        campo.addEventListener('input', function () {
            campo.value = campo.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]/g, '').replace(/ {2,}/g, ' ');
        });
    });
    // Teléfono: solo números
    document.getElementById('telefono').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '');
    });
</script>
<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
