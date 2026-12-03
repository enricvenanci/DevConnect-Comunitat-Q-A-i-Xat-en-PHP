<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('login.php');
require_once __DIR__ . '/../bd/conexion.php';

// id de la pregunta que viene en la URL (pregunta.php?id=5).
$id_bruto = $_GET['id'] ?? '';
$id_pregunta = is_scalar($id_bruto) ? filter_var($id_bruto, FILTER_VALIDATE_INT) : false;
$id_usuario_sesion = (int) $_SESSION['usuario'];
if (!$id_pregunta || $id_pregunta < 1) {
    http_response_code(404);
    exit('Pregunta no encontrada.');
}

// Cargamos la pregunta con su autor, el total de likes y si yo le he dado like.
$stmt = $conexion->prepare(
    'SELECT p.id_pregunta, p.id_usuario, p.titulo, p.descripcion, p.hora_subida,
            u.username, u.nombre,
            (SELECT COUNT(*) FROM tbl_likes_preguntas lp WHERE lp.id_pregunta = p.id_pregunta) AS total_likes,
            (SELECT COUNT(*) FROM tbl_likes_preguntas lp
             WHERE lp.id_pregunta = p.id_pregunta AND lp.id_usuario = :id_usuario_like) AS ha_dado_like
     FROM tbl_preguntas p INNER JOIN tbl_usuarios u ON u.id_usuario = p.id_usuario
     WHERE p.id_pregunta = :id_pregunta'
);
$stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
$stmt->bindParam(':id_usuario_like', $id_usuario_sesion, PDO::PARAM_INT);
$stmt->execute();
$pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pregunta) {
    http_response_code(404);
    exit('Pregunta no encontrada.');
}

// Cargamos las respuestas de la pregunta, de la más nueva a la más antigua.
$stmt = $conexion->prepare(
    'SELECT r.id_respuesta, r.contenido, r.hora_subida, u.username, u.nombre,
            (SELECT COUNT(*) FROM tbl_likes_respuestas lr WHERE lr.id_respuesta = r.id_respuesta) AS total_likes,
            (SELECT COUNT(*) FROM tbl_likes_respuestas lr
             WHERE lr.id_respuesta = r.id_respuesta AND lr.id_usuario = :id_usuario_like) AS ha_dado_like
     FROM tbl_respuestas r INNER JOIN tbl_usuarios u ON u.id_usuario = r.id_usuario
     WHERE r.id_pregunta = :id_pregunta
     ORDER BY r.hora_subida DESC, r.id_respuesta DESC'
);
$stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
$stmt->bindParam(':id_usuario_like', $id_usuario_sesion, PDO::PARAM_INT);
$stmt->execute();
$respuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Busca los archivos adjuntos a la pregunta.
$stmt = $conexion->prepare(
    'SELECT ruta_archivo, nombre_original_archivo, tipo_archivo
     FROM tbl_adjuntos_preguntas WHERE id_pregunta = :id_pregunta
     ORDER BY hora_subida, id_adjunto'
);
$stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
$stmt->execute();
$adjuntos_pregunta = $stmt->fetchAll(PDO::FETCH_ASSOC);

$adjuntos_respuestas = array();
if (!empty($respuestas)) {
    // Busca los archivos de las respuestas para mostrarlos junto a cada una.
    $stmt = $conexion->prepare(
        'SELECT a.id_respuesta, a.ruta_archivo, a.nombre_original_archivo, a.tipo_archivo
         FROM tbl_adjuntos_respuestas a
         INNER JOIN tbl_respuestas r ON r.id_respuesta = a.id_respuesta
         WHERE r.id_pregunta = :id_pregunta
         ORDER BY a.hora_subida, a.id_adjunto'
    );
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $adjunto) {
        $adjuntos_respuestas[$adjunto['id_respuesta']][] = $adjunto;
    }
}
$error = obtener_mensaje_error();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapar($pregunta['titulo']); ?> - DevConnect</title>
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

    <main class="foro-contenedor foro-detalle">
        <a class="volver" href="dashboard.php">&larr; Volver a preguntas</a>
        <?php if ($error !== ''): ?>
            <div class="alerta alerta-error" role="alert"><?php echo escapar($error); ?></div>
        <?php endif; ?>
        <article class="tarjeta-pregunta pregunta-detalle">
            <div class="pregunta-meta">
                <span>Por <strong><?php echo escapar($pregunta['nombre']); ?></strong>
                    (@<?php echo escapar($pregunta['username']); ?>)</span>
                <time datetime="<?php echo escapar($pregunta['hora_subida']); ?>">
                    <?php echo date('d/m/Y H:i', strtotime($pregunta['hora_subida'])); ?>
                </time>
            </div>
            <h1><?php echo escapar($pregunta['titulo']); ?></h1>
            <p class="texto-pregunta"><?php echo nl2br(escapar($pregunta['descripcion'])); ?></p>
            <?php if (!empty($adjuntos_pregunta)): ?>
                <div class="lista-adjuntos">
                    <?php foreach ($adjuntos_pregunta as $adjunto): ?>
                        <!-- Muestra una vista previa para imágenes y un enlace para los demás archivos. -->
                        <a class="adjunto-archivo" href="../<?php echo escapar($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                            <?php if (strpos($adjunto['tipo_archivo'], 'image/') === 0): ?>
                                <img src="../<?php echo escapar($adjunto['ruta_archivo']); ?>" alt="<?php echo escapar($adjunto['nombre_original_archivo']); ?>">
                            <?php else: ?>
                                <span><?php echo escapar($adjunto['nombre_original_archivo']); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form class="form-like" action="../procs/like_proc.php" method="POST">
                <input type="hidden" name="tipo" value="pregunta">
                <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                <button class="boton-like <?php echo (int) $pregunta['ha_dado_like'] === 1 ? 'like-activo' : ''; ?>" type="submit">
                    &#9829; Me gusta <span><?php echo (int) $pregunta['total_likes']; ?></span>
                </button>
            </form>
            <?php if ((int) $pregunta['id_usuario'] === (int) $_SESSION['usuario']): ?>
                <a class="boton-secundario" href="pregunta_form.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">Editar pregunta</a>
            <?php endif; ?>
        </article>

        <section class="seccion-respuestas">
            <h2>Respuestas <span class="contador"><?php echo count($respuestas); ?></span></h2>
            <?php if (empty($respuestas)): ?>
                <p class="texto-secundario">Todavía no hay respuestas. Puedes iniciar la conversación.</p>
            <?php else: ?>
                <div class="lista-respuestas">
                    <?php foreach ($respuestas as $respuesta): ?>
                        <article class="tarjeta-respuesta" id="respuesta-<?php echo (int) $respuesta['id_respuesta']; ?>">
                            <div class="pregunta-meta">
                                <span><strong><?php echo escapar($respuesta['nombre']); ?></strong>
                                    (@<?php echo escapar($respuesta['username']); ?>)</span>
                                <time datetime="<?php echo escapar($respuesta['hora_subida']); ?>">
                                    <?php echo date('d/m/Y H:i', strtotime($respuesta['hora_subida'])); ?>
                                </time>
                            </div>
                            <p><?php echo nl2br(escapar($respuesta['contenido'])); ?></p>
                            <?php if (!empty($adjuntos_respuestas[$respuesta['id_respuesta']])): ?>
                                <div class="lista-adjuntos">
                                    <?php foreach ($adjuntos_respuestas[$respuesta['id_respuesta']] as $adjunto): ?>
                                        <!-- Muestra una vista previa para imágenes y un enlace para los demás archivos. -->
                                        <a class="adjunto-archivo" href="../<?php echo escapar($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                            <?php if (strpos($adjunto['tipo_archivo'], 'image/') === 0): ?>
                                                <img src="../<?php echo escapar($adjunto['ruta_archivo']); ?>" alt="<?php echo escapar($adjunto['nombre_original_archivo']); ?>">
                                            <?php else: ?>
                                                <span><?php echo escapar($adjunto['nombre_original_archivo']); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <form class="form-like" action="../procs/like_proc.php" method="POST">
                                <input type="hidden" name="tipo" value="respuesta">
                                <input type="hidden" name="id_respuesta" value="<?php echo (int) $respuesta['id_respuesta']; ?>">
                                <button class="boton-like <?php echo (int) $respuesta['ha_dado_like'] === 1 ? 'like-activo' : ''; ?>" type="submit">
                                    &#9829; Me gusta <span><?php echo (int) $respuesta['total_likes']; ?></span>
                                </button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Formulario para publicar una respuesta (lo procesa procs/respuesta_proc.php) -->
        <section class="panel-formulario">
            <h2>Tu respuesta</h2>
            <!-- multipart/form-data permite enviar archivos junto con los campos del formulario. -->
            <form action="../procs/respuesta_proc.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                <div class="campo">
                    <label for="contenido">Escribe una respuesta (máximo 500 caracteres)</label>
                    <textarea id="contenido" name="contenido" maxlength="500" rows="5" required></textarea>
                </div>
                <div class="campo">
                    <!-- Este campo permite elegir un archivo para adjuntarlo a la respuesta. -->
                    <label for="archivo-respuesta">Adjuntar una imagen o PDF (máximo 2 MB)</label>
                    <input type="file" id="archivo-respuesta" name="archivo" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf">
                </div>
                <button class="boton-principal boton-ajustado" type="submit">Publicar respuesta</button>
            </form>
        </section>
    </main>
    <script src="../js/validaciones.js"></script>
</body>
</html>
