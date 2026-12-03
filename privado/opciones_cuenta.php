<?php
$titulo = 'Mi perfil · Opciones de cuenta';
$seccion = 'perfil';
$rolesPermitidos = ['Lector'];
include __DIR__ . '/../includes/cuenta_diseno_header.php';
?>
<a class="volver-vista" href="perfil.php"><span aria-hidden="true">←</span> Volver a Mi perfil</a><h1>Mi perfil · Opciones de cuenta</h1><section class="caja"><div class="opciones"><a class="opcion" href="editar_perfil.php">Editar información personal<span aria-hidden="true">›</span></a><a class="opcion" href="accesibilidad.php">Accesibilidad<span aria-hidden="true">›</span></a><a class="opcion" href="../cambiar_contrasena.php">Cambiar contraseña<span aria-hidden="true">›</span></a><a class="opcion" href="../logout.php">Cerrar sesión<span aria-hidden="true">›</span></a></div></section>
<div class="modal fade" id="confirmacion" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h4" id="titulo-modal">Confirmar cambios</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="mensaje-modal">¿Quieres revisar la confirmación? En esta demostración no se guarda ningún dato.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn boton-verde" id="aceptar">Confirmar</button></div></div></div></div>
<?php include __DIR__ . '/../includes/cuenta_diseno_footer.php'; ?>
