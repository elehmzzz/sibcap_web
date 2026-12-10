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

$stmt = mysqli_prepare($conexion, "SELECT Id_Lector, Nombres, Apellido_Paterno, Correo, Estado FROM lector WHERE Id_Lector = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$lector = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$lector) {
    header('Location: lectores.php');
    exit;
}
$nombreLector = $lector['Nombres'] . ' ' . $lector['Apellido_Paterno'];

// Préstamo pendiente más reciente: sin devolver (1) o con multa sin pagar (3)
$stmt = mysqli_prepare($conexion, "SELECT Id_Prestamo, Id_Estatus, Vencido, Multa FROM vista_prestamos
                                   WHERE Id_Lector = ? AND Id_Estatus IN (1, 3)
                                   ORDER BY Id_Prestamo DESC LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$pendiente = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $nuevoEstado = '';

    if ($accion === 'bloquear' && $lector['Estado'] === 'activo') {
        $nuevoEstado = 'bloqueado';         // se puede bloquear aunque deba algo; el adeudo se conserva
    } elseif ($accion === 'baja' && $lector['Estado'] !== 'baja') {
        if ($pendiente) {
            $error = 'No se puede dar de baja la cuenta mientras tenga préstamos o pagos pendientes.';
        } else {
            $nuevoEstado = 'baja';
        }
    } elseif ($accion === 'activar' && $lector['Estado'] !== 'activo') {
        $nuevoEstado = 'activo';
    }

    if ($error === '' && $nuevoEstado === '') {
        $error = 'Esa acción no aplica para el estado actual de la cuenta.';
    }

    if ($error === '' && $nuevoEstado !== '') {
        $stmt = mysqli_prepare($conexion, "UPDATE lector SET Estado = ? WHERE Id_Lector = ?");
        mysqli_stmt_bind_param($stmt, "si", $nuevoEstado, $id);
        mysqli_stmt_execute($stmt);

        // Si ya no está activo, se cierran sus sesiones de la app móvil
        if ($nuevoEstado !== 'activo') {
            $stmt = mysqli_prepare($conexion, "DELETE FROM sesion WHERE Id_Usuario = ? AND Tipo_Usuario = 'lector'");
            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
        }

        header('Location: lector_gestionar.php?id=' . $id . '&ok=' . $accion);
        exit;
    }
}

// Textos de la tarjeta según el préstamo
if (!$pendiente) {
    $textoPrestamo = 'Ninguno';
    $estadoPrestamo = ($lector['Estado'] === 'activo') ? 'Sin préstamos' : 'Sin pendientes';
    $prestamoRojo = false;
} else {
    $textoPrestamo = codigo_prestamo($pendiente['Id_Prestamo']);
    if ((int) $pendiente['Id_Estatus'] === 3) {
        $estadoPrestamo = 'Multa pendiente';
        $prestamoRojo = true;
    } elseif ($pendiente['Vencido']) {
        $estadoPrestamo = 'Vencido';
        $prestamoRojo = true;
    } else {
        $estadoPrestamo = 'En curso';
        $prestamoRojo = false;
    }
}

// Mensaje del recuadro
if ($lector['Estado'] === 'baja') {
    $claseAviso = 'gs-aviso-ok';
    $aviso = 'La cuenta está dada de baja. No hay préstamos ni pagos pendientes. El historial del lector seguirá disponible para consulta.';
} elseif (!$pendiente) {
    $claseAviso = 'gs-aviso-ok';
    $aviso = 'Este lector no tiene préstamos activos ni pagos pendientes. Puedes bloquear su acceso o dar de baja su cuenta. Sus registros anteriores seguirán disponibles.';
} elseif ($estadoPrestamo === 'Vencido') {
    $claseAviso = 'gs-aviso-alerta';
    $aviso = 'El préstamo ' . $textoPrestamo . ' está vencido y hay un pago pendiente. No se puede dar de baja su cuenta hasta que el lector entregue el material y liquide el adeudo. Sus registros anteriores seguirán disponibles.';
} elseif ($estadoPrestamo === 'Multa pendiente') {
    $claseAviso = 'gs-aviso-alerta';
    $aviso = 'El préstamo ' . $textoPrestamo . ' tiene una multa pendiente de $' . number_format($pendiente['Multa'], 2) . '. No se puede dar de baja su cuenta hasta que liquide el adeudo. Sus registros anteriores seguirán disponibles.';
} else {
    $claseAviso = 'gs-aviso-alerta';
    $aviso = 'El lector tiene el préstamo ' . $textoPrestamo . ' en curso. No se puede dar de baja su cuenta hasta que entregue el material. Sus registros anteriores seguirán disponibles.';
}

$titulo  = 'Gestionar lector';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('lectores.php', 'Gestionar lectores'); ?>
    <h1 class="gs-titulo">Gestionar lector</h1>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="gs-cabecera">
        <div>
            <h2><?= e($nombreLector) ?></h2>
            <p><?= e($lector['Correo']) ?></p>
        </div>
    </div>

    <div class="gs-datos">
        <div>
            <span>Estado de cuenta:</span>
            <?php if ($lector['Estado'] === 'activo'): ?>
                <strong>Activo</strong>
            <?php elseif ($lector['Estado'] === 'bloqueado'): ?>
                <strong class="gs-rojo">Bloqueado</strong>
            <?php else: ?>
                <strong class="gs-rojo">Inactivo</strong>
            <?php endif; ?>
        </div>
        <div>
            <span>Préstamo:</span>
            <strong><?= e($textoPrestamo) ?></strong>
        </div>
        <div>
            <span>Estado del préstamo:</span>
            <strong class="<?= $prestamoRojo ? 'gs-rojo' : '' ?>"><?= e($estadoPrestamo) ?></strong>
        </div>
    </div>

    <div class="gs-aviso <?= $claseAviso ?>"><?= e($aviso) ?></div>

    <div class="gs-botones-derecha">
        <?php if ($lector['Estado'] === 'activo'): ?>
            <form method="POST" action="lector_gestionar.php?id=<?= $id ?>"
                  data-confirmar="¿Bloquear lector?"
                  data-mensaje="<?= e($nombreLector) ?> no podrá iniciar sesión. Sus préstamos y adeudos permanecerán registrados."
                  data-boton="Bloquear">
                <input type="hidden" name="accion" value="bloquear">
                <button type="submit" class="gs-btn">Bloquear acceso</button>
            </form>
        <?php elseif ($lector['Estado'] === 'bloqueado'): ?>
            <form method="POST" action="lector_gestionar.php?id=<?= $id ?>"
                  data-confirmar="¿Restablecer acceso?"
                  data-mensaje="<?= e($nombreLector) ?> podrá volver a iniciar sesión."
                  data-boton="Restablecer">
                <input type="hidden" name="accion" value="activar">
                <button type="submit" class="gs-btn">Restablecer acceso</button>
            </form>
        <?php else: ?>
            <form method="POST" action="lector_gestionar.php?id=<?= $id ?>"
                  data-confirmar="¿Reactivar cuenta?"
                  data-mensaje="La cuenta de <?= e($nombreLector) ?> volverá a estar activa."
                  data-boton="Reactivar">
                <input type="hidden" name="accion" value="activar">
                <button type="submit" class="gs-btn">Reactivar cuenta</button>
            </form>
        <?php endif; ?>

        <form method="POST" action="lector_gestionar.php?id=<?= $id ?>"
              data-confirmar="¿Dar de baja esta cuenta?"
              data-mensaje="¿Confirmas que deseas desactivar esta cuenta? El lector no tiene préstamos ni pagos pendientes."
              data-boton="Dar de baja" data-peligro="1">
            <input type="hidden" name="accion" value="baja">
            <button type="submit" class="gs-btn gs-btn-peligro-borde" <?= ($pendiente || $lector['Estado'] === 'baja') ? 'disabled' : '' ?>>Dar de baja cuenta</button>
        </form>
    </div>
</div>

<?php
$ok = $_GET['ok'] ?? '';
if ($ok === 'bloquear') {
    modal_exito('Lector bloqueado', 'Se bloqueó el acceso de ' . $nombreLector . ' y se conservó su historial.', 'Volver a Gestionar lectores', 'lectores.php');
} elseif ($ok === 'baja') {
    modal_exito('Cuenta dada de baja', 'La cuenta está inactiva. No hay préstamos ni adeudos pendientes y su historial permanece disponible.', 'Volver a Gestionar lectores', 'lectores.php');
} elseif ($ok === 'activar') {
    modal_exito('Acceso restablecido', $nombreLector . ' ya puede volver a iniciar sesión.', 'Volver a Gestionar lectores', 'lectores.php');
}
?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
