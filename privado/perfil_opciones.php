<?php
$titulo  = 'Opciones de cuenta';
$seccion = 'perfil';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css" rel="stylesheet">

<div class="gs">
    <h1 class="gs-titulo">Opciones de cuenta</h1>

    <div class="gs-tarjeta pf-opciones">
        <a href="perfil_editar.php">Editar información personal <i class="bi bi-chevron-right"></i></a>
        <?php if ($rol === 'Lector'): ?>
            <a href="perfil_accesibilidad.php">Accesibilidad <i class="bi bi-chevron-right"></i></a>
        <?php endif; ?>
        <a href="../cambiar_contrasena.php">Cambiar contraseña <i class="bi bi-chevron-right"></i></a>
        <a href="../logout.php">Cerrar sesión <i class="bi bi-chevron-right"></i></a>
    </div>

    <a href="perfil.php" class="gs-btn gs-btn-borde">Volver a Mi perfil</a>
</div>

<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
