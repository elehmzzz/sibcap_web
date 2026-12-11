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

// Filtro por rol: 0 = todos, 1 = Administrador, 2 = Bibliotecario (Empleado)
$rolFiltro = (int) ($_GET['rol'] ?? 0);
if ($rolFiltro !== 1 && $rolFiltro !== 2) {
    $rolFiltro = 0;
}

$stmt = mysqli_prepare($conexion, "SELECT Id_Bibliotecario, Nombres, Apellido_Paterno, Id_Tipo_Usuario, Estado
                                   FROM bibliotecario
                                   WHERE (? = 0 OR Id_Tipo_Usuario = ?)
                                   ORDER BY Id_Tipo_Usuario, Nombres, Apellido_Paterno");
mysqli_stmt_bind_param($stmt, "ii", $rolFiltro, $rolFiltro);
mysqli_stmt_execute($stmt);
$personal = mysqli_stmt_get_result($stmt);
$pag  = paginar($personal);   // muestra 10 por página (?pagina=N)

$titulo  = 'Gestionar personal';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('gestion.php', 'Gestión'); ?>
    <h1 class="gs-titulo mb-4">Gestionar personal</h1>

    <div class="d-flex justify-content-between align-items-end mb-4">
        <form method="GET" action="personal.php" data-filtro-vivo="#resultados">
            <label for="rol" class="gs-etiqueta">Filtrar por rol</label>
            <select name="rol" id="rol" class="gs-campo" style="width:350px" data-auto>
                <option value="0">Todos los trabajadores</option>
                <option value="1" <?= $rolFiltro === 1 ? 'selected' : '' ?>>Administrador</option>
                <option value="2" <?= $rolFiltro === 2 ? 'selected' : '' ?>>Bibliotecario</option>
            </select>
        </form>
        <a href="personal_registrar.php" class="gs-btn gs-btn-ancho mb-1">+ Registrar personal</a>
    </div>

    <div id="resultados">
    <div class="gs-tabla">
        <table>
            <thead>
                <tr><th style="width:31%">Trabajador</th><th style="width:23%">Rol</th><th style="width:20%">Estado</th><th>Acciones</th></tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($personal) > 0): ?>
                    <?php $n = 0; while ($n++ < POR_PAGINA && ($p = mysqli_fetch_assoc($personal))): ?>
                        <tr>
                            <td class="gs-fuerte" style="font-size:17px"><?= e($p['Nombres'] . ' ' . $p['Apellido_Paterno']) ?></td>
                            <td><?= (int) $p['Id_Tipo_Usuario'] === 1 ? 'Administrador' : 'Bibliotecario' ?></td>
                            <td>
                                <?php if ($p['Estado'] === 'activo'): ?>
                                    <span class="gs-estado gs-ok">Activo</span>
                                <?php else: ?>
                                    <span class="gs-estado gs-mal">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td><a href="personal_gestionar.php?id=<?= $p['Id_Bibliotecario'] ?>" class="gs-btn" style="max-width:250px">Ver más opciones &rsaquo;</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="gs-vacio">No hay trabajadores con ese rol.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
        <?php paginacion($pag); ?>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
