<?php

session_start();

require_once __DIR__ . '/config2/conexion.php';

// Traer 5 libros disponibles, los más nuevos primero
$sqlLibros = "SELECT Titulo, Portada_URL FROM vista_libros WHERE Ejemplares_Disponibles > 0 ORDER BY Fecha_Adquisicion DESC LIMIT 5";
$resLibros = mysqli_query($conexion, $sqlLibros);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <!-- <link href="css/bootstrap.min.css" rel="stylesheet"> -->

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">

</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '../includes/header.php'; ?>


    <!-- CONTENIDO PRINCIPAL -->
    <main>
    <!-- SECCIÓN 1: PRESENTACIÓN -->
    <section id="inicio" class="seccion-clara py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h2 class="display-5 fw-bold titulo">Encuentra tu próximo libro</h2>
                    <p class="fs-4 texto-secundario">Consulta el catálogo, mira tus préstamos y ponte al día con tus libros.</p>
                </div>
                <div class="col-md-6 text-center">
                    <img src="./img/Imagen-biblioteca.png" alt="Librero con libros" class="img-fluid">
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 2: CATÁLOGO RÁPIDO -->
    <section id="catalogo" class="py-5">
        <div class="container">
            <h2 class="fw-bold titulo">Catálogo rápido</h2>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <p class="fs-5 texto-secundario m-0">Mira un poco de nuestros libros disponibles.</p>
                <a href="login.php" class="btn btn-light boton-claro">Ver catálogo completo</a>
            </div>

            <div class="marco-libros row p-3">
                <?php if ($resLibros && mysqli_num_rows($resLibros) > 0): ?>
                    <?php while ($libro = mysqli_fetch_assoc($resLibros)): ?>
                        <div class="col text-center">
                            <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                                class="img-fluid portada" alt="Portada">
                            <p class="texto-secundario mt-2"><?= htmlspecialchars($libro['Titulo']) ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p><em>No hay libros disponibles todavía.</em></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- SECCIÓN 3: SERVICIOS -->
    <section id="servicios" class="seccion-clara py-5">
        <div class="container">
            <h2 class="fw-bold titulo">Servicios</h2>
            <p class="fs-5 texto-secundario mb-4">Lo que puedes hacer en nuestra página web</p>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="tarjeta-servicio p-4 h-100">
                        <h3 class="fs-4 fw-bold titulo">Registro</h3>
                        <p class="fs-5 texto-secundario m-0">Si no tienes cuenta, regístrate como lector.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta-servicio p-4 h-100">
                        <h3 class="fs-4 fw-bold titulo">Catálogos</h3>
                        <p class="fs-5 texto-secundario m-0">Consulta los libros disponibles en la biblioteca y encuentra tu nueva lectura.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="tarjeta-servicio p-4 h-100">
                        <h3 class="fs-4 fw-bold titulo">Préstamos</h3>
                        <p class="fs-5 texto-secundario m-0">Consulta tus préstamos activos y vencidos, y revisa si tienes multas.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '../includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html> 