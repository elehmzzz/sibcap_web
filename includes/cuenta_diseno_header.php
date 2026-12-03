<?php
// Pantallas de diseño: no consultan ni modifican la base de datos.
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['id'], $_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if (!in_array($_SESSION['rol'], $rolesPermitidos, true)) {
    http_response_code(403);
    exit('Esta pantalla no corresponde a tu tipo de cuenta.');
}
include __DIR__ . '/panel_header.php';
?>
<link rel="stylesheet" href="../css/vistas_cuenta.css">
<div class="vistas-cuenta">
<div class="alert alert-info" role="status">Vista de diseño: los datos son ficticios y los formularios todavía no guardan cambios.</div>
