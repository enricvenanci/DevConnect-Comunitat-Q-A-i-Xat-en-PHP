<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('login.php');
require_once '../bd/conexion.php';

$sql = 'SELECT p.id_pregunta, p.titulo, p.descripcion, p.hora_subida,
               u.id_usuario, u.username, u.nombre,
               (SELECT COUNT(*) FROM tbl_respuestas r WHERE r.id_pregunta = p.id_pregunta) AS total_respuestas,
               (SELECT COUNT(*) FROM tbl_likes_preguntas lp WHERE lp.id_pregunta = p.id_pregunta) AS total_likes,
               (SELECT COUNT(*) FROM tbl_likes_preguntas lp
                WHERE lp.id_pregunta = p.id_pregunta AND lp.id_usuario = :id_usuario) AS ha_dado_like
        FROM tbl_preguntas p
        INNER JOIN tbl_usuarios u ON u.id_usuario = p.id_usuario
        ORDER BY p.hora_subida DESC';
$stmt = $conexion->prepare($sql);
$stmt->bindValue(':id_usuario', (int) $_SESSION['usuario'], PDO::PARAM_INT);
$stmt->execute();
$preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
$error = obtener_mensaje_error();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas - DevConnect</title>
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

    <main class="foro-contenedor">
        <section class="foro-intro">
            <div>
                <span class="auth-etiqueta">Comunidad de desarrolladores</span>
                <h1>Preguntas de la comunidad</h1>
                <p>Comparte una duda o ayuda a otros usuarios con sus respuestas.</p>
            </div>
            <a class="boton-principal boton-enlace" href="pregunta_form.php">Publicar pregunta</a>
        </section>

        <?php if ($error !== ''): ?>
            <div class="alerta alerta-error" role="alert"><?php echo escapar($error); ?></div>
        <?php endif; ?>

        <?php if (empty($preguntas)): ?>
            <section class="panel-vacio">
                <h2>Aún no hay preguntas</h2>
                <p>Sé la primera persona en compartir una pregunta con la comunidad.</p>
            </section>
        <?php else: ?>
            <section class="lista-preguntas" aria-label="Listado de preguntas">
                <?php foreach ($preguntas as $pregunta): ?>
                    <article class="tarjeta-pregunta">
                        <div class="pregunta-meta">
                            <span>Por <strong><?php echo escapar($pregunta['nombre']); ?></strong>
                                (@<?php echo escapar($pregunta['username']); ?>)</span>
                            <time datetime="<?php echo escapar($pregunta['hora_subida']); ?>">
                                <?php echo date('d/m/Y H:i', strtotime($pregunta['hora_subida'])); ?>
                            </time>
                        </div>
                        <h2><a href="pregunta.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>"><?php echo escapar($pregunta['titulo']); ?></a></h2>
                        <p class="texto-pregunta"><?php echo nl2br(escapar($pregunta['descripcion'])); ?></p>
                        <div class="pregunta-pie">
                            <a href="pregunta.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">
                                Ver pregunta y <?php echo (int) $pregunta['total_respuestas']; ?>
                                <?php echo (int) $pregunta['total_respuestas'] === 1 ? 'respuesta' : 'respuestas'; ?>
                            </a>
                            <form class="form-like" action="../procs/like_proc.php" method="POST">
                                <input type="hidden" name="tipo" value="pregunta">
                                <input type="hidden" name="origen" value="dashboard">
                                <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                                <button class="boton-like <?php echo (int) $pregunta['ha_dado_like'] === 1 ? 'like-activo' : ''; ?>" type="submit">
                                    &#9829; <span><?php echo (int) $pregunta['total_likes']; ?></span>
                                </button>
                            </form>
                            <?php if ((int) $pregunta['id_usuario'] === (int) $_SESSION['usuario']): ?>
                                <span class="acciones-propias">
                                    <a href="pregunta_form.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">Editar</a>
                                    <form action="../procs/eliminar_pregunta_proc.php" method="POST">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                                        <button class="enlace-peligro" type="submit">Eliminar</button>
                                    </form>
                                </span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
