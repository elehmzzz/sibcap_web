<?php
session_start();

// Esta pantalla es solo para bibliotecario y administrador
if (($_SESSION['rol'] ?? '') === 'Lector') {
    header('Location: panel.php?acceso=denegado');
    exit;
}

$titulo  = 'Préstamos';
$seccion = 'prestamos';
include __DIR__ . '/../includes/panel_header.php';

require_once __DIR__ . '/../config2/conexion.php';

date_default_timezone_set('America/Mexico_City');
$hoy = date('Y-m-d');

// Filtros que escribió el bibliotecario
$buscar = trim($_GET['buscar'] ?? '');
$estado = $_GET['estado'] ?? '';
$desde  = $_GET['desde'] ?? '';
$hasta  = $_GET['hasta'] ?? '';

// Si el estado o las fechas no son válidos, ese filtro no se aplica
if ($estado !== 'vigente' && $estado !== 'vencido') {
    $estado = '';
}
if (!DateTime::createFromFormat('Y-m-d', $desde)) {
    $desde = '';
}
if (!DateTime::createFromFormat('Y-m-d', $hasta)) {
    $hasta = '';
}

// El ID se puede buscar como "P003" o como "3"
$idBuscar = (int) ltrim($buscar, 'Pp');

// Si no se escribió nada en un filtro, vale 0 y ese filtro no se aplica
$hayBusqueda  = ($buscar !== '') ? 1 : 0;
$soloVigentes = ($estado === 'vigente') ? 1 : 0;
$soloVencidos = ($estado === 'vencido') ? 1 : 0;
$hayDesde     = ($desde !== '') ? 1 : 0;
$hayHasta     = ($hasta !== '') ? 1 : 0;

// Tarjetas de resumen (vigente = prestado y a tiempo, vencido = prestado y ya pasó la fecha)
$sqlResumen = "SELECT COUNT(*) AS registrados,
                      SUM(Id_Estatus = 1 AND Fecha_Devolucion >= ?) AS vigentes,
                      SUM(Id_Estatus = 1 AND Fecha_Devolucion < ?) AS vencidos
               FROM prestamo";
$stmt = mysqli_prepare($conexion, $sqlResumen);
mysqli_stmt_bind_param($stmt, "ss", $hoy, $hoy);
mysqli_stmt_execute($stmt);
$resumen = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Préstamos: si un filtro está vacío, no se aplica
$sql = "SELECT p.Id_Prestamo, p.Id_Estatus, ep.Nombre AS Estatus, p.Fecha_Devolucion, li.Titulo,
               TRIM(CONCAT(le.Nombres, ' ', le.Apellido_Paterno, ' ', IFNULL(le.Apellido_Materno, ''))) AS Lector
        FROM prestamo p
        JOIN estatus_prestamo ep ON ep.Id_Estatus = p.Id_Estatus
        JOIN ejemplar ej ON ej.Id_Ejemplar = p.Id_Ejemplar
        JOIN libro li ON li.Id_Libro = ej.Id_Libro
        JOIN lector le ON le.Id_Lector = p.Id_Lector
        WHERE (? = 0 OR li.Titulo LIKE ?
                     OR CONCAT(le.Nombres, ' ', le.Apellido_Paterno, ' ', IFNULL(le.Apellido_Materno, '')) LIKE ?
                     OR p.Id_Prestamo = ?)
          AND (? = 0 OR (p.Id_Estatus = 1 AND p.Fecha_Devolucion >= ?))
          AND (? = 0 OR (p.Id_Estatus = 1 AND p.Fecha_Devolucion < ?))
          AND (? = 0 OR p.Fecha_Prestamo >= ?)
          AND (? = 0 OR p.Fecha_Prestamo <= ?)
        ORDER BY p.Id_Prestamo DESC";
$stmt = mysqli_prepare($conexion, $sql);
$like = "%$buscar%";
mysqli_stmt_bind_param($stmt, "issiisisisis",
    $hayBusqueda, $like, $like, $idBuscar,
    $soloVigentes, $hoy, $soloVencidos, $hoy,
    $hayDesde, $desde, $hayHasta, $hasta);
mysqli_stmt_execute($stmt);
$resPrestamos = mysqli_stmt_get_result($stmt);
?>

<h1 class="panel-titulo">Préstamos</h1>

<div class="panel-blanco p-4">

    <!-- TARJETAS DE RESUMEN -->
    <div class="row g-3 mb-4 align-items-center">
        <div class="col-md-3">
            <div class="tarjeta-resumen">
                <div class="tarjeta-resumen-titulo">Préstamos registrados</div>
                <div class="tarjeta-resumen-numero"><?= (int) $resumen['registrados'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="tarjeta-resumen">
                <div class="tarjeta-resumen-titulo">Préstamos vigentes</div>
                <div class="tarjeta-resumen-numero"><?= (int) $resumen['vigentes'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="tarjeta-resumen">
                <div class="tarjeta-resumen-titulo">Préstamos vencidos</div>
                <div class="tarjeta-resumen-numero"><?= (int) $resumen['vencidos'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <!-- Registrar préstamo todavía está pendiente -->
            <a href="#" class="btn boton-verde fw-bold w-100">+ Registrar préstamo</a>
        </div>
    </div>

    <!-- FILTROS -->
    <form method="GET" action="" class="mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-lg-4">
                <label for="buscar" class="form-label registro-label">Buscar préstamo</label>
                <input type="text" name="buscar" id="buscar" class="form-control campo-login"
                       placeholder="Lector, libro o ID" value="<?= htmlspecialchars($buscar) ?>">
            </div>
            <div class="col-lg-2">
                <label for="estado" class="form-label registro-label">Estado</label>
                <select name="estado" id="estado" class="form-select campo-login">
                    <option value="">Todos los préstamos</option>
                    <option value="vigente" <?= $estado === 'vigente' ? 'selected' : '' ?>>Vigente</option>
                    <option value="vencido" <?= $estado === 'vencido' ? 'selected' : '' ?>>Vencido</option>
                </select>
            </div>
            <div class="col-lg-2">
                <label for="desde" class="form-label registro-label">Desde</label>
                <input type="<?= $desde ? 'date' : 'text' ?>" name="desde" id="desde" class="form-control campo-login"
                       placeholder="DD/MM/AAAA" value="<?= htmlspecialchars($desde) ?>"
                       onfocus="this.type='date'" onblur="if (!this.value) this.type='text'">
            </div>
            <div class="col-lg-2">
                <label for="hasta" class="form-label registro-label">Hasta</label>
                <input type="<?= $hasta ? 'date' : 'text' ?>" name="hasta" id="hasta" class="form-control campo-login"
                       placeholder="DD/MM/AAAA" value="<?= htmlspecialchars($hasta) ?>"
                       onfocus="this.type='date'" onblur="if (!this.value) this.type='text'">
            </div>
            <div class="col-lg-2">
                <button type="submit" class="btn boton-verde w-100 py-2">Buscar</button>
            </div>
        </div>
    </form>

    <!-- TABLA DE PRÉSTAMOS -->
    <div class="border rounded-3 p-2">
        <?php if (mysqli_num_rows($resPrestamos) > 0): ?>
            <div class="table-responsive">
                <table class="table align-middle m-0">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Libro</th>
                            <th>Lector</th>
                            <th>Fecha límite</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prestamo = mysqli_fetch_assoc($resPrestamos)): ?>
                            <?php
                            // Un préstamo "Prestado" se muestra como Vigente o Vencido según la fecha
                            $vencido = ($prestamo['Id_Estatus'] == 1 && $prestamo['Fecha_Devolucion'] < $hoy);
                            if ($prestamo['Id_Estatus'] == 1) {
                                $textoEstado = $vencido ? 'Vencido' : 'Vigente';
                            } else {
                                $textoEstado = $prestamo['Estatus'];
                            }
                            ?>
                            <tr>
                                <td>P<?= str_pad($prestamo['Id_Prestamo'], 3, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($prestamo['Titulo']) ?></td>
                                <td><?= htmlspecialchars($prestamo['Lector']) ?></td>
                                <td><?= date('d/m/Y', strtotime($prestamo['Fecha_Devolucion'])) ?></td>
                                <td class="<?= $vencido ? 'text-danger' : '' ?>"><?= htmlspecialchars($textoEstado) ?></td>
                                <td>
                                    <a href="prestamo_detalle.php?id=<?= $prestamo['Id_Prestamo'] ?>" class="btn btn-outline-secondary fw-bold">Ver detalles</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <p class="fw-bold fs-5 mb-1">Sin resultados</p>
                <p class="texto-secundario">No encontramos préstamos con esos filtros.</p>
                <a href="prestamos.php" class="btn boton-verde">Limpiar filtros</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
