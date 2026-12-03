<?php
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('login.php');

require_once __DIR__ . '/../bd/conexion.php';

// Cargamos los datos actuales del usuario para rellenar el formulario.
$stmt = $conexion->prepare(
    'SELECT username, nombre, descripcion, foto_perfil_ruta
     FROM tbl_usuarios WHERE id_usuario = :id_usuario'
);
$id_usuario = (int) $_SESSION['usuario'];
$stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
$stmt->execute();
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    http_response_code(404);
    exit('No se ha encontrado tu perfil.');
}

$error = obtener_mensaje_error();
// Si la URL lleva ?updated=1 es que el perfil se acaba de guardar bien.
$updated = isset($_GET['updated']) && $_GET['updated'] === '1';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar perfil - DevConnect</title>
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

    <main class="foro-contenedor formulario-perfil">
        <section class="panel-formulario">
            <span class="auth-etiqueta">Tu cuenta</span>
            <h1>Editar perfil</h1>
            <p class="texto-secundario">Actualiza tu información personal y tu foto de perfil.</p>

            <?php if ($updated): ?>
                <div class="alerta alerta-exito" role="status">Perfil actualizado correctamente.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alerta alerta-error" role="alert"><?php echo escapar($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($usuario['foto_perfil_ruta'])): ?>
                <img
                    class="perfil-foto perfil-foto-edicion"
                    src="../<?php echo escapar($usuario['foto_perfil_ruta']); ?>"
                    alt="Tu foto de perfil">
            <?php endif; ?>

            <!-- enctype="multipart/form-data" es necesario para poder subir la foto -->
            <form action="../procs/foto_perfil_proc.php" method="POST" enctype="multipart/form-data">
                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100" required
                           value="<?php echo escapar($usuario['nombre']); ?>">
                </div>
                <div class="campo">
                    <label for="username">Usuario</label>
                    <input type="text" id="username" name="username" maxlength="50" pattern="[a-zA-Z0-9_]{3,50}" required
                           value="<?php echo escapar($usuario['username']); ?>">
                </div>
                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="4" maxlength="255"><?php echo escapar($usuario['descripcion']); ?></textarea>
                </div>
                <div class="campo">
                    <label for="password">Nueva contraseña</label>
                    <input type="password" id="password" name="password" autocomplete="new-password"
                           placeholder="Déjala vacía para no cambiarla">
                    <p class="texto-secundario">Mínimo 8 caracteres, con mayúscula, minúscula y número.</p>
                </div>
                <div class="campo">
                    <label for="password2">Repite la nueva contraseña</label>
                    <input type="password" id="password2" name="password2" autocomplete="new-password">
                </div>
                <div class="campo">
                    <label for="profile-image">Foto de perfil</label>
                    <input type="file" id="profile-image" name="profile_image"
                           accept="image/jpeg,image/png,image/gif,image/webp">
                    <p class="texto-secundario">JPG, PNG, GIF o WEBP (máximo 2 MB).</p>
                </div>
                <div class="perfil-form-acciones">
                    <button class="boton-principal boton-ajustado" type="submit">Guardar cambios</button>
                    <a class="boton-secundario" href="perfil.php">Cancelar</a>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
