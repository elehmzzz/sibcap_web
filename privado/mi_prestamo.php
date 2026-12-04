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

// Solo puede ver sus propios préstamos
$id       = (int) ($_GET['id'] ?? 0);
$idLector = (int) $_SESSION['id'];

$stmt = mysqli_prepare($conexion, "SELECT Id_Prestamo, Titulo, Autor, ISBN, Fecha_Prestamo, Fecha_Devolucion, Fecha_Entrega, Id_Estatus, Multa,
                                          DATEDIFF(Fecha_Devolucion, CURDATE()) AS Dias
                                   FROM vista_prestamos WHERE Id_Prestamo = ? AND Id_Lector = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $idLector);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$p) {
    header('Location: mis_prestamos.php');
    exit;
}

// Tercer dato según el estado: tiempo restante, días de retraso o fecha de entrega
$dias = (int) $p['Dias'];
if ((int) $p['Id_Estatus'] !== 1) {
    $etiquetaPlazo = 'Fecha de entrega';
    $plazo = date('d/m/Y', strtotime($p['Fecha_Entrega']));
} elseif ($dias < 0) {
    $etiquetaPlazo = 'Días de retraso';
    $plazo = abs($dias) . ' días';
} else {
    $etiquetaPlazo = 'Tiempo restante';
    $plazo = ($dias === 0) ? 'Vence hoy' : $dias . ' días para devolver';
}
$conMulta = ($p['Multa'] > 0);

$titulo  = 'Detalle de mi préstamo';
$seccion = 'mis_prestamos';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Detalle de mi préstamo</h1>

    <div class="pr-detalle">
        <div class="pr-detalle-datos mb-0">
            <div><span>Código de préstamo</span><strong><?= codigo_prestamo($p['Id_Prestamo']) ?></strong></div>
            <div><span>Libro</span><strong><?= e($p['Titulo']) ?></strong></div>
            <div><span>Autor</span><strong><?= e($p['Autor']) ?></strong></div>
            <div><span>ISBN</span><strong><?= e($p['ISBN']) ?></strong></div>
            <div><span>Fecha de préstamo</span><strong><?= date('d/m/Y', strtotime($p['Fecha_Prestamo'])) ?></strong></div>
            <div><span>Fecha límite de devolución</span><strong><?= date('d/m/Y', strtotime($p['Fecha_Devolucion'])) ?></strong></div>
            <div><span class="<?= $dias < 0 && (int) $p['Id_Estatus'] === 1 ? 'pr-rojo' : '' ?>"><?= $etiquetaPlazo ?></span><strong><?= $plazo ?></strong></div>
            <div><span class="<?= $conMulta ? 'pr-rojo' : '' ?>">Multa acumulada</span><strong class="<?= $conMulta ? 'pr-rojo' : '' ?>">$<?= number_format($p['Multa'], 2) ?> MXN</strong></div>
        </div>
    </div>

    <div class="text-end mt-4">
        <a href="mis_prestamos.php" class="gs-btn gs-btn-ancho">Volver a mis préstamos</a>
    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
