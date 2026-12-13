<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$esLector = ($_SESSION['rol'] === 'Lector');
$id       = (int) $_SESSION['id'];

$sql = $esLector
    ? "SELECT Nombres, Apellido_Paterno, Apellido_Materno, Nombre_Usuario, Correo, Telefono, Estado,
              Fecha_Nacimiento, Fecha_Registro, Municipio, Colonia, CP
       FROM lector WHERE Id_Lector = ?"
    : "SELECT Nombres, Apellido_Paterno, Apellido_Materno, Nombre_Usuario, Correo, Telefono, Estado FROM bibliotecario WHERE Id_Bibliotecario = ?";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$cuenta = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if ($esLector) {
    $tipoCuenta = 'Lector';
    $datos = [
        'Nombre(s)'          => $cuenta['Nombres'],
        'Apellido paterno'   => $cuenta['Apellido_Paterno'],
        'Apellido materno'   => $cuenta['Apellido_Materno'],
        'Correo electrónico' => $cuenta['Correo'],
        'Usuario'            => $cuenta['Nombre_Usuario'],
        'Teléfono'           => $cuenta['Telefono'],
        'Fecha de nacimiento' => $cuenta['Fecha_Nacimiento'] ? date('d/m/Y', strtotime($cuenta['Fecha_Nacimiento'])) : '',
        'Lector desde'        => date('d/m/Y', strtotime($cuenta['Fecha_Registro'])),
    ];
    $domicilio = [
        'Municipio'     => $cuenta['Municipio'],
        'Colonia'       => $cuenta['Colonia'],
        'Código postal' => $cuenta['CP'],
    ];
} else {
    $tipoCuenta = ($_SESSION['rol'] === 'Administrador') ? 'Administrador' : 'Bibliotecario';
    $datos = [
        'Nombre completo'    => trim($cuenta['Nombres'] . ' ' . $cuenta['Apellido_Paterno'] . ' ' . $cuenta['Apellido_Materno']),
        'Usuario'            => $cuenta['Nombre_Usuario'],
        'Correo electrónico' => $cuenta['Correo'],
        'Teléfono'           => $cuenta['Telefono'],
    ];
}

// Permisos del personal: texto => solo administrador
$permisos = [
    'Consultar catálogo y ejemplares' => false,
    'Agregar libros al catálogo'      => true,
    'Registrar lectores'              => false,
    'Registrar y finalizar préstamos' => false,
    'Consultar vencimientos y multas' => false,
    'Confirmar pagos de multas'       => false,
    'Gestionar personal'              => true,
    'Configurar multas'               => true,
];

$titulo  = 'Mi perfil';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Mi perfil</h1>

    <div class="gs-tarjeta">
        <p class="mb-3">Información de tu cuenta de <?= $esLector ? 'lector' : 'trabajador' ?></p>

        <div class="pf-cabecera">
            <div>
                <h2><?= e($cuenta['Nombres'] . ' ' . $cuenta['Apellido_Paterno']) ?></h2>
                <span><?= $tipoCuenta ?></span>
            </div>
            <strong><?= ['activo' => 'Cuenta activa', 'bloqueado' => 'Cuenta bloqueada', 'baja' => 'Cuenta dada de baja'][$cuenta['Estado']] ?></strong>
        </div>

        <div class="<?= $esLector ? '' : 'pf-columnas' ?>">
            <div>
                <h3 class="gs-seccion">Mis datos</h3>
                <dl class="pf-datos <?= $esLector ? 'pf-datos-2' : '' ?>">
                    <?php foreach ($datos as $etiqueta => $valor): ?>
                        <div>
                            <dt><?= $etiqueta ?></dt>
                            <dd><?= ($valor === null || $valor === '') ? '—' : e($valor) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>

                <?php if ($esLector): ?>
                    <h3 class="gs-seccion mt-2">Mi domicilio</h3>
                    <dl class="pf-datos pf-datos-2">
                        <?php foreach ($domicilio as $etiqueta => $valor): ?>
                            <div>
                                <dt><?= $etiqueta ?></dt>
                                <dd><?= ($valor === null || $valor === '') ? '—' : e($valor) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>

            <?php if (!$esLector): ?>
                <div>
                    <h3 class="gs-seccion">Mis permisos</h3>
                    <ul class="pf-permisos">
                        <?php foreach ($permisos as $texto => $soloAdmin): ?>
                            <?php $tiene = !$soloAdmin || $tipoCuenta === 'Administrador'; ?>
                            <li><i class="bi <?= $tiene ? 'bi-check-lg' : 'bi-dash-lg' ?>"></i> <?= $texto ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <a href="perfil_opciones.php" class="gs-btn gs-btn-ancho mt-3">Opciones de cuenta <i class="bi bi-chevron-right"></i></a>
    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
