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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dias         = trim($_POST['dias'] ?? '');
    $tolerancia   = trim($_POST['tolerancia'] ?? '');
    $penalizacion = trim($_POST['penalizacion'] ?? '');

    if (!ctype_digit($dias) || $dias < 1 || $dias > 120) {
        $error = 'El tiempo de préstamo debe ser de 1 a 120 días.';
    } elseif (!ctype_digit($tolerancia) || $tolerancia > 60) {
        $error = 'Los días de tolerancia deben ser de 0 a 60.';
    } elseif ((int) $tolerancia > (int) $dias) {
        $error = 'Los días de tolerancia no pueden ser más que los días de préstamo.';
    } elseif (!preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?$/', $penalizacion)) {
        $error = 'La multa por día debe ser una cantidad de 0 a 9999 con máximo 2 decimales.';
    }

    if ($error === '') {
        $dias         = (int) $dias;
        $tolerancia   = (int) $tolerancia;
        $penalizacion = round((float) $penalizacion, 2);

        // Solo hay una regla (Id_Regla = 1); la usan la web y la app
        $stmt = mysqli_prepare($conexion, "UPDATE regla_prestamo SET Dias_Prestamo = ?, Dias_Tolerancia = ?, Penalizacion = ? WHERE Id_Regla = 1");
        mysqli_stmt_bind_param($stmt, "iid", $dias, $tolerancia, $penalizacion);
        mysqli_stmt_execute($stmt);

        header('Location: multas.php?ok=1');
        exit;
    }
}

$regla = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT Dias_Prestamo, Dias_Tolerancia, Penalizacion FROM regla_prestamo WHERE Id_Regla = 1"));

$titulo  = 'Configuración de multas';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('gestion.php', 'Gestión'); ?>
    <h1 class="gs-titulo">Configuración de multas</h1>
    <p class="gs-texto">Define cuándo inicia la multa y cuánto se cobra por día de retraso.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="multas.php" class="gs-tarjeta" data-validar novalidate
          data-confirmar="¿Guardar configuración?"
          data-mensaje="¿Confirmas guardar {dias} días de préstamo, ${penalizacion} por día de retraso y {tolerancia} días de tolerancia?">
        <h2 class="gs-tarjeta-titulo" style="font-size:20px; margin-bottom:28px">Administración de multas</h2>

        <div class="gs-rejilla-3 mb-5">
            <div>
                <label for="dias" class="gs-etiqueta" style="margin-bottom:16px">Tiempo de préstamo (días)</label>
                <input type="number" name="dias" id="dias" class="gs-campo" style="font-size:17px" min="1" max="120" step="1"
                       value="<?= e($_POST['dias'] ?? $regla['Dias_Prestamo']) ?>" required>
            </div>
            <div>
                <label for="tolerancia" class="gs-etiqueta" style="margin-bottom:16px">Días de tolerancia</label>
                <input type="number" name="tolerancia" id="tolerancia" class="gs-campo" style="font-size:17px" min="0" max="60" step="1" data-menor-igual="dias" data-msg-menor="No puede ser mayor que los días de préstamo."
                       value="<?= e($_POST['tolerancia'] ?? $regla['Dias_Tolerancia']) ?>" required>
            </div>
            <div>
                <label for="penalizacion" class="gs-etiqueta" style="margin-bottom:16px">Multa por día de retraso</label>
                <div class="gs-campo-dinero">
                    <span>$</span>
                    <input type="number" name="penalizacion" id="penalizacion" step="0.01" min="0" max="9999"
                           value="<?= e($_POST['penalizacion'] ?? number_format($regla['Penalizacion'], 2, '.', '')) ?>" required>
                    <span>MXN</span>
                </div>
            </div>
        </div>

        <div class="text-end">
            <button type="submit" class="gs-btn gs-btn-ancho" style="min-width:225px">Guardar configuración</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Configuración actualizada', 'Se guardaron los días de préstamo y la tarifa de multas correctamente.', 'Volver a Gestión', 'gestion.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
