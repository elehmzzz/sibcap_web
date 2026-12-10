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

// A dónde regresa el botón "Aceptar": al formulario de libro del que vino
$idLibro = (int) ($_GET['id'] ?? 0);
$volver  = (($_GET['volver'] ?? '') === 'editar' && $idLibro > 0) ? 'libro_editar.php?id=' . $idLibro : 'libro_registrar.php';
$extra   = (($_GET['volver'] ?? '') === 'editar' && $idLibro > 0) ? '?volver=editar&id=' . $idLibro : '?volver=registrar';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));

    if ($nombre === '') {
        $error = 'Escribe el nombre de la editorial.';
    } elseif (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
        $error = 'El nombre debe tener de 2 a 100 caracteres.';
    } elseif (!preg_match("/^[\p{L}0-9 .,&'\-]+$/u", $nombre)) {
        $error = 'El nombre solo puede llevar letras, números, espacios y . , & \' -';
    } elseif (cuenta_letras($nombre) < 1) {
        $error = 'El nombre de la editorial debe llevar letras.';
    } else {
        // No se permiten nombres repetidos
        $stmt = mysqli_prepare($conexion, "SELECT Id_Editorial FROM editorial WHERE Nombre_Editorial = ?");
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Esa editorial ya está registrada.';
        }
    }

    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "INSERT INTO editorial (Nombre_Editorial) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);

        header('Location: editorial_registrar.php' . $extra . '&ok=1');
        exit;
    }
}

$titulo  = 'Registrar editorial';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver($volver, (strpos($volver, 'editar') !== false ? 'Editar libro' : 'Registrar nuevo libro')); ?>
    <h1 class="gs-titulo">Registrar editorial</h1>
    <p class="gs-texto">Crea un registro reutilizable para otros libros.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="editorial_registrar.php<?= $extra ?>" class="gs-tarjeta gs-tarjeta-simple" data-validar novalidate
          data-confirmar="¿Registrar editorial?"
          data-mensaje="¿Confirmas que deseas guardar este nuevo registro de editorial en el sistema?">
        <label for="nombre" class="gs-etiqueta">Nombre de editorial</label>
        <input type="text" name="nombre" id="nombre" class="gs-campo" placeholder="Escribe el nombre" minlength="2" maxlength="100" pattern="[\p{L}0-9 .,&amp;'\-]+" data-msg="Solo letras, números, espacios y . , &amp; ' -"
               value="<?= e($_POST['nombre'] ?? '') ?>" required>
        <div class="text-end mt-5">
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar editorial</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Editorial registrada', 'El registro de editorial se guardó correctamente y ya está disponible para utilizarlo al registrar libros.', 'Aceptar', $volver);
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
