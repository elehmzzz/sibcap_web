<?php
// Página de inicio del panel: cada rol entra directo a su sección principal
session_start();

if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}

header('Location: ' . ($_SESSION['rol'] === 'Lector' ? 'mis_prestamos.php' : 'prestamos.php'));
exit;
