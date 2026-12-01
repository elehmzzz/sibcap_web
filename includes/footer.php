<?php
// Datos de contacto para el pie (así funciona en todas las páginas)
require_once __DIR__ . '/../config2/conexion.php';

$sqlContacto = "SELECT * FROM contacto LIMIT 1";
$resContacto = mysqli_query($conexion, $sqlContacto);
$contacto    = mysqli_fetch_assoc($resContacto);
?>

<footer id="contacto" class="pie text-white py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h3 class="fw-bold">SIBCAP</h3>
                <p class="fs-5 m-0"><?= htmlspecialchars($contacto['Lema']) ?></p>
            </div>
            <div class="col-md-4">
                <h3 class="fw-bold">Navegación</h3>
                <a href="index.php" class="d-block fs-5 text-white text-decoration-none mb-2">Inicio</a>
                <a href="index.php#catalogo" class="d-block fs-5 text-white text-decoration-none mb-2">Catálogo</a>
                <a href="acerca_de.php" class="d-block fs-5 text-white text-decoration-none">Acerca de</a>
            </div>
            <div class="col-md-4">
                <h3 class="fw-bold">Contacto</h3>
                <p class="fs-5 mb-2">Correo: <?= htmlspecialchars($contacto['Correo']) ?></p>
                <p class="fs-5 mb-2">Teléfono: <?= htmlspecialchars($contacto['Telefono']) ?></p>
                <p class="fs-5 mb-2"><?= htmlspecialchars($contacto['Direccion']) ?></p>
                <p class="fs-5 mb-2"><?= htmlspecialchars($contacto['Horario_Semana']) ?></p>
                <p class="fs-5 m-0"><?= htmlspecialchars($contacto['Horario_Fin_Semana']) ?></p>
            </div>
        </div>
        <p class="fs-5 text-center mt-5 mb-0">&copy; 2026 SIBCAP. Derechos reservados.</p>
    </div>
</footer>