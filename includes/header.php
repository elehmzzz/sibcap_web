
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
// Destinos permitidos de los temas: conservar las páginas ya existentes.
$enlacesAcerca = [
    'acerca_que_es.php' => '¿Qué es SIBCAP?',
    'acerca_historia.php' => 'Nuestra historia',
    'acerca_mision.php' => 'Misión, visión y valores',
    'acerca_como_funciona.php' => '¿Cómo funciona?',
    'acerca_reglas.php' => 'Reglas de préstamo',
];
$temasMenuAcerca = [];
try {
    require_once __DIR__ . '/../config2/conexion.php';
    $resultadoMenuAcerca = mysqli_query($conexion,
        'SELECT Titulo, Enlace FROM acerca_de WHERE Activo = 1 ORDER BY Orden');
    if ($resultadoMenuAcerca) {
        while ($temaMenuAcerca = mysqli_fetch_assoc($resultadoMenuAcerca)) {
            if (isset($enlacesAcerca[$temaMenuAcerca['Enlace']])) {
                $temasMenuAcerca[$temaMenuAcerca['Enlace']] = $temaMenuAcerca['Titulo'];
            }
        }
    }
} catch (Throwable $errorMenuAcerca) {
    error_log('SIBCAP: no se pudo consultar el menú Acerca de.');
}
// Mantener accesos útiles si el catálogo no está disponible.
if (!$temasMenuAcerca) $temasMenuAcerca = $enlacesAcerca;
?>

<!-- Cambiar la versión cuando se edita este CSS evita usar una copia antigua. -->
<link rel="stylesheet" href="css/menu_acerca.css?v=<?= filemtime(__DIR__ . '/../css/menu_acerca.css') ?>">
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
            <?php if ($archivo === 'acerca_de.php'): ?>
                <!-- Acerca de: clic o teclado; también permite pasar el cursor en computadora. -->
                <details class="menu-acerca">
                    <summary class="text-white <?= $activo ? 'enlace-activo' : '' ?>">Acerca de</summary>
                    <ul class="menu-acerca-lista">
                        <?php foreach ($temasMenuAcerca as $enlaceTema => $tituloTema): ?>
                            <li><a href="<?= htmlspecialchars($enlaceTema, ENT_QUOTES, 'UTF-8') ?>"
                                   <?= $pagina === $enlaceTema ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($tituloTema, ENT_QUOTES, 'UTF-8') ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php else: ?>
                <a href="<?= $archivo ?>"
                   class="text-white <?= $activo ? 'enlace-activo' : 'text-decoration-none' ?>"
                   <?= $activo ? 'aria-current="page"' : '' ?>><?= $texto ?></a>
            <?php endif; ?>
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
<script src="js/menu_acerca.js?v=<?= filemtime(__DIR__ . '/../js/menu_acerca.js') ?>" defer></script>
