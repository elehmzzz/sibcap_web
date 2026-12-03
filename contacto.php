<?php
session_start();

require_once __DIR__ . '/config2/conexion.php';

// Opciones válidas del select (el PHP solo acepta estas)
$tipos = ['Préstamos y devoluciones', 'Multas', 'Mi cuenta', 'Catálogo', 'Otro'];

$errores = [];
$nombre = $correo = $tipo = $mensaje = '';

// ---------- 1. Procesar el formulario ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre']  ?? '');
    $correo  = trim($_POST['correo']  ?? '');
    $tipo    = trim($_POST['tipo']    ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if (mb_strlen($nombre) > 100) {
        $errores['nombre'] = 'El nombre no puede pasar de 100 caracteres.';
    }
    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 150) {
        $errores['correo'] = 'Escribe un correo válido.';
    }
    if (!in_array($tipo, $tipos, true)) {
        $errores['tipo'] = 'Elige un tipo de consulta.';
    }
    if (mb_strlen($mensaje) < 10) {
        $errores['mensaje'] = 'Describe tu duda con al menos 10 caracteres.';
    }

    if (empty($errores)) {
        $sql  = "INSERT INTO mensaje_contacto (Nombre, Correo, Tipo_Consulta, Mensaje) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conexion, $sql);
        $nombreBd = ($nombre === '') ? null : $nombre;
        mysqli_stmt_bind_param($stmt, 'ssss', $nombreBd, $correo, $tipo, $mensaje);

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: contacto.php?enviado=1');
            exit;
        }
        $errores['general'] = 'No se pudo enviar tu mensaje. Inténtalo más tarde.';
        mysqli_stmt_close($stmt);
    }
}

$enviado = isset($_GET['enviado']);

// ---------- 2. Datos de contacto (el footer reutiliza esta variable) ----------
$resContacto = mysqli_query($conexion, "SELECT * FROM contacto LIMIT 1");
$contacto    = $resContacto ? mysqli_fetch_assoc($resContacto) : null;
$contacto    = $contacto ?: [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto | SIBCAP</title>

    <!-- Bootstrap ONLINE -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap OFFLINE (quita el comentario si no tienes internet) -->
    <!-- <link href="css/bootstrap.min.css" rel="stylesheet"> -->

    <!-- Nuestros estilos -->
    <link href="css/estilos.css" rel="stylesheet">
    <link href="css/contacto.css" rel="stylesheet">
</head>
<body>

    <!-- ENCABEZADO -->
    <?php include __DIR__ . '/includes/header.php'; ?>

    <!-- PRESENTACIÓN -->
    <section class="hero-contacto">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2">
                    <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Contacto</li>
                </ol>
            </nav>
            <h1 class="titulo-contacto">Contacto</h1>
            <p class="intro-contacto">¿Tienes una duda o un problema con tus préstamos? Escríbenos y te responderemos por correo.</p>
        </div>
    </section>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="container py-5">
        <div class="row g-4 align-items-start">

            <!-- Formulario -->
            <div class="col-lg-8">
                <form method="post" action="contacto.php" class="tarjeta-contacto">
                    <h2 class="subtitulo-contacto">Envíanos tu pregunta</h2>
                    <p class="texto-contacto mb-4">Te responderemos al correo que escribas.</p>

                    <?php if ($enviado): ?>
                        <div class="alert alerta-enviado" role="status">
                            <strong>¡Mensaje enviado!</strong> Revisa tu correo en los próximos días.
                        </div>
                    <?php endif; ?>

                    <?php if (isset($errores['general'])): ?>
                        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errores['general']) ?></div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombre" class="form-label etiqueta-contacto">Nombre <span class="opcional">(opcional)</span></label>
                            <input type="text" id="nombre" name="nombre" maxlength="100" autocomplete="name"
                                   class="form-control campo-contacto <?= isset($errores['nombre']) ? 'is-invalid' : '' ?>"
                                   placeholder="Tu nombre" value="<?= htmlspecialchars($nombre) ?>">
                            <?php if (isset($errores['nombre'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errores['nombre']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="correo" class="form-label etiqueta-contacto">Correo electrónico <span class="obligatorio">*</span></label>
                            <input type="email" id="correo" name="correo" maxlength="150" required autocomplete="email"
                                   class="form-control campo-contacto <?= isset($errores['correo']) ? 'is-invalid' : '' ?>"
                                   placeholder="tucorreo@ejemplo.com" value="<?= htmlspecialchars($correo) ?>">
                            <?php if (isset($errores['correo'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errores['correo']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <label for="tipo" class="form-label etiqueta-contacto">Tipo de consulta <span class="obligatorio">*</span></label>
                            <select id="tipo" name="tipo" required
                                    class="form-select campo-contacto <?= isset($errores['tipo']) ? 'is-invalid' : '' ?>">
                                <option value="">Elige una opción</option>
                                <?php foreach ($tipos as $opcion): ?>
                                    <option value="<?= htmlspecialchars($opcion) ?>" <?= $tipo === $opcion ? 'selected' : '' ?>><?= htmlspecialchars($opcion) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Así sabemos quién debe responderte.</div>
                            <?php if (isset($errores['tipo'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errores['tipo']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-12">
                            <label for="mensaje" class="form-label etiqueta-contacto">Describe tu duda o problema <span class="obligatorio">*</span></label>
                            <textarea id="mensaje" name="mensaje" rows="6" required
                                      class="form-control campo-contacto <?= isset($errores['mensaje']) ? 'is-invalid' : '' ?>"
                                      placeholder="Por ejemplo: devolví un libro y en mi cuenta sigue apareciendo como activo."><?= htmlspecialchars($mensaje) ?></textarea>
                            <?php if (isset($errores['mensaje'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errores['mensaje']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-contacto mt-4">Enviar mensaje</button>
                    <p class="texto-contacto small mt-3 mb-0"><span class="obligatorio">*</span> Campos obligatorios</p>
                </form>
            </div>

            <!-- Datos de contacto -->
            <aside class="col-lg-4 d-flex flex-column gap-3">
                <div class="tarjeta-contacto">
                    <h2 class="subtitulo-contacto fs-4 mb-4">Datos de contacto</h2>

                    <?php if (!empty($contacto['Correo'])): ?>
                        <div class="dato-contacto">
                            <span class="icono-contacto" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            </span>
                            <div><strong>Correo</strong><br>
                                <a href="mailto:<?= htmlspecialchars($contacto['Correo']) ?>"><?= htmlspecialchars($contacto['Correo']) ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($contacto['Telefono'])): ?>
                        <div class="dato-contacto">
                            <span class="icono-contacto" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
                            </span>
                            <div><strong>Teléfono</strong><br>
                                <a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $contacto['Telefono'])) ?>"><?= htmlspecialchars($contacto['Telefono']) ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($contacto['Direccion'])): ?>
                        <div class="dato-contacto">
                            <span class="icono-contacto" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.5-7-12a7 7 0 0 1 14 0c0 5.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>
                            </span>
                            <div><strong>Dirección</strong><br><?= htmlspecialchars($contacto['Direccion']) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($contacto['Horario_Semana']) || !empty($contacto['Horario_Fin_Semana'])): ?>
                        <div class="dato-contacto">
                            <span class="icono-contacto" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            </span>
                            <div><strong>Horario</strong><br>
                                <?= htmlspecialchars($contacto['Horario_Semana'] ?? '') ?><br>
                                <?= htmlspecialchars($contacto['Horario_Fin_Semana'] ?? '') ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($contacto)): ?>
                        <p class="texto-contacto mb-0">Pronto publicaremos nuestros datos de contacto.</p>
                    <?php endif; ?>
                </div>

                <a href="preguntas_frecuentes.php" class="franja-faq">
                    <strong>¿Es una duda común?</strong>
                    <span>Revisa primero las preguntas frecuentes →</span>
                </a>
            </aside>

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