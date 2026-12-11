<?php
session_start();

// Candado: solo personal (Empleado o Administrador)
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Empleado' && $_SESSION['rol'] !== 'Administrador') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

// Conteos de arriba
$conteo = mysqli_fetch_assoc(mysqli_query($conexion, "SELECT COUNT(*) AS registrados,
                                                              IFNULL(SUM(Id_Estatus = 1 AND Vencido = 0), 0) AS vigentes,
                                                              IFNULL(SUM(Id_Estatus = 1 AND Vencido = 1), 0) AS vencidos
                                                       FROM vista_prestamos"));

// Filtros
$buscar = mb_substr(trim($_GET['buscar'] ?? ''), 0, 100);   // máximo 100 caracteres
$estado = $_GET['estado'] ?? 'todos';
if ($estado !== 'vigente' && $estado !== 'vencido') {
    $estado = 'todos';
}

// Filtro por fecha: de préstamo o límite, entre Desde y Hasta (formato AAAA-MM-DD)
$tipoFecha    = ($_GET['tipo_fecha'] ?? '') === 'limite' ? 'limite' : 'prestamo';
$columnaFecha = ($tipoFecha === 'limite') ? 'Fecha_Devolucion' : 'Fecha_Prestamo';
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$errorFecha = '';
if ($desde !== '' && !fecha_valida($desde)) {
    $errorFecha = 'La fecha "Desde" no es válida.';
    $desde = '';
}
if ($hasta !== '' && !fecha_valida($hasta)) {
    $errorFecha = 'La fecha "Hasta" no es válida.';
    $hasta = '';
}
if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
    $errorFecha = 'La fecha "Desde" no puede ser después de la fecha "Hasta". Se muestran todos los préstamos.';
    $desde = '';
    $hasta = '';
}

$hayBusqueda  = ($buscar !== '') ? 1 : 0;
$patron       = "%$buscar%";
$idBuscado    = (int) preg_replace('/[^0-9]/', '', $buscar);   // "P003" o "3" -> 3
$soloVigentes = ($estado === 'vigente') ? 1 : 0;
$soloVencidos = ($estado === 'vencido') ? 1 : 0;
$hayDesde     = ($desde !== '') ? 1 : 0;
$hayHasta     = ($hasta !== '') ? 1 : 0;

$sql = "SELECT Id_Prestamo, Titulo, Lector, Fecha_Prestamo, Fecha_Devolucion, Id_Estatus, Vencido
        FROM vista_prestamos
        WHERE (? = 0 OR Lector LIKE ? OR Titulo LIKE ? OR Id_Prestamo = ?)
          AND (? = 0 OR (Id_Estatus = 1 AND Vencido = 0))
          AND (? = 0 OR (Id_Estatus = 1 AND Vencido = 1))
          AND (? = 0 OR $columnaFecha >= ?)
          AND (? = 0 OR $columnaFecha <= ?)
        ORDER BY Id_Prestamo";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "issiiiisis", $hayBusqueda, $patron, $patron, $idBuscado, $soloVigentes, $soloVencidos,
                       $hayDesde, $desde, $hayHasta, $hasta);
mysqli_stmt_execute($stmt);
$prestamos = mysqli_stmt_get_result($stmt);
$pag  = paginar($prestamos);   // muestra 10 por página (?pagina=N)

$titulo  = 'Préstamos';
$seccion = 'prestamos';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Préstamos</h1>

    <div class="pr-caja">
        <div class="pr-resumen">
            <div class="pr-dato"><span>Préstamos registrados</span><strong><?= $conteo['registrados'] ?></strong></div>
            <div class="pr-dato"><span>Préstamos vigentes</span><strong><?= $conteo['vigentes'] ?></strong></div>
            <div class="pr-dato"><span>Préstamos vencidos</span><strong><?= $conteo['vencidos'] ?></strong></div>
            <a href="prestamo_registrar.php" class="gs-btn">+ Registrar préstamo</a>
        </div>

        <?php if ($errorFecha): ?>
            <div class="gs-aviso gs-aviso-error"><?= e($errorFecha) ?></div>
        <?php endif; ?>

        <form method="GET" action="prestamos.php" data-filtro-vivo="#resultados" data-validar novalidate>
            <div class="pr-filtros">
                <div>
                    <label for="buscar" class="gs-etiqueta">Buscar préstamo</label>
                    <input type="search" maxlength="100" name="buscar" id="buscar" class="pr-campo" placeholder="Lector, libro o ID" value="<?= e($buscar) ?>">
                </div>
                <div>
                    <label for="estado" class="gs-etiqueta">Estado</label>
                    <select name="estado" id="estado" class="pr-campo" data-auto>
                        <option value="todos">Todos los préstamos</option>
                        <option value="vigente" <?= $estado === 'vigente' ? 'selected' : '' ?>>Vigente</option>
                        <option value="vencido" <?= $estado === 'vencido' ? 'selected' : '' ?>>Vencido</option>
                    </select>
                </div>
            </div>
            <div class="pr-filtros pr-fechas">
                <div>
                    <label for="tipo_fecha" class="gs-etiqueta">Filtrar por</label>
                    <select name="tipo_fecha" id="tipo_fecha" class="pr-campo">
                        <option value="prestamo">Fecha de préstamo</option>
                        <option value="limite" <?= $tipoFecha === 'limite' ? 'selected' : '' ?>>Fecha límite</option>
                    </select>
                </div>
                <div>
                    <label for="desde" class="gs-etiqueta">Desde</label>
                    <input type="date" name="desde" id="desde" class="pr-campo" min="2000-01-01" max="2100-12-31" value="<?= $desde ?>"
                           data-menor-igual="hasta" data-msg-menor="Debe ser antes o igual que la fecha Hasta.">
                </div>
                <div>
                    <label for="hasta" class="gs-etiqueta">Hasta</label>
                    <input type="date" name="hasta" id="hasta" class="pr-campo" min="2000-01-01" max="2100-12-31" value="<?= $hasta ?>">
                </div>
                <button type="submit" class="gs-btn">Filtrar</button>
                <a href="prestamos.php" class="gs-btn gs-btn-borde">Limpiar</a>
            </div>
        </form>

        <div id="resultados">
        <div class="pr-tabla">
            <table>
                <thead>
                    <tr>
                        <th style="width:9%">Código</th>
                        <th style="width:23%">Libro</th>
                        <th style="width:18%">Lector</th>
                        <th style="width:12%">Fecha préstamo</th>
                        <th style="width:12%">Fecha límite</th>
                        <th style="width:12%">Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($prestamos) > 0): ?>
                        <?php $n = 0; while ($n++ < POR_PAGINA && ($p = mysqli_fetch_assoc($prestamos))): ?>
                            <?php
                            // Estado que se muestra
                            $rojo = false;
                            if ((int) $p['Id_Estatus'] === 1 && $p['Vencido']) {
                                $textoEstado = 'Vencido';
                                $rojo = true;
                            } elseif ((int) $p['Id_Estatus'] === 1) {
                                $textoEstado = 'Vigente';
                            } elseif ((int) $p['Id_Estatus'] === 2) {
                                $textoEstado = 'Devuelto';
                            } elseif ((int) $p['Id_Estatus'] === 3) {
                                $textoEstado = 'Multa pendiente';
                                $rojo = true;
                            } else {
                                $textoEstado = 'Multa pagada';
                            }
                            ?>
                            <tr>
                                <td><?= codigo_prestamo($p['Id_Prestamo']) ?></td>
                                <td><?= e($p['Titulo']) ?></td>
                                <td><?= e($p['Lector']) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['Fecha_Prestamo'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['Fecha_Devolucion'])) ?></td>
                                <td class="<?= $rojo ? 'pr-rojo' : '' ?>"><?= $textoEstado ?></td>
                                <td><a href="prestamo_detalle.php?id=<?= $p['Id_Prestamo'] ?>" class="pr-btn-detalle">Ver detalles</a></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="gs-vacio">No hay préstamos que coincidan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
            <?php paginacion($pag); ?>
        </div>
    </div>
</div>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
