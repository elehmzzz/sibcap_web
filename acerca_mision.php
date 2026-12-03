<?php
session_start();

// Los valores van en un arreglo para no repetir el HTML de cada renglón
$valores = [
    ['titulo' => 'Responsabilidad',
     'texto'  => 'Devolver los libros a tiempo y en buen estado. Cada préstamo es un compromiso con la biblioteca y con el siguiente lector que espera ese libro.'],
    ['titulo' => 'Respeto',
     'texto'  => 'Tratar con cuidado a las personas, los espacios y las reglas de la biblioteca, para que sea un lugar cómodo para todos.'],
    ['titulo' => 'Cuidado del acervo',
     'texto'  => 'Proteger los libros para que duren muchos años: no rayarlos, no doblarlos y reportar cualquier daño al devolverlos.'],
    ['titulo' => 'Organización',
     'texto'  => 'Mantener la información en orden y al día, para saber en todo momento qué libros están disponibles.'],
    ['titulo' => 'Acceso para todos',
     'texto'  => 'Que cualquier persona pueda consultar el catálogo y que los lectores registrados puedan pedir libros en igualdad de condiciones.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Misión, visión y valores | SIBCAP</title>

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
                    <li class="breadcrumb-item active" aria-current="page">Misión, visión y valores</li>
                </ol>
            </nav>
            <h1 class="titulo-subpagina">Misión, visión y valores</h1>
            <p class="intro-subpagina">Para qué existe la biblioteca, hacia dónde va y qué valores la guían.</p>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container contenedor-angosto py-5">
        <!-- Misión y visión -->
        <section class="d-flex flex-column gap-3 mb-5">
            <article class="tarjeta-mv tarjeta-mision">
                <span class="icono-mv">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="5"></circle><circle cx="12" cy="12" r="1"></circle>
                    </svg>
                </span>
                <div>
                    <h2>Misión</h2>
                    <p>Facilitar el acceso a los libros de la biblioteca mediante un registro ordenado de préstamos y devoluciones, para que cada lector encuentre lo que busca y cada ejemplar regrese a su lugar. Buscamos que el bibliotecario dedique menos tiempo a anotar y más tiempo a atender a los lectores.</p>
                </div>
            </article>

            <article class="tarjeta-mv tarjeta-vision">
                <span class="icono-mv">
                    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path>
                    </svg>
                </span>
                <div>
                    <h2>Visión</h2>
                    <p>Ser una biblioteca escolar que lleva el control completo de su acervo sin registros en papel, con información siempre actualizada sobre qué libros hay, quién los tiene y cuándo regresan.</p>
                </div>
            </article>
        </section>

        <!-- Valores -->
        <section class="mb-5">
            <h2 class="titulo-seccion-acerca mb-3">Valores</h2>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($valores as $i => $valor): ?>
                    <article class="tarjeta-valor">
                        <span class="numero-valor"><?= $i + 1 ?></span>
                        <div>
                            <h3><?= htmlspecialchars($valor['titulo']) ?></h3>
                            <p><?= htmlspecialchars($valor['texto']) ?></p>
                        </div>
                    </article>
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