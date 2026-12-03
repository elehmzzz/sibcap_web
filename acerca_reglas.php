<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

// regla_prestamo tiene una sola fila con las reglas vigentes
$resultado = mysqli_query($conexion, "SELECT * FROM regla_prestamo LIMIT 1");
$regla     = $resultado ? mysqli_fetch_assoc($resultado) : null;

if ($regla) {
    $dias_prestamo   = (int) $regla['Dias_Prestamo'];   // ← revisa el nombre de la columna
    $max_libros      = (int) $regla['Max_Libros'];      // ← revisa el nombre de la columna
    $dias_tolerancia = (int) $regla['Dias_Tolerancia'];
    $multa_dia       = (float) $regla['Penalizacion'];

    // Ejemplo: el lector devuelve el libro 3 días después de terminar la tolerancia
    $dias_tarde    = $dias_tolerancia + 3;
    $dias_retraso  = $dias_tarde - $dias_tolerancia;
    $multa_ejemplo = $dias_retraso * $multa_dia;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reglas de préstamo | SIBCAP</title>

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
                    <li class="breadcrumb-item active" aria-current="page">Reglas de préstamo</li>
                </ol>
            </nav>
            <h1 class="titulo-subpagina">Reglas de préstamo</h1>
            <p class="intro-subpagina">Cuánto dura un préstamo, cuántos libros puedes pedir y cómo se calculan las multas.</p>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container contenedor-angosto py-5">
        <?php if (!$regla): ?>
            <p class="texto-acerca">Por el momento no hay reglas registradas. Consulta en la biblioteca.</p>
        <?php else: ?>

        <!-- Las reglas -->
        <section class="mb-5">
            <h2 class="titulo-seccion-acerca mb-3">Las reglas</h2>
            <div class="row g-3">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="tarjeta-regla">
                        <span class="encabezado-regla">
                            <span class="icono-regla">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="16" rx="2"></rect><path d="M4 10h16M9 3v4M15 3v4"></path></svg>
                            </span>
                            Días de préstamo
                        </span>
                        <span class="valor-regla"><?= $dias_prestamo ?> días</span>
                        <p>Tiempo que puedes tener el libro.</p>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="tarjeta-regla">
                        <span class="encabezado-regla">
                            <span class="icono-regla">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                            </span>
                            Días de tolerancia
                        </span>
                        <span class="valor-regla"><?= $dias_tolerancia ?> días</span>
                        <p>Días extra después de la fecha límite sin multa.</p>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="tarjeta-regla">
                        <span class="encabezado-regla">
                            <span class="icono-regla">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 .8-3 2s1.3 1.7 3 2 3 .8 3 2-1.3 2-3 2c-1.4 0-2.5-.5-3-1.5M12 6v2M12 16v2"></path></svg>
                            </span>
                            Multa por día
                        </span>
                        <span class="valor-regla">$<?= number_format($multa_dia, 2) ?></span>
                        <p>Se cobra por cada día de retraso después de la tolerancia.</p>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="tarjeta-regla">
                        <span class="encabezado-regla">
                            <span class="icono-regla">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#205D61" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4v16H5zM10 4h4v16h-4zM15 5l4 1-3 14-4-1"></path></svg>
                            </span>
                            Libros por lector
                        </span>
                        <span class="valor-regla"><?= $max_libros ?> libros</span>
                        <p>Cuántos préstamos puedes tener a la vez.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Cálculo de la multa -->
        <section class="mb-5">
            <h2 class="titulo-seccion-acerca mb-3">¿Cómo se calcula la multa?</h2>
            <div class="tarjeta-calculo">
                <div class="formula-multa">
                    <strong>Días de retraso</strong> = días después de la fecha límite − días de tolerancia<br>
                    <strong>Multa</strong> = días de retraso × multa por día
                </div>
                <p>
                    <strong>Ejemplo:</strong> si devuelves el libro <?= $dias_tarde ?> días después de la fecha límite,
                    con <?= $dias_tolerancia ?> días de tolerancia y $<?= number_format($multa_dia, 2) ?> por día,
                    tienes <?= $dias_retraso ?> días de retraso y la multa es de $<?= number_format($multa_ejemplo, 2) ?>.
                </p>
                <p>Si lo devuelves dentro de la tolerancia, no hay multa.</p>
            </div>
        </section>

        <!-- Pago de la multa -->
        <section class="mb-5">
            <div class="tarjeta-pago">
                <h3>¿Cómo se paga una multa?</h3>
                <p>Se paga directamente en la biblioteca. El bibliotecario la marca como pagada y el préstamo cambia a "Multa pagada".</p>
            </div>
        </section>

        <?php endif; ?>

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