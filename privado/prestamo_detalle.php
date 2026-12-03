<?php
session_start();

// Esta pantalla es solo para bibliotecario y administrador
if (($_SESSION['rol'] ?? '') === 'Lector') {
    header('Location: panel.php?acceso=denegado');
    exit;
}

$titulo  = 'Detalles del préstamo';
$seccion = 'prestamos';
include __DIR__ . '/../includes/panel_header.php';

require_once __DIR__ . '/../config2/conexion.php';

date_default_timezone_set('America/Mexico_City');
$hoy = new DateTime('today');

$idPrestamo = (int) ($_GET['id'] ?? 0);

// Datos del préstamo
$sql = "SELECT p.Id_Prestamo, p.Id_Estatus, ep.Nombre AS Estatus, li.Titulo,
               TRIM(CONCAT(le.Nombres, ' ', le.Apellido_Paterno, ' ', IFNULL(le.Apellido_Materno, ''))) AS Lector,
               p.Fecha_Devolucion, p.Fecha_Entrega, p.Retraso, p.Multa
        FROM prestamo p
        JOIN estatus_prestamo ep ON ep.Id_Estatus = p.Id_Estatus
        JOIN ejemplar ej ON ej.Id_Ejemplar = p.Id_Ejemplar
        JOIN libro li ON li.Id_Libro = ej.Id_Libro
        JOIN lector le ON le.Id_Lector = p.Id_Lector
        WHERE p.Id_Prestamo = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $idPrestamo);
mysqli_stmt_execute($stmt);
$prestamo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($prestamo) {
    // Reglas de la biblioteca: cuánto se cobra por día y días de tolerancia
    $regla = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT Penalizacion, Dias_Tolerancia FROM regla_prestamo WHERE Id_Regla = 1"));

    $fechaLimite = new DateTime($prestamo['Fecha_Devolucion']);
    $prestado    = ($prestamo['Id_Estatus'] == 1);
    $vencido     = ($prestado && $hoy > $fechaLimite);

    if ($vencido) {
        $estado = 'Vencido';
        // Días de retraso después de la tolerancia, y la multa por esos días
        $limiteMulta = (clone $fechaLimite)->modify('+' . (int) $regla['Dias_Tolerancia'] . ' days');
        $diasRetraso = ($hoy > $limiteMulta) ? $limiteMulta->diff($hoy)->days : 0;
        $multa       = $diasRetraso * $regla['Penalizacion'];
    } elseif ($prestado) {
        $estado         = 'Vigente';
        $diasRestantes  = $hoy->diff($fechaLimite)->days;
    } else {
        // Préstamo ya cerrado: se usa lo que se guardó al devolverlo
        $estado      = $prestamo['Estatus'];
        $diasRetraso = (int) $prestamo['Retraso'];
        $multa       = $prestamo['Multa'];
    }
}
?>

<h1 class="panel-titulo">Detalles del préstamo</h1>

<div class="panel-blanco p-4">
    <?php if ($prestamo): ?>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="registro-label">Número de préstamo</div>
                <div class="fs-4 titulo">P<?= str_pad($prestamo['Id_Prestamo'], 3, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="col-md-6">
                <div class="registro-label">Estado</div>
                <div class="fs-4 titulo <?= $vencido ? 'text-danger' : '' ?>"><?= htmlspecialchars($estado) ?></div>
            </div>
            <div class="col-md-6">
                <div class="registro-label">Lector</div>
                <div class="fs-4 titulo"><?= htmlspecialchars($prestamo['Lector']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="registro-label">Libro</div>
                <div class="fs-4 titulo"><?= htmlspecialchars($prestamo['Titulo']) ?></div>
            </div>
            <div class="col-md-6">
                <div class="registro-label">Fecha límite de devolución</div>
                <div class="fs-4 titulo"><?= $fechaLimite->format('d/m/Y') ?></div>
            </div>
            <?php if (!$prestado && $prestamo['Fecha_Entrega']): ?>
                <div class="col-md-6">
                    <div class="registro-label">Fecha de entrega</div>
                    <div class="fs-4 titulo"><?= date('d/m/Y', strtotime($prestamo['Fecha_Entrega'])) ?></div>
                </div>
            <?php endif; ?>
        </div>

        <!-- RESUMEN -->
        <h2 class="fs-4 fw-bold titulo">Resumen del préstamo</h2>
        <div class="seccion-clara border rounded-3 p-3 mb-3">
            <?php if ($estado === 'Vigente'): ?>
                <div class="registro-label">Días restantes para devolver</div>
                <div class="fs-2 fw-bold titulo"><?= $diasRestantes ?> <?= $diasRestantes == 1 ? 'día' : 'días' ?></div>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-6">
                        <div class="registro-label">Días de retraso</div>
                        <div class="fs-2 fw-bold titulo <?= $diasRetraso > 0 ? 'text-danger' : '' ?>"><?= $diasRetraso ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="registro-label"><?= $vencido ? 'Multa acumulada' : 'Multa' ?></div>
                        <div class="fs-2 fw-bold titulo <?= $multa > 0 ? 'text-danger' : '' ?>">$<?= number_format($multa, 2) ?> MXN</div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($estado === 'Vigente'): ?>
            <p class="mb-4">Devuelve el ejemplar antes de la fecha límite para evitar multas.</p>
        <?php elseif ($vencido): ?>
            <p class="mb-4">La multa aumenta cada día mientras no se devuelva el ejemplar.</p>
        <?php endif; ?>

        <div class="text-end">
            <a href="prestamos.php" class="btn boton-verde fw-bold px-5 py-2">Volver a préstamos</a>
        </div>

    <?php else: ?>
        <div class="text-center py-5">
            <p class="fw-bold fs-5 mb-1">Préstamo no encontrado</p>
            <p class="texto-secundario">No existe un préstamo con ese número.</p>
            <a href="prestamos.php" class="btn boton-verde">Volver a préstamos</a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
