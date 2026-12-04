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
    $id_libro = (int) ($_POST['id_libro'] ?? 0);
    $codigo   = strtoupper(trim($_POST['codigo'] ?? ''));

    // El libro debe existir
    $stmt = mysqli_prepare($conexion, "SELECT Id_Libro FROM libro WHERE Id_Libro = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_libro);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) === 0) {
        $error = 'Selecciona el libro al que pertenece el ejemplar.';
    } elseif ($codigo === '' || strlen($codigo) < 3 || strlen($codigo) > 45 || !preg_match('/^[A-Z0-9]+(-[A-Z0-9]+)*$/', $codigo)) {
        $error = 'El código debe tener de 3 a 45 caracteres: letras, números y guiones entre ellos (ej. LIB005-0003).';
    } else {
        // El código debe ser único
        $stmt = mysqli_prepare($conexion, "SELECT Id_Ejemplar FROM ejemplar WHERE Folio = ?");
        mysqli_stmt_bind_param($stmt, "s", $codigo);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ya existe un ejemplar con el código ' . $codigo . '.';
        }
    }

    if ($error === '') {
        // Se registra como disponible (Id_Estado = 1)
        $stmt = mysqli_prepare($conexion, "INSERT INTO ejemplar (Id_Libro, Folio, Id_Estado) VALUES (?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "is", $id_libro, $codigo);
        mysqli_stmt_execute($stmt);

        header('Location: ejemplar_registrar.php?ok=' . urlencode($codigo) . '&libro=' . $id_libro);
        exit;
    }
}

// Libros con su siguiente código sugerido
$libros = [];
$res = mysqli_query($conexion, "SELECT Id_Libro, Titulo FROM libro ORDER BY Titulo");
while ($fila = mysqli_fetch_assoc($res)) {
    $fila['Sugerido'] = siguiente_folio($conexion, $fila['Id_Libro']);
    $libros[] = $fila;
}

$elegido = (int) ($_POST['id_libro'] ?? ($_GET['libro'] ?? ($libros[0]['Id_Libro'] ?? 0)));
$codigoInicial = $_POST['codigo'] ?? '';
foreach ($libros as $l) {
    if ((int) $l['Id_Libro'] === $elegido && $codigoInicial === '') {
        $codigoInicial = $l['Sugerido'];
    }
}

$titulo  = 'Registrar ejemplar';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Registrar ejemplar</h1>
    <p class="gs-texto">Agrega una copia física de un libro existente.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="ejemplar_registrar.php" class="gs-tarjeta" data-validar novalidate
          data-confirmar="¿Registrar ejemplar?"
          data-mensaje="¿Estás seguro de guardar el ejemplar {codigo} de {id_libro}?">
        <div class="row g-4">
            <div class="col-md-6">
                <label for="id_libro" class="gs-etiqueta">Libro</label>
                <select name="id_libro" id="id_libro" class="gs-campo" required>
                    <?php foreach ($libros as $l): ?>
                        <option value="<?= $l['Id_Libro'] ?>" data-sugerido="<?= e($l['Sugerido']) ?>" <?= $elegido === (int) $l['Id_Libro'] ? 'selected' : '' ?>><?= e($l['Titulo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="codigo" class="gs-etiqueta">Código del ejemplar</label>
                <input type="text" name="codigo" id="codigo" class="gs-campo" minlength="3" maxlength="45" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+)*" data-mayusculas data-msg="Usa letras, números y guiones entre ellos (ej. LIB005-0003)." value="<?= e($codigoInicial) ?>" required>
                <p class="gs-nota mt-3">El código debe ser único para identificar esta copia.</p>
            </div>
        </div>

        <div class="gs-aviso gs-aviso-gris mt-4 mb-4">El ejemplar nuevo se registrará como disponible.</div>

        <div class="text-end">
            <button type="submit" class="gs-btn gs-btn-ancho">Registrar ejemplar</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Registro exitoso', 'El ejemplar ' . $_GET['ok'] . ' se registró correctamente y está disponible.', 'Volver a Gestionar ejemplares', 'ejemplares.php');
} ?>

<script src="../js/gestion.js"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
