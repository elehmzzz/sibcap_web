<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

// Reglas vigentes para llenar los números de las respuestas
$resRegla = mysqli_query($conexion, "SELECT * FROM regla_prestamo LIMIT 1");
$regla    = $resRegla ? mysqli_fetch_assoc($resRegla) : null;

$dias_prestamo   = (int)   ($regla['Dias_Prestamo']   ?? 0);   // ← mismo nombre provisional que en acerca_reglas.php
$max_libros      = (int)   ($regla['Max_Libros']      ?? 0);   // ← mismo nombre provisional que en acerca_reglas.php
$dias_tolerancia = (int)   ($regla['Dias_Tolerancia'] ?? 0);
$multa_dia       = (float) ($regla['Penalizacion']    ?? 0);

// Si un número no está en la base, se usa una respuesta general
$resp_dias = ($dias_prestamo > 0)
    ? $dias_prestamo . ' días. Consulta la fecha límite de cada préstamo en tu cuenta.'
    : 'Consulta la fecha límite de cada préstamo en tu cuenta.';

$resp_libros = ($max_libros > 0)
    ? 'Hasta ' . $max_libros . ' libros al mismo tiempo.'
    : 'Pregunta en la biblioteca cuántos libros puedes tener a la vez.';

$resp_multa = ($multa_dia > 0)
    ? 'Después de ' . $dias_tolerancia . ' días de tolerancia se genera una multa de $' . number_format($multa_dia, 2) . ' por cada día de retraso.'
    : 'Si lo devuelves después de la fecha límite y de los días de tolerancia, se genera una multa por cada día de retraso.';

$preguntas = [
    ['pregunta' => '¿Necesito una cuenta para ver el catálogo?',
     'respuesta' => 'No. El catálogo es público. Necesitas una cuenta para consultar tus préstamos y multas.'],
    ['pregunta' => '¿Cómo me registro?',
     'respuesta' => 'Da clic en "Regístrate", en la parte de arriba, y llena el formulario con tus datos.'],
    ['pregunta' => '¿Cuántos libros puedo pedir a la vez?',
     'respuesta' => $resp_libros],
    ['pregunta' => '¿Qué pasa si me atraso?',
     'respuesta' => $resp_multa],
    ['pregunta' => '¿Cómo pago una multa?',
     'respuesta' => 'En la biblioteca. El sistema no recibe pagos en línea.'],
    ['pregunta' => '¿Puedo renovar un préstamo?',
     'respuesta' => 'Pregunta en la biblioteca si tu préstamo se puede renovar.'],   // ← pendiente: definirlo con la biblioteca
    ['pregunta' => '¿Dónde veo mis préstamos?',
     'respuesta' => 'En "Panel", en la parte de arriba, después de iniciar sesión.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas frecuentes | SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <link href="css/bootstrap.min.css" rel="stylesheet"> -->

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
    <link href="css/preguntas.css" rel="stylesheet">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- PRESENTACIÓN -->
    <section class="hero-faq">
        <div class="container contenedor-faq d-flex flex-wrap align-items-center gap-4">
            <span class="icono-faq">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 5h16v11H9l-5 4z"/>
                </svg>
            </span>
            <div class="flex-grow-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Preguntas frecuentes</li>
                    </ol>
                </nav>
                <h1 class="titulo-faq">Preguntas frecuentes</h1>
                <p class="intro-faq">Respuestas a las dudas más comunes sobre el catálogo, los préstamos y las multas.</p>
            </div>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container contenedor-faq py-5">

        <!-- Acordeón -->
        <div class="accordion lista-faq mb-4" id="faq">
            <?php foreach ($preguntas as $i => $p): ?>
                <?php $abierta = ($i === 0); ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $abierta ? '' : 'collapsed' ?>" type="button"
                                data-bs-toggle="collapse" data-bs-target="#respuesta<?= $i ?>"
                                aria-expanded="<?= $abierta ? 'true' : 'false' ?>" aria-controls="respuesta<?= $i ?>">
                            <?= htmlspecialchars($p['pregunta']) ?>
                        </button>
                    </h2>
                    <div id="respuesta<?= $i ?>" class="accordion-collapse collapse <?= $abierta ? 'show' : '' ?>" data-bs-parent="#faq">
                        <div class="accordion-body"><?= htmlspecialchars($p['respuesta']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- ¿No encontraste tu respuesta? -->
        <div class="franja-contacto">
            <span class="d-flex flex-column gap-1">
                <strong>¿No encontraste tu respuesta?</strong>
                <span>Escríbenos o acércate a la biblioteca.</span>
            </span>
            <a href="contacto.php" class="btn-franja">Ver contacto</a>
        </div>

    </main>

    <!-- PIE DE PÁGINA -->
    <?php include __DIR__ . '/includes/footer.php'; ?>

    <!-- Bootstrap JS ONLINE (el acordeón lo necesita) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Bootstrap JS OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <script src="js/bootstrap.bundle.min.js"></script> -->
</body>
</html>