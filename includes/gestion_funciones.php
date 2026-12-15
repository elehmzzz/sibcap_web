<?php
// Funciones sencillas que comparten las páginas de Gestión (privado/).

// Carpeta donde se guardan las portadas (la misma que usa la app: app_sibcap/upload/libros)
define('CARPETA_PORTADAS', __DIR__ . '/../app_sibcap/upload/libros/');
// Dirección pública de las portadas (igual que en catalogo.php e index.php)
define('URL_PORTADAS', 'https://sibcap.com/app_sibcap/');

// Escapa texto para mostrarlo en HTML
function e($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Ventana de éxito (se muestra abierta al cargar la página)
function modal_exito($titulo, $texto, $boton, $url) {
    echo '<div class="gs-modal abierto">';
    echo '  <div class="gs-modal-caja" role="dialog" aria-modal="true">';
    echo '    <h2>' . e($titulo) . '</h2>';
    echo '    <p>' . e($texto) . '</p>';
    echo '    <div class="gs-modal-botones"><a href="' . e($url) . '" class="gs-btn gs-btn-unico">' . e($boton) . '</a></div>';
    echo '  </div>';
    echo '</div>';
}

// Código de préstamo como se ve en el diseño: P003, P009...
function codigo_prestamo($id) {
    return 'P' . str_pad($id, 3, '0', STR_PAD_LEFT);
}

// Siguiente código de ejemplar sugerido para un libro: LIB005-0003
function siguiente_folio($conexion, $idLibro) {
    $stmt = mysqli_prepare($conexion, "SELECT IFNULL(MAX(CAST(SUBSTRING_INDEX(Folio, '-', -1) AS UNSIGNED)), 0) AS ultimo
                                       FROM ejemplar WHERE Id_Libro = ?");
    mysqli_stmt_bind_param($stmt, "i", $idLibro);
    mysqli_stmt_execute($stmt);
    $ultimo = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['ultimo'];
    return 'LIB' . str_pad($idLibro, 3, '0', STR_PAD_LEFT) . '-' . str_pad($ultimo + 1, 4, '0', STR_PAD_LEFT);
}

// Guarda la portada subida. Devuelve la ruta para la BD, '' si no subieron nada, o false si hay error.
function guardar_portada($archivo, &$error) {
    if (!isset($archivo) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error = 'No se pudo subir la imagen.';
        return false;
    }
    if ($archivo['size'] > 2 * 1024 * 1024) {
        $error = 'La imagen debe pesar máximo 2 MB.';
        return false;
    }
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png']) || @getimagesize($archivo['tmp_name']) === false) {
        $error = 'La portada debe ser una imagen JPG, JPEG o PNG.';
        return false;
    }
    if (!is_dir(CARPETA_PORTADAS)) {
        mkdir(CARPETA_PORTADAS, 0755, true);
    }
    $nombre = 'libro_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
    if (!move_uploaded_file($archivo['tmp_name'], CARPETA_PORTADAS . $nombre)) {
        $error = 'No se pudo guardar la imagen en el servidor.';
        return false;
    }
    return 'upload/libros/' . $nombre;
}

// Borra del servidor una portada que ya no se usa
function borrar_portada($ruta) {
    if ($ruta !== null && $ruta !== '') {
        $archivo = CARPETA_PORTADAS . basename($ruta);
        if (is_file($archivo)) {
            unlink($archivo);
        }
    }
}

// ---------- Validaciones que usan varias páginas ----------

// Fecha real con formato AAAA-MM-DD (rechaza 2026-02-30)
function fecha_valida($texto) {
    $fecha = DateTime::createFromFormat('!Y-m-d', $texto);
    return $fecha !== false && $fecha->format('Y-m-d') === $texto;
}

// Solo letras (con acentos) y espacios
function solo_letras($texto) {
    return preg_match('/^[\p{L} ]+$/u', $texto) === 1;
}

// Cuenta letras (para pedir que un nombre no sea solo signos)
function cuenta_letras($texto) {
    return preg_match_all('/\p{L}/u', $texto);
}

// Revisa que un id exista en una tabla (ej. existe_id($conexion, 'categoria', 'Id_Categoria', 3))
function existe_id($conexion, $tabla, $columna, $id) {
    $stmt = mysqli_prepare($conexion, "SELECT 1 FROM $tabla WHERE $columna = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    return mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
}

// Enlace "← Volver a ..." arriba del título de cada pantalla
function boton_volver($url, $texto) {
    echo '<a href="' . e($url) . '" class="gs-volver">';
    echo '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>';
    echo 'Volver a ' . e($texto) . '</a>';
}

// ---------- Paginación ----------
// Cuántos registros se muestran por página en las listas
define('POR_PAGINA', 10);

// Prepara la página actual de un resultado de mysqli.
// Mueve el resultado al primer registro de la página (?pagina=N) y devuelve los datos para paginacion().
// Uso:  $pag = paginar($resultado);
//       $n = 0; while ($n++ < POR_PAGINA && ($fila = mysqli_fetch_assoc($resultado))) { ... }
function paginar($resultado) {
    $total   = mysqli_num_rows($resultado);
    $paginas = max(1, (int) ceil($total / POR_PAGINA));
    $pagina  = (int) ($_GET['pagina'] ?? 1);
    if ($pagina < 1) $pagina = 1;
    if ($pagina > $paginas) $pagina = $paginas;

    $inicio = ($pagina - 1) * POR_PAGINA;
    if ($total > 0) {
        mysqli_data_seek($resultado, $inicio);
    }

    return [
        'total'   => $total,
        'pagina'  => $pagina,
        'paginas' => $paginas,
        'desde'   => $total > 0 ? $inicio + 1 : 0,
        'hasta'   => min($inicio + POR_PAGINA, $total),
    ];
}

// Enlace a otra página conservando los filtros que ya están en la dirección
function url_pagina($numero) {
    $parametros = $_GET;
    $parametros['pagina'] = $numero;
    return '?' . http_build_query($parametros);
}

// Dibuja "Mostrando 1–10 de 23" y los botones de páginas
function paginacion($pag) {
    if ($pag['total'] === 0) {
        return;
    }
    echo '<nav class="gs-paginacion" aria-label="Páginas de resultados">';
    echo '<span class="gs-pag-info">Mostrando ' . $pag['desde'] . '–' . $pag['hasta'] . ' de ' . $pag['total'] . '</span>';

    if ($pag['paginas'] > 1) {
        echo '<div class="gs-pag-botones">';

        // Anterior
        if ($pag['pagina'] > 1) {
            echo '<a class="gs-pag" href="' . e(url_pagina($pag['pagina'] - 1)) . '">&lsaquo; Anterior</a>';
        } else {
            echo '<span class="gs-pag deshabilitado">&lsaquo; Anterior</span>';
        }

        // Números: se muestran hasta 5 alrededor de la página actual
        $primera = max(1, $pag['pagina'] - 2);
        $ultima  = min($pag['paginas'], $primera + 4);
        $primera = max(1, $ultima - 4);
        for ($i = $primera; $i <= $ultima; $i++) {
            if ($i === $pag['pagina']) {
                echo '<span class="gs-pag activo" aria-current="page">' . $i . '</span>';
            } else {
                echo '<a class="gs-pag" href="' . e(url_pagina($i)) . '">' . $i . '</a>';
            }
        }

        // Siguiente
        if ($pag['pagina'] < $pag['paginas']) {
            echo '<a class="gs-pag" href="' . e(url_pagina($pag['pagina'] + 1)) . '">Siguiente &rsaquo;</a>';
        } else {
            echo '<span class="gs-pag deshabilitado">Siguiente &rsaquo;</span>';
        }

        echo '</div>';
    }
    echo '</nav>';
}

// Respuesta secreta: sin espacios de más y en minúsculas, para que "Huejutla " y "huejutla" sean iguales
function normalizar_respuesta($texto) {
    $texto = preg_replace('/\s+/u', ' ', trim((string) $texto));
    return mb_strtolower($texto, 'UTF-8');
}
