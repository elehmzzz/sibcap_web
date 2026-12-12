<?php
$titulo  = 'Detalles del libro';
$seccion = 'catalogo';

require_once __DIR__ . '/../config2/conexion.php';
include __DIR__ . '/../includes/panel_header.php';

$idLibro = (int) ($_GET['id'] ?? 0);

// Datos del libro con sus ejemplares totales y disponibles (vienen de la vista)
$sql = "SELECT Id_Libro, Titulo, Autor, Nombre_Categoria, ISBN, Sinopsis, Fecha_Adquisicion,
               Ejemplares_Total, Ejemplares_Disponibles, Portada_URL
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

            <!-- PORTADA -->
            <div class="col-sm-5 col-md-4 col-lg-3 col-xxl-2">
                <div class="ratio rounded overflow-hidden shadow-sm" style="--bs-aspect-ratio: 150%;">
                    <?php if (!empty($libro['Portada_URL'])): ?>
                        <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                             alt="Portada de <?= htmlspecialchars($libro['Titulo']) ?>"
                             class="object-fit-cover"
                             onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                    <?php endif; ?>
                    <div class="libro-sin-portada d-flex align-items-center justify-content-center text-center p-3 <?= !empty($libro['Portada_URL']) ? 'd-none' : '' ?>">
                        <?= htmlspecialchars($libro['Titulo']) ?>
                    </div>
                </div>
            </div>

            <!-- DATOS -->
            <div class="col">
                <h3 class="fw-bold titulo mb-3"><?= htmlspecialchars($libro['Titulo']) ?></h3>

                <div class="row g-2">
                    <div class="col-sm-4 col-lg-3 fw-bold titulo">Autor</div>
                    <div class="col-sm-8 col-lg-9"><?= htmlspecialchars($libro['Autor'] ?? '') ?></div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">Género</div>
                    <div class="col-sm-8 col-lg-9"><?= htmlspecialchars($libro['Nombre_Categoria'] ?? '') ?></div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">Disponibles / totales</div>
                    <div class="col-sm-8 col-lg-9"><?= (int) $libro['Ejemplares_Disponibles'] ?> / <?= (int) $libro['Ejemplares_Total'] ?></div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">ISBN</div>
                    <div class="col-sm-8 col-lg-9"><?= htmlspecialchars($libro['ISBN'] ?? '') ?></div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">ID</div>
                    <div class="col-sm-8 col-lg-9">LIB-<?= str_pad($libro['Id_Libro'], 3, '0', STR_PAD_LEFT) ?></div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">Fecha de registro</div>
                    <div class="col-sm-8 col-lg-9">
                        <?= $libro['Fecha_Adquisicion'] ? date('d/m/Y', strtotime($libro['Fecha_Adquisicion'])) : 'Sin fecha' ?>
                    </div>

                    <div class="col-sm-4 col-lg-3 fw-bold titulo">Descripción</div>
                    <div class="col-sm-8 col-lg-9"><?= nl2br(htmlspecialchars($libro['Sinopsis'] ?? '')) ?></div>
                </div>
            </div>

        </div>
    </div>
<?php else: ?>
    <div class="panel-blanco p-4 text-center py-5 mb-4">
        <p class="fw-bold fs-5 mb-1">Libro no encontrado</p>
        <p class="texto-secundario">No existe un libro con ese número.</p>
    </div>
<?php endif; ?>

<div class="text-end">
    <!-- El lector regresa al catálogo privado; el personal a ejemplares -->
    <a href="<?= $rol === 'Lector' ? 'catalogo_privado.php' : 'ejemplares.php' ?>" class="btn boton-verde fw-bold px-5 py-2">Volver al catálogo</a>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>