<?php
$titulo  = 'Catálogo';
$seccion = 'catalogo';

require_once __DIR__ . '/../config2/conexion.php';
include __DIR__ . '/../includes/panel_header.php';

// Lo que escribió el usuario en el buscador
$buscar    = trim($_GET['buscar'] ?? '');
$categoria = (int) ($_GET['categoria'] ?? 0);

// Categorías para el <select>
$resCategorias = mysqli_query($conexion, "SELECT Id_Categoria, Nombre_Categoria FROM categoria ORDER BY Nombre_Categoria");

// Libros: si no se escribió nada o la categoría es 0, ese filtro no se aplica
$hayBusqueda = ($buscar !== '') ? 1 : 0;

$sql = "SELECT Id_Libro, Titulo, Autor, Portada_URL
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

<h1 class="panel-titulo">Catálogo</h1>
<p class="texto-secundario mb-4">Busca libros y consulta sus detalles.</p>

<!-- BUSCADOR -->
<form method="GET" action="" class="catalogo-filtros p-4 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-6">
            <label for="buscar" class="form-label fw-bold">Buscar un libro</label>
            <input type="text" name="buscar" id="buscar" class="form-control campo-login"
                   placeholder="Título, autor o ISBN" value="<?= htmlspecialchars($buscar) ?>">
        </div>
        <div class="col-md-4">
            <label for="categoria" class="form-label fw-bold">Categorías</label>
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
            <button type="submit" class="btn boton-verde w-100">Buscar</button>
        </div>
    </div>
</form>

<!-- LIBROS -->
<h4 class="fw-bold titulo mb-3"><?= ($buscar !== '' || $categoria > 0) ? 'Resultados' : 'Destacados' ?></h4>

<div class="marco-catalogo p-3">
    <?php if (mysqli_num_rows($resLibros) > 0): ?>
        <!-- 2 columnas en celular, 3 en tablet, 4 en laptop y 6 en pantalla grande -->
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xxl-6 g-3">
            <?php while ($libro = mysqli_fetch_assoc($resLibros)): ?>
                <div class="col">
                    <div class="libro-tarjeta h-100 p-2 d-flex flex-column">

                        <!-- Recuadro con forma de libro (alto = 1.5 veces el ancho) -->
                        <div class="ratio rounded overflow-hidden" style="--bs-aspect-ratio: 150%;">
                            <?php if (!empty($libro['Portada_URL'])): ?>
                                <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                                     alt="Portada de <?= htmlspecialchars($libro['Titulo']) ?>"
                                     class="object-fit-cover"
                                     onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                            <?php endif; ?>
                            <div class="libro-sin-portada d-flex align-items-center justify-content-center text-center p-2 <?= !empty($libro['Portada_URL']) ? 'd-none' : '' ?>">
                                <?= htmlspecialchars($libro['Titulo']) ?>
                            </div>
                        </div>

                        <div class="libro-titulo mt-2"><?= htmlspecialchars($libro['Titulo']) ?></div>
                        <div class="libro-autor mb-2"><?= htmlspecialchars($libro['Autor'] ?? '') ?></div>

                        <a href="libro_detalle_privado.php?id=<?= $libro['Id_Libro'] ?>" class="btn boton-verde btn-sm w-100 mt-auto">Ver detalles</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <p class="fw-bold fs-5 mb-1">Sin resultados</p>
            <p class="texto-secundario">No encontramos libros con esa búsqueda.</p>
            <a href="catalogo_privado.php" class="btn boton-verde">Limpiar filtros</a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>