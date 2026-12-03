<?php
// Autorización y formato compartidos por la lista y el detalle del lector.
if (session_status() === PHP_SESSION_NONE) session_start();
header('Cache-Control: no-store');
$idLector = filter_var($_SESSION['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$idLector) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['rol'] ?? '') !== 'Lector') {
    http_response_code(403);
    exit('Esta pantalla corresponde a una cuenta de lector.');
}
function escapar_prestamo($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function fecha_prestamo($valor) {
    if (!$valor) return 'Pendiente';
    $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $fecha ? $fecha->format('d/m/Y') : 'No disponible';
}
function dinero_prestamo($valor) {
    return '$' . number_format((float) $valor, 2) . ' MXN';
}
function estado_prestamo($fila) {
    if ((int) $fila['Id_Estatus'] !== 1) return $fila['Estatus'];
    return !empty($fila['Vencido']) ? 'Vencido' : 'Vigente';
}
