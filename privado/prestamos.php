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
if ($estado !== 'vigente' && $estado !== 'vencido' && $estado !== 'multa') {
    $estado = 'todos';
}

// Filtro por fecha: cuándo se prestó o cuándo se debe devolver, del día ... al día ... (AAAA-MM-DD)
$tipoFecha    = ($_GET['tipo_fecha'] ?? '') === 'limite' ? 'limite' : 'prestamo';
$columnaFecha = ($tipoFecha === 'limite') ? 'Fecha_Devolucion' : 'Fecha_Prestamo';
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';
$errorFecha = '';
if ($desde !== '' && !fecha_valida($desde)) {
    $errorFecha = 'La fecha "Del día" no es válida.';
    $desde = '';
}
if ($hasta !== '' && !fecha_valida($hasta)) {
    $errorFecha = 'La fecha "Al día" no es válida.';
    $hasta = '';
}
if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
    $errorFecha = 'La fecha "Del día" no puede ser después de la fecha "Al día". Se muestran todos los préstamos.';
    $desde = '';
    $hasta = '';
}

// Frase que explica qué fechas se están mostrando
$fraseFechas = '';
if ($desde !== '' || $hasta !== '') {
    if ($desde === $hasta) {
        $rango = 'el ' . date('d/m/Y', strtotime($desde));
    } elseif ($desde !== '' && $hasta !== '') {
        $rango = 'del ' . date('d/m/Y', strtotime($desde)) . ' al ' . date('d/m/Y', strtotime($hasta));
    } elseif ($desde !== '') {
        $rango = 'desde el ' . date('d/m/Y', strtotime($desde));
    } else {
        $rango = 'hasta el ' . date('d/m/Y', strtotime($hasta));
    }
    $fraseFechas = 'Mostrando préstamos ' . ($tipoFecha === 'limite' ? 'que se deben devolver ' : 'hechos ') . $rango . '.';
}

$hayBusqueda  = ($buscar !== '') ? 1 : 0;
$patron       = "%$buscar%";
$idBuscado    = (int) preg_replace('/[^0-9]/', '', $buscar);   // "P003" o "3" -> 3
$soloVigentes = ($estado === 'vigente') ? 1 : 0;
$soloVencidos = ($estado === 'vencido') ? 1 : 0;
$soloMultas   = ($estado === 'multa') ? 1 : 0;
$hayDesde     = ($desde !== '') ? 1 : 0;
$hayHasta     = ($hasta !== '') ? 1 : 0;

$sql = "SELECT Id_Prestamo, Titulo, Autor, ISBN, Folio, Lector, Telefono_Lector, Bibliotecario,
               Fecha_Prestamo, Fecha_Devolucion, Fecha_Entrega, Id_Estatus, Vencido, Multa,
               DATEDIFF(Fecha_Devolucion, CURDATE()) AS Dias
        FROM vista_prestamos
        WHERE (? = 0 OR Lector LIKE ? OR Titulo LIKE ? OR Id_Prestamo = ?)
          AND (? = 0 OR (Id_Estatus = 1 AND Vencido = 0))
          AND (? = 0 OR (Id_Estatus = 1 AND Vencido = 1))
          AND (? = 0 OR Id_Estatus = 3)
          AND (? = 0 OR $columnaFecha >= ?)
          AND (? = 0 OR $columnaFecha <= ?)
        ORDER BY Id_Prestamo";
$stmt = mysqli_prepare($conexion, $sql);
mysqli_stmt_bind_param($stmt, "issiiiiisis", $hayBusqueda, $patron, $patron, $idBuscado, $soloVigentes, $soloVencidos,
                       $soloMultas, $hayDesde, $desde, $hayHasta, $hasta);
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
                        <option value="multa" <?= $estado === 'multa' ? 'selected' : '' ?>>Con multa pendiente</option>
                    </select>
                </div>
            </div>
            <fieldset class="pr-periodo">
                <legend class="gs-etiqueta">¿Qué fecha quieres revisar?</legend>
                <div class="pr-periodo-tipo">
                    <label><input type="radio" name="tipo_fecha" value="prestamo" <?= $tipoFecha === 'prestamo' ? 'checked' : '' ?>> Cuándo se prestó</label>
                    <label><input type="radio" name="tipo_fecha" value="limite" <?= $tipoFecha === 'limite' ? 'checked' : '' ?>> Cuándo se debe devolver</label>
                </div>
                <div class="pr-atajos">
                    <button type="button" class="gs-btn gs-btn-borde" data-rango="hoy" data-desde="desde" data-hasta="hasta">Hoy</button>
                    <button type="button" class="gs-btn gs-btn-borde" data-rango="semana" data-desde="desde" data-hasta="hasta">Esta semana</button>
                    <button type="button" class="gs-btn gs-btn-borde" data-rango="mes" data-desde="desde" data-hasta="hasta">Este mes</button>
                </div>
                <div class="pr-periodo-fila">
                    <div>
                        <label for="desde" class="gs-etiqueta">Del día</label>
                        <input type="date" name="desde" id="desde" class="pr-campo" min="2000-01-01" max="2100-12-31" value="<?= $desde ?>"
                               data-menor-igual="hasta" data-msg-menor="Debe ser antes o igual que la fecha &quot;Al día&quot;.">
                    </div>
                    <div>
                        <label for="hasta" class="gs-etiqueta">Al día</label>
                        <input type="date" name="hasta" id="hasta" class="pr-campo" min="2000-01-01" max="2100-12-31" value="<?= $hasta ?>">
                    </div>
                    <button type="submit" class="gs-btn">Filtrar</button>
                    <a href="prestamos.php" class="gs-btn gs-btn-borde">Limpiar todo</a>
                </div>
            </fieldset>
        </form>

        <div id="resultados">
        <?php if ($fraseFechas): ?>
            <p class="pr-frase-fechas"><i class="bi bi-calendar-check"></i> <?= $fraseFechas ?></p>
        <?php endif; ?>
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

                            // Plazo: días que faltan, días de retraso o cuándo lo entregó
                            $dias = (int) $p['Dias'];
                            if ((int) $p['Id_Estatus'] !== 1) {
                                $plazo = 'Entregado el ' . date('d/m/Y', strtotime($p['Fecha_Entrega']));
                            } elseif ($dias < 0) {
                                $plazo = abs($dias) . ' días de retraso';
                            } else {
                                $plazo = ($dias === 0) ? 'Vence hoy' : $dias . ' días restantes';
                            }
                            $idFila = 'detalle' . $p['Id_Prestamo'];
                            ?>
                            <tr>
                                <td><?= codigo_prestamo($p['Id_Prestamo']) ?></td>
                                <td><?= e($p['Titulo']) ?></td>
                                <td><?= e($p['Lector']) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['Fecha_Prestamo'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($p['Fecha_Devolucion'])) ?></td>
                                <td class="<?= $rojo ? 'pr-rojo' : '' ?>"><?= $textoEstado ?></td>
                                <td><button type="button" class="pr-btn-detalle" data-abrir="<?= $idFila ?>" aria-controls="<?= $idFila ?>" aria-expanded="false">Ver más</button></td>
                            </tr>
                            <tr id="<?= $idFila ?>" class="pr-mas" hidden>
                                <td colspan="7">
                                    <dl class="pr-mas-caja">
                                        <div><dt>Autor</dt><dd><?= e($p['Autor']) ?></dd></div>
                                        <div><dt>ISBN</dt><dd><?= e($p['ISBN']) ?></dd></div>
                                        <div><dt>Ejemplar</dt><dd><?= e($p['Folio']) ?></dd></div>
                                        <div><dt>Plazo</dt><dd class="<?= $dias < 0 && (int) $p['Id_Estatus'] === 1 ? 'pr-rojo' : '' ?>"><?= $plazo ?></dd></div>
                                        <div><dt>Lo atendió</dt><dd><?= e($p['Bibliotecario']) ?></dd></div>
                                        <div><dt>Teléfono del lector</dt><dd><?= $p['Telefono_Lector'] ? e($p['Telefono_Lector']) : '—' ?></dd></div>
                                        <div><dt>Multa</dt><dd class="<?= $p['Multa'] > 0 ? 'pr-rojo' : '' ?>">$<?= number_format($p['Multa'], 2) ?> MXN</dd></div>
                                        <div class="pr-mas-accion">
                                            <a href="prestamo_detalle.php?id=<?= $p['Id_Prestamo'] ?>" class="gs-btn">Abrir préstamo (devolución y pagos) <i class="bi bi-chevron-right"></i></a>
                                        </div>
                                    </dl>
                                </td>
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
