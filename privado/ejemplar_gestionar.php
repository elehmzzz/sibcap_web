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

$stmt = mysqli_prepare($conexion, "SELECT e.Id_Ejemplar, e.Folio, e.Id_Estado, e.Id_Libro, l.Titulo
                                   FROM ejemplar e JOIN libro l ON l.Id_Libro = e.Id_Libro
                                   WHERE e.Id_Ejemplar = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$ejemplar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$ejemplar) {
    header('Location: ejemplares.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // 1) Corregir el código
    if ($accion === 'codigo') {
        $codigo = strtoupper(trim($_POST['codigo'] ?? ''));

        if ($codigo === '' || strlen($codigo) < 3 || strlen($codigo) > 45 || !preg_match('/^[A-Z0-9]+(-[A-Z0-9]+)*$/', $codigo)) {
            $error = 'El código debe tener de 3 a 45 caracteres: letras, números y guiones entre ellos (ej. LIB005-0003).';
        } else {
            if ($codigo === strtoupper($ejemplar['Folio'])) {
                $error = 'El código es igual al actual. Escribe el código corregido.';
            }
            $stmt = mysqli_prepare($conexion, "SELECT Id_Ejemplar FROM ejemplar WHERE Folio = ? AND Id_Ejemplar <> ?");
            mysqli_stmt_bind_param($stmt, "si", $codigo, $id);
            mysqli_stmt_execute($stmt);
            if ($error === '' && mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
                $error = 'Ya existe otro ejemplar con el código ' . $codigo . '.';
            }
        }

        if ($error === '') {
            $stmt = mysqli_prepare($conexion, "UPDATE ejemplar SET Folio = ? WHERE Id_Ejemplar = ?");
            mysqli_stmt_bind_param($stmt, "si", $codigo, $id);
            mysqli_stmt_execute($stmt);
            header('Location: ejemplar_gestionar.php?id=' . $id . '&ok=codigo');
            exit;
        }
    }

    // 2) Dar de baja (solo si está disponible; si está prestado no se puede)
    if ($accion === 'baja') {
        $stmt = mysqli_prepare($conexion, "UPDATE ejemplar SET Id_Estado = 3 WHERE Id_Ejemplar = ? AND Id_Estado = 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        if (mysqli_stmt_affected_rows($stmt) === 1) {
            header('Location: ejemplar_gestionar.php?id=' . $id . '&ok=baja');
            exit;
        }
        $error = 'Solo se puede dar de baja un ejemplar que esté disponible.';
    }
}

$estado = (int) $ejemplar['Id_Estado'];
$volver = 'ejemplares_libro.php?id=' . $ejemplar['Id_Libro'];

$titulo  = 'Gestionar ejemplar';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver($volver, 'Ver ejemplares'); ?>
    <h1 class="gs-titulo">Gestionar ejemplar</h1>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="gs-cabecera">
        <div>
            <h2>Ejemplar <?= e($ejemplar['Folio']) ?></h2>
            <p><?= e($ejemplar['Titulo']) ?></p>
        </div>
        <div class="gs-estado-actual">
            <strong>Estado actual</strong>
            <?php if ($estado === 1): ?>
                <span class="gs-estado gs-ok" style="min-width:208px">Disponible</span>
            <?php elseif ($estado === 2): ?>
                <span class="gs-estado gs-mal" style="min-width:208px">Prestado</span>
            <?php else: ?>
                <span class="gs-estado gs-mal" style="min-width:208px">Dado de baja</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Corregir identificador -->
    <form method="POST" action="ejemplar_gestionar.php?id=<?= $id ?>" class="gs-tarjeta pb-5" data-validar novalidate
          data-confirmar="¿Guardar cambios?"
          data-mensaje="¿Estás seguro de modificar el código del ejemplar <?= e($ejemplar['Folio']) ?>?">
        <input type="hidden" name="accion" value="codigo">
        <h2 class="gs-seccion mb-3">Corregir identificador</h2>
        <p class="mb-3">Modifica el código si hubo un error al registrarlo.</p>
        <label for="codigo" class="gs-etiqueta">Código del ejemplar</label>
        <div class="d-flex justify-content-between align-items-start gap-4">
            <div class="flex-grow-1" style="max-width:575px">
            <input type="text" name="codigo" id="codigo" class="gs-campo" minlength="3" maxlength="45" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+)*" data-mayusculas data-msg="Usa letras, números y guiones entre ellos (ej. LIB005-0003)."
                   value="<?= e($_POST['codigo'] ?? $ejemplar['Folio']) ?>" required>
            </div>
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar cambios</button>
        </div>
    </form>

    <!-- Dar de baja -->
    <form method="POST" action="ejemplar_gestionar.php?id=<?= $id ?>" class="gs-tarjeta"
          data-confirmar="¿Dar de baja?"
          data-mensaje="Esta copia dejará de estar disponible. Su historial se conservará."
          data-boton="Dar de baja" data-peligro="1">
        <input type="hidden" name="accion" value="baja">
        <h2 class="gs-seccion mb-3">Dar de baja ejemplar</h2>
        <p class="mb-3">Retira esta copia del inventario sin borrar su historial.</p>
        <div class="d-flex justify-content-between align-items-center">
            <p class="gs-nota">
                <?php if ($estado === 2): ?>El ejemplar está prestado. Podrás darlo de baja cuando se devuelva.<?php endif; ?>
                <?php if ($estado === 3): ?>Este ejemplar ya fue dado de baja.<?php endif; ?>
            </p>
            <button type="submit" class="gs-btn gs-btn-peligro-borde gs-btn-ancho" <?= $estado !== 1 ? 'disabled' : '' ?>>Dar de baja ejemplar</button>
        </div>
    </form>
</div>

<?php
if (($_GET['ok'] ?? '') === 'codigo') {
    modal_exito('Cambios guardados', 'El ejemplar se actualizó con éxito.', 'Volver a Ver ejemplares', $volver);
}
if (($_GET['ok'] ?? '') === 'baja') {
    modal_exito('Baja realizada con éxito', 'El ejemplar ' . $ejemplar['Folio'] . ' fue dado de baja correctamente.', 'Volver a Ver ejemplares', $volver);
}
?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
