<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('login.php');
require_once '../bd/conexion.php';

$id_bruto = $_GET['id'] ?? '';
$id_pregunta = is_scalar($id_bruto) ? filter_var($id_bruto, FILTER_VALIDATE_INT) : false;
if (!$id_pregunta || $id_pregunta < 1) {
    http_response_code(404);
    exit('Pregunta no encontrada.');
}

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
$stmt->bindValue(':id_usuario_like', (int) $_SESSION['usuario'], PDO::PARAM_INT);
$stmt->execute();
$pregunta = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pregunta) {
    http_response_code(404);
    exit('Pregunta no encontrada.');
}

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
$stmt->bindValue(':id_usuario_like', (int) $_SESSION['usuario'], PDO::PARAM_INT);
$stmt->execute();
$respuestas = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        <form action="../procs/logout_proc.php" method="POST">
            <button class="boton-secundario" type="submit">Cerrar sesión</button>
        </form>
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

        <section class="panel-formulario">
            <h2>Tu respuesta</h2>
            <form action="../procs/respuesta_proc.php" method="POST">
                <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                <div class="campo">
                    <label for="contenido">Escribe una respuesta (máximo 500 caracteres)</label>
                    <textarea id="contenido" name="contenido" maxlength="500" rows="5" required></textarea>
                </div>
                <button class="boton-principal boton-ajustado" type="submit">Publicar respuesta</button>
            </form>
        </section>
    </main>
</body>
</html>
