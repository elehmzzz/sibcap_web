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

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conexion, "SELECT Id_Bibliotecario, Nombres, Apellido_Paterno, Correo, Id_Tipo_Usuario, Estado
                                   FROM bibliotecario WHERE Id_Bibliotecario = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$trabajador = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$trabajador) {
    header('Location: personal.php');
    exit;
}

$nombreTrabajador = $trabajador['Nombres'] . ' ' . $trabajador['Apellido_Paterno'];
$esYo  = ((int) $_SESSION['id'] === $id);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estadoForm = $_POST['estado'] ?? '';
    $tipo       = (int) ($_POST['tipo'] ?? 0);

    if (($estadoForm !== 'activo' && $estadoForm !== 'inactivo') || ($tipo !== 1 && $tipo !== 2)) {
        $error = 'Elige el estado y el tipo de permiso.';
    }

    $eraAdminActivo   = ((int) $trabajador['Id_Tipo_Usuario'] === 1 && $trabajador['Estado'] === 'activo');
    $quedaAdminActivo = ($tipo === 1 && $estadoForm === 'activo');

    if ($error === '' && $esYo && !$quedaAdminActivo) {
        $error = 'No puedes quitarte el permiso de administrador ni desactivar tu propia cuenta.';
    }

    // Debe quedar al menos un administrador activo
    if ($error === '' && $eraAdminActivo && !$quedaAdminActivo) {
        $stmt = mysqli_prepare($conexion, "SELECT COUNT(*) AS total FROM bibliotecario
                                           WHERE Id_Tipo_Usuario = 1 AND Estado = 'activo' AND Id_Bibliotecario <> ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if ((int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] === 0) {
            $error = 'No es posible desactivar al último administrador activo.';
        }
    }

    if ($error === '') {
        // "Inactivo" se guarda como baja (si ya estaba bloqueado o de baja, se conserva)
        if ($estadoForm === 'activo') {
            $estadoBD = 'activo';
        } else {
            $estadoBD = ($trabajador['Estado'] === 'activo') ? 'baja' : $trabajador['Estado'];
        }

        $stmt = mysqli_prepare($conexion, "UPDATE bibliotecario SET Estado = ?, Id_Tipo_Usuario = ? WHERE Id_Bibliotecario = ?");
        mysqli_stmt_bind_param($stmt, "sii", $estadoBD, $tipo, $id);
        mysqli_stmt_execute($stmt);

        // Si quedó inactivo, se cierran sus sesiones de la app
        if ($estadoBD !== 'activo') {
            $stmt = mysqli_prepare($conexion, "DELETE FROM sesion WHERE Id_Usuario = ? AND Tipo_Usuario = 'bibliotecario'");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
        }

        header('Location: personal_gestionar.php?id=' . $id . '&ok=1');
        exit;
    }
}

$v_estado = $_POST['estado'] ?? ($trabajador['Estado'] === 'activo' ? 'activo' : 'inactivo');
$v_tipo   = (int) ($_POST['tipo'] ?? $trabajador['Id_Tipo_Usuario']);

$titulo  = 'Gestionar trabajador';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('personal.php', 'Gestionar personal'); ?>
    <h1 class="gs-titulo">Gestionar trabajador</h1>

    <div class="gs-cabecera">
        <div>
            <h2><?= e($nombreTrabajador) ?></h2>
            <p><?= e($trabajador['Correo']) ?></p>
        </div>
    </div>

    <p class="mb-4" style="font-size:17px">Modifica los permisos y el acceso del trabajador.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="personal_gestionar.php?id=<?= $id ?>" class="gs-tarjeta"
          data-confirmar="¿Guardar cambios?"
          data-mensaje="¿Confirmas guardar el tipo de permiso y el estado de acceso de <?= e($nombreTrabajador) ?>?">

        <label for="estado" class="gs-etiqueta">Estado</label>
        <select name="estado" id="estado" class="gs-campo mb-4" style="max-width:408px">
            <option value="activo">Activo</option>
            <option value="inactivo" <?= $v_estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
        </select>

        <p class="gs-etiqueta" style="font-size:17px">Tipo de permiso</p>
        <div class="gs-permisos">
            <label class="gs-permiso">
                <input type="radio" name="tipo" value="2" <?= $v_tipo === 2 ? 'checked' : '' ?>>
                <b>Bibliotecario</b>
                <small>Consulta el catálogo y revisa los ejemplares.</small>
            </label>
            <label class="gs-permiso">
                <input type="radio" name="tipo" value="1" <?= $v_tipo === 1 ? 'checked' : '' ?>>
                <b>Administrador</b>
                <small>Acceso completo a catálogo, préstamos, personal, multas y pagos.</small>
            </label>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <p class="gs-nota">No es posible desactivar al último administrador activo.</p>
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar cambios</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Actualización exitosa', 'El tipo de permiso y el estado de ' . $nombreTrabajador . ' se actualizaron correctamente.', 'Volver a Gestionar personal', 'personal.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
