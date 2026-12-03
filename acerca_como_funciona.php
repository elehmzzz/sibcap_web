<?php
session_start();

// Los pasos y los estados van en arreglos para no repetir el HTML de cada tarjeta
$pasos = [
    ['titulo' => 'Regístrate como lector',
     'texto'  => 'Crea tu cuenta con tus datos para que la biblioteca te identifique.'],
    ['titulo' => 'Ingresa con tu cuenta',
     'texto'  => 'Inicia sesión con tu usuario y tu contraseña.'],
    ['titulo' => 'Elige un libro para pedir prestado',
     'texto'  => 'Al pedirlo, el sistema genera la fecha máxima para devolverlo.'],
    ['titulo' => 'Regresa el libro a tiempo',
     'texto'  => 'Devuélvelo en la biblioteca antes de la fecha límite para que otros lectores puedan pedirlo.'],
    ['titulo' => 'Si te atrasas, se genera una multa',
     'texto'  => 'Después de los días de tolerancia se cobra una cantidad por cada día de retraso. Puedes consultarla en tu cuenta.'],
];

$estados = [
    ['clase' => 'estado-activo',   'nombre' => 'Activo',       'texto' => 'Tienes el libro y aún estás dentro del plazo.'],
    ['clase' => 'estado-devuelto', 'nombre' => 'Devuelto',     'texto' => 'Entregaste el libro a tiempo.'],
    ['clase' => 'estado-multa',    'nombre' => 'Con multa',    'texto' => 'Lo entregaste tarde y tienes una multa pendiente.'],
    ['clase' => 'estado-pagada',   'nombre' => 'Multa pagada', 'texto' => 'Ya pagaste la multa en la biblioteca.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¿Cómo funciona? | SIBCAP</title>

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

    <!-- Encabezado de la subpágina -->
    <section class="seccion-clara py-5">
        <div class="container contenedor-angosto">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="acerca_de.php">Acerca de</a></li>
                    <li class="breadcrumb-item active" aria-current="page">¿Cómo funciona?</li>
                </ol>
            </nav>
            <h1 class="titulo-subpagina">¿Cómo funciona?</h1>
            <p class="intro-subpagina">Los pasos para pedir un libro y devolverlo a tiempo.</p>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container contenedor-angosto py-5">
        <!-- Paso a paso -->
        <section class="mb-5">
            <h2 class="titulo-seccion-acerca mb-3">Paso a paso</h2>
            <ol class="lista-pasos">
                <?php foreach ($pasos as $i => $paso): ?>
                    <li class="tarjeta-paso">
                        <span class="numero-paso"><?= $i + 1 ?></span>
                        <div>
                            <h3><?= htmlspecialchars($paso['titulo']) ?></h3>
                            <p><?= htmlspecialchars($paso['texto']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <!-- Estados de un préstamo -->
        <section class="mb-5">
            <h2 class="titulo-seccion-acerca mb-2">Estados de un préstamo</h2>
            <p class="texto-acerca mb-3">En tu cuenta, cada préstamo aparece con uno de estos estados:</p>
            <div class="row g-3">
                <?php foreach ($estados as $estado): ?>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="tarjeta-estado">
                            <span class="etiqueta-estado <?= $estado['clase'] ?>"><?= htmlspecialchars($estado['nombre']) ?></span>
                            <p><?= htmlspecialchars($estado['texto']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <a href="acerca_de.php" class="btn btn-volver-acerca">← Volver a Acerca de</a>
    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html>