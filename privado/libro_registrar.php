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

// Listas para los desplegables
$autores = [];      // nombre completo => id
$res = mysqli_query($conexion, "SELECT Id_Autor, CONCAT_WS(' ', NULLIF(Nombres, ''), NULLIF(Apellido_Paterno, ''), NULLIF(Apellido_Materno, '')) AS Nombre
                                FROM autor ORDER BY Nombre");
while ($fila = mysqli_fetch_assoc($res)) {
    $autores[$fila['Nombre']] = $fila['Id_Autor'];
}
$editoriales = [];  // nombre => id
$res = mysqli_query($conexion, "SELECT Id_Editorial, Nombre_Editorial FROM editorial ORDER BY Nombre_Editorial");
while ($fila = mysqli_fetch_assoc($res)) {
    $editoriales[$fila['Nombre_Editorial']] = $fila['Id_Editorial'];
}
$generos = mysqli_query($conexion, "SELECT Id_Categoria, Nombre_Categoria FROM categoria ORDER BY Nombre_Categoria");

// Busca el id de un nombre escrito en el campo (sin importar mayúsculas)
function buscar_id($nombre, $lista) {
    foreach ($lista as $texto => $id) {
        if (mb_strtolower($texto) === mb_strtolower(trim($nombre))) {
            return $id;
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

    // ISBN repetido
    if ($error === '') {
        $stmt = mysqli_prepare($conexion, "SELECT Id_Libro FROM libro WHERE ISBN = ?");
        mysqli_stmt_bind_param($stmt, "s", $isbn);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            $error = 'Ya existe un libro registrado con ese ISBN.';
        }
    }

    // Portada (opcional)
    $portada = '';
    if ($error === '') {
        $portada = guardar_portada($_FILES['portada'] ?? null, $error);
    }

    if ($error === '') {
        $sinopsisBD = ($sinopsis === '') ? null : $sinopsis;
        $portadaBD  = ($portada === '') ? null : $portada;

        $stmt = mysqli_prepare($conexion, "INSERT INTO libro (ISBN, Titulo, Sinopsis, Portada_URL, Fecha_Adquisicion, Id_Autor, Id_Editorial, Id_Categoria)
                                           VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssiii", $isbn, $titulo_libro, $sinopsisBD, $portadaBD, $id_autor, $id_editorial, $id_categoria);
        mysqli_stmt_execute($stmt);

        header('Location: libro_registrar.php?ok=1');
        exit;
    }
}

$titulo  = 'Registrar nuevo libro';
$seccion = 'gestion';
include __DIR__ . '/../includes/panel_header.php';
?>
<link href="../css/gestion.css?v=<?= filemtime(__DIR__ . '/../css/gestion.css') ?>" rel="stylesheet">

<div class="gs">
    <?php boton_volver('libros.php', 'Gestionar libros'); ?>
    <h1 class="gs-titulo">Registrar nuevo libro</h1>
    <p class="gs-texto">Agrega los datos bibliográficos del título.</p>

    <?php if ($error): ?>
        <div class="gs-aviso gs-aviso-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="libro_registrar.php" enctype="multipart/form-data" id="formLibro" data-validar novalidate data-clave="libro_nuevo"
          data-confirmar="¿Registrar nuevo libro?"
          data-mensaje="¿Confirmas guardar este título con el autor, editorial, ISBN, género y descripción seleccionados?">

        <div class="gs-libro">
            <div>
                <h2 class="gs-tarjeta-titulo mb-4">Datos bibliográficos</h2>

                <div class="gs-grupo">
                    <label for="titulo" class="gs-etiqueta">Título del libro</label>
                    <input type="text" name="titulo" id="titulo" class="gs-campo" placeholder="Escribe el título" minlength="2" maxlength="150"
                           value="<?= e($_POST['titulo'] ?? '') ?>" required>
                </div>

                <div class="gs-grupo">
                    <label for="isbn" class="gs-etiqueta">ISBN</label>
                    <input type="text" name="isbn" id="isbn" class="gs-campo" placeholder="Ej. 978-84-7888-719-4" maxlength="17" inputmode="numeric" pattern="[0-9\-]{10,17}" data-msg="El ISBN solo lleva números y guiones (10 o 13 dígitos)." data-isbn
                           value="<?= e($_POST['isbn'] ?? '') ?>" required>
                </div>

                <div class="gs-grupo">
                    <label for="autor" class="gs-etiqueta">Autor</label>
                    <input type="text" name="autor" id="autor" list="listaAutores" class="gs-campo" data-en-lista="Elige un autor de la lista o regístralo con el botón de abajo." placeholder="Buscar autor por nombre..."
                           value="<?= e($_POST['autor'] ?? '') ?>" autocomplete="off" required>
                    <datalist id="listaAutores">
                        <?php foreach ($autores as $nombre => $id): ?><option value="<?= e($nombre) ?>"><?php endforeach; ?>
                    </datalist>
                    <div class="gs-agregar"><a href="autor_registrar.php?volver=registrar" class="gs-btn" data-guardar-libro>+ Registrar nuevo autor</a></div>
                </div>

                <div class="gs-grupo">
                    <label for="editorial" class="gs-etiqueta">Editorial</label>
                    <input type="text" name="editorial" id="editorial" list="listaEditoriales" class="gs-campo" data-en-lista="Elige una editorial de la lista o regístrala con el botón de abajo." placeholder="Buscar editorial por nombre..."
                           value="<?= e($_POST['editorial'] ?? '') ?>" autocomplete="off" required>
                    <datalist id="listaEditoriales">
                        <?php foreach ($editoriales as $nombre => $id): ?><option value="<?= e($nombre) ?>"><?php endforeach; ?>
                    </datalist>
                    <div class="gs-agregar"><a href="editorial_registrar.php?volver=registrar" class="gs-btn" data-guardar-libro>+ Registrar nueva editorial</a></div>
                </div>

                <div class="gs-grupo">
                    <label for="id_categoria" class="gs-etiqueta">Género</label>
                    <select name="id_categoria" id="id_categoria" class="gs-campo" required>
                        <option value="">Seleccionar género</option>
                        <?php while ($g = mysqli_fetch_assoc($generos)): ?>
                            <option value="<?= $g['Id_Categoria'] ?>" <?= (int) ($_POST['id_categoria'] ?? 0) === (int) $g['Id_Categoria'] ? 'selected' : '' ?>><?= e($g['Nombre_Categoria']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <div class="gs-agregar"><a href="genero_registrar.php?volver=registrar" class="gs-btn" data-guardar-libro>+ Registrar nuevo género</a></div>
                </div>
            </div>

            <!-- Portada -->
            <div class="gs-portada">
                <h3>Portada del libro</h3>
                <div class="gs-portada-caja" id="portadaCaja" data-vacio="Sin imagen">Sin imagen</div>
                <input type="file" name="portada" id="portada" accept=".jpg,.jpeg,.png,image/jpeg,image/png" data-tipos="jpg,jpeg,png" data-max-mb="2" hidden>
                <button type="button" class="gs-btn" data-elegir-portada>Seleccionar imagen</button>
                <small>JPG, JPEG o PNG</small>
                <button type="button" class="gs-enlace" data-elegir-portada>Cambiar imagen</button>
                &nbsp;/&nbsp;
                <button type="button" class="gs-enlace" data-quitar-portada>Eliminar</button>
            </div>
        </div>

        <div class="gs-grupo mt-2">
            <label for="sinopsis" class="gs-etiqueta">Descripción</label>
            <textarea name="sinopsis" id="sinopsis" class="gs-campo" maxlength="2000" data-contador placeholder="Escribe una sinopsis o descripción del libro..."><?= e($_POST['sinopsis'] ?? '') ?></textarea>
        </div>

        <div class="gs-pie-form">
            <p class="gs-nota" style="font-size:16px">Los ejemplares se registran por separado.</p>
            <button type="submit" class="gs-btn">Registrar libro</button>
        </div>
    </form>
</div>

<?php if (isset($_GET['ok'])) {
    modal_exito('Libro registrado', 'El libro fue agregado al catálogo. Ya puedes registrar sus ejemplares.', 'Volver a Gestionar libros', 'libros.php');
} ?>

<script src="../js/gestion.js?v=<?= filemtime(__DIR__ . '/../js/gestion.js') ?>"></script>
<?php include __DIR__ . '/../includes/panel_footer.php'; ?>
