<?php
require_once __DIR__ . '/config2/conexion.php';

session_start();


// Traer las secciones de "Acerca de" activas, en orden
$sqlAcerca = "SELECT * FROM acerca_de WHERE Activo = 1 ORDER BY Orden ASC";
$resAcerca = mysqli_query($conexion, $sqlAcerca);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP - Acerca de</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <main>

        <!-- SECCIÓN 1: TÍTULO DE LA PÁGINA -->
        <section class="seccion-clara py-5">
            <div class="container">
                <h2 class="display-5 fw-bold titulo">Acerca de</h2>
                <p class="fs-4 texto-secundario m-0">Conoce un poco más sobre SIBCAP.</p>
            </div>
        </section>

        <!-- SECCIÓN 2: CONTENIDO DESDE LA BASE -->
        <section class="py-5">
            <div class="container">
                <div class="row g-4">
                    <?php if ($resAcerca && mysqli_num_rows($resAcerca) > 0): ?>
                        <?php while ($acerca = mysqli_fetch_assoc($resAcerca)): ?>
                            <div class="col-12">
                                <div class="tarjeta-acerca p-4">
                                    <h3 class="fs-3 fw-bold titulo"><?= htmlspecialchars($acerca['Titulo']) ?></h3>
                                    <p class="fs-5 texto-secundario m-0"><?= nl2br(htmlspecialchars($acerca['Contenido'])) ?></p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p><em>Pronto agregaremos esta información.</em></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html>