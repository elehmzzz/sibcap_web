<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

// Temas activos, en el orden de la columna Orden
$sql = "SELECT Id_Acerca, Titulo, Resumen, Icono, Enlace
        FROM acerca_de
        WHERE Activo = 1
        ORDER BY Orden";
$resultado = mysqli_query($conexion, $sql);

// Guardar todas las filas en un arreglo (si la consulta falla, queda vacío)
$temas = [];
if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $temas[] = $fila;
    }
}

// El primero es la tarjeta grande, el resto las normales
$destacado = $temas[0] ?? null;
$demas     = array_slice($temas, 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acerca de | SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <link href="css/bootstrap.min.css" rel="stylesheet"> -->

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- PRESENTACIÓN -->
    <section class="seccion-clara py-5">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-3">
                    <li class="breadcrumb-item"><a href="index.php" class="texto-secundario text-decoration-none">Inicio</a></li>
                    <li class="breadcrumb-item active titulo fw-semibold" aria-current="page">Acerca de</li>
                </ol>
            </nav>
            <h1 class="display-4 fw-bold titulo">Acerca de</h1>
            <p class="fs-5 texto-secundario mb-0">
                Conoce qué es SIBCAP, cómo nació y cómo funciona la biblioteca.<br>
                Elige un tema para leer más.
            </p>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="py-5">
        <div class="container">

            <?php if ($destacado === null): ?>
                <p class="texto-secundario"><em>Por ahora no hay información disponible.</em></p>
            <?php else: ?>

            <div class="row g-4">

                <!-- Tarjeta destacada -->
                <div class="col-lg-5">
                    <div class="acerca-destacada h-100 d-flex flex-column justify-content-end p-4 p-lg-5">
                        <div class="acerca-icono acerca-icono-grande mb-3">
                            <img src="img/iconos/<?= htmlspecialchars($destacado['Icono']) ?>" width="32" height="32" alt="">
                        </div>
                        <h2 class="fw-bold mb-3"><?= htmlspecialchars($destacado['Titulo']) ?></h2>
                        <p class="fs-5 mb-4"><?= htmlspecialchars($destacado['Resumen']) ?></p>
                        <a href="<?= htmlspecialchars($destacado['Enlace']) ?>" class="btn btn-light boton-claro fw-semibold align-self-start">
                            Empieza aquí &rarr;
                        </a>
                    </div>
                </div>

                <!-- Las demás tarjetas blancas -->
                <div class="col-lg-7">
                    <div class="row g-4 h-100">
                        <?php foreach ($demas as $tema): ?>
                            <div class="col-md-6">
                                <div class="tarjeta-acerca position-relative h-100 p-4">
                                    <div class="acerca-icono mb-3">
                                        <img src="img/iconos/<?= htmlspecialchars($tema['Icono']) ?>" width="24" height="24" alt="">
                                    </div>
                                    <h3 class="h5 fw-bold titulo"><?= htmlspecialchars($tema['Titulo']) ?></h3>
                                    <p><?= htmlspecialchars($tema['Resumen']) ?></p>
                                    <a href="<?= htmlspecialchars($tema['Enlace']) ?>" class="enlace-verde fw-semibold stretched-link">
                                        Ver más &rarr;
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php endif; ?>

            <!-- ¿Tienes dudas? -->
            <div class="acerca-dudas d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-4 mt-4">
                <p class="mb-0 texto-secundario">
                    <strong class="titulo">¿Tienes dudas?</strong> Revisa la sección de preguntas frecuentes.
                </p>
                <a href="preguntas_frecuentes.php" class="btn boton-borde fw-semibold">Preguntas frecuentes &rarr;</a>
            </div>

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