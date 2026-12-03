<?php
require_once __DIR__ . '/../includes/prestamos_lector.php';
$titulo = 'Detalle de mi préstamo';
$seccion = 'mis_prestamos';
$idPrestamo = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$prestamo = null;
$error = '';
if (!$idPrestamo) {
    http_response_code(404);
    $error = 'Préstamo no encontrado.';
} else {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require_once __DIR__ . '/../config2/conexion.php';
        // Ambos identificadores impiden consultar préstamos de otra cuenta.
        $sql = 'SELECT Id_Prestamo, Id_Estatus, Estatus, Titulo, Autor, ISBN, Folio,
                       Fecha_Prestamo, Fecha_Devolucion, Fecha_Entrega, Dias_Atraso, Multa, Vencido
                FROM vista_prestamos WHERE Id_Prestamo = ? AND Id_Lector = ?';
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param('ii', $idPrestamo, $idLector);
        $stmt->execute();
        $prestamo = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$prestamo) {
            http_response_code(404);
            $error = 'Préstamo no encontrado.';
        }
    } catch (Throwable $excepcion) {
        http_response_code(503);
        $error = 'No pudimos cargar el préstamo. Intenta nuevamente más tarde.';
        error_log('SIBCAP: detalle de préstamo del lector no disponible.');
    }
}
include __DIR__ . '/../includes/panel_header.php';
?>
<link rel="stylesheet" href="../css/vistas_cuenta.css">
<div class="vistas-cuenta">
    <a class="volver-vista" href="mis_prestamos.php"><span aria-hidden="true">←</span> Volver a Mis préstamos</a>
    <h1>Detalle de mi préstamo</h1>
    <?php if ($error !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= escapar_prestamo($error) ?></div>
    <?php else: ?>
        <section class="caja"><dl class="datos">
            <div><dt>Código de préstamo</dt><dd>P<?= (int) $prestamo['Id_Prestamo'] ?></dd></div>
            <div><dt>Libro</dt><dd><?= escapar_prestamo($prestamo['Titulo']) ?></dd></div>
            <div><dt>Autor</dt><dd><?= escapar_prestamo($prestamo['Autor']) ?></dd></div>
            <div><dt>ISBN</dt><dd><?= escapar_prestamo($prestamo['ISBN']) ?></dd></div>
            <div><dt>Ejemplar</dt><dd><?= escapar_prestamo($prestamo['Folio']) ?></dd></div>
            <div><dt>Estado</dt><dd><?= escapar_prestamo(estado_prestamo($prestamo)) ?></dd></div>
            <div><dt>Fecha de préstamo</dt><dd><?= fecha_prestamo($prestamo['Fecha_Prestamo']) ?></dd></div>
            <div><dt>Fecha límite de devolución</dt><dd><?= fecha_prestamo($prestamo['Fecha_Devolucion']) ?></dd></div>
            <div><dt>Fecha de entrega</dt><dd><?= fecha_prestamo($prestamo['Fecha_Entrega']) ?></dd></div>
            <div><dt>Días de retraso</dt><dd><?= (int) $prestamo['Dias_Atraso'] ?></dd></div>
            <div><dt><?= (int) $prestamo['Id_Estatus'] === 4 ? 'Multa pagada' : 'Multa generada' ?></dt><dd><?= dinero_prestamo($prestamo['Multa']) ?></dd></div>
        </dl></section>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
