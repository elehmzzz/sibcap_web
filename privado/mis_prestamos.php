<?php
session_start();

// Candado: solo el lector
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Lector') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$idLector = (int) $_SESSION['id'];

// Conteos de arriba: multas acumuladas = lo que corre en préstamos activos + multas sin pagar
$stmt = mysqli_prepare($conexion, "SELECT IFNULL(SUM(Id_Estatus = 1), 0) AS prestados,
                                          IFNULL(SUM(Id_Estatus = 1 AND Vencido = 1), 0) AS vencidos,
                                          IFNULL(SUM(CASE WHEN Id_Estatus IN (1, 3) THEN Multa ELSE 0 END), 0) AS multas
                                   FROM vista_prestamos WHERE Id_Lector = ?");
mysqli_stmt_bind_param($stmt, "i", $idLector);
mysqli_stmt_execute($stmt);
$conteo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Todos sus préstamos, los activos primero
$stmt = mysqli_prepare($conexion, "SELECT Id_Prestamo, Titulo, Autor, ISBN, Folio, Id_Estatus, Vencido, Multa,
                                          Fecha_Prestamo, Fecha_Devolucion, Fecha_Entrega,
                                          DATEDIFF(Fecha_Devolucion, CURDATE()) AS Dias
                                   FROM vista_prestamos WHERE Id_Lector = ?
                                   ORDER BY Id_Estatus = 1 DESC, Fecha_Prestamo DESC");
mysqli_stmt_bind_param($stmt, "i", $idLector);
mysqli_stmt_execute($stmt);
$prestamos = mysqli_stmt_get_result($stmt);

$titulo  = 'Mis préstamos';
$seccion = 'mis_prestamos';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Mis préstamos</h1>

    <div class="pr-caja pt-4 pb-3 mb-4">
        <div class="pr-resumen pn-resumen">
            <div class="pr-dato"><span>Libros prestados</span><strong><?= $conteo['prestados'] ?></strong></div>
            <div class="pr-dato"><span>Libros vencidos</span><strong><?= $conteo['vencidos'] ?></strong></div>
            <div class="pr-dato"><span>Multas acumuladas</span><strong>$<?= number_format($conteo['multas'], 2) ?> MXN</strong></div>
        </div>
    </div>

    <h2 class="gs-tarjeta-titulo mb-3">Todos mis préstamos</h2>

    <?php if (mysqli_num_rows($prestamos) === 0): ?>
        <div class="gs-tarjeta gs-vacio">Todavía no tienes préstamos.</div>
    <?php endif; ?>

    <?php while ($p = mysqli_fetch_assoc($prestamos)): ?>
        <?php
        $estatus = (int) $p['Id_Estatus'];
        $dias    = (int) $p['Dias'];
        $rojo    = false;
        if ($estatus === 1 && $dias < 0) {
            $textoEstado = 'Vencido · ' . abs($dias) . ' días de retraso';
            $rojo = true;
        } elseif ($estatus === 1) {
            $textoEstado = 'Vigente · ' . ($dias === 0 ? 'vence hoy' : $dias . ' días restantes');
        } elseif ($estatus === 2) {
            $textoEstado = 'Devuelto';
        } elseif ($estatus === 3) {
            $textoEstado = 'Multa pendiente';
            $rojo = true;
        } else {
            $textoEstado = 'Multa pagada';
        }
        $idDetalle = 'detalle' . $p['Id_Prestamo'];
        ?>
        <div class="mp-fila">
            <div>
                <b><?= e($p['Titulo']) ?></b>
                <small><?= e($p['Autor']) ?></small>
            </div>
            <span class="fw-bold <?= $rojo ? 'pr-rojo' : 'pr-verde' ?>"><?= $textoEstado ?></span>
            <b>$<?= number_format($p['Multa'], 2) ?> MXN</b>
            <button type="button" class="gs-btn" data-abrir="<?= $idDetalle ?>" aria-controls="<?= $idDetalle ?>" aria-expanded="false">Ver más</button>

            <dl id="<?= $idDetalle ?>" class="pr-mas-caja mp-mas" hidden>
                <div><dt>Código de préstamo</dt><dd><?= codigo_prestamo($p['Id_Prestamo']) ?></dd></div>
                <div><dt>ISBN</dt><dd><?= e($p['ISBN']) ?></dd></div>
                <div><dt>Ejemplar</dt><dd><?= e($p['Folio']) ?></dd></div>
                <div><dt>Fecha de préstamo</dt><dd><?= date('d/m/Y', strtotime($p['Fecha_Prestamo'])) ?></dd></div>
                <div><dt>Fecha límite de devolución</dt><dd><?= date('d/m/Y', strtotime($p['Fecha_Devolucion'])) ?></dd></div>
                <?php if ($estatus !== 1): ?>
                    <div><dt>Fecha de entrega</dt><dd><?= date('d/m/Y', strtotime($p['Fecha_Entrega'])) ?></dd></div>
                <?php endif; ?>
            </dl>
        </div>
    <?php endwhile; ?>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
