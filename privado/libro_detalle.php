<?php
$titulo  = 'Detalles del libro';
$seccion = 'catalogo';
include __DIR__ . '/../includes/panel_header.php';

require_once __DIR__ . '/../config2/conexion.php';

$idLibro = (int) ($_GET['id'] ?? 0);

// Datos del libro con sus ejemplares totales y disponibles (vienen de la vista)
$sql = "SELECT Id_Libro, Titulo, Autor, Nombre_Categoria, ISBN, Sinopsis, Fecha_Adquisicion,
               Ejemplares_Total, Ejemplares_Disponibles
        FROM vista_libros
        WHERE Id_Libro = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $idLibro);
mysqli_stmt_execute($stmt);
$libro = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>

<h1 class="panel-titulo">Detalles del libro</h1>
<p class="texto-secundario">Consulta de ejemplares y disponibilidad</p>

<?php if ($libro): ?>
    <div class="marco-catalogo p-4 mb-4">
        <div class="row g-4">
            <div class="col-md-4 fw-bold titulo">Libro</div>
            <div class="col-md-8"><?= htmlspecialchars($libro['Titulo']) ?></div>

            <div class="col-md-4 fw-bold titulo">Autor</div>
            <div class="col-md-8"><?= htmlspecialchars($libro['Autor']) ?></div>

            <div class="col-md-4 fw-bold titulo">Género</div>
            <div class="col-md-8"><?= htmlspecialchars($libro['Nombre_Categoria']) ?></div>

            <div class="col-md-4 fw-bold titulo">Disponibles / totales</div>
            <div class="col-md-8"><?= $libro['Ejemplares_Disponibles'] ?> / <?= $libro['Ejemplares_Total'] ?></div>

            <div class="col-md-4 fw-bold titulo">ISBN</div>
            <div class="col-md-8"><?= htmlspecialchars($libro['ISBN']) ?></div>

            <div class="col-md-4 fw-bold titulo">ID</div>
            <div class="col-md-8">LIB-<?= str_pad($libro['Id_Libro'], 3, '0', STR_PAD_LEFT) ?></div>

            <div class="col-md-4 fw-bold titulo">Fecha de registro</div>
            <div class="col-md-8"><?= date('d/m/Y', strtotime($libro['Fecha_Adquisicion'])) ?></div>

            <div class="col-md-4 fw-bold titulo">Descripción</div>
            <div class="col-md-8"><?= nl2br(htmlspecialchars($libro['Sinopsis'])) ?></div>
        </div>
    </div>
<?php else: ?>
    <div class="panel-blanco p-4 text-center py-5">
        <p class="fw-bold fs-5 mb-1">Libro no encontrado</p>
        <p class="texto-secundario">No existe un libro con ese número.</p>
    </div>
<?php endif; ?>

<div class="text-end">
    <a href="<?= $rol === 'Lector' ? '../catalogo.php' : 'ejemplares.php' ?>" class="btn boton-verde fw-bold px-5 py-2">Volver al catálogo</a>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
