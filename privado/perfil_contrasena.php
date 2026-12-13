<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';
require_once __DIR__ . '/../includes/verificar_clave_lector.php';

$id = (int) $_SESSION['id'];

// Tabla según el rol (valores fijos, nunca vienen del formulario)
if ($_SESSION['rol'] === 'Lector') {
    $tabla   = 'lector';
    $campoId = 'Id_Lector';
    $tipoApp = 'lector';
} else {
    $tabla   = 'bibliotecario';
    $campoId = 'Id_Bibliotecario';
    $tipoApp = 'bibliotecario';
}

// 1) Datos actuales de la cuenta y el texto de su pregunta (si tiene)
$stmt = mysqli_prepare($conexion, "SELECT c.Contrasenia, c.Id_Pregunta, c.Respuesta_Recuperacion_Hash, p.Pregunta FROM $tabla c LEFT JOIN pregunta_recuperacion p ON p.Id_Pregunta = c.Id_Pregunta WHERE c.$campoId = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$cuenta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$cuenta) {
    header('Location: ../logout.php');
    exit;
}

$tienePregunta = $cuenta['Id_Pregunta'] !== null && $cuenta['Respuesta_Recuperacion_Hash'] !== null;

// Preguntas disponibles, solo para quien todavía no tiene una
$preguntas = [];
if (!$tienePregunta) {
    $preguntas = mysqli_fetch_all(
        mysqli_query($conexion, "SELECT Id_Pregunta, Pregunta FROM pregunta_recuperacion WHERE Activa = 1 ORDER BY Id_Pregunta"),
        MYSQLI_ASSOC
    );
}

$errores     = [];      // un error por campo
$metodo      = 'contrasena';
$id_pregunta = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sin pregunta guardada, la única forma de verificar es la contraseña actual
    $metodo = ($tienePregunta && ($_POST['metodo'] ?? '') === 'pregunta') ? 'pregunta' : 'contrasena';

    $actual    = $_POST['actual'] ?? '';
    $respuesta = $_POST['respuesta'] ?? '';
    $nueva     = $_POST['nueva'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    // 2) Verificar que sí es el dueño de la cuenta
    if ($metodo === 'contrasena') {
        if ($actual === '') {
            $errores['actual'] = 'Escribe tu contraseña actual.';
        } elseif (!verificar_clave_lector($actual, (string) $cuenta['Contrasenia'])) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        }
    } else {
        if (trim($respuesta) === '') {
            $errores['respuesta'] = 'Escribe tu respuesta.';
        } elseif (!password_verify(normalizar_respuesta($respuesta), $cuenta['Respuesta_Recuperacion_Hash'])) {
            $errores['respuesta'] = 'La respuesta no es correcta.';
        }
    }

    // 3) Si no tiene pregunta, la elige ahora
    if (!$tienePregunta) {
        $id_pregunta     = (int) ($_POST['id_pregunta'] ?? 0);
        $respuesta_nueva = normalizar_respuesta($_POST['respuesta_nueva'] ?? '');
        $idsValidos      = array_map('intval', array_column($preguntas, 'Id_Pregunta'));

        if (!in_array($id_pregunta, $idsValidos, true)) {
            $errores['id_pregunta'] = 'Elige una pregunta de la lista.';
        }
        $largo = mb_strlen($respuesta_nueva, 'UTF-8');
        if ($largo < 2 || $largo > 100) {
            $errores['respuesta_nueva'] = 'La respuesta debe tener de 2 a 100 caracteres.';
        }
    }

    // 4) Nueva contraseña (misma regla que el registro)
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*[0-9]).{8,72}$/', $nueva)) {
        $errores['nueva'] = 'De 8 a 72 caracteres, con al menos una letra y un número.';
    } elseif ($metodo === 'contrasena' && $nueva === $actual) {
        $errores['nueva'] = 'La nueva contraseña debe ser distinta a la actual.';
    }
    if ($confirmar !== $nueva) {
        $errores['confirmar'] = 'Las contraseñas no coinciden.';
    }

    // 5) Guardar
    if (!$errores) {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);

        if ($tienePregunta) {
            $stmt = mysqli_prepare($conexion, "UPDATE $tabla SET Contrasenia = ? WHERE $campoId = ?");
            mysqli_stmt_bind_param($stmt, "si", $hash, $id);
        } else {
            $hashRespuesta = password_hash($respuesta_nueva, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conexion, "UPDATE $tabla
                                               SET Contrasenia = ?, Id_Pregunta = ?, Respuesta_Recuperacion_Hash = ?
                                               WHERE $campoId = ?");
            mysqli_stmt_bind_param($stmt, "sisi", $hash, $id_pregunta, $hashRespuesta, $id);
        }
        mysqli_stmt_execute($stmt);

        // Cierra las sesiones abiertas en la app móvil
        $stmt = mysqli_prepare($conexion, "DELETE FROM sesion WHERE Id_Usuario = ? AND Tipo_Usuario = ?");
        mysqli_stmt_bind_param($stmt, "is", $id, $tipoApp);
        mysqli_stmt_execute($stmt);

        session_regenerate_id(true);
        header('Location: perfil_contrasena.php?ok=1');
        exit;
    }
}

// Mensaje de error debajo de un campo y clase para marcarlo (igual que en perfil_editar_lector.php)
function errorCampo($errores, $campo) {
    return isset($errores[$campo]) ? '<div class="text-danger small mt-1">' . e($errores[$campo]) . '</div>' : '';
}
function claseError($errores, $campo) {
    return isset($errores[$campo]) ? 'campo-error' : '';
}

$titulo  = 'Cambiar contraseña';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<style>
    /* Campo + ojito en la misma línea */
    .input-group > .gs-campo {
        flex: 1 1 auto;
        width: 1%;
        min-width: 0;
    }
</style>

<div class="gs">
    <h1 class="gs-titulo mb-3">Cambiar contraseña</h1>
    <p class="mb-3" style="font-size:17px">Confirma que eres tú y escribe tu nueva contraseña.</p>

    <?php if ($errores): ?>
        <div class="gs-aviso gs-aviso-error">Revisa los campos marcados.</div>
    <?php endif; ?>

    <form method="POST" action="perfil_contrasena.php" class="gs-tarjeta py-4"
          data-confirmar="¿Cambiar contraseña?"
          data-mensaje="Tu contraseña actual dejará de funcionar. ¿Deseas guardar la nueva?">

        <!-- 1. VERIFICAR IDENTIDAD -->
        <p class="gs-etiqueta fw-bold mb-2">1. Confirma que eres tú</p>

        <?php if ($tienePregunta): ?>
            <div class="mb-3">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="metodo" id="metodo_contrasena"
                           value="contrasena" <?= $metodo === 'contrasena' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="metodo_contrasena">Con mi contraseña actual</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="metodo" id="metodo_pregunta"
                           value="pregunta" <?= $metodo === 'pregunta' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="metodo_pregunta">No la recuerdo, usar mi pregunta secreta</label>
                </div>
            </div>
        <?php endif; ?>

        <div class="gs-rejilla-2 mb-4">
            <div id="bloque-contrasena">
                <label for="actual" class="gs-etiqueta">Contraseña actual</label>
                <div class="input-group">
                    <input type="password" name="actual" id="actual" maxlength="255" required
                           autocomplete="current-password"
                           class="gs-campo <?= claseError($errores, 'actual') ?>">
                    <button class="btn btn-outline-secondary ver-contrasena" type="button" data-campo="actual" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?= errorCampo($errores, 'actual') ?>
            </div>

            <?php if ($tienePregunta): ?>
                <div id="bloque-pregunta">
                    <label for="respuesta" class="gs-etiqueta"><?= e($cuenta['Pregunta']) ?></label>
                    <input type="text" name="respuesta" id="respuesta" maxlength="100" required
                           autocomplete="off"
                           class="gs-campo <?= claseError($errores, 'respuesta') ?>">
                    <?= errorCampo($errores, 'respuesta') ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. ELEGIR PREGUNTA (solo si todavía no tiene) -->
        <?php if (!$tienePregunta): ?>
            <p class="gs-etiqueta fw-bold mb-1">2. Elige tu pregunta secreta</p>
            <p class="small text-muted mb-2">Te servirá para recuperar tu cuenta si algún día olvidas tu contraseña.</p>
            <div class="gs-rejilla-2 mb-4">
                <div>
                    <label for="id_pregunta" class="gs-etiqueta">Pregunta</label>
                    <select name="id_pregunta" id="id_pregunta" required
                            class="gs-campo <?= claseError($errores, 'id_pregunta') ?>">
                        <option value="">Selecciona una pregunta</option>
                        <?php foreach ($preguntas as $p): ?>
                            <option value="<?= (int) $p['Id_Pregunta'] ?>"
                                <?= (int) $p['Id_Pregunta'] === $id_pregunta ? 'selected' : '' ?>>
                                <?= e($p['Pregunta']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= errorCampo($errores, 'id_pregunta') ?>
                </div>
                <div>
                    <label for="respuesta_nueva" class="gs-etiqueta">Respuesta</label>
                    <input type="text" name="respuesta_nueva" id="respuesta_nueva" maxlength="100" required
                           autocomplete="off"
                           class="gs-campo <?= claseError($errores, 'respuesta_nueva') ?>">
                    <?= errorCampo($errores, 'respuesta_nueva') ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- NUEVA CONTRASEÑA -->
        <p class="gs-etiqueta fw-bold mb-2"><?= $tienePregunta ? '2' : '3' ?>. Nueva contraseña</p>
        <div class="gs-rejilla-2 mb-2">
            <div>
                <label for="nueva" class="gs-etiqueta">Nueva contraseña</label>
                <div class="input-group">
                    <input type="password" name="nueva" id="nueva" minlength="8" maxlength="72" required
                           autocomplete="new-password"
                           class="gs-campo <?= claseError($errores, 'nueva') ?>">
                    <button class="btn btn-outline-secondary ver-contrasena" type="button" data-campo="nueva" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?= errorCampo($errores, 'nueva') ?>
            </div>
            <div>
                <label for="confirmar" class="gs-etiqueta">Confirmar nueva contraseña</label>
                <div class="input-group">
                    <input type="password" name="confirmar" id="confirmar" minlength="8" maxlength="72" required
                           autocomplete="new-password"
                           class="gs-campo <?= claseError($errores, 'confirmar') ?>">
                    <button class="btn btn-outline-secondary ver-contrasena" type="button" data-campo="confirmar" aria-label="Mostrar contraseña">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <?= errorCampo($errores, 'confirmar') ?>
            </div>
        </div>
        <p class="small text-muted mb-4">De 8 a 72 caracteres, con al menos una letra y un número.</p>

        <div class="d-flex justify-content-between">
            <a href="perfil_opciones.php" class="gs-btn gs-btn-borde">Cancelar</a>
            <button type="submit" class="gs-btn gs-btn-ancho">Cambiar contraseña</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Contraseña actualizada', 'Usa tu nueva contraseña la próxima vez que inicies sesión.', 'Volver a Mi perfil', 'perfil.php');
} ?>

<script>
    // Muestra solo el bloque del método elegido.
    // El campo oculto se desactiva: así no se pide (required) ni se envía.
    function cambiarMetodo() {
        const elegido      = document.querySelector('input[name="metodo"]:checked');
        const usarPregunta = elegido !== null && elegido.value === 'pregunta';
        const bloqueP      = document.getElementById('bloque-pregunta');

        document.getElementById('bloque-contrasena').hidden = usarPregunta;
        document.getElementById('actual').disabled = usarPregunta;

        if (bloqueP) {
            bloqueP.hidden = !usarPregunta;
            document.getElementById('respuesta').disabled = !usarPregunta;
        }
    }
    document.querySelectorAll('input[name="metodo"]').forEach(function (radio) {
        radio.addEventListener('change', cambiarMetodo);
    });
    cambiarMetodo();

    // Ojito: un solo código para todos los botones; data-campo dice qué input controla
    document.querySelectorAll('.ver-contrasena').forEach(function (boton) {
        boton.addEventListener('click', function () {
            const campo  = document.getElementById(boton.dataset.campo);
            const oculta = campo.type === 'password';
            campo.type = oculta ? 'text' : 'password';
            boton.querySelector('i').className = oculta ? 'bi bi-eye-slash' : 'bi bi-eye';
            boton.setAttribute('aria-label', oculta ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });
</script>
<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>