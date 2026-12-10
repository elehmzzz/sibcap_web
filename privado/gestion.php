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

$titulo  = 'Gestión de biblioteca';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Gestión de biblioteca</h1>
    <p class="gs-texto">Administra libros, ejemplares, personal, multas y lectores de la biblioteca.</p>

    <h2 class="gs-seccion">Panel de administración</h2>

    <div class="gs-menu">
        <div class="gs-menu-tarjeta">
            <h3>Gestionar libros</h3>
            <a href="libros.php" class="gs-btn">Abrir gestión</a>
        </div>
        <div class="gs-menu-tarjeta">
            <h3>Gestionar ejemplares</h3>
            <a href="ejemplares.php" class="gs-btn">Abrir gestión</a>
        </div>
        <div class="gs-menu-tarjeta">
            <h3>Gestionar personal</h3>
            <a href="personal.php" class="gs-btn">Abrir gestión</a>
        </div>
        <div class="gs-menu-tarjeta">
            <h3>tarifa de multas</h3>
            <a href="multas.php" class="gs-btn">Abrir gestión</a>
        </div>
        <div class="gs-menu-tarjeta">
            <h3>Gestionar lectores</h3>
            <a href="lectores.php" class="gs-btn">Abrir gestión</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
