<?php
session_start();

// Candado: solo personal (Empleado o Administrador)
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Empleado' && $_SESSION['rol'] !== 'Administrador') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conexion, "SELECT * FROM vista_prestamos WHERE Id_Prestamo = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$p) {
    header('Location: prestamos.php');
    exit;
}

$estatus = (int) $p['Id_Estatus'];
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        // Registrar la devolución (pagada = 1 si la multa se pagó en ese momento)
        if ($accion === 'finalizar' && $estatus === 1) {
            $pagada = (($_POST['pagada'] ?? '0') === '1') ? 1 : 0;
            $stmt = mysqli_prepare($conexion, "CALL sp_finalizar_prestamo(?, ?)");
            mysqli_stmt_bind_param($stmt, "ii", $id, $pagada);
            if (mysqli_stmt_execute($stmt)) {
                $tipo = ($p['Multa'] > 0) ? ($pagada ? 'pagado' : 'pendiente') : 'devuelto';
                header('Location: prestamo_detalle.php?id=' . $id . '&ok=' . $tipo);
                exit;
            }
            $error = 'No se pudo finalizar el préstamo.';
        }

        // Confirmar el pago de una multa que quedó pendiente
        if ($accion === 'pagar' && $estatus === 3) {
            $stmt = mysqli_prepare($conexion, "CALL sp_pagar_multa(?)");
            mysqli_stmt_bind_param($stmt, "i", $id);
            if (mysqli_stmt_execute($stmt)) {
                header('Location: prestamo_detalle.php?id=' . $id . '&ok=pago');
                exit;
            }
            $error = 'No se pudo registrar el pago.';
        }
    } catch (mysqli_sql_exception $ex) {
        $error = 'No se pudo completar la operación. Recarga la página e inténtalo de nuevo.';
    }

    // Acciones que ya no aplican (por ejemplo, si otra persona lo finalizó antes)
    if ($error === '') {
        if ($accion === 'finalizar') {
            $error = 'Este préstamo ya fue finalizado.';
        } elseif ($accion === 'pagar') {
            $error = 'Este préstamo no tiene una multa pendiente de pago.';
        } else {
            $error = 'Acción no válida.';
        }
    }
}

// Estado que se muestra
$rojo = false;
if ($estatus === 1 && $p['Vencido']) {
    $textoEstado = 'Vencido';
    $rojo = true;
} elseif ($estatus === 1) {
    $textoEstado = 'Vigente';
} elseif ($estatus === 2) {
    $textoEstado = 'Devuelto';
} elseif ($estatus === 3) {
    $textoEstado = 'Multa pendiente';
    $rojo = true;
} else {
    $textoEstado = 'Multa pagada';
}

// Días que faltan para la fecha límite
$hoy      = new DateTime('today');
$limite   = new DateTime($p['Fecha_Devolucion']);
$restan   = (int) $hoy->diff($limite)->format('%r%a');
$multa    = (float) $p['Multa'];
$multaTxt = '$' . (floor($multa) == $multa ? number_format($multa, 0) : number_format($multa, 2)) . ' MXN';

$titulo  = 'Detalles del préstamo';
$seccion = 'prestamos';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('prestamos.php', 'Préstamos'); ?>
    <h1 class="gs-titulo">Detalles del préstamo</h1>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="pr-detalle">
        <div class="pr-detalle-datos">
            <div><span>Número de préstamo</span><strong><?= codigo_prestamo($p['Id_Prestamo']) ?></strong></div>
            <div><span>Estado</span><strong class="<?= $rojo ? 'pr-rojo' : '' ?>"><?= $textoEstado ?></strong></div>
            <div><span>Lector</span><strong><?= e($p['Lector']) ?></strong></div>
            <div><span>Libro</span><strong><?= e($p['Titulo']) ?></strong></div>
            <div><span>Fecha límite de devolución</span><strong><?= $limite->format('d/m/Y') ?></strong></div>
            <?php if ($p['Fecha_Entrega']): ?>
                <div><span>Fecha de entrega</span><strong><?= date('d/m/Y', strtotime($p['Fecha_Entrega'])) ?></strong></div>
            <?php endif; ?>
        </div>

        <h2>Resumen del préstamo</h2>

        <?php if ($estatus === 1 && !$p['Vencido']): ?>
            <div class="pr-resumen-caja">
                <div>
                    <span>Días restantes para devolver</span>
                    <strong><?= $restan === 0 ? 'Vence hoy' : ($restan === 1 ? '1 día' : $restan . ' días') ?></strong>
                </div>
            </div>
            <p class="gs-nota mt-3">Devuelve el ejemplar antes de la fecha límite para evitar multas.</p>

        <?php elseif ($estatus === 1): ?>
            <div class="pr-resumen-caja">
                <div><span>Días de retraso</span><strong class="pr-rojo"><?= (int) $p['Dias_Atraso'] ?></strong></div>
                <div><span>Multa acumulada</span><strong class="pr-rojo"><?= $multaTxt ?></strong></div>
            </div>
            <p class="gs-nota mt-3">La multa aumenta cada día mientras no se devuelva el ejemplar.</p>

        <?php elseif ($estatus === 3): ?>
            <div class="pr-resumen-caja">
                <div><span>Días de retraso</span><strong class="pr-rojo"><?= (int) $p['Dias_Atraso'] ?></strong></div>
                <div><span>Multa pendiente</span><strong class="pr-rojo"><?= $multaTxt ?></strong></div>
            </div>
            <p class="gs-nota mt-3">El ejemplar ya se devolvió. Falta confirmar el pago de la multa.</p>

        <?php else: ?>
            <div class="pr-resumen-caja">
                <div><span>Días de retraso</span><strong><?= (int) $p['Dias_Atraso'] ?></strong></div>
                <div><span><?= $estatus === 4 ? 'Multa pagada' : 'Multa' ?></span><strong><?= $multa > 0 ? $multaTxt : 'Sin multa' ?></strong></div>
            </div>
            <p class="gs-nota mt-3">El préstamo está cerrado.</p>
        <?php endif; ?>

        <div class="pr-pie">
            <?php if ($estatus === 1 && $multa > 0): ?>
                <!-- Vencido con multa: se pregunta si ya pagó -->
                <button type="button" class="gs-btn" id="btnFinalizar">Finalizar préstamo</button>
            <?php elseif ($estatus === 1): ?>
                <form method="POST" action="prestamo_detalle.php?id=<?= $id ?>"
                      data-confirmar="¿Finalizar préstamo?"
                      data-mensaje="¿Confirmas que el ejemplar de <?= e($p['Titulo']) ?> fue devuelto por <?= e($p['Lector']) ?>?">
                    <input type="hidden" name="accion" value="finalizar">
                    <input type="hidden" name="pagada" value="0">
                    <button type="submit" class="gs-btn">Finalizar préstamo</button>
                </form>
            <?php elseif ($estatus === 3): ?>
                <form method="POST" action="prestamo_detalle.php?id=<?= $id ?>"
                      data-confirmar="¿Confirmar pago?"
                      data-mensaje="¿Confirmas que <?= e($p['Lector']) ?> pagó la multa de <?= $multaTxt ?>?">
                    <input type="hidden" name="accion" value="pagar">
                    <button type="submit" class="gs-btn">Confirmar pago de multa</button>
                </form>
            <?php else: ?>
                <a href="prestamos.php" class="gs-btn gs-btn-borde">Volver a Préstamos</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($estatus === 1 && $multa > 0): ?>
    <!-- Ventana: ¿pagó la multa al devolver? -->
    <div class="gs-modal" id="modalMulta">
        <form method="POST" action="prestamo_detalle.php?id=<?= $id ?>" class="gs-modal-caja" role="dialog" aria-modal="true">
            <input type="hidden" name="accion" value="finalizar">
            <h2>¿Finalizar préstamo?</h2>
            <p>Confirma que <?= e($p['Titulo']) ?> fue devuelto. Multa pendiente de referencia: <?= $multaTxt ?>.</p>
            <div class="gs-modal-botones">
                <button type="submit" name="pagada" value="0" class="pr-btn-claro pr-dos">No, aún no</button>
                <button type="submit" name="pagada" value="1" class="gs-btn pr-dos">Sí, pagó</button>
            </div>
        </form>
    </div>
    <script>
    (function () {
        var modal = document.getElementById('modalMulta');
        document.getElementById('btnFinalizar').addEventListener('click', function () { modal.classList.add('abierto'); });
        // Se cierra al dar clic afuera o con Esc
        modal.addEventListener('click', function (e) { if (e.target === modal) modal.classList.remove('abierto'); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.classList.remove('abierto'); });
    })();
    </script>
<?php endif; ?>

<?php
$ok = $_GET['ok'] ?? '';
if ($ok === 'devuelto') {
    modal_exito('Préstamo finalizado', 'Se registró la devolución. El ejemplar vuelve a estar disponible.', 'Volver a Préstamos', 'prestamos.php');
} elseif ($ok === 'pagado') {
    modal_exito('Préstamo finalizado', 'Devolución registrada y pago de multa confirmado por el personal. Adeudo liquidado.', 'Volver a Préstamos', 'prestamos.php');
} elseif ($ok === 'pendiente') {
    modal_exito('Préstamo finalizado', 'Devolución registrada. El ejemplar vuelve a estar disponible y la multa queda pendiente de pago.', 'Volver a Préstamos', 'prestamos.php');
} elseif ($ok === 'pago') {
    modal_exito('Pago registrado', 'Se confirmó el pago de la multa. Adeudo liquidado.', 'Volver a Préstamos', 'prestamos.php');
}
?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
