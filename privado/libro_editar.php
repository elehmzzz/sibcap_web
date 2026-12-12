<?php
session_start();

// Candado: solo Administrador
if (!isset($_SESSION['rol'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['rol'] !== 'Administrador') {
    header('Location: panel.php');
    exit;
}

require_once __DIR__ . '/../config2/conexion.php';
require_once __DIR__ . '/../includes/gestion_funciones.php';

$id = (int) ($_GET['id'] ?? 0);

// Datos actuales del libro
$stmt = mysqli_prepare($conexion, "SELECT * FROM libro WHERE Id_Libro = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$libro = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$libro) {
    header('Location: libros.php');
    exit;
}

// Listas para los desplegables
$autores = [];
$nombreAutor = '';
$res = mysqli_query($conexion, "SELECT Id_Autor, CONCAT_WS(' ', NULLIF(Nombres, ''), NULLIF(Apellido_Paterno, ''), NULLIF(Apellido_Materno, '')) AS Nombre
                                FROM autor ORDER BY Nombre");
while ($fila = mysqli_fetch_assoc($res)) {
    $autores[$fila['Nombre']] = $fila['Id_Autor'];
    if ((int) $fila['Id_Autor'] === (int) $libro['Id_Autor']) $nombreAutor = $fila['Nombre'];
}
$editoriales = [];
$nombreEditorial = '';
$res = mysqli_query($conexion, "SELECT Id_Editorial, Nombre_Editorial FROM editorial ORDER BY Nombre_Editorial");
while ($fila = mysqli_fetch_assoc($res)) {
    $editoriales[$fila['Nombre_Editorial']] = $fila['Id_Editorial'];
    if ((int) $fila['Id_Editorial'] === (int) $libro['Id_Editorial']) $nombreEditorial = $fila['Nombre_Editorial'];
}
$generos = mysqli_query($conexion, "SELECT Id_Categoria, Nombre_Categoria FROM categoria ORDER BY Nombre_Categoria");

function buscar_id($nombre, $lista) {
    foreach ($lista as $texto => $idLista) {
        if (mb_strtolower($texto) === mb_strtolower(trim($nombre))) {
            return $idLista;
        }
    }
    return 0;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo_libro = trim(preg_replace('/\s+/', ' ', $_POST['titulo'] ?? ''));
    $isbnEscrito  = trim($_POST['isbn'] ?? '');
    $isbn         = str_replace('-', '', $isbnEscrito);   // se guarda sin guiones
    $id_autor     = buscar_id($_POST['autor'] ?? '', $autores);
    $id_editorial = buscar_id($_POST['editorial'] ?? '', $editoriales);
    $id_categoria = (int) ($_POST['id_categoria'] ?? 0);
    $sinopsis     = trim($_POST['sinopsis'] ?? '');
    $quitar       = ($_POST['eliminar_portada'] ?? '0') === '1';

    if ($titulo_libro === '' || $isbn === '') {
        $error = 'Escribe el título y el ISBN del libro.';
    } elseif (mb_strlen($titulo_libro) < 2 || mb_strlen($titulo_libro) > 150) {
        $error = 'El título debe tener de 2 a 150 caracteres.';
    } elseif (!preg_match('/[\p{L}0-9]/u', $titulo_libro)) {
        $error = 'El título debe llevar letras o números.';
    } elseif (!preg_match('/^[0-9-]+$/', $isbnEscrito)) {
        $error = 'El ISBN solo puede llevar números y guiones.';
    } elseif (strlen($isbn) !== 10 && strlen($isbn) !== 13) {
        $error = 'El ISBN debe tener 10 o 13 dígitos (puede llevar guiones).';
    } elseif ($id_autor === 0) {
        $error = 'Elige un autor de la lista o regístralo primero.';
    } elseif ($id_editorial === 0) {
        $error = 'Elige una editorial de la lista o regístrala primero.';
    } elseif ($id_categoria === 0 || !existe_id($conexion, 'categoria', 'Id_Categoria', $id_categoria)) {
        $error = 'Selecciona un género de la lista.';
    } elseif (mb_strlen($sinopsis) > 2000) {
        $error = 'La descripción debe tener máximo 2000 caracteres.';
    }

    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT Id_Libro FROM libro WHERE ISBN = ? AND Id_Libro <> ?");
        mysqli_stmt_bind_param($stmt, "si", $isbn, $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ya existe otro libro registrado con ese ISBN.';
        }
    }

    // Portada: nueva, quitar la actual, o dejarla igual
    $portadaBD = $libro['Portada_URL'];
    if ($error === '') {
        $nueva = guardar_portada($_FILES['portada'] ?? null, $error);
        if ($nueva !== false && $nueva !== '') {
            borrar_portada($libro['Portada_URL']);
            $portadaBD = $nueva;
        } elseif ($nueva === '' && $quitar) {
            borrar_portada($libro['Portada_URL']);
            $portadaBD = null;
        }
    }

    if ($error === '') {
        $sinopsisBD = ($sinopsis === '') ? null : $sinopsis;

        $stmt = mysqli_prepare($conexion, "UPDATE libro
                                           SET ISBN = ?, Titulo = ?, Sinopsis = ?, Portada_URL = ?, Id_Autor = ?, Id_Editorial = ?, Id_Categoria = ?
                                           WHERE Id_Libro = ?");
        mysqli_stmt_bind_param($stmt, "ssssiiii", $isbn, $titulo_libro, $sinopsisBD, $portadaBD, $id_autor, $id_editorial, $id_categoria, $id);
        mysqli_stmt_execute($stmt);

        header('Location: libro_editar.php?id=' . $id . '&ok=1');
        exit;
    }
}

// Valores que se muestran en el formulario
$v_titulo    = $_POST['titulo']    ?? $libro['Titulo'];
$v_isbn      = $_POST['isbn']      ?? $libro['ISBN'];
$v_autor     = $_POST['autor']     ?? $nombreAutor;
$v_editorial = $_POST['editorial'] ?? $nombreEditorial;
$v_categoria = (int) ($_POST['id_categoria'] ?? $libro['Id_Categoria']);
$v_sinopsis  = $_POST['sinopsis']  ?? $libro['Sinopsis'];

$titulo  = 'Editar libro';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('libros.php', 'Gestionar libros'); ?>
    <h1 class="gs-titulo">Editar libro</h1>
    <p class="gs-texto">Actualiza los datos bibliográficos y la portada.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="libro_editar.php?id=<?= $id ?>" enctype="multipart/form-data" id="formLibro" data-validar novalidate data-clave="libro_<?= $id ?>"
          data-confirmar="¿Guardar cambios?"
          data-mensaje="¿Confirmas actualizar los datos de «{titulo}»?">
        <input type="hidden" name="eliminar_portada" id="eliminar_portada" value="0">

        <div class="gs-libro">
            <div>
                <h2 class="gs-tarjeta-titulo mb-4">Datos bibliográficos</h2>

                <div class="gs-grupo">
                    <label for="titulo" class="gs-etiqueta">Título del libro</label>
                    <input type="text" name="titulo" id="titulo" class="gs-campo" minlength="2" maxlength="150" value="<?= e($v_titulo) ?>" required>
                </div>

                <div class="gs-grupo">
                    <label for="isbn" class="gs-etiqueta">ISBN</label>
                    <input type="text" name="isbn" id="isbn" class="gs-campo" maxlength="17" inputmode="numeric" pattern="[0-9\-]{10,17}" data-msg="El ISBN solo lleva números y guiones (10 o 13 dígitos)." data-isbn value="<?= e($v_isbn) ?>" required>
                </div>

                <div class="gs-grupo">
                    <label for="autor" class="gs-etiqueta">Autor</label>
                    <input type="text" name="autor" id="autor" list="listaAutores" class="gs-campo" data-en-lista="Elige un autor de la lista o regístralo con el botón de abajo." placeholder="Buscar autor por nombre..."
                           value="<?= e($v_autor) ?>" autocomplete="off" required>
                    <datalist id="listaAutores">
                        <?php foreach ($autores as $nombre => $idA): ?><option value="<?= e($nombre) ?>"><?php endforeach; ?>
                    </datalist>
                    <div class="gs-agregar"><a href="autor_registrar.php?volver=editar&id=<?= $id ?>" class="gs-btn" data-guardar-libro>+ Registrar nuevo autor</a></div>
                </div>

                <div class="gs-grupo">
                    <label for="editorial" class="gs-etiqueta">Editorial</label>
                    <input type="text" name="editorial" id="editorial" list="listaEditoriales" class="gs-campo" data-en-lista="Elige una editorial de la lista o regístrala con el botón de abajo." placeholder="Seleccionar editorial"
                           value="<?= e($v_editorial) ?>" autocomplete="off" required>
                    <datalist id="listaEditoriales">
                        <?php foreach ($editoriales as $nombre => $idE): ?><option value="<?= e($nombre) ?>"><?php endforeach; ?>
                    </datalist>
                    <div class="gs-agregar"><a href="editorial_registrar.php?volver=editar&id=<?= $id ?>" class="gs-btn" data-guardar-libro>+ Registrar nueva editorial</a></div>
                </div>

                <div class="gs-grupo">
                    <label for="id_categoria" class="gs-etiqueta">Género</label>
                    <select name="id_categoria" id="id_categoria" class="gs-campo" required>
                        <option value="">Seleccionar género</option>
                        <?php while ($g = mysqli_fetch_assoc($generos)): ?>
                            <option value="<?= $g['Id_Categoria'] ?>" <?= $v_categoria === (int) $g['Id_Categoria'] ? 'selected' : '' ?>><?= e($g['Nombre_Categoria']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <div class="gs-agregar"><a href="genero_registrar.php?volver=editar&id=<?= $id ?>" class="gs-btn" data-guardar-libro>+ Registrar nuevo género</a></div>
                </div>
            </div>

            <!-- Portada -->
            <div class="gs-portada">
                <h3>Portada del libro</h3>
                <div class="gs-portada-caja" id="portadaCaja" data-vacio="Vista previa">
                    <?php if (!empty($libro['Portada_URL'])): ?>
                        <img src="<?= URL_PORTADAS . e($libro['Portada_URL']) ?>" alt="Portada actual"
                             onerror="this.parentNode.textContent='Vista previa'">
                    <?php else: ?>
                        Vista previa
                    <?php endif; ?>
                </div>
                <input type="file" name="portada" id="portada" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-tipos="jpg,jpeg,png" data-max-mb="2" hidden>
                <button type="button" class="gs-btn" data-elegir-portada>Cambiar imagen</button>
                <small>JPG, JPEG o PNG</small>
                <button type="button" class="gs-enlace" data-quitar-portada>Eliminar imagen</button>
            </div>
        </div>

        <div class="gs-grupo mt-2">
            <label for="sinopsis" class="gs-etiqueta">Descripción</label>
            <textarea name="sinopsis" id="sinopsis" class="gs-campo" maxlength="2000" data-contador placeholder="Escribe o actualiza la sinopsis del libro..."><?= e($v_sinopsis) ?></textarea>
        </div>

        <div class="gs-pie-form">
            <p class="gs-nota" style="font-size:16px">Los ejemplares se registran por separado.</p>
            <div class="gs-acciones">
                <a href="libros.php" class="gs-btn gs-btn-borde">Cancelar</a>
                <button type="submit" class="gs-btn">Guardar cambios</button>
            </div>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Cambios guardados', 'Los datos del libro se actualizaron correctamente.', 'Volver a Gestionar libros', 'libros.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
