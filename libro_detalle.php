<?php
session_start();
require_once __DIR__ . '/config2/conexion.php';

$idLibro = (int) ($_GET['id'] ?? 0);

$sql = "SELECT Id_Libro, Titulo, Autor, Nombre_Categoria, ISBN, Sinopsis, Ejemplares_Total, Ejemplares_Disponibles, Portada_URL
        FROM vista_libros
        WHERE Id_Libro = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $idLibro);
mysqli_stmt_execute($stmt);
$libro = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIBCAP - Detalles del libro</title>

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
    <main class="container py-5">
        <h2 class="fw-bold titulo">Detalles del libro</h2>
        <p class="texto-secundario mb-4">Consulta la disponibilidad del libro.</p>

        <?php if ($libro): ?>
            <div class="marco-catalogo p-4 mb-4">
                <div class="row g-4">
                    <div class="col-md-4 col-lg-3">
                        <?php if (!empty($libro['Portada_URL'])): ?>
                            <!-- Si la imagen no carga, se oculta y aparece el recuadro con el título -->
                            <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                                alt="Portada de <?= htmlspecialchars($libro['Titulo']) ?>"
                                class="img-fluid rounded shadow-sm w-100"
                                onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                        <?php endif; ?>

                        <div class="libro-sin-portada rounded w-100 d-flex align-items-center justify-content-center text-center p-3 <?= !empty($libro['Portada_URL']) ? 'd-none' : '' ?>"
                            style="aspect-ratio: 2 / 3;">
                            <?= htmlspecialchars($libro['Titulo']) ?>
                        </div>
                    </div>
                    <div class="col-md-9">
                        <h3 class="fw-bold titulo"><?= htmlspecialchars($libro['Titulo']) ?></h3>
                        <p class="mb-1"><strong>Autor:</strong> <?= htmlspecialchars($libro['Autor'] ?? '') ?></p>
                        <p class="mb-1"><strong>Género:</strong> <?= htmlspecialchars($libro['Nombre_Categoria'] ?? '') ?></p>
                        <p class="mb-1"><strong>ISBN:</strong> <?= htmlspecialchars($libro['ISBN'] ?? '') ?></p>
                        <p class="mb-3"><strong>Disponibles:</strong> <?= (int) $libro['Ejemplares_Disponibles'] ?> de <?= (int) $libro['Ejemplares_Total'] ?></p>
                        <p><?= nl2br(htmlspecialchars($libro['Sinopsis'] ?? '')) ?></p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="marco-catalogo p-4 text-center py-5 mb-4">
                <p class="fw-bold fs-5 mb-1">Libro no encontrado</p>
                <p class="texto-secundario">No existe un libro con ese número.</p>
            </div>
        <?php endif; ?>

        <div class="text-end">
            <a href="catalogo.php" class="btn boton-verde fw-bold px-5 py-2">Volver al catálogo</a>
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