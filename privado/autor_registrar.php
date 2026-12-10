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
    // Un solo campo: "Gabriel García Márquez" se guarda como Nombres / Apellido paterno / Apellido materno
    $nombreCompleto = trim(preg_replace('/\s+/', ' ', $_POST['nombre'] ?? ''));
    $partes = ($nombreCompleto === '') ? [] : explode(' ', $nombreCompleto);

    if (count($partes) === 0) {
        $error = 'Escribe el nombre del autor.';
    } elseif (mb_strlen($nombreCompleto) < 3 || mb_strlen($nombreCompleto) > 150) {
        $error = 'El nombre debe tener de 3 a 150 caracteres.';
    } elseif (!preg_match("/^[\p{L} .'\-]+$/u", $nombreCompleto)) {
        $error = 'El nombre solo puede llevar letras, espacios, punto, guion o apóstrofo.';
    } elseif (cuenta_letras($nombreCompleto) < 2) {
        $error = 'Escribe un nombre de autor real.';
    } else {
        if (count($partes) === 1) {
            $nombres = $partes[0];
            $paterno = '';
            $materno = null;
        } elseif (count($partes) === 2) {
            $nombres = $partes[0];
            $paterno = $partes[1];
            $materno = null;
        } else {
            $materno = array_pop($partes);
            $paterno = array_pop($partes);
            $nombres = implode(' ', $partes);
        }

        // Cada parte se guarda en una columna de máximo 50 caracteres
        if (mb_strlen($nombres) > 50 || mb_strlen($paterno) > 50 || mb_strlen((string) $materno) > 50) {
            $error = 'Cada parte del nombre debe tener máximo 50 caracteres.';
        }

        // ¿Ya existe un autor con ese mismo nombre completo?
        $stmt = mysqli_prepare($conexion, "SELECT Id_Autor FROM autor
                                           WHERE CONCAT_WS(' ', NULLIF(Nombres, ''), NULLIF(Apellido_Paterno, ''), NULLIF(Apellido_Materno, '')) = ?");
        mysqli_stmt_bind_param($stmt, "s", $nombreCompleto);
        mysqli_stmt_execute($stmt);
        if ($error === '' && mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ese autor ya está registrado.';
        }
    }

    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "INSERT INTO autor (Nombres, Apellido_Paterno, Apellido_Materno) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $nombres, $paterno, $materno);
        mysqli_stmt_execute($stmt);

        header('Location: autor_registrar.php' . $extra . '&ok=1');
        exit;
    }
}

$titulo  = 'Registrar autor';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver($volver, (strpos($volver, 'editar') !== false ? 'Editar libro' : 'Registrar nuevo libro')); ?>
    <h1 class="gs-titulo">Registrar autor</h1>
    <p class="gs-texto">Crea un registro reutilizable para otros libros.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="autor_registrar.php<?= $extra ?>" class="gs-tarjeta gs-tarjeta-simple" data-validar novalidate
          data-confirmar="¿Registrar autor?"
          data-mensaje="¿Confirmas que deseas guardar este nuevo registro de autor en el sistema?">
        <label for="nombre" class="gs-etiqueta">Nombre de autor</label>
        <input type="text" name="nombre" id="nombre" class="gs-campo" placeholder="Escribe el nombre" minlength="3" maxlength="150" pattern="[\p{L} .'\-]+" data-msg="Solo letras, espacios, punto, guion o apóstrofo."
               value="<?= e($_POST['nombre'] ?? '') ?>" required>
        <div class="text-end mt-5">
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar autor</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Autor registrado', 'El registro de autor se guardó correctamente y ya está disponible para utilizarlo al registrar libros.', 'Aceptar', $volver);
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
