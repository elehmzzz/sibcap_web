
<?php
// Nombre del archivo que se está viendo (ej. "acerca_reglas.php")
$pagina = basename($_SERVER['PHP_SELF']);

$menu = [
    'index.php'                => 'Inicio',
    'catalogo.php'             => 'Catálogo',
    'acerca_de.php'            => 'Acerca de',
    'preguntas_frec.php' => 'Ayuda',
    'contacto.php'             => 'Contacto',
];
?>

<header class="encabezado d-flex flex-wrap justify-content-between align-items-center px-4 py-3">
    <a href="index.php" class="marca text-white text-decoration-none fs-2 fw-bold d-flex align-items-center gap-2">
        <img src="img/logo.png" alt="" width="38" height="38"> SIBCAP
    </a>
    <nav class="d-flex flex-wrap align-items-center gap-4" aria-label="Menú principal">
        <?php foreach ($menu as $archivo => $texto): ?>
            <?php
            // "Acerca de" también queda activo en sus subpáginas (acerca_*.php)
            $activo = ($pagina === $archivo)
                   || ($archivo === 'acerca_de.php' && strpos($pagina, 'acerca_') === 0);
            ?>
            <a href="<?= $archivo ?>"
               class="text-white <?= $activo ? 'enlace-activo' : 'text-decoration-none' ?>"
               <?= $activo ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
        <?php endforeach; ?>

        <?php if (isset($_SESSION['rol'])): ?>
            <a href="privado/panel.php" class="text-white text-decoration-none">Ir al panel</a>
            <a href="logout.php" class="btn btn-light boton-claro">Cerrar sesión</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-light boton-claro">Iniciar sesión</a>
            <a href="registro.php" class="btn btn-light boton-claro">Regístrate</a>
        <?php endif; ?>
    </nav>
</header> 