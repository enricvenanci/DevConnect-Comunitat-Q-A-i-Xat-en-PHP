<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('login.php');
require_once __DIR__ . '/../bd/conexion.php';

// Este formulario sirve para CREAR y para EDITAR.
// Si la URL lleva ?id=, estamos editando esa pregunta.
$id_bruto = $_GET['id'] ?? '';
$id_pregunta = is_scalar($id_bruto) ? filter_var($id_bruto, FILTER_VALIDATE_INT) : false;
$pregunta = array('titulo' => '', 'descripcion' => '');
$editando = $id_pregunta !== false && $id_pregunta !== null;

// Al editar, cargamos la pregunta, pero solo si es mía (AND id_usuario).
if ($editando) {
    $stmt = $conexion->prepare(
        'SELECT id_pregunta, titulo, descripcion FROM tbl_preguntas
         WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
    );
    $id_usuario = (int) $_SESSION['usuario'];
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $stmt->execute();
    $pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pregunta) {
        http_response_code(404);
        exit('Pregunta no encontrada o no tienes permiso para editarla.');
    }
}

$error = obtener_mensaje_error();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $editando ? 'Editar pregunta' : 'Publicar pregunta'; ?> - DevConnect</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-foro">
    <header class="barra-superior">
        <a class="marca marca-foro" href="dashboard.php"><span class="marca-icono">D</span>DevConnect</a>
        <div class="usuario-activo">Conectado como <strong><?php echo escapar($_SESSION['nom_real']); ?></strong></div>
        <nav class="barra-acciones" aria-label="Cuenta">
            <a class="boton-secundario" href="perfil.php">Mi perfil</a>
            <form action="../procs/logout_proc.php" method="POST">
                <button class="boton-secundario" type="submit">Cerrar sesión</button>
            </form>
        </nav>
    </header>
    <main class="foro-contenedor formulario-pregunta">
        <a class="volver" href="dashboard.php">&larr; Volver a preguntas</a>
        <section class="panel-formulario">
            <span class="auth-etiqueta">Comunidad DevConnect</span>
            <h1><?php echo $editando ? 'Editar pregunta' : 'Publicar una pregunta'; ?></h1>
            <p class="texto-secundario">Describe tu duda con claridad para que la comunidad pueda ayudarte.</p>
            <?php if ($error !== ''): ?>
                <div class="alerta alerta-error" role="alert"><?php echo escapar($error); ?></div>
            <?php endif; ?>
            <!-- multipart/form-data permite enviar archivos junto con los campos del formulario. -->
            <form action="<?php echo $editando ? '../procs/editar_pregunta_proc.php' : '../procs/crear_pregunta_proc.php'; ?>" method="POST" enctype="multipart/form-data">
                <?php if ($editando): ?>
                    <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                <?php endif; ?>
                <div class="campo">
                    <label for="titulo">Título (máximo 200 caracteres)</label>
                    <input type="text" id="titulo" name="titulo" maxlength="200" required
                           value="<?php echo escapar($pregunta['titulo']); ?>">
                </div>
                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="8" maxlength="10000" required><?php echo escapar($pregunta['descripcion']); ?></textarea>
                </div>
                <div class="campo">
                    <!-- Este campo permite elegir un archivo para adjuntarlo a la pregunta. -->
                    <label for="archivo">Adjuntar una imagen o PDF (máximo 2 MB)</label>
                    <input type="file" id="archivo" name="archivo" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf">
                    <p class="texto-secundario">Se permiten imágenes JPG, PNG, GIF, WEBP y documentos PDF. Puedes añadir otro archivo al editar; los existentes se conservan.</p>
                </div>
                <button class="boton-principal boton-ajustado" type="submit">
                    <?php echo $editando ? 'Guardar cambios' : 'Publicar pregunta'; ?>
                </button>
            </form>
        </section>
    </main>
</body>
</html>
