
<header class="encabezado d-flex flex-wrap justify-content-between align-items-center px-4 py-3">
    <h1 class="text-white fs-2 m-0">
        <img src="img/logo.png" alt="Logo SIBCAP" width="38" height="38"> SIBCAP
    </h1>
    <nav class="d-flex flex-wrap align-items-center gap-4">
        <a href="index.php" class="text-white text-decoration-none">Inicio</a>
        <a href="catalogo.php" class="text-white text-decoration-none">Catálogo</a>
        <a href="acerca_de.php" class="text-white text-decoration-none">Acerca de</a>
        <a href="contacto.php" class="text-white text-decoration-none">Contacto</a>
        <?php if(isset($_SESSION['rol'])): ?>
            <a href="./privado/panel.php" class="text-white text-decoration-none">Panel</a>
            <a href="logout.php" class="btn btn-light boton-claro">Cerrar sesión</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-light boton-claro">Iniciar sesión</a>
            <a href="registro.php" class="btn btn-light boton-claro">Regístrate</a>
        <?php endif;?>
    </nav>
</header>    