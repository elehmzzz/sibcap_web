<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
// Esta página es solo para lectores; el personal tiene perfil_editar_personal.php
if ($_SESSION['rol'] !== 'Lector') {
    header('Location: perfil_opciones.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) $_SESSION['id'];

// true si $valor ya lo usa OTRA cuenta (otro lector o cualquier bibliotecario)
function yaExiste($conexion, $columna, $valor, $id) {
    $sql = "SELECT 1 FROM lector WHERE $columna = ? AND Id_Lector <> ?
            UNION ALL
            SELECT 1 FROM bibliotecario WHERE $columna = ?";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "sis", $valor, $id, $valor);
    mysqli_stmt_execute($stmt);
    return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}

// Mensaje de error debajo de un campo y clase para marcarlo
function errorCampo($errores, $campo) {
    return isset($errores[$campo]) ? '<div class="text-danger small mt-1">' . e($errores[$campo]) . '</div>' : '';
}
function claseError($errores, $campo) {
    return isset($errores[$campo]) ? 'campo-error' : '';
}

$errores = [];   // un error por campo

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) Leer y limpiar
    $nombres          = trim($_POST['nombres'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $correo           = trim($_POST['correo'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $id_cp            = (int) ($_POST['id_cp'] ?? 0);
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');

    // 2) Validar (mismas reglas que registro.php)
    $soloLetras = '/^[\p{L} ]+$/u';

    if ($nombres === '') {
        $errores['nombres'] = 'Escribe tu nombre.';
    } elseif (!preg_match($soloLetras, $nombres)) {
        $errores['nombres'] = 'Solo letras y espacios.';
    }

    if ($apellido_paterno === '') {
        $errores['apellido_paterno'] = 'Escribe tu apellido paterno.';
    } elseif (!preg_match($soloLetras, $apellido_paterno)) {
        $errores['apellido_paterno'] = 'Solo letras y espacios.';
    }

    if ($apellido_materno !== '' && !preg_match($soloLetras, $apellido_materno)) {
        $errores['apellido_materno'] = 'Solo letras y espacios.';
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'El correo electrónico no es válido.';
    }

    if ($telefono !== '' && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $errores['telefono'] = 'El teléfono debe tener 10 dígitos.';
    }

    if (!DateTime::createFromFormat('Y-m-d', $fecha_nacimiento) || $fecha_nacimiento > date('Y-m-d')) {
        $errores['fecha_nacimiento'] = 'La fecha de nacimiento no es válida.';
    }

    if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $nombre_usuario)) {
        $errores['nombre_usuario'] = 'De 4 a 50 caracteres: letras, números, punto, guion o guion bajo.';
    }

    // 3) Ubicación: tiene que existir en el catálogo
    $ubicacion = null;
    if ($id_cp > 0) {
        $stmt = mysqli_prepare($conexion, "SELECT cp, colonia, municipio FROM codigo_postal WHERE id_cp = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_cp);
        mysqli_stmt_execute($stmt);
        $ubicacion = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    }
    if (!$ubicacion) {
        $errores['id_cp'] = 'Selecciona una colonia o localidad de la lista.';
    }

    // 4) Repetidos (solo si el formato ya está bien)
    if (!isset($errores['nombre_usuario']) && yaExiste($conexion, 'Nombre_Usuario', $nombre_usuario, $id)) {
        $errores['nombre_usuario'] = 'Ese usuario ya pertenece a otra cuenta.';
    }
    if (!isset($errores['correo']) && yaExiste($conexion, 'Correo', $correo, $id)) {
        $errores['correo'] = 'Ese correo ya pertenece a otra cuenta.';
    }

    // 5) Guardar
    if (!$errores) {
        // Los opcionales vacíos se guardan como NULL
        $maternoBD  = ($apellido_materno === '') ? null : $apellido_materno;
        $telefonoBD = ($telefono === '') ? null : $telefono;

        $sql = "UPDATE lector SET
                    Nombres = ?, Apellido_Paterno = ?, Apellido_Materno = ?, Telefono = ?,
                    Municipio = ?, Colonia = ?, CP = ?, Fecha_Nacimiento = ?,
                    Correo = ?, Nombre_Usuario = ?
                WHERE Id_Lector = ?";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "ssssssssssi",
            $nombres, $apellido_paterno, $maternoBD, $telefonoBD,
            $ubicacion['municipio'], $ubicacion['colonia'], $ubicacion['cp'], $fecha_nacimiento,
            $correo, $nombre_usuario, $id);
        mysqli_stmt_execute($stmt);

        // El nombre que se ve en la barra superior
        $_SESSION['nombre'] = $nombres . ' ' . $apellido_paterno;

        header('Location: perfil_editar_lector.php?ok=1');
        exit;
    }
    // Si hubo errores, las variables conservan lo que escribió
} else {
    // Primera vez: se traen los datos actuales
    $stmt = mysqli_prepare($conexion, "SELECT Nombres, Apellido_Paterno, Apellido_Materno, Telefono, Municipio, Colonia, CP,
                                              Fecha_Nacimiento, Correo, Nombre_Usuario
                                       FROM lector WHERE Id_Lector = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $cuenta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $nombres          = $cuenta['Nombres'];
    $apellido_paterno = $cuenta['Apellido_Paterno'];
    $apellido_materno = (string) $cuenta['Apellido_Materno'];
    $telefono         = (string) $cuenta['Telefono'];
    $fecha_nacimiento = $cuenta['Fecha_Nacimiento'];
    $correo           = $cuenta['Correo'];
    $nombre_usuario   = $cuenta['Nombre_Usuario'];

    // Busca en el catálogo la ubicación que tiene guardada para dejarla seleccionada
    $stmt = mysqli_prepare($conexion, "SELECT id_cp FROM codigo_postal WHERE cp = ? AND colonia = ? AND municipio = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "sss", $cuenta['CP'], $cuenta['Colonia'], $cuenta['Municipio']);
    mysqli_stmt_execute($stmt);
    $fila  = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $id_cp = $fila ? (int) $fila['id_cp'] : 0;
}

// Catálogo de ubicaciones para el formulario (igual que en el registro)
$ubicaciones = mysqli_fetch_all(
    mysqli_query($conexion, "SELECT id_cp, cp, colonia, municipio FROM codigo_postal ORDER BY colonia"),
    MYSQLI_ASSOC
);
$municipios = array_unique(array_column($ubicaciones, 'municipio'));
sort($municipios);

$titulo  = 'Editar información personal';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo mb-3">Editar información personal</h1>
    <p class="mb-3" style="font-size:17px">Actualiza tus datos personales, de ubicación y de acceso.</p>

    <?php if ($errores): ?>
        <div class="gs-aviso gs-aviso-error">Revisa los campos marcados.</div>
    <?php endif; ?>

    <form method="POST" action="perfil_editar_lector.php" class="gs-tarjeta py-4"
          data-confirmar="¿Actualizar información?"
          data-mensaje="¿Confirmas guardar los cambios de tu información personal?">

        <!-- DATOS PERSONALES -->
        <p class="gs-etiqueta fw-bold mb-2">Datos personales</p>
        <div class="gs-rejilla-2 mb-4">
            <div>
                <label for="nombres" class="gs-etiqueta">Nombre(s)</label>
                <input type="text" name="nombres" id="nombres" maxlength="60" required
                       class="gs-campo solo-letras <?= claseError($errores, 'nombres') ?>"
                       value="<?= e($nombres) ?>">
                <?= errorCampo($errores, 'nombres') ?>
            </div>
            <div>
                <label for="apellido_paterno" class="gs-etiqueta">Apellido paterno</label>
                <input type="text" name="apellido_paterno" id="apellido_paterno" maxlength="60" required
                       class="gs-campo solo-letras <?= claseError($errores, 'apellido_paterno') ?>"
                       value="<?= e($apellido_paterno) ?>">
                <?= errorCampo($errores, 'apellido_paterno') ?>
            </div>
            <div>
                <label for="apellido_materno" class="gs-etiqueta">Apellido materno</label>
                <input type="text" name="apellido_materno" id="apellido_materno" maxlength="60"
                       class="gs-campo solo-letras <?= claseError($errores, 'apellido_materno') ?>"
                       value="<?= e($apellido_materno) ?>">
                <?= errorCampo($errores, 'apellido_materno') ?>
            </div>
            <div>
                <label for="fecha_nacimiento" class="gs-etiqueta">Fecha de nacimiento</label>
                <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" required max="<?= date('Y-m-d') ?>"
                       class="gs-campo <?= claseError($errores, 'fecha_nacimiento') ?>"
                       value="<?= e($fecha_nacimiento) ?>">
                <?= errorCampo($errores, 'fecha_nacimiento') ?>
            </div>
            <div>
                <label for="telefono" class="gs-etiqueta">Teléfono</label>
                <input type="tel" name="telefono" id="telefono" placeholder="10 dígitos" maxlength="10"
                       pattern="[0-9]{10}" inputmode="numeric" title="Solo 10 números"
                       class="gs-campo <?= claseError($errores, 'telefono') ?>"
                       value="<?= e($telefono) ?>">
                <?= errorCampo($errores, 'telefono') ?>
            </div>
            <div>
                <label for="correo" class="gs-etiqueta">Correo electrónico</label>
                <input type="email" name="correo" id="correo" maxlength="100" required
                       class="gs-campo <?= claseError($errores, 'correo') ?>"
                       value="<?= e($correo) ?>">
                <?= errorCampo($errores, 'correo') ?>
            </div>
        </div>

        <!-- UBICACIÓN (solo lugares del catálogo codigo_postal) -->
        <p class="gs-etiqueta fw-bold mb-2">Ubicación</p>
        <div class="gs-rejilla-2 mb-2">
            <div>
                <label for="cp" class="gs-etiqueta">CP</label>
                <input type="text" id="cp" class="gs-campo" placeholder="Ej. 43000"
                       inputmode="numeric" pattern="[0-9]{5}" maxlength="5">
            </div>
            <div>
                <label for="municipio" class="gs-etiqueta">Municipio</label>
                <select id="municipio" class="gs-campo">
                    <option value="">Selecciona tu municipio</option>
                    <?php foreach ($municipios as $m): ?>
                        <option value="<?= e($m) ?>"><?= e($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="colonia" class="gs-etiqueta">Colonia / Localidad</label>
                <select name="id_cp" id="colonia" required
                        class="gs-campo <?= claseError($errores, 'id_cp') ?>">
                    <option value="">Primero escribe tu CP o elige tu municipio</option>
                </select>
                <div id="aviso-cp" class="text-danger small mt-1"></div>
                <?= errorCampo($errores, 'id_cp') ?>
            </div>
        </div>
        <p class="small text-muted mb-4">Escribe tu CP o elige tu municipio, y luego tu colonia o localidad.</p>

        <!-- ACCESO -->
        <p class="gs-etiqueta fw-bold mb-2">Datos de acceso</p>
        <div class="gs-rejilla-2 mb-4">
            <div>
                <label for="nombre_usuario" class="gs-etiqueta">Usuario</label>
                <input type="text" name="nombre_usuario" id="nombre_usuario" maxlength="50" required
                       pattern="[A-Za-z0-9._\-]{4,50}"
                       title="De 4 a 50 caracteres: letras, números, punto, guion o guion bajo."
                       class="gs-campo <?= claseError($errores, 'nombre_usuario') ?>"
                       value="<?= e($nombre_usuario) ?>">
                <?= errorCampo($errores, 'nombre_usuario') ?>
            </div>
        </div>

        <div class="d-flex justify-content-between">
            <a href="perfil_opciones.php" class="gs-btn gs-btn-borde">Cancelar</a>
            <button type="submit" class="gs-btn gs-btn-ancho">Guardar cambios</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Información actualizada', 'Tus datos se guardaron correctamente.', 'Volver a Mi perfil', 'perfil.php');
} ?>

<script>
    // ---- CP, municipio y colonia (misma lógica que registro.php) ----
    const ubicaciones = <?= json_encode($ubicaciones, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

    const inputCp = document.getElementById('cp');
    const selMun  = document.getElementById('municipio');
    const selCol  = document.getElementById('colonia');
    const avisoCp = document.getElementById('aviso-cp');

    function llenarColonias(lista) {
        selCol.innerHTML = '';
        selCol.add(new Option(
            lista.length ? 'Selecciona tu colonia o localidad' : 'Primero escribe tu CP o elige tu municipio', ''
        ));
        lista.forEach(function (u) {
            const op = new Option(u.colonia + ' — ' + u.cp, u.id_cp);
            op.dataset.cp = u.cp;
            op.dataset.municipio = u.municipio;
            selCol.add(op);
        });
    }

    inputCp.addEventListener('input', function () {
        inputCp.value = inputCp.value.replace(/\D/g, '');
        avisoCp.textContent = '';
        selMun.value = '';
        llenarColonias([]);
        if (inputCp.value.length < 5) return;

        const lista = ubicaciones.filter(u => u.cp === inputCp.value);
        if (lista.length === 0) {
            avisoCp.textContent = 'Ese código postal no está disponible.';
            return;
        }
        selMun.value = lista[0].municipio;
        llenarColonias(lista);
    });

    selMun.addEventListener('change', function () {
        inputCp.value = '';
        avisoCp.textContent = '';
        llenarColonias(ubicaciones.filter(u => u.municipio === selMun.value));
    });

    selCol.addEventListener('change', function () {
        const op = selCol.selectedOptions[0];
        if (op.value) {
            inputCp.value = op.dataset.cp;
            selMun.value  = op.dataset.municipio;
        }
    });

    // Deja seleccionada la ubicación actual (la guardada o la que eligió antes del error)
    const idCpActual = '<?= (int) $id_cp ?>';
    const actual = ubicaciones.find(u => String(u.id_cp) === idCpActual);
    if (actual) {
        inputCp.value = actual.cp;
        selMun.value  = actual.municipio;
        llenarColonias(ubicaciones.filter(u => u.cp === actual.cp));
        selCol.value  = actual.id_cp;
    }

    // ---- Filtros de escritura ----
    document.querySelectorAll('.solo-letras').forEach(function (campo) {
        campo.addEventListener('input', function () {
            campo.value = campo.value.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]/g, '').replace(/ {2,}/g, ' ');
        });
    });
    document.getElementById('telefono').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '');
    });
</script>
<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
