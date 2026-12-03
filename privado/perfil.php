<?php
$titulo = 'Mi perfil · Información de cuenta';
$seccion = 'perfil';
$rolesPermitidos = ['Lector'];
include __DIR__ . '/../includes/cuenta_diseno_header.php';
?>
<h1>Mi perfil · Información de cuenta</h1><section class="caja"><h2 class="h4">Valeria López</h2><p class="fw-bold">Lector · Cuenta activa</p><h3 class="h6 mt-4">MIS DATOS</h3><dl class="datos"><div><dt>Nombre(s)</dt><dd>Valeria</dd></div><div><dt>Apellido paterno</dt><dd>López</dd></div><div><dt>Apellido materno</dt><dd>García</dd></div><div><dt>Correo electrónico</dt><dd>valeria@ejemplo.mx</dd></div><div><dt>Usuario</dt><dd>valeria.lopez</dd></div><div><dt>Teléfono</dt><dd>771 000 0000</dd></div></dl><div class="acciones"><a class="btn boton-verde" href="opciones_cuenta.php">Opciones de cuenta</a></div></section>
<div class="modal fade" id="confirmacion" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h4" id="titulo-modal">Confirmar cambios</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="mensaje-modal">¿Quieres revisar la confirmación? En esta demostración no se guarda ningún dato.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn boton-verde" id="aceptar">Confirmar</button></div></div></div></div>
<?php include __DIR__ . '/../includes/cuenta_diseno_footer.php'; ?>
