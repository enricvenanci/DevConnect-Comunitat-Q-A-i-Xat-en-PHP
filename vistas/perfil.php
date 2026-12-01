<?php
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('login.php');

require_once __DIR__ . '/../bd/conexion.php';

$id_usuario_sesion = (int) $_SESSION['usuario'];
$nombre_sesion = $_SESSION['nom_real'];
$usernameSeleccionado = $_POST['username'] ?? $_GET['username'] ?? '';

if (is_string($usernameSeleccionado) && $usernameSeleccionado !== '') {
    $stmt = $conexion->prepare(
        'SELECT id_usuario, username, nombre, descripcion, foto_perfil_ruta
         FROM tbl_usuarios WHERE username = :username'
    );
    $stmt->execute([':username' => $usernameSeleccionado]);
} else {
    $stmt = $conexion->prepare(
        'SELECT id_usuario, username, nombre, descripcion, foto_perfil_ruta
         FROM tbl_usuarios WHERE id_usuario = :id_usuario'
    );
    $stmt->execute([':id_usuario' => $id_usuario_sesion]);
}

$perfil = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$perfil) {
    http_response_code(404);
    exit('El usuario que buscas no existe.');
}
$esMiPerfil = (int) $perfil['id_usuario'] === $id_usuario_sesion;

$preguntasStmt = $conexion->prepare(
    'SELECT id_pregunta, titulo, descripcion, hora_subida
     FROM tbl_preguntas
     WHERE id_usuario = :id_usuario
     ORDER BY hora_subida DESC'
);
$preguntasStmt->execute([':id_usuario' => (int) $perfil['id_usuario']]);
$preguntas = $preguntasStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect | Perfil de <?php echo escapar($perfil['username']); ?></title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-foro">
    <header class="barra-superior">
        <a class="marca marca-foro" href="dashboard.php"><span class="marca-icono">D</span>DevConnect</a>
        <div class="usuario-activo">Conectado como <strong><?php echo escapar($nombre_sesion); ?></strong></div>
        <nav class="barra-acciones" aria-label="Cuenta">
            <a class="boton-secundario" href="dashboard.php">Inicio</a>
            <?php if ($esMiPerfil): ?>
                <a class="boton-secundario" href="editar_perfil.php">Editar perfil</a>
            <?php endif; ?>
            <form action="../procs/logout_proc.php" method="POST">
                <button class="boton-secundario" type="submit">Cerrar sesión</button>
            </form>
        </nav>
    </header>

    <main class="foro-contenedor perfil-contenedor">
        <section class="tarjeta-pregunta perfil-resumen">
            <?php if (!empty($perfil['foto_perfil_ruta'])): ?>
                <img
                    class="perfil-foto"
                    src="../<?php echo escapar($perfil['foto_perfil_ruta']); ?>"
                    alt="Foto de perfil de <?php echo escapar($perfil['username']); ?>">
            <?php else: ?>
                <div class="perfil-foto perfil-foto-vacia" aria-hidden="true">
                    <?php echo escapar(mb_substr($perfil['nombre'], 0, 1)); ?>
                </div>
            <?php endif; ?>
            <div class="perfil-datos">
                <span class="auth-etiqueta">Perfil de usuario</span>
                <h1><?php echo escapar($perfil['nombre']); ?></h1>
                <p class="perfil-username">@<?php echo escapar($perfil['username']); ?></p>
                <h2>Sobre mí</h2>
                <p class="perfil-descripcion">
                    <?php if (!empty($perfil['descripcion'])): ?>
                        <?php echo nl2br(escapar($perfil['descripcion'])); ?>
                    <?php else: ?>
                        Este usuario todavía no ha añadido una descripción.
                    <?php endif; ?>
                </p>
            </div>
        </section>

        <section class="perfil-preguntas">
            <div class="perfil-preguntas-cabecera">
                <h2>Preguntas realizadas</h2>
                <span class="contador"><?php echo count($preguntas); ?></span>
            </div>
            <?php if (empty($preguntas)): ?>
                <div class="panel-vacio">
                    <h2>Todavía no ha realizado preguntas</h2>
                    <p>Cuando publique una pregunta, aparecerá aquí.</p>
                </div>
            <?php else: ?>
                <?php foreach ($preguntas as $pregunta): ?>
                    <article class="tarjeta-pregunta perfil-pregunta">
                        <div class="pregunta-meta">
                            <time datetime="<?php echo escapar($pregunta['hora_subida']); ?>">
                                <?php echo date('d/m/Y H:i', strtotime($pregunta['hora_subida'])); ?>
                            </time>
                        </div>
                        <h3>
                            <a href="pregunta.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">
                                <?php echo escapar($pregunta['titulo']); ?>
                            </a>
                        </h3>
                        <p class="texto-pregunta"><?php echo nl2br(escapar($pregunta['descripcion'])); ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
