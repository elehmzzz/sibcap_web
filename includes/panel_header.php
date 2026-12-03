<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

$rol    = $_SESSION['rol'];      // Lector, Empleado o Administrador
$nombre = $_SESSION['nombre'];

$titulo  = $titulo  ?? 'SIBCAP';
$seccion = $seccion ?? '';

// Devuelve "activo" si el botón corresponde a la sección actual
function activo($nombreSeccion, $seccion) {
    return $nombreSeccion === $seccion ? 'activo' : '';
}
?>
<!--   *********************   -->

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titulo) ?> - SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="../css/bootstrap.min.css" rel="stylesheet">

    <!-- archivo de estilos -->
    <link href="../css/estilos.css" rel="stylesheet">
    <link href="../css/acerca.css" rel="stylesheet">
    <!-- Íconos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="panel-body">

<!-- Barra superior -->
<div class="panel-topbar d-flex align-items-center px-4">
    <img src="../img/logo.png" alt="Logo SIBCAP" class="panel-logo me-3">
    <span class="panel-marca">SIBCAP</span>

    <span class="panel-sistema ms-5 d-none d-md-inline">Sistema de Biblioteca</span>

    <div class="ms-auto text-end">
        <div class="panel-rol"><?= htmlspecialchars(mb_strtoupper($rol)) ?></div>
        <div class="panel-usuario"><?= htmlspecialchars($nombre) ?></div>
    </div>
</div>

<div class="d-flex">

    <!-- Menú lateral -->
    <nav class="panel-sidebar p-3">
        <a href="panel.php" class="menu-item <?= activo('panel', $seccion) ?>"><i class="bi bi-grid"></i> Panel principal</a>
        <a href="<?= $rol === 'Lector' ? '../catalogo.php' : 'ejemplares.php' ?>" class="menu-item <?= activo('catalogo', $seccion) ?>"><i class="bi bi-book"></i> Catálogo</a>

        <?php if ($rol === 'Lector'): ?>
            <a href="mis_prestamos.php" class="menu-item <?= activo('mis_prestamos', $seccion) ?>"><i class="bi bi-journal-bookmark"></i> Mis préstamos</a>
        <?php else: ?>
            <a href="prestamos.php" class="menu-item <?= activo('prestamos', $seccion) ?>"><i class="bi bi-journal-arrow-down"></i> Préstamos</a>
            <a href="registrar_lector.php" class="menu-item <?= activo('registrar_lector', $seccion) ?>"><i class="bi bi-plus-lg"></i> Registrar lector</a>
        <?php endif; ?>

        <?php if ($rol === 'Administrador'): ?>
            <a href="gestion.php" class="menu-item <?= activo('gestion', $seccion) ?>"><i class="bi bi-gear"></i> Gestión</a>
        <?php endif; ?>

        <a href="perfil.php" class="menu-item <?= activo('perfil', $seccion) ?>"><i class="bi bi-person-fill"></i> Mi perfil</a>

        <a href="../logout.php" class="menu-item mt-4"><i class="bi bi-box-arrow-left"></i> Cerrar sesión</a>
    </nav>

    <!-- Contenido de cada página -->
    <main class="panel-contenido flex-grow-1 p-4">