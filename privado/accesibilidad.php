<?php
session_start();

if (!isset($_SESSION['id'], $_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SESSION['rol'] !== 'Lector') {
    http_response_code(403);
    exit('Esta pantalla corresponde a una cuenta de lector.');
}

$titulo = 'Accesibilidad';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>

<h1 class="panel-titulo">Accesibilidad</h1>
<p class="text-secondary">Opciones de visualización de tu cuenta.</p>

<section class="panel-blanco p-4" aria-labelledby="estado-accesibilidad">
    <div class="alert alert-warning" role="status">
        <h2 class="h5" id="estado-accesibilidad">Función en desarrollo</h2>
        <p class="mb-0">Las opciones de accesibilidad todavía no están disponibles.</p>
    </div>

    <fieldset disabled aria-describedby="estado-accesibilidad">
        <legend class="h6 mb-3">Opciones no disponibles</legend>
        <div class="border rounded p-3 mb-3 d-flex justify-content-between align-items-center gap-3">
            <label for="texto-botones-grandes" class="mb-0">
                <strong>Texto y botones grandes</strong>
                <span class="d-block text-secondary">Aumentará ambos a un tamaño predeterminado.</span>
            </label>
            <input class="form-check-input flex-shrink-0" type="checkbox" id="texto-botones-grandes">
        </div>
        <div class="border rounded p-3 d-flex justify-content-between align-items-center gap-3">
            <label for="alto-contraste" class="mb-0">
                <strong>Alto contraste</strong>
                <span class="d-block text-secondary">Mejorará la distinción entre el texto y el fondo.</span>
            </label>
            <input class="form-check-input flex-shrink-0" type="checkbox" id="alto-contraste">
        </div>
    </fieldset>
</section>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
