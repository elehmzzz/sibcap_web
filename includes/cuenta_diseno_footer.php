</div>
<?php
// Reutilizar el pie compartido y cargar Bootstrap local para esta vista.
ob_start();
include __DIR__ . '/panel_footer.php';
$pie = ob_get_clean();
$pie = preg_replace('~<script src="https://cdn.jsdelivr.net/npm/bootstrap[^"]*"></script>~', '<script src="../js/bootstrap.bundle.min.js"></script><script src="../js/vistas_cuenta.js"></script>', $pie);
echo $pie;
?>
