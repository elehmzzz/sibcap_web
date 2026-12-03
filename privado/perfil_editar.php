<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) $_SESSION['id'];

// La cuenta del lector está en "lector"; la del personal en "bibliotecario"
if ($_SESSION['rol'] === 'Lector') {
    $tabla     = 'lector';
    $columnaId = 'Id_Lector';
    $otraTabla = 'bibliotecario';
} else {
    $tabla     = 'bibliotecario';
    $columnaId = 'Id_Bibliotecario';
    $otraTabla = 'lector';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $correo   = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $usuario)) {
        $error = 'El usuario debe tener de 4 a 50 caracteres (letras, números, punto, guion o guion bajo).';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($telefono !== '' && !preg_match('/^[0-9]{10}$/', $telefono)) {
        $error = 'El teléfono debe tener 10 dígitos.';
    }

    // Usuario y correo no se repiten con ninguna otra cuenta
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM $tabla WHERE (Nombre_Usuario = ? OR Correo = ?) AND $columnaId <> ?
                                           UNION ALL
                                           SELECT 1 FROM $otraTabla WHERE Nombre_Usuario = ? OR Correo = ?");
        mysqli_stmt_bind_param($stmt, "ssiss", $usuario, $correo, $id, $usuario, $correo);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'El usuario o el correo ya pertenecen a otra cuenta.';
        }
    }

    if ($error === '') {
        $telefonoBD = ($telefono === '') ? null : $telefono;
        $stmt = mysqli_prepare($conexion, "UPDATE $tabla SET Nombre_Usuario = ?, Correo = ?, Telefono = ? WHERE $columnaId = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $usuario, $correo, $telefonoBD, $id);
        mysqli_stmt_execute($stmt);

        header('Location: perfil_editar.php?ok=1');
        exit;
    }
} else {
    $stmt = mysqli_prepare($conexion, "SELECT Nombre_Usuario, Correo, Telefono FROM $tabla WHERE $columnaId = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $cuenta   = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $usuario  = $cuenta['Nombre_Usuario'];
    $correo   = $cuenta['Correo'];
    $telefono = (string) $cuenta['Telefono'];
}

$titulo  = 'Editar información personal';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo mb-3">Editar información personal</h1>
    <p class="mb-3" style="font-size:17px">Actualiza los datos de contacto y acceso de tu cuenta.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="perfil_editar.php" class="gs-tarjeta py-4"
          data-confirmar="¿Actualizar información?"
          data-mensaje="¿Confirmas guardar los cambios de tu información personal?">
        <div class="gs-rejilla-2 mb-4">
            <div>
                <label for="usuario" class="gs-etiqueta">Usuario</label>
                <input type="text" name="usuario" id="usuario" class="gs-campo" maxlength="50" value="<?= e($usuario) ?>" required>
            </div>
            <div>
                <label for="correo" class="gs-etiqueta">Correo electrónico</label>
                <input type="email" name="correo" id="correo" class="gs-campo" maxlength="100" value="<?= e($correo) ?>" required>
            </div>
            <div>
                <label for="telefono" class="gs-etiqueta">Teléfono</label>
                <input type="tel" name="telefono" id="telefono" class="gs-campo" placeholder="10 dígitos" maxlength="10" pattern="[0-9]{10}"
                       inputmode="numeric" title="Solo 10 números" data-solo="numeros" value="<?= e($telefono) ?>">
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

<script src="../js/gestion.js"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
