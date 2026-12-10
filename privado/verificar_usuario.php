<?php
// Revisa mientras se escribe si un usuario o correo ya existe (lo usa Registrar personal).
// Responde en JSON: {"existe": true} o {"existe": false}
session_start();
header('Content-Type: application/json; charset=utf-8');

// Candado: solo Administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    http_response_code(403);
    echo json_encode(['existe' => false]);
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';

$campo = $_GET['campo'] ?? '';
$valor = trim($_GET['valor'] ?? '');
$existe = false;

if ($valor !== '' && mb_strlen($valor) <= 100) {
    if ($campo === 'usuario') {
        // El usuario no se puede repetir con otro trabajador ni con un lector (comparten el inicio de sesión)
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM bibliotecario WHERE LOWER(Nombre_Usuario) = LOWER(?)
                                           UNION ALL
                                           SELECT 1 FROM lector WHERE LOWER(Nombre_Usuario) = LOWER(?)");
        mysqli_stmt_bind_param($stmt, "ss", $valor, $valor);
        mysqli_stmt_execute($stmt);
        $existe = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    } elseif ($campo === 'correo') {
        $stmt = mysqli_prepare($conexion, "SELECT 1 FROM bibliotecario WHERE LOWER(Correo) = LOWER(?)");
        mysqli_stmt_bind_param($stmt, "s", $valor);
        mysqli_stmt_execute($stmt);
        $existe = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    }
}

echo json_encode(['existe' => $existe]);
