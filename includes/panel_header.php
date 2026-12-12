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

// Accesibilidad: se lee una vez por sesión (se cambia en Mi perfil > Accesibilidad)
// El lector la guarda en preferencia_accesibilidad; el personal en preferencia_accesibilidad_personal
if (!isset($_SESSION['accesibilidad']['oscuro'])) {
    require_once __DIR__ . '/../config2/conexion.php';
    if ($rol === 'Lector') {
        $sql = "SELECT Tamano_Texto, Alto_Contraste FROM preferencia_accesibilidad WHERE Id_Lector = ?";
    } else {
        $sql = "SELECT Tamano_Texto, Alto_Contraste FROM preferencia_accesibilidad_personal WHERE Id_Bibliotecario = ?";
    }
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['id']);
    mysqli_stmt_execute($stmt);
    $pref = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    // Si todavía no tiene fila, quedan los valores por defecto (normal y sin modo oscuro)
    $_SESSION['accesibilidad'] = [
        'grande' => $pref && $pref['Tamano_Texto'] === 'grande',
        'oscuro' => $pref && $pref['Alto_Contraste'] == 1,   // la columna Alto_Contraste guarda el modo oscuro
    ];
}
$clasesAccesibilidad = ($_SESSION['accesibilidad']['grande'] ? ' acc-grande' : '') . ($_SESSION['accesibilidad']['oscuro'] ? ' acc-oscuro' : '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titulo) ?> - SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->

    <!-- archivo de estilos -->
    <link href="../css/estilos.css" rel="stylesheet">
    <link href="../css/acerca.css" rel="stylesheet">
    <!-- Íconos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body class="panel-body<?= $clasesAccesibilidad ?>">

<!-- Barra superior header -->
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
        <?php if ($rol !== 'Lector'): ?>
            <a href="panel.php" class="menu-item <?= activo('panel', $seccion) ?>"><i class="bi bi-grid"></i> Panel principal</a>
        <?php endif; ?>

        <!-- El lector va al catálogo privado; el personal a ejemplares -->
        <a href="<?= $rol === 'Lector' ? 'catalogo_privado.php' : 'ejemplares.php' ?>" class="menu-item <?= activo('catalogo', $seccion) ?>"><i class="bi bi-book"></i> Catálogo</a>

        <?php if ($rol === 'Lector'): ?>
            <a href="mis_prestamos.php" class="menu-item <?= activo('mis_prestamos', $seccion) ?>"><i class="bi bi-journal-bookmark"></i> Mis préstamos</a>
        <?php else: ?>
            <a href="prestamos.php" class="menu-item <?= activo('prestamos', $seccion) ?>"><i class="bi bi-journal-arrow-down"></i> Préstamos</a>
            <a href="registrar_lector.php" class="menu-item <?= activo('registrar_lector', $seccion) ?>"><i class="bi bi-plus-lg"></i> Registrar lector</a>
        <?php endif; ?>

        <?php if ($rol === 'Administrador'): ?>
            <?php $pagina = basename($_SERVER['PHP_SELF']);   // página en la que estás ?>
            <!-- Gestión: al presionarlo se abre el submenú (ya sale abierto dentro de Gestión) -->
            <details class="menu-grupo" <?= $seccion === 'gestion' ? 'open' : '' ?>>
                <summary class="menu-item <?= activo('gestion', $seccion) ?>">
                    <i class="bi bi-gear"></i> Gestión <i class="bi bi-chevron-down menu-flecha"></i>
                </summary>
                <div class="submenu">
                    <a href="gestion.php" class="submenu-item <?= $pagina === 'gestion.php' ? 'activo' : '' ?>">
                        <i class="bi bi-grid-3x3-gap"></i> Panel de gestión
                    </a>
                    <a href="libros.php" class="submenu-item <?= in_array($pagina, ['libros.php', 'libro_registrar.php', 'libro_editar.php', 'autor_registrar.php', 'editorial_registrar.php', 'genero_registrar.php']) ? 'activo' : '' ?>">
                        <i class="bi bi-book"></i> Gestionar libros
                    </a>
                    <a href="ejemplares.php" class="submenu-item <?= in_array($pagina, ['ejemplares.php', 'ejemplar_registrar.php', 'ejemplares_libro.php', 'ejemplar_gestionar.php']) ? 'activo' : '' ?>">
                        <i class="bi bi-collection"></i> Gestionar ejemplares
                    </a>
                    <a href="personal.php" class="submenu-item <?= in_array($pagina, ['personal.php', 'personal_registrar.php', 'personal_gestionar.php']) ? 'activo' : '' ?>">
                        <i class="bi bi-people"></i> Gestionar personal
                    </a>
                    <a href="multas.php" class="submenu-item <?= $pagina === 'multas.php' ? 'activo' : '' ?>">
                        <i class="bi bi-cash-coin"></i> Tarifa de multas
                    </a>
                    <a href="lectores.php" class="submenu-item <?= in_array($pagina, ['lectores.php', 'lector_gestionar.php']) ? 'activo' : '' ?>">
                        <i class="bi bi-person-lines-fill"></i> Gestionar lectores
                    </a>
                </div>
            </details>
        <?php endif; ?>

        <a href="perfil.php" class="menu-item <?= activo('perfil', $seccion) ?>"><i class="bi bi-person-fill"></i> Mi perfil</a>

        <!-- Regresa a la parte pública SIN cerrar sesión (cerrar sesión está en Mi perfil > Opciones de cuenta) -->
        <a href="../index.php" class="menu-item mt-4"><i class="bi bi-house-door"></i> Salir al inicio</a>
    </nav>

    <!-- Contenido de cada página -->
    <main class="panel-contenido flex-grow-1 p-4">