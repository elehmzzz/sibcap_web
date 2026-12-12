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

$stmt = mysqli_prepare($conexion, "SELECT Id_Libro, Titulo, Autor FROM vista_libros WHERE Id_Libro = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$libro = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$libro) {
    header('Location: ejemplares.php');
    exit;
}

// Filtro: todos, disponible (estado 1) o no disponible (prestado o dado de baja)
$estado = $_GET['estado'] ?? 'todos';
if ($estado !== 'disponible' && $estado !== 'no') {
    $estado = 'todos';
}
$soloDisp = ($estado === 'disponible') ? 1 : 0;
$soloNo   = ($estado === 'no') ? 1 : 0;

$stmt = mysqli_prepare($conexion, "SELECT Id_Ejemplar, Folio, Id_Estado FROM ejemplar
                                   WHERE Id_Libro = ?
                                     AND (? = 0 OR Id_Estado = 1)
                                     AND (? = 0 OR Id_Estado <> 1)
                                   ORDER BY Folio");
mysqli_stmt_bind_param($stmt, "iii", $id, $soloDisp, $soloNo);
mysqli_stmt_execute($stmt);
$ejemplares = mysqli_stmt_get_result($stmt);
$pag  = paginar($ejemplares);   // muestra 10 por página (?pagina=N)

// Total registrado del libro (sin filtro)
$stmt = mysqli_prepare($conexion, "SELECT COUNT(*) AS total FROM ejemplar WHERE Id_Libro = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$total = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];

$titulo  = 'Ver ejemplares';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('ejemplares.php', 'Ejemplares'); ?>
    <h1 class="gs-titulo mb-3">Ver ejemplares</h1>

    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h2 class="gs-subtitulo mt-0 mb-3"><?= e($libro['Titulo']) ?></h2>
            <p class="mb-4"><?= e($libro['Autor']) ?></p>
            <form method="GET" action="ejemplares_libro.php" data-filtro-vivo="#resultados">
                <input type="hidden" name="id" value="<?= $id ?>">
                <select name="estado" class="gs-campo gs-select-centro" style="width:300px" data-auto aria-label="Estado">
                    <option value="todos">Todos los ejemplares</option>
                    <option value="disponible" <?= $estado === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                    <option value="no" <?= $estado === 'no' ? 'selected' : '' ?>>No disponible</option>
                </select>
            </form>
        </div>
        <div class="gs-tarjeta mb-0 py-4 px-4 me-2">
            <strong style="font-size:17px"><?= $total ?> <?= $total === 1 ? 'ejemplar registrado' : 'ejemplares registrados' ?></strong>
        </div>
    </div>

    <h2 class="gs-seccion">Ejemplares del libro</h2>

    <div id="resultados">
    <div class="gs-tabla">
        <table>
            <thead>
                <tr><th style="width:31%">Código del ejemplar</th><th style="width:40%">Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($ejemplares) > 0): ?>
                    <?php $n = 0; while ($n++ < POR_PAGINA && ($ej = mysqli_fetch_assoc($ejemplares))): ?>
                        <tr>
                            <td class="gs-fuerte" style="font-size:17px"><?= e($ej['Folio']) ?></td>
                            <td>
                                <?php if ((int) $ej['Id_Estado'] === 1): ?>
                                    <span class="gs-estado gs-estado-grande gs-ok">Disponible</span>
                                <?php else: ?>
                                    <span class="gs-estado gs-estado-grande gs-mal">No disponible</span>
                                <?php endif; ?>
                            </td>
                            <td><a href="ejemplar_gestionar.php?id=<?= $ej['Id_Ejemplar'] ?>" class="gs-btn">Ver más opciones &rsaquo;</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="gs-vacio">No hay ejemplares con ese estado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
        <?php paginacion($pag); ?>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
