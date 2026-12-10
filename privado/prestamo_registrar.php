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

// Lectores activos: id => "Nombre Apellidos (usuario)"
$lectores = [];
$res = mysqli_query($conexion, "SELECT Id_Lector, CONCAT(TRIM(CONCAT(Nombres, ' ', Apellido_Paterno, ' ', IFNULL(Apellido_Materno, ''))), ' (', Nombre_Usuario, ')') AS Texto
                                FROM lector WHERE Estado = 'activo' ORDER BY Nombres, Apellido_Paterno");
while ($fila = mysqli_fetch_assoc($res)) {
    $lectores[$fila['Id_Lector']] = $fila['Texto'];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idLector   = (int) ($_POST['id_lector'] ?? 0);
    $idLibro    = (int) ($_POST['id_libro'] ?? 0);
    $idEjemplar = (int) ($_POST['id_ejemplar'] ?? 0);
    $idPersonal = (int) $_SESSION['id'];

    if (!isset($lectores[$idLector])) {
        $error = 'Elige un lector activo de la lista.';
    } elseif ($idLibro === 0 || $idEjemplar === 0) {
        $error = 'Selecciona el libro y el ejemplar disponible.';
    } else {
        // El ejemplar debe ser de ese libro
        $stmt = mysqli_prepare($conexion, "SELECT Id_Ejemplar FROM ejemplar WHERE Id_Ejemplar = ? AND Id_Libro = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idEjemplar, $idLibro);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0) {
            $error = 'El ejemplar no pertenece al libro seleccionado.';
        }
    }

    // Situación del lector: préstamos vencidos, multas sin pagar y si ya tiene este libro
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT IFNULL(SUM(Id_Estatus = 1 AND Vencido = 1), 0) AS vencidos,
                                                  IFNULL(SUM(Id_Estatus = 3), 0) AS multas,
                                                  IFNULL(SUM(Id_Estatus = 1 AND Id_Libro = ?), 0) AS mismo_libro
                                           FROM vista_prestamos WHERE Id_Lector = ?");
        mysqli_stmt_bind_param($stmt, "ii", $idLibro, $idLector);
        mysqli_stmt_execute($stmt);
        $situacion = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($situacion['vencidos'] > 0) {
            $error = 'El lector tiene un préstamo vencido. Debe devolverlo antes de llevarse otro libro.';
        } elseif ($situacion['multas'] > 0) {
            $error = 'El lector tiene una multa pendiente. Debe pagarla antes de llevarse otro libro.';
        } elseif ($situacion['mismo_libro'] > 0) {
            $error = 'El lector ya tiene prestado un ejemplar de este libro.';
        }
    }

    if ($error === '') {
        // El procedimiento revisa disponibilidad, estado del lector y máximo de libros
        try {
            $stmt = mysqli_prepare($conexion, "CALL sp_insert_prestamo(?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iii", $idPersonal, $idLector, $idEjemplar);
            $ok = mysqli_stmt_execute($stmt);
            if ($ok) {
                mysqli_stmt_get_result($stmt);
                while (mysqli_stmt_more_results($stmt)) {
                    mysqli_stmt_next_result($stmt);
                }
                mysqli_stmt_close($stmt);
                header('Location: prestamo_registrar.php?ok=1');
                exit;
            }
            $mensaje = mysqli_stmt_error($stmt);
        } catch (mysqli_sql_exception $ex) {
            $mensaje = $ex->getMessage();
        }

        // Mensajes del procedimiento en español con acentos
        if (strpos($mensaje, 'ejemplar no esta disponible') !== false) {
            $error = 'El ejemplar ya no está disponible.';
        } elseif (strpos($mensaje, 'lector no esta activo') !== false) {
            $error = 'El lector no está activo.';
        } elseif (strpos($mensaje, 'maximo de libros') !== false) {
            $error = 'El lector ya tiene el máximo de libros prestados.';
        } else {
            $error = 'No se pudo registrar el préstamo.';
        }
    }
}

// Libros que tienen al menos un ejemplar disponible
$libros = mysqli_query($conexion, "SELECT Id_Libro, Titulo FROM vista_libros WHERE Ejemplares_Disponibles > 0 ORDER BY Titulo");

// Ejemplares disponibles (se filtran por libro con JavaScript)
$ejemplares = mysqli_query($conexion, "SELECT Id_Ejemplar, Id_Libro, Folio FROM ejemplar WHERE Id_Estado = 1 ORDER BY Folio");

// Fecha de devolución: hoy + días de préstamo de la regla
$regla = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT Dias_Prestamo FROM regla_prestamo WHERE Id_Regla = 1"));
$fechaDevolucion = date('d/m/Y', strtotime('+' . (int) $regla['Dias_Prestamo'] . ' days'));

$titulo  = 'Registrar préstamo';
$seccion = 'prestamos';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('prestamos.php', 'Préstamos'); ?>
    <h1 class="gs-titulo">Registrar préstamo</h1>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="prestamo_registrar.php" class="pr-form" data-validar novalidate
          data-confirmar="¿Registrar préstamo?"
          data-mensaje="¿Confirmas prestar el ejemplar {id_ejemplar} de {id_libro} a {id_lector}?">

        <div class="pr-rejilla">
            <div class="mb-5">
                <label for="id_lector" class="gs-etiqueta">Lector</label>
                <select name="id_lector" id="id_lector" class="pr-campo" data-buscar="Buscar lector por nombre..." required>
                    <option value="">Seleccionar lector</option>
                    <?php foreach ($lectores as $id => $texto): ?>
                        <option value="<?= $id ?>" <?= (int) ($_POST['id_lector'] ?? 0) === (int) $id ? 'selected' : '' ?>><?= e($texto) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="pr-ayuda">
                    <span>¿No encuentras al lector?</span>
                    <a href="registrar_lector.php" class="pr-btn-claro">+ Registrar lector</a>
                </div>
            </div>

            <div class="mb-5">
                <label for="id_libro" class="gs-etiqueta">Libro</label>
                <select name="id_libro" id="id_libro" class="pr-campo" data-buscar="Buscar libro por título..." required>
                    <option value="">Seleccionar libro</option>
                    <?php while ($l = mysqli_fetch_assoc($libros)): ?>
                        <option value="<?= $l['Id_Libro'] ?>" <?= (int) ($_POST['id_libro'] ?? 0) === (int) $l['Id_Libro'] ? 'selected' : '' ?>><?= e($l['Titulo']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label for="id_ejemplar" class="gs-etiqueta">Ejemplar disponible</label>
                <select name="id_ejemplar" id="id_ejemplar" class="pr-campo" required>
                    <option value="">Seleccionar ejemplar</option>
                    <?php while ($ej = mysqli_fetch_assoc($ejemplares)): ?>
                        <option value="<?= $ej['Id_Ejemplar'] ?>" data-libro="<?= $ej['Id_Libro'] ?>" <?= (int) ($_POST['id_ejemplar'] ?? 0) === (int) $ej['Id_Ejemplar'] ? 'selected' : '' ?>><?= e($ej['Folio']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div>
                <label for="fecha" class="gs-etiqueta">Fecha de devolución</label>
                <input type="text" id="fecha" class="pr-campo" value="<?= $fechaDevolucion ?>" readonly>
                <p class="pr-nota">Calculada automáticamente</p>
            </div>
        </div>

        <div class="text-end mt-auto pt-5">
            <button type="submit" class="gs-btn gs-btn-ancho">+ Registrar préstamo</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Préstamo registrado', 'El préstamo se registró correctamente. El ejemplar ahora está no disponible.', 'Volver a Préstamos', 'prestamos.php');
} ?>

<script>
// Muestra solo los ejemplares del libro elegido
(function () {
    var libro = document.getElementById('id_libro');
    var ejemplar = document.getElementById('id_ejemplar');
    function filtrar() {
        for (var i = 1; i < ejemplar.options.length; i++) {
            var op = ejemplar.options[i];
            var visible = (op.dataset.libro === libro.value);
            op.hidden = !visible;
            op.disabled = !visible;
            if (!visible && op.selected) ejemplar.value = '';
        }
    }
    libro.addEventListener('change', filtrar);
    filtrar();
})();
</script>
<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
