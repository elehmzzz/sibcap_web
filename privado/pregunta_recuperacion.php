<?php
$titulo = 'Verificar respuesta de seguridad';
$seccion = 'perfil';
$rolesPermitidos = ['Lector'];
include __DIR__ . '/../includes/cuenta_diseno_header.php';
?>
<a class="volver-vista" href="recuperar_contrasena.php"><span aria-hidden="true">←</span> Volver a Identificar mi cuenta</a><h1>Verificar respuesta de seguridad</h1><section class="caja"><p class="small">Cuenta de ejemplo: valeria.lopez</p><form data-paso="nueva-clave"><label class="form-label fw-bold" for="respuesta">¿Cuál era el nombre de tu primera mascota?</label><input class="form-control" id="respuesta" required autocomplete="off"><p class="small mt-3">Solo demostración: no se verifica ni guarda ninguna respuesta.</p><div class="acciones"><a class="btn boton-verde" href="recuperar_contrasena.php">Volver</a><button class="btn boton-verde">Continuar</button></div></form></section>
<div class="modal fade" id="confirmacion" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h4" id="titulo-modal">Confirmar cambios</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="mensaje-modal">¿Quieres revisar la confirmación? En esta demostración no se guarda ningún dato.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn boton-verde" id="aceptar">Confirmar</button></div></div></div></div>
<?php include __DIR__ . '/../includes/cuenta_diseno_footer.php'; ?>
