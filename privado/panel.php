<?php
$titulo  = 'Panel principal';
$seccion = 'panel';

include __DIR__ . '../../includes/panel_header.php';

require_once __DIR__ . '../../config2/conexion.php';

$lectoresRegistrados = 0;
$prestamosVigentes   = 0;   // se conecta cuando tengamos la tabla de préstamos
$prestamosVencidos   = 0;   // se conecta cuando tengamos la tabla de préstamos

if ($rol !== 'Lector') {
    $res = $conexion->query("SELECT COUNT(*) AS total FROM lector WHERE Estado = 'activo'");
    $lectoresRegistrados = $res->fetch_assoc()['total'];
}
?>

<?php if (isset($_GET['acceso']) && $_GET['acceso'] === 'denegado'): ?>
    <div class="alert alert-warning py-2">No puedes ingresar a esa sección porque es solo para el bibliotecario.</div>
<?php endif; ?>

<?php if ($rol === 'Lector'): ?>
    <h1 class="panel-titulo">Mi panel</h1>
    <p class="text-secondary">Hola, <?= htmlspecialchars($nombre) ?>. Consulta el catálogo y tus préstamos.</p>
<?php else: ?>
    <h1 class="panel-titulo">Panel bibliotecario</h1>
    <p class="text-secondary">Consulta la actividad de la biblioteca: préstamos, devoluciones y lectores.</p>
<?php endif; ?>

<div class="panel-blanco p-4">
    <?php if ($rol !== 'Lector'): ?>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Préstamos vigentes</div>
                    <div class="tarjeta-resumen-numero"><?= $prestamosVigentes ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Préstamos vencidos</div>
                    <div class="tarjeta-resumen-numero"><?= $prestamosVencidos ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Lectores registrados</div>
                    <div class="tarjeta-resumen-numero"><?= $lectoresRegistrados ?></div>
                </div>
            </div>
        </div>

        <!-- Aquí irán el buscador y la tabla de préstamos -->

    <?php else: ?>

        <!-- Contenido del panel del lector (lo hacemos después) -->

    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>