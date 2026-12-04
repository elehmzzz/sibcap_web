<?php
// Compatibilidad temporal con las cuentas antiguas del proyecto.
// Las contraseñas nuevas siempre se guardan con password_hash.
function verificar_clave_lector(string $clave, string $guardada): bool {
    if ($guardada === '') return false;
    $informacion = password_get_info($guardada);
    if ($informacion['algo'] !== null && $informacion['algo'] !== 0) {
        return password_verify($clave, $guardada);
    }
    // No tratar como texto un hash reconocido pero dañado.
    if (preg_match('/^\$(?:2[aby]\$|argon2)/', $guardada)) return false;
    return hash_equals($guardada, $clave);
}
