<?php
session_start();

require_once '../includes/funciones.php';
exigir_login('login.php');

require_once '../bd/conexion.php';

$id_usuario_sesion = (int) $_SESSION['usuario'];
$nombre_sesion = $_SESSION['nom_real'];

// Recuperamos el username que queremos consultar
$usernameSeleccionado = $_POST['username'] ?? $_GET['username'] ?? '';

// Si no se ha seleccionado ningún usuario, mostramos el perfil propio
if ($usernameSeleccionado !== '') {
    $sql = "SELECT id_usuario, username, nombre, descripcion, foto_perfil_ruta
            FROM tbl_usuarios
            WHERE username = :username";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([':username' => $usernameSeleccionado]);
} else {
    $sql = "SELECT id_usuario, username, nombre, descripcion, foto_perfil_ruta
            FROM tbl_usuarios
            WHERE id_usuario = :id_usuario";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([':id_usuario' => $id_usuario_sesion]);
}

$perfil = $stmt->fetch(PDO::FETCH_ASSOC);

// Si el usuario no existe, mostramos un mensaje
if (!$perfil) {
    http_response_code(404);
    exit('El usuario que buscas no existe.');
}

// Comprobamos si el perfil pertenece al usuario conectado
$esMiPerfil = (int) $perfil['id_usuario'] === $id_usuario_sesion;

$error = $_GET['error'] ?? '';
$updated = isset($_GET['updated']) && $_GET['updated'] === '1';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect | Perfil de <?php echo htmlspecialchars($perfil['username'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body>
    <header class="site-header chat-header">
        <a class="brand" href="dashboard.php">
            <span>DevConnect</span>
        </a>
        <div class="session-info">
            <span>
                Conectado como
                <strong><?php echo htmlspecialchars($nombre_sesion, ENT_QUOTES, 'UTF-8'); ?></strong>
            </span>
            <a href="dashboard.php">Inicio</a>
            <a href="../procs/logout_proc.php">Cerrar sesión</a>
        </div>
    </header>
    <main class="page-content">
        <section class="form-card">
            <div class="card-heading">
                <h1>Perfil de usuario</h1>
            </div>
            <?php if ($updated && $esMiPerfil): ?>
                <p class="form-message success-message">
                    Perfil actualizado correctamente.
                </p>
            <?php elseif ($error === 'image' && $esMiPerfil): ?>
                <p class="form-message" role="alert">
                    La imagen no es válida o supera los 2 MB.
                </p>
            <?php elseif ($error === 'upload' && $esMiPerfil): ?>
                <p class="form-message" role="alert">
                    No se pudo guardar la imagen.
                </p>
            <?php endif; ?>
            <!-- Foto de perfil -->
            <div class="profile-information">
                <?php if (!empty($perfil['foto_perfil_ruta'])): ?>
                    <img
                        class="profile-preview"
                        src="media.php?profile=<?php echo (int) $perfil['id_usuario']; ?>"
                        alt="Foto de perfil de <?php echo htmlspecialchars($perfil['username'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php else: ?>
                    <p class="empty-conversation">
                        Este usuario todavía no tiene foto de perfil.
                    </p>
                <?php endif; ?>
                <!-- Información del usuario -->
                <div class="profile-data">
                    <h2>
                        @<?php echo htmlspecialchars($perfil['username'], ENT_QUOTES, 'UTF-8'); ?>
                    </h2>
                    <p>
                        <strong>Nombre:</strong>
                        <?php echo htmlspecialchars($perfil['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <p>
                        <strong>Descripción:</strong><br>
                        <?php
                        if (!empty($perfil['descripcion'])) {
                            echo nl2br(htmlspecialchars($perfil['descripcion'], ENT_QUOTES, 'UTF-8'));
                        } else {
                            echo 'Este usuario todavía no ha añadido una descripción.';
                        }
                        ?>
                    </p>
                </div>
            </div>
            <!-- Opciones disponibles únicamente para el propietario -->
            <?php if ($esMiPerfil): ?>
                <div class="profile-actions">
                    <a href="editar_perfil.php" class="boton-principal">
                        Editar perfil
                    </a>
                </div
            <?php endif; ?>
        </section>
    </main>
</body>
</html>