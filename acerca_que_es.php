<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

// Tarjetas de "¿Qué hace SIBCAP?"
$sql = "SELECT Titulo, Descripcion, Icono
        FROM que_es_sibcap
        WHERE Activo = 1
        ORDER BY Orden";
$resFunciones = mysqli_query($conexion, $sql);

// Guardar las filas en un arreglo (si la consulta falla, queda vacío)
$funciones = [];
if ($resFunciones) {
    while ($fila = mysqli_fetch_assoc($resFunciones)) {
        $funciones[] = $fila;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¿Qué es SIBCAP? | SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <link href="css/bootstrap.min.css" rel="stylesheet"> -->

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
                    <circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>
                </svg>
            </span>
            <div class="flex-grow-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-2">
                        <li class="breadcrumb-item"><a href="index.php" class="texto-secundario">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="acerca_de.php" class="texto-secundario">Acerca de</a></li>
                        <li class="breadcrumb-item active titulo fw-semibold" aria-current="page">¿Qué es SIBCAP?</li>
                    </ol>
                </nav>
                <h1 class="display-5 fw-bold titulo mb-2">¿Qué es SIBCAP?</h1>
                <p class="fs-5 texto-secundario mb-0">
                    Un sistema de gestión de préstamos de libros para bibliotecas escolares pequeñas que todavía trabajan con registros manuales.
                </p>
            </div>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="py-5">
        <div class="container contenedor-angosto">

            <p class="fs-5 texto-secundario mb-5">
                SIBCAP sustituye el registro en cuaderno por un proceso automatizado que reduce errores,
                permite conocer en todo momento la disponibilidad de los ejemplares y mantiene un control
                claro de los préstamos, las devoluciones y las multas.
            </p>

            <!-- ¿QUÉ HACE SIBCAP? (desde la base) -->
            <section class="mb-5">
                <h2 class="fw-bold titulo mb-3">¿Qué hace SIBCAP?</h2>

                <?php if (!empty($funciones)): ?>
                    <div class="row g-3">
                        <?php foreach ($funciones as $funcion): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="tarjeta-info h-100 p-4">
                                    <div class="acerca-icono mb-3">
                                        <img src="img/iconos/<?= htmlspecialchars($funcion['Icono']) ?>" width="24" height="24" alt="">
                                    </div>
                                    <h3 class="h5 fw-bold titulo"><?= htmlspecialchars($funcion['Titulo']) ?></h3>
                                    <p class="texto-secundario mb-0"><?= htmlspecialchars($funcion['Descripcion']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="texto-secundario"><em>Por ahora no hay información disponible.</em></p>
                <?php endif; ?>
            </section>

            <!-- ¿POR QUÉ SIBCAP? -->
            <section class="mb-5">
                <h2 class="fw-bold titulo mb-2">¿Por qué SIBCAP?</h2>
                <p class="fs-5 texto-secundario mb-3">
                    Sin un registro adecuado es difícil saber qué libros hay, cuáles están prestados y quién los tiene.
                </p>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="tarjeta-info h-100 p-4">
                            <h3 class="h5 fw-bold titulo-antes mb-3">Antes: con el cuaderno</h3>
                            <ul class="list-unstyled lista-iconos titulo mb-0">
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8A4B2A" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>No se sabe con certeza qué libros están disponibles.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8A4B2A" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>Se pierden ejemplares sin saber quién los tenía.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8A4B2A" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>Los retrasos en las devoluciones no se controlan.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#8A4B2A" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>La información del cuaderno se puede perder.</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="tarjeta-ahora h-100 p-4">
                            <h3 class="h5 fw-bold mb-3">Ahora: con SIBCAP</h3>
                            <ul class="list-unstyled lista-iconos mb-0">
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>La disponibilidad se consulta en tiempo real.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Cada préstamo queda registrado con su lector.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>La fecha límite y las multas se calculan solas.</li>
                                <li><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Toda la información está en una sola base de datos.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ¿PARA QUIÉN ES? -->
            <section class="mb-5">
                <h2 class="fw-bold titulo mb-3">¿Para quién es?</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="tarjeta-info h-100 p-4">
                            <div class="acerca-icono mb-3">
                                <img src="img/iconos/lectores.svg" width="24" height="24" alt="">
                            </div>
                            <h3 class="h5 fw-bold titulo">Lectores</h3>
                            <p class="texto-secundario mb-0">Consultan el catálogo, revisan sus préstamos y saben si tienen multas.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="tarjeta-info h-100 p-4">
                            <div class="acerca-icono mb-3">
                                <img src="img/iconos/catalogo.svg" width="24" height="24" alt="">
                            </div>
                            <h3 class="h5 fw-bold titulo">Bibliotecario</h3>
                            <p class="texto-secundario mb-0">Administra los libros y los lectores, y registra préstamos y devoluciones.</p>
                        </div>
                    </div>
                </div>
            </section>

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