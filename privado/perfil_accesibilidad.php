<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tamano = isset($_POST['texto_grande']) ? 'grande' : 'normal';
    $oscuro = isset($_POST['modo_oscuro']) ? 1 : 0;   // se guarda en la columna Alto_Contraste

    // El lector guarda en preferencia_accesibilidad; el personal en preferencia_accesibilidad_personal
    if ($_SESSION['rol'] === 'Lector') {
        $sql = "INSERT INTO preferencia_accesibilidad (Id_Lector, Tamano_Texto, Alto_Contraste) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE Tamano_Texto = VALUES(Tamano_Texto), Alto_Contraste = VALUES(Alto_Contraste)";
    } else {
        $sql = "INSERT INTO preferencia_accesibilidad_personal (Id_Bibliotecario, Tamano_Texto, Alto_Contraste) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE Tamano_Texto = VALUES(Tamano_Texto), Alto_Contraste = VALUES(Alto_Contraste)";
    }
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "isi", $id, $tamano, $oscuro);
    mysqli_stmt_execute($stmt);

    // panel_header.php aplica estas preferencias en todas las páginas
    $_SESSION['accesibilidad'] = ['grande' => $tamano === 'grande', 'oscuro' => $oscuro === 1];

    header('Location: perfil_accesibilidad.php?ok=1');
    exit;
}

$titulo  = 'Accesibilidad';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Accesibilidad</h1>

    <form method="POST" action="perfil_accesibilidad.php" class="gs-tarjeta py-4"
          data-confirmar="¿Aplicar ajustes?"
          data-mensaje="¿Confirmas aplicar los ajustes de accesibilidad a tu cuenta?">
        <label class="pf-ajuste">
            <span><b>Texto más grande</b><small>Aumenta el tamaño de letras y botones</small></span>
            <span class="form-check form-switch"><input type="checkbox" name="texto_grande" class="form-check-input" role="switch" <?= $_SESSION['accesibilidad']['grande'] ? 'checked' : '' ?>></span>
        </label>
        <label class="pf-ajuste">
            <span><b>Modo oscuro</b><small>Fondo oscuro que cansa menos la vista</small></span>
            <span class="form-check form-switch"><input type="checkbox" name="modo_oscuro" class="form-check-input" role="switch" <?= $_SESSION['accesibilidad']['oscuro'] ? 'checked' : '' ?>></span>
        </label>

        <div class="d-flex justify-content-between mt-4">
            <a href="perfil_opciones.php" class="gs-btn gs-btn-borde">Cancelar</a>
            <button type="submit" class="gs-btn gs-btn-ancho">Aplicar cambios</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Ajustes aplicados', 'Tus preferencias de accesibilidad se guardaron correctamente.', 'Volver a Mi perfil', 'perfil.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
