<?php
require_once __DIR__ . '/../includes/prestamos_lector.php';
$titulo = 'Mis préstamos';
$seccion = 'mis_prestamos';
$prestamos = [];
$activos = 0;
$vencidos = 0;
$multaPendiente = 0;
$error = '';
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../config2/conexion.php';
    $sql = 'SELECT Id_Prestamo, Id_Estatus, Estatus, Titulo, Autor,
                   Fecha_Devolucion, Fecha_Entrega, Dias_Atraso, Multa, Vencido
            FROM vista_prestamos WHERE Id_Lector = ?
            ORDER BY Vencido DESC, (Id_Estatus = 1) DESC, Fecha_Prestamo DESC, Id_Prestamo DESC';
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param('i', $idLector);
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($fila = $resultado->fetch_assoc()) {
        $prestamos[] = $fila;
        if ((int) $fila['Id_Estatus'] === 1) {
            $activos++;
            if ($fila['Vencido']) $vencidos++;
        }
        // Incluir multas en curso y pendientes; excluir las ya pagadas.
        if (in_array((int) $fila['Id_Estatus'], [1, 3], true)) {
            $multaPendiente += (float) $fila['Multa'];
        }
    }
    $stmt->close();
} catch (Throwable $excepcion) {
    http_response_code(503);
    $error = 'No pudimos cargar tus préstamos. Intenta nuevamente más tarde.';
    error_log('SIBCAP: consulta de préstamos del lector no disponible.');
}
include __DIR__ . '/../includes/panel_header.php';
?>
<link rel="stylesheet" href="../css/vistas_cuenta.css">
<div class="vistas-cuenta">
    <h1>Mis préstamos</h1>
    <?php if ($error !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= escapar_prestamo($error) ?></div>
    <?php else: ?>
        <div class="resumen">
            <article class="tarjeta-resumen"><h2 class="tarjeta-resumen-titulo">Libros prestados</h2><p class="tarjeta-resumen-numero mb-0"><?= $activos ?></p></article>
            <article class="tarjeta-resumen"><h2 class="tarjeta-resumen-titulo">Libros vencidos</h2><p class="tarjeta-resumen-numero mb-0"><?= $vencidos ?></p></article>
            <article class="tarjeta-resumen"><h2 class="tarjeta-resumen-titulo">Multas por pagar</h2><p class="tarjeta-resumen-numero mb-0"><?= dinero_prestamo($multaPendiente) ?></p></article>
        </div>
        <p class="small">Los libros vencidos forman parte de los libros prestados. Las multas pagadas no se incluyen en el total por pagar.</p>
        <h2 class="h4 my-4">Todos mis préstamos</h2>
        <?php if (!$prestamos): ?>
            <section class="caja"><h3 class="h5">Todavía no tienes préstamos</h3><p>Cuando solicites un libro en la biblioteca, podrás consultar aquí sus fechas y estado.</p><a class="btn boton-verde" href="../catalogo.php">Explorar catálogo</a></section>
        <?php endif; ?>
        <?php foreach ($prestamos as $prestamo): ?>
            <section class="caja"><article class="prestamo">
                <div><h3 class="h5 text-break"><?= escapar_prestamo($prestamo['Titulo']) ?></h3><p><?= escapar_prestamo($prestamo['Autor']) ?></p><p class="small mb-0">Fecha límite: <?= fecha_prestamo($prestamo['Fecha_Devolucion']) ?></p></div>
                <div><strong class="<?= $prestamo['Vencido'] || (int) $prestamo['Id_Estatus'] === 3 ? 'text-danger' : 'text-success' ?>"><?= escapar_prestamo(estado_prestamo($prestamo)) ?></strong><?php if ((int) $prestamo['Dias_Atraso'] > 0): ?><p class="small mb-0"><?= (int) $prestamo['Dias_Atraso'] ?> días de retraso</p><?php endif; ?></div>
                <strong><?= dinero_prestamo($prestamo['Multa']) ?><?php if ((int) $prestamo['Id_Estatus'] === 4): ?><span class="d-block small">Pagada</span><?php endif; ?></strong>
                <a class="btn boton-verde" href="detalle_prestamo.php?id=<?= (int) $prestamo['Id_Prestamo'] ?>">Ver detalles<span class="visually-hidden"> de <?= escapar_prestamo($prestamo['Titulo']) ?></span></a>
            </article></section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
