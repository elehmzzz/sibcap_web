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
        $error = 'Escribe el nombre del género.';
    } elseif (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 50) {
        $error = 'El nombre debe tener de 3 a 50 caracteres.';
    } elseif (!solo_letras($nombre)) {
        $error = 'El género solo puede llevar letras y espacios.';
    } else {
        // No se permiten nombres repetidos
        $stmt = mysqli_prepare($conexion, "SELECT Id_Categoria FROM categoria WHERE Nombre_Categoria = ?");
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ese género ya está registrado.';
        }
    }

    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "INSERT INTO categoria (Nombre_Categoria) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);

        header('Location: genero_registrar.php' . $extra . '&ok=1');
        exit;
    }
}

$titulo  = 'Registrar género';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver($volver, (strpos($volver, 'editar') !== false ? 'Editar libro' : 'Registrar nuevo libro')); ?>
    <h1 class="gs-titulo">Registrar género</h1>
    <p class="gs-texto">Crea un registro reutilizable para otros libros.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="genero_registrar.php<?= $extra ?>" class="gs-tarjeta gs-tarjeta-simple" data-validar novalidate
          data-confirmar="¿Registrar género?"
          data-mensaje="¿Confirmas que deseas guardar este nuevo registro de género en el sistema?">
        <label for="nombre" class="gs-etiqueta">Nombre del género</label>
        <input type="text" name="nombre" id="nombre" class="gs-campo" placeholder="Escribe el nombre" minlength="3" maxlength="50" pattern="[\p{L} ]+" data-solo="letras" data-msg="Solo letras y espacios."
               value="<?= e($_POST['nombre'] ?? '') ?>" required>
        <div class="text-end mt-5">
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar género</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Género registrado', 'El registro de género se guardó correctamente y ya está disponible para utilizarlo al registrar libros.', 'Aceptar', $volver);
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
