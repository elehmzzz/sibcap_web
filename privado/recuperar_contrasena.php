<?php
$titulo = 'Recuperar contraseña';
$seccion = 'perfil';
$rolesPermitidos = ['Lector'];
include __DIR__ . '/../includes/cuenta_diseno_header.php';
?>
<a class="volver-vista" href="panel.php"><span aria-hidden="true">←</span> Volver a Todas mis vistas</a><h1>Recuperar contraseña</h1><section class="caja"><p>Identifica tu cuenta para continuar.</p><form data-paso="pregunta"><label class="form-label" for="cuenta">Nombre de usuario</label><input class="form-control" id="cuenta" required autocomplete="username"><p class="small mt-3">Flujo visual propuesto: la pregunta todavía no existe en la base de datos.</p><div class="acciones"><button class="btn boton-verde">Continuar</button></div></form></section>
<div class="modal fade" id="confirmacion" tabindex="-1" aria-labelledby="titulo-modal" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h4" id="titulo-modal">Confirmar cambios</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><p id="mensaje-modal">¿Quieres revisar la confirmación? En esta demostración no se guarda ningún dato.</p></div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button><button class="btn boton-verde" id="aceptar">Confirmar</button></div></div></div></div>
<?php include __DIR__ . '/../includes/cuenta_diseno_footer.php'; ?>
