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

$buscar = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);   // máximo 100 caracteres
$estado = $_GET['estado'] ?? 'todos';      // todos, activo, inactivo (bloqueado o baja)
if ($estado !== 'activo' && $estado !== 'inactivo') {
    $estado = 'todos';
}

$hayBusqueda  = ($buscar !== '') ? 1 : 0;
$patron       = "%$buscar%";
$soloActivo   = ($estado === 'activo') ? 1 : 0;
$soloInactivo = ($estado === 'inactivo') ? 1 : 0;

// Préstamo: el más reciente que siga pendiente (sin devolver o con multa sin pagar)
$sql = "SELECT l.Id_Lector, l.Nombres, l.Apellido_Paterno, l.Correo, l.Estado,
               (SELECT MAX(p.Id_Prestamo) FROM prestamo p
                 WHERE p.Id_Lector = l.Id_Lector AND p.Id_Estatus IN (1, 3)) AS Prestamo
        FROM lector l
        WHERE (? = 0 OR CONCAT(l.Nombres, ' ', l.Apellido_Paterno, ' ', IFNULL(l.Apellido_Materno, '')) LIKE ? OR l.Nombre_Usuario LIKE ?)
          AND (? = 0 OR l.Estado = 'activo')
          AND (? = 0 OR l.Estado <> 'activo')
        ORDER BY l.Nombres, l.Apellido_Paterno";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "issii", $hayBusqueda, $patron, $patron, $soloActivo, $soloInactivo);
mysqli_stmt_execute($stmt);
$lectores = mysqli_stmt_get_result($stmt);
$pag  = paginar($lectores);   // muestra 10 por página (?pagina=N)

$titulo  = 'Gestionar lectores';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('gestion.php', 'Gestión'); ?>
    <h1 class="gs-titulo mb-3">Gestionar lectores</h1>
    <h2 class="gs-subtitulo mt-0">Lectores registrados</h2>
    <p class="mb-3" style="font-size:17px">Consulta cuentas y administra su acceso.</p>

    <form method="GET" action="lectores.php" data-filtro-vivo="#resultados" class="row g-4 mb-4">
        <div class="col-md-7">
            <label for="buscar" class="gs-etiqueta">Buscar lector</label>
            <input type="search" maxlength="100" name="buscar" id="buscar" class="gs-campo" placeholder="Buscar por nombre o usuario..." value="<?= e($buscar) ?>">
        </div>
        <div class="col-md-5">
            <label for="estado" class="gs-etiqueta">Filtrar por estado</label>
            <select name="estado" id="estado" class="gs-campo" data-auto>
                <option value="todos">Todos los lectores</option>
                <option value="activo" <?= $estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                <option value="inactivo" <?= $estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>
    </form>

    <div id="resultados">
    <div class="gs-tabla">
        <table>
            <thead>
                <tr><th style="width:38%">Lector</th><th style="width:15%">Estado</th><th style="width:23%">Préstamo</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($lectores) > 0): ?>
                    <?php $n = 0; while ($n++ < POR_PAGINA && ($l = mysqli_fetch_assoc($lectores))): ?>
                        <tr>
                            <td>
                                <div class="gs-fuerte" style="font-size:17px"><?= e($l['Nombres'] . ' ' . $l['Apellido_Paterno']) ?></div>
                                <div class="gs-correo"><?= e($l['Correo']) ?></div>
                            </td>
                            <td>
                                <?php if ($l['Estado'] === 'activo'): ?>
                                    <span class="gs-estado gs-estado-chico gs-ok">Activo</span>
                                <?php elseif ($l['Estado'] === 'bloqueado'): ?>
                                    <span class="gs-estado gs-estado-chico gs-mal">Bloqueado</span>
                                <?php else: ?>
                                    <span class="gs-estado gs-estado-chico gs-mal">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $l['Prestamo'] ? 'Préstamo ' . codigo_prestamo($l['Prestamo']) : 'Sin préstamo' ?></td>
                            <td><a href="lector_gestionar.php?id=<?= $l['Id_Lector'] ?>" class="gs-btn" style="max-width:216px">Ver más opciones &rsaquo;</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="gs-vacio">No hay lectores que coincidan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
        <?php paginacion($pag); ?>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
