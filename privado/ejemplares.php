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

$buscar  = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);   // máximo 100 caracteres
$idCategoria = (int) ($_GET['catalogo'] ?? 0);     // 0 = todos los catálogos

$hayBusqueda = ($buscar !== '') ? 1 : 0;
$patron = "%$buscar%";

// Libros que tienen al menos un ejemplar, con su conteo
$sql = "SELECT l.Id_Libro, l.Titulo,
               COUNT(e.Id_Ejemplar) AS Registrados,
               SUM(e.Id_Estado = 1) AS Disponibles
        FROM libro l
        JOIN ejemplar e ON e.Id_Libro = l.Id_Libro
        WHERE (? = 0 OR l.Id_Categoria = ?)
          AND (? = 0 OR l.Titulo LIKE ? OR l.ISBN LIKE ?)
        GROUP BY l.Id_Libro, l.Titulo
        ORDER BY l.Titulo";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "iiiss", $idCategoria, $idCategoria, $hayBusqueda, $patron, $patron);
mysqli_stmt_execute($stmt);
$libros = mysqli_stmt_get_result($stmt);
$pag  = paginar($libros);   // muestra 10 por página (?pagina=N)

// Desplegable de catálogos (categorías)
$listaCatalogos = mysqli_query($conexion, "SELECT Id_Categoria, Nombre_Categoria FROM categoria ORDER BY Nombre_Categoria");

$titulo  = 'Ejemplares de biblioteca';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('gestion.php', 'Gestión'); ?>
    <h1 class="gs-titulo">Ejemplares de biblioteca</h1>
    <p class="gs-texto">Consulta las copias físicas de cada libro.</p>

    <form method="GET" action="ejemplares.php" data-filtro-vivo="#resultados" class="gs-filtros">
        <input type="search" maxlength="100" name="buscar" class="gs-campo gs-buscar" placeholder="Buscar título o ISBN"
               value="<?= e($buscar) ?>" aria-label="Buscar título o ISBN">
        <select name="catalogo" class="gs-campo gs-desplegable gs-select-centro" data-auto aria-label="Catálogo">
            <option value="0">Todos los catálogos</option>
            <?php while ($op = mysqli_fetch_assoc($listaCatalogos)): ?>
                <option value="<?= $op['Id_Categoria'] ?>" <?= $idCategoria === (int) $op['Id_Categoria'] ? 'selected' : '' ?>><?= e($op['Nombre_Categoria']) ?></option>
            <?php endwhile; ?>
        </select>
        <a href="ejemplar_registrar.php" class="gs-btn gs-btn-ancho">+ Registrar ejemplar</a>
    </form>

    <h2 class="gs-seccion">Libros con ejemplares</h2>

    <div id="resultados">
    <div class="gs-tabla">
        <table>
            <thead>
                <tr><th style="width:36%">Libro</th><th style="width:24%">Ejemplares registrados</th><th style="width:21%">Disponibilidad</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($libros) > 0): ?>
                    <?php $n = 0; while ($n++ < POR_PAGINA && ($l = mysqli_fetch_assoc($libros))): ?>
                        <tr>
                            <td class="gs-fuerte"><?= e($l['Titulo']) ?></td>
                            <td><?= $l['Registrados'] ?> <?= $l['Registrados'] == 1 ? 'ejemplar registrado' : 'ejemplares registrados' ?></td>
                            <td><?= (int) $l['Disponibles'] ?> <?= $l['Disponibles'] == 1 ? 'disponible' : 'disponibles' ?></td>
                            <td><a href="ejemplares_libro.php?id=<?= $l['Id_Libro'] ?>" class="gs-btn">Ver ejemplares &rarr;</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="gs-vacio">No hay libros con ejemplares que coincidan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
        <?php paginacion($pag); ?>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
