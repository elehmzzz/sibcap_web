<?php

session_start();

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuestra historia | SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
    <link href="css/acerca.css" rel="stylesheet">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- PRESENTACIÓN -->
    <section class="seccion-clara py-5">
        <div class="container contenedor-angosto d-flex flex-wrap align-items-center gap-4">
            <span class="que-es-icono">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                </svg>
            </span>
            <div class="flex-grow-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-2">
                        <li class="breadcrumb-item"><a href="index.php" class="texto-secundario">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="acerca_de.php" class="texto-secundario">Acerca de</a></li>
                        <li class="breadcrumb-item active titulo fw-semibold" aria-current="page">Nuestra historia</li>
                    </ol>
                </nav>
                <h1 class="display-5 fw-bold titulo mb-2">Nuestra historia</h1>
                <p class="fs-5 texto-secundario mb-0">
                    Cómo pasamos de anotar los préstamos en un cuaderno a un sistema digital.
                </p>
            </div>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="py-5">
        <div class="container contenedor-angosto">

            <!-- FOTO -->
            <!-- Cuando tengas la foto, borra este div y descomenta la línea <img> de abajo -->
            <div class="historia-foto d-flex flex-column align-items-center justify-content-center gap-2 mb-5">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="4" y="5" width="16" height="16" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>
                </svg>
                <span class="texto-secundario small">[Foto de la biblioteca o del cuaderno de registros]</span>
            </div>
            <!-- <img src="img/historia.jpg" alt="Cuaderno de registros de la biblioteca" class="historia-foto-real mb-5"> -->

            <!-- LÍNEA DEL TIEMPO -->
            <div class="d-flex flex-column gap-3 mb-5">

                <article class="tarjeta-info p-4">
                    <span class="etiqueta-historia d-inline-block mb-2">[Antes]</span>
                    <h3 class="h4 fw-bold titulo">El registro en cuaderno</h3>
                    <p class="fs-5 texto-secundario mb-0">
                        El lector elegía el libro y el bibliotecario anotaba en una libreta los datos del lector y del ejemplar.
                        Cuando el libro regresaba, se marcaba a mano como entregado en la misma libreta.
                    </p>
                </article>

                <article class="tarjeta-info p-4">
                    <span class="etiqueta-historia d-inline-block mb-2">[Ahora]</span>
                    <h3 class="h4 fw-bold titulo">Aparece el problema</h3>
                    <p class="fs-5 texto-secundario mb-0">
                        Con el registro manual era difícil saber qué libros estaban disponibles, cuáles se habían prestado y quién los tenía.
                        Esto provocaba extravío de ejemplares, retrasos en las devoluciones y pérdida de información.
                    </p>
                </article>

                <article class="tarjeta-info p-4">
                    <span class="etiqueta-historia d-inline-block mb-2">[Futuro]</span>
                    <h3 class="h4 fw-bold titulo">Nace SIBCAP</h3>
                    <p class="fs-5 texto-secundario mb-0">
                        Se diseña un sistema web para llevar el control de libros, lectores, préstamos, devoluciones y multas
                        en una sola base de datos, y así sustituir el cuaderno.
                    </p>
                </article>

                <article class="tarjeta-info p-4">
                    <span class="etiqueta-historia d-inline-block mb-2">Hoy</span>
                    <h3 class="h4 fw-bold titulo">La biblioteca en línea</h3>
                    <p class="fs-5 texto-secundario mb-0">
                        Los lectores consultan el catálogo y sus préstamos desde la página, y el bibliotecario registra
                        cada movimiento en el sistema.
                    </p>
                </article>

            </div>

            <!-- REGRESAR -->
            <a href="acerca_de.php" class="btn boton-borde fw-semibold">&larr; Volver a Acerca de</a>

        </div>
    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html>