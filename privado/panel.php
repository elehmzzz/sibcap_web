<?php
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

// El lector no tiene panel: su página principal es Mis préstamos
if ($_SESSION['rol'] === 'Lector') {
    header('Location: mis_prestamos.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

// Conteos de arriba
$conteo = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT IFNULL(SUM(Id_Estatus = 1 AND Vencido = 0), 0) AS vigentes,
                                                              IFNULL(SUM(Id_Estatus = 1 AND Vencido = 1), 0) AS vencidos,
                                                              (SELECT COUNT(*) FROM lector WHERE Estado = 'activo') AS lectores
                                                       FROM vista_prestamos"));

// Filtros: botón elegido => condición
$filtros = [
    'todos'    => ['Todos', 'Id_Estatus IN (1, 3)'],
    'vigentes' => ['Vigentes', 'Id_Estatus = 1 AND Vencido = 0'],
    'vencidos' => ['Vencidos', 'Id_Estatus = 1 AND Vencido = 1'],
    'multas'   => ['Con multas', 'Id_Estatus = 3'],
];
$filtro = $_GET['filtro'] ?? 'todos';
if (!isset($filtros[$filtro])) {
    $filtro = 'todos';
}

$buscar      = trim($_GET['buscar'] ?? '');
$hayBusqueda = ($buscar !== '') ? 1 : 0;
$patron      = "%$buscar%";
$idBuscado   = (int) preg_replace('/[^0-9]/', '', $buscar);   // "P003" o "3" -> 3

$sql = "SELECT Id_Prestamo, Lector, Fecha_Devolucion, Id_Estatus, Vencido, Multa,
               DATEDIFF(Fecha_Devolucion, CURDATE()) AS Dias
        FROM vista_prestamos
        WHERE " . $filtros[$filtro][1] . "
          AND (? = 0 OR Lector LIKE ? OR Id_Prestamo = ?)
        ORDER BY Fecha_Devolucion";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "isi", $hayBusqueda, $patron, $idBuscado);
mysqli_stmt_execute($stmt);
$prestamos = mysqli_stmt_get_result($stmt);

$titulo  = 'Panel principal';
$seccion = 'panel';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo"><?= $rol === 'Administrador' ? 'Panel administrador' : 'Panel bibliotecario' ?></h1>
    <p class="gs-texto">Consulta la actividad de la biblioteca: préstamos, devoluciones y lectores.</p>

    <div class="pr-caja">
        <div class="pr-resumen pn-resumen">
            <div class="pr-dato"><span>Préstamos vigentes</span><strong><?= $conteo['vigentes'] ?></strong></div>
            <div class="pr-dato"><span>Préstamos vencidos</span><strong><?= $conteo['vencidos'] ?></strong></div>
            <div class="pr-dato"><span>Lectores registrados</span><strong><?= $conteo['lectores'] ?></strong></div>
        </div>

        <form method="GET" action="panel.php" class="pn-filtros">
            <input type="hidden" name="filtro" value="<?= $filtro ?>">
            <div class="pn-buscar">
                <label for="buscar" class="gs-etiqueta">Buscar préstamo</label>
                <input type="search" name="buscar" id="buscar" class="pr-campo" placeholder="Código de préstamo o nombre del lector" value="<?= e($buscar) ?>">
            </div>
            <?php foreach ($filtros as $clave => $f): ?>
                <a href="panel.php?<?= e(http_build_query(['filtro' => $clave, 'buscar' => $buscar])) ?>"
                   class="gs-btn <?= $clave === $filtro ? '' : 'gs-btn-borde' ?>"><?= $f[0] ?></a>
            <?php endforeach; ?>
        </form>

        <div class="pr-tabla">
            <table>
                <thead>
                    <tr>
                        <th style="width:11%">Código</th>
                        <th style="width:24%">Lector</th>
                        <th style="width:16%">Estado</th>
                        <th style="width:19%">Plazo</th>
                        <th style="width:15%">Fecha límite</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($prestamos) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($prestamos)): ?>
                            <?php
                            $dias = (int) $p['Dias'];
                            if ((int) $p['Id_Estatus'] === 3) {
                                $textoEstado = 'Multa pendiente';
                                $plazo = '$' . number_format($p['Multa'], 2) . ' MXN';
                            } elseif ($dias < 0) {
                                $textoEstado = $p['Vencido'] ? 'Vencido' : 'Vigente';
                                $plazo = abs($dias) . ' días de retraso';
                            } else {
                                $textoEstado = 'Vigente';
                                $plazo = $dias === 0 ? 'Vence hoy' : $dias . ' días restantes';
                            }
                            $rojo = ((int) $p['Id_Estatus'] === 3 || $dias < 0);
                            ?>
                            <tr>
                                <td><?= codigo_prestamo($p['Id_Prestamo']) ?></td>
                                <td><?= e($p['Lector']) ?></td>
                                <td class="<?= $textoEstado !== 'Vigente' ? 'pr-rojo' : '' ?>"><?= $textoEstado ?></td>
                                <td class="fw-bold <?= $rojo ? 'pr-rojo' : 'pr-verde' ?>"><?= $plazo ?></td>
                                <td><?= date('d/m/Y', strtotime($p['Fecha_Devolucion'])) ?></td>
                                <td><a href="prestamo_detalle.php?id=<?= $p['Id_Prestamo'] ?>" class="pr-btn-detalle">Ver detalle</a></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="gs-vacio">No hay préstamos que coincidan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="text-end mt-4">
            <a href="prestamo_registrar.php" class="gs-btn gs-btn-ancho">Registrar préstamo</a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
