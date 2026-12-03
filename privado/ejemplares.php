<?php
session_start();

// Esta pantalla es solo para bibliotecario y administrador
if (($_SESSION['rol'] ?? '') === 'Lector') {
    header('Location: panel.php?acceso=denegado');
    exit;
}

$titulo  = 'Catálogo y ejemplares';
$seccion = 'catalogo';
include __DIR__ . '/../includes/panel_header.php';

require_once __DIR__ . '/../config2/conexion.php';

// Lo que escribió el bibliotecario en el buscador
$buscar    = trim($_GET['buscar'] ?? '');
$categoria = (int) ($_GET['categoria'] ?? 0);

// Categorías para el <select>
$resCategorias = mysqli_query($conexion, "SELECT Id_Categoria, Nombre_Categoria FROM categoria ORDER BY Nombre_Categoria");

// Libros con sus ejemplares disponibles: si no se escribió nada o la categoría es 0, ese filtro no se aplica
$hayBusqueda = ($buscar !== '') ? 1 : 0;

$sql = "SELECT Id_Libro, Titulo, Autor, Portada_URL, Ejemplares_Disponibles
        FROM vista_libros
        WHERE (? = 0 OR Titulo LIKE ? OR Autor LIKE ? OR ISBN LIKE ?)
          AND (? = 0 OR Id_Categoria = ?)
        ORDER BY Titulo";
$stmt = mysqli_prepare($conexion, $sql);
$like = "%$buscar%";
mysqli_stmt_bind_param($stmt, "isssii", $hayBusqueda, $like, $like, $like, $categoria, $categoria);
mysqli_stmt_execute($stmt);
$resLibros = mysqli_stmt_get_result($stmt);
?>

<h1 class="panel-titulo">Catálogo y ejemplares</h1>
<p class="texto-secundario">Busca libros y consulta los ejemplares disponibles.</p>

<!-- BUSCADOR -->
<form method="GET" action="" class="marco-catalogo p-4 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="buscar" class="form-label fw-bold titulo">Buscar libro por título, autor o ISBN</label>
            <input type="text" name="buscar" id="buscar" class="form-control campo-login"
                   value="<?= htmlspecialchars($buscar) ?>">
        </div>
        <div class="col-md-4">
            <label for="categoria" class="form-label fw-bold titulo">Categorías</label>
            <select name="categoria" id="categoria" class="form-select campo-login">
                <option value="0">Todas las categorías</option>
                <?php while ($cat = mysqli_fetch_assoc($resCategorias)): ?>
                    <option value="<?= $cat['Id_Categoria'] ?>" <?= $categoria === (int) $cat['Id_Categoria'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['Nombre_Categoria']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn boton-verde w-100 py-2">Buscar</button>
        </div>
    </div>
</form>

<!-- LIBROS -->
<h2 class="fs-4 fw-bold titulo mb-3"><?= ($buscar !== '' || $categoria > 0) ? 'Resultados' : 'Libros destacados' ?></h2>

<?php if (mysqli_num_rows($resLibros) > 0): ?>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
        <?php while ($libro = mysqli_fetch_assoc($resLibros)): ?>
            <div class="col">
                <div class="marco-catalogo h-100 p-2 d-flex flex-column">
                    <?php if (!empty($libro['Portada_URL'])): ?>
                        <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                             alt="Portada de <?= htmlspecialchars($libro['Titulo']) ?>" class="img-fluid portada">
                    <?php endif; ?>

                    <div class="fw-bold titulo mt-2"><?= htmlspecialchars($libro['Titulo']) ?></div>
                    <div class="small texto-secundario"><?= htmlspecialchars($libro['Autor']) ?></div>
                    <div class="small fw-bold my-2"><?= $libro['Ejemplares_Disponibles'] ?> disp.</div>

                    <a href="libro_detalle.php?id=<?= $libro['Id_Libro'] ?>" class="btn boton-verde btn-sm w-100 mt-auto">Ver detalles</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="panel-blanco text-center py-5">
        <p class="fw-bold fs-5 mb-1">Sin resultados</p>
        <p class="texto-secundario">No encontramos libros con esa búsqueda.</p>
        <a href="ejemplares.php" class="btn boton-verde">Limpiar filtros</a>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
