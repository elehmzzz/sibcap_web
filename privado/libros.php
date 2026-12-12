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

// Filtros: texto a buscar y disponibilidad (todos, con, sin)
$buscar = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);   // máximo 100 caracteres
$disponibilidad = $_GET['disponibilidad'] ?? 'todos';
if ($disponibilidad !== 'con' && $disponibilidad !== 'sin') {
    $disponibilidad = 'todos';
}

$hayBusqueda = ($buscar !== '') ? 1 : 0;
$patron = "%$buscar%";
$soloCon = ($disponibilidad === 'con') ? 1 : 0;
$soloSin = ($disponibilidad === 'sin') ? 1 : 0;

$sql = "SELECT Id_Libro, Titulo, Autor, ISBN, Ejemplares_Total, Ejemplares_Disponibles
        FROM vista_libros
        WHERE (? = 0 OR Titulo LIKE ? OR Autor LIKE ? OR ISBN LIKE ?)
          AND (? = 0 OR Ejemplares_Disponibles > 0)
          AND (? = 0 OR Ejemplares_Disponibles = 0)
        ORDER BY Titulo";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "isssii", $hayBusqueda, $patron, $patron, $patron, $soloCon, $soloSin);
mysqli_stmt_execute($stmt);
$libros = mysqli_stmt_get_result($stmt);
$pag  = paginar($libros);   // muestra 10 por página (?pagina=N)

$titulo  = 'Gestionar libros';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('gestion.php', 'Gestión'); ?>
    <h1 class="gs-titulo">Gestionar libros</h1>
    <p class="gs-texto">Consulta los títulos, edita sus datos o gestiona su estado.</p>

    <form method="GET" action="libros.php" data-filtro-vivo="#resultados" class="gs-filtros">
        <input type="search" maxlength="100" name="buscar" class="gs-campo gs-buscar" placeholder="Buscar título, autor o ISBN"
               value="<?= e($buscar) ?>" aria-label="Buscar título, autor o ISBN">
        <select name="disponibilidad" class="gs-campo gs-desplegable gs-select-centro" data-auto aria-label="Disponibilidad">
            <option value="todos">Todos los libros</option>
            <option value="con" <?= $disponibilidad === 'con' ? 'selected' : '' ?>>Con ejemplares disponibles</option>
            <option value="sin" <?= $disponibilidad === 'sin' ? 'selected' : '' ?>>Sin ejemplares disponibles</option>
        </select>
        <a href="libro_registrar.php" class="gs-btn gs-btn-ancho">+ Registrar nuevo libro</a>
    </form>

    <h2 class="gs-seccion">Libros registrados</h2>

    <div id="resultados">
    <div class="gs-lista-cab">
        <span>Título</span><span>Autor</span><span>ISBN</span><span>Disponibilidad</span><span></span>
    </div>

    <?php if (mysqli_num_rows($libros) > 0): ?>
        <?php $n = 0; while ($n++ < POR_PAGINA && ($l = mysqli_fetch_assoc($libros))): ?>
            <div class="gs-lista-fila">
                <span><?= e($l['Titulo']) ?></span>
                <span><?= e($l['Autor']) ?></span>
                <span><?= e($l['ISBN']) ?></span>
                <span><?= $l['Ejemplares_Disponibles'] ?> de <?= $l['Ejemplares_Total'] ?> disponibles</span>
                <span><a href="libro_editar.php?id=<?= $l['Id_Libro'] ?>" class="gs-btn">Editar</a></span>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="gs-lista-fila"><span class="gs-vacio" style="grid-column: 1 / -1;">No hay libros que coincidan con la búsqueda.</span></div>
    <?php endif; ?>
        <?php paginacion($pag); ?>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
