<?php
$titulo  = 'Panel principal';
$seccion = 'panel';

include __DIR__ . '/../includes/panel_header.php';

require_once __DIR__ . '/../config2/conexion.php';

$lectoresRegistrados = 0;
$prestamosVigentes   = 0;   // se conecta cuando tengamos la tabla de préstamos
$prestamosVencidos   = 0;   // se conecta cuando tengamos la tabla de préstamos

// Resumen exclusivo del lector conectado. No modifica registros.
$prestamosActivosLector = 0;
$prestamosVencidosLector = 0;
$proximaDevolucion = null;
$errorResumen = '';

if ($rol === 'Lector') {
    $idLector = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$idLector) {
        $errorResumen = 'No se pudo identificar tu cuenta. Vuelve a iniciar sesión.';
    } else {
        try {
            $sql = "SELECT COUNT(*) AS activos,
                           COALESCE(SUM(Fecha_Devolucion < CURRENT_DATE()), 0) AS vencidos
                    FROM prestamo
                    WHERE Id_Lector = ? AND Fecha_Entrega IS NULL";
            $stmt = $conexion->prepare($sql);
            if (!$stmt) throw new RuntimeException('Consulta no disponible.');
            $stmt->bind_param('i', $idLector);
            if (!$stmt->execute()) throw new RuntimeException('Consulta no disponible.');
            $resumen = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $prestamosActivosLector = (int) $resumen['activos'];
            $prestamosVencidosLector = (int) $resumen['vencidos'];

            // Primero la fecha futura más cercana; si solo hay vencidos, el más antiguo.
            $sql = "SELECT l.Titulo, p.Fecha_Devolucion,
                           (p.Fecha_Devolucion < CURRENT_DATE()) AS vencido
                    FROM prestamo p
                    INNER JOIN ejemplar e ON e.Id_Ejemplar = p.Id_Ejemplar
                    INNER JOIN libro l ON l.Id_Libro = e.Id_Libro
                    WHERE p.Id_Lector = ? AND p.Fecha_Entrega IS NULL
                    ORDER BY (p.Fecha_Devolucion >= CURRENT_DATE()) DESC,
                             p.Fecha_Devolucion ASC, p.Id_Prestamo ASC
                    LIMIT 1";
            $stmt = $conexion->prepare($sql);
            if (!$stmt) throw new RuntimeException('Consulta no disponible.');
            $stmt->bind_param('i', $idLector);
            if (!$stmt->execute()) throw new RuntimeException('Consulta no disponible.');
            $proximaDevolucion = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } catch (Throwable $error) {
            $errorResumen = 'No pudimos cargar tus préstamos. Intenta nuevamente más tarde.';
            error_log('SIBCAP: no se pudo cargar el resumen del lector.');
        }
    }
}

if ($rol !== 'Lector') {
    $res = $conexion->query("SELECT COUNT(*) AS total FROM lector WHERE Estado = 'activo'");
    $lectoresRegistrados = $res->fetch_assoc()['total'];
}
?>

<?php if ($rol === 'Lector'): ?>
    <h1 class="panel-titulo">Mi panel</h1>
    <p class="text-secondary">Hola, <?= htmlspecialchars($nombre) ?>. Consulta el catálogo y tus préstamos.</p>
<?php else: ?>
    <h1 class="panel-titulo">Panel bibliotecario</h1>
    <p class="text-secondary">Consulta la actividad de la biblioteca: préstamos, devoluciones y lectores.</p>
<?php endif; ?>

<div class="panel-blanco p-4">
    <?php if ($rol !== 'Lector'): ?>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Préstamos vigentes</div>
                    <div class="tarjeta-resumen-numero"><?= $prestamosVigentes ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Préstamos vencidos</div>
                    <div class="tarjeta-resumen-numero"><?= $prestamosVencidos ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tarjeta-resumen">
                    <div class="tarjeta-resumen-titulo">Lectores registrados</div>
                    <div class="tarjeta-resumen-numero"><?= $lectoresRegistrados ?></div>
                </div>
            </div>
        </div>

        <!-- Aquí irán el buscador y la tabla de préstamos -->

    <?php else: ?>

        <?php if ($errorResumen !== ''): ?>
            <div class="alert alert-warning" role="alert"><?= htmlspecialchars($errorResumen, ENT_QUOTES, 'UTF-8') ?></div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="tarjeta-resumen h-100">
                        <h2 class="tarjeta-resumen-titulo">Mis préstamos activos</h2>
                        <p class="tarjeta-resumen-numero mb-1"><?= $prestamosActivosLector ?></p>
                        <p class="small mb-0">Libros que todavía no has devuelto, incluidos los vencidos.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="tarjeta-resumen h-100">
                        <h2 class="tarjeta-resumen-titulo">Mis préstamos vencidos</h2>
                        <p class="tarjeta-resumen-numero mb-1"><?= $prestamosVencidosLector ?></p>
                        <p class="small mb-0">Libros pendientes cuya fecha límite ya pasó.</p>
                    </div>
                </div>
            </div>

            <?php if ($prestamosActivosLector === 0): ?>
                <div class="border rounded p-4">
                    <h2 class="h5">No tienes préstamos pendientes</h2>
                    <p>Explora los libros disponibles en el catálogo de la biblioteca.</p>
                    <a href="../catalogo.php" class="btn boton-verde">Explorar catálogo</a>
                </div>
            <?php elseif ($proximaDevolucion): ?>
                <section class="border rounded p-4" aria-labelledby="titulo-devolucion">
                    <h2 class="h5" id="titulo-devolucion"><?= $proximaDevolucion['vencido'] ? 'Devolución vencida pendiente' : 'Tu próxima devolución' ?></h2>
                    <p class="fw-bold text-break mb-2"><?= htmlspecialchars($proximaDevolucion['Titulo'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="mb-0">Fecha límite:
                        <time datetime="<?= htmlspecialchars($proximaDevolucion['Fecha_Devolucion'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((new DateTimeImmutable($proximaDevolucion['Fecha_Devolucion']))->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></time>
                    </p>
                </section>
            <?php endif; ?>
            <?php if ($prestamosVencidosLector > 0): ?>
                <p class="text-danger mt-3 mb-0" role="status">Tienes devoluciones vencidas. Acude a la biblioteca para regularizarlas.</p>
            <?php endif; ?>
        <?php endif; ?>

    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>