<?php
// Si la página ya trajo los datos (como contacto.php), no se vuelven a consultar
if (!isset($contacto)) {
    require_once __DIR__ . '/../config2/conexion.php';
    $resContacto = mysqli_query($conexion, "SELECT * FROM contacto LIMIT 1");
    $contacto    = $resContacto ? mysqli_fetch_assoc($resContacto) : null;
}
$contacto = $contacto ?: [];
?>

<footer class="pie text-white py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h3 class="fw-bold">SIBCAP</h3>
                <p class="fs-5 m-0"><?= htmlspecialchars($contacto['Lema'] ?? '') ?></p>
            </div>
            <div class="col-md-4">
                <h3 class="fw-bold">Navegación</h3>
                <a href="index.php" class="d-block fs-5 text-white text-decoration-none mb-2">Inicio</a>
                <a href="catalogo.php" class="d-block fs-5 text-white text-decoration-none mb-2">Catálogo</a>
                <a href="acerca_de.php" class="d-block fs-5 text-white text-decoration-none mb-2">Acerca de</a>
                <a href="preguntas_frecuentes.php" class="d-block fs-5 text-white text-decoration-none mb-2">Ayuda</a>
                <a href="contacto.php" class="d-block fs-5 text-white text-decoration-none">Contacto</a>
            </div>
            <div class="col-md-4">
                <h3 class="fw-bold">Contacto</h3>
                <p class="fs-5 mb-2">Correo: <?= htmlspecialchars($contacto['Correo'] ?? '') ?></p>
                <p class="fs-5 mb-2">Teléfono: <?= htmlspecialchars($contacto['Telefono'] ?? '') ?></p>
                <p class="fs-5 mb-2"><?= htmlspecialchars($contacto['Direccion'] ?? '') ?></p>
                <p class="fs-5 mb-2"><?= htmlspecialchars($contacto['Horario_Semana'] ?? '') ?></p>
                <p class="fs-5 m-0"><?= htmlspecialchars($contacto['Horario_Fin_Semana'] ?? '') ?></p>
            </div>
        </div>
        <p class="fs-5 text-center mt-5 mb-0">&copy; 2026 SIBCAP. Derechos reservados.</p>
    </div>
</footer>