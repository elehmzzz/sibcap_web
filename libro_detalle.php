<?php
session_start();
require_once __DIR__ . '/config2/conexion.php';

// Id del libro que llega desde catalogo.php (?id=5)
$id = (int) ($_GET['id'] ?? 0);

// Si no llegó un id válido, regresamos al catálogo
if ($id <= 0) {
    header('Location: catalogo.php');
    exit;
}

// Buscamos ese libro en la vista
$sql = "SELECT Titulo, Autor, Nombre_Categoria, Ejemplares_Disponibles, ISBN, Sinopsis, Portada_URL
        FROM vista_libros
        WHERE Id_Libro = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$libro = mysqli_fetch_assoc($resultado);   // null si no existe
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
        <h2 class="fw-bold titulo mb-4">Detalles del libro</h2>

        <?php if ($libro): ?>
            <div class="detalle-libro p-4">
                <div class="row g-4">

                    <!-- PORTADA -->
                    <div class="col-md-4 col-lg-3">
                        <?php if (!empty($libro['Portada_URL'])): ?>
                            <img src="https://sibcap.com/app_sibcap/<?= htmlspecialchars($libro['Portada_URL']) ?>"
                                 alt="Portada de <?= htmlspecialchars($libro['Titulo']) ?>" class="detalle-portada">
                        <?php else: ?>
                            <div class="detalle-portada libro-sin-portada"><?= htmlspecialchars($libro['Titulo']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- DATOS -->
                    <div class="col-md-8 col-lg-9">
                        <h3 class="fw-bold titulo mb-4"><?= htmlspecialchars($libro['Titulo']) ?></h3>

                        <div class="row detalle-fila">
                            <div class="col-4 col-lg-3 detalle-etiqueta">Autor</div>
                            <div class="col-8 col-lg-9"><?= htmlspecialchars($libro['Autor']) ?></div>
                        </div>
                        <div class="row detalle-fila">
                            <div class="col-4 col-lg-3 detalle-etiqueta">Género</div>
                            <div class="col-8 col-lg-9"><?= htmlspecialchars($libro['Nombre_Categoria']) ?></div>
                        </div>
                        <div class="row detalle-fila">
                            <div class="col-4 col-lg-3 detalle-etiqueta">Disponibles</div>
                            <div class="col-8 col-lg-9">
                                <?php if ((int) $libro['Ejemplares_Disponibles'] > 0): ?>
                                    <?= (int) $libro['Ejemplares_Disponibles'] ?>
                                <?php else: ?>
                                    <span class="text-danger fw-semibold">Sin ejemplares disponibles</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="row detalle-fila">
                            <div class="col-4 col-lg-3 detalle-etiqueta">ISBN</div>
                            <div class="col-8 col-lg-9"><?= htmlspecialchars($libro['ISBN'] ?? 'Sin ISBN') ?></div>
                        </div>

                        <h5 class="detalle-etiqueta fs-6 mt-4 mb-2">Descripción</h5>
                        <p class="mb-0">
                            <?= !empty($libro['Sinopsis']) ? htmlspecialchars($libro['Sinopsis']) : 'Este libro aún no tiene descripción.' ?>
                        </p>
                    </div>
                </div>

                <!-- BOTÓN -->
                <div class="text-end mt-4">
                    <a href="catalogo.php" class="btn boton-verde px-5">Volver al catálogo</a>
                </div>
            </div>

        <?php else: ?>
            <!-- El id no existe en la base -->
            <div class="detalle-libro text-center py-5">
                <p class="fw-bold fs-5 mb-1">Libro no encontrado</p>
                <p class="texto-secundario">El libro que buscas no existe o fue eliminado.</p>
                <a href="catalogo.php" class="btn boton-verde">Volver al catálogo</a>
            </div>
        <?php endif; ?>
    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>