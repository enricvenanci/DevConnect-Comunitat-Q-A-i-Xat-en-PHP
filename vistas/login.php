<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';

// Si ya has iniciado sesión, vas directo al dashboard.
exigir_no_login('dashboard.php');

// Leemos los mensajes que dejaron los procesos en la sesión (errores o avisos).
$error = obtener_mensaje_error();
$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - DevConnect</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-auth">
    <main class="auth-layout">
        <section class="auth-presentacion" aria-label="Información de DevConnect">
            <div class="marca">
                <span class="marca-icono">D</span>
                <span>DevConnect</span>
            </div>
            <h1>Comparte conocimiento. Resuelve desafíos.</h1>
            <p>Únete a una comunidad creada para hacer preguntas, compartir respuestas y conectar con otros desarrolladores.</p>
        </section>

        <section class="auth-contenedor">
            <!-- El formulario envía los datos a procs/login_proc.php -->
            <form id="formularioLogin" class="auth-formulario" action="../procs/login_proc.php" method="POST">
                <div class="auth-cabecera">
                    <span class="auth-etiqueta">Comunidad de desarrolladores</span>
                    <h2>Iniciar sesión</h2>
                    <p>Introduce tus datos para acceder a DevConnect.</p>
                </div>

                <?php if ($mensaje !== ''): ?>
                    <div class="alerta alerta-exito" role="status"><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alerta alerta-error" role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <div class="campo">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9_]{3,50}" title="Usa entre 3 y 50 letras, números o guiones bajos."
                           placeholder="Tu nombre de usuario" autocomplete="username" aria-describedby="username-error" required>
                    <span class="aviso-campo-error" id="username-error" aria-live="polite"></span>
                </div>

                <div class="campo">
                    <label for="contrasena">Contraseña</label>
                    <input type="password" id="contrasena" name="contrasena"
                           placeholder="••••••••" autocomplete="current-password" aria-describedby="contrasena-error" required>
                    <span class="aviso-campo-error" id="contrasena-error" aria-live="polite"></span>
                </div>

                <button type="submit" class="boton-principal">Iniciar sesión</button>

                <p class="auth-cambio">¿No tienes cuenta? <a href="register.php">Crear una cuenta</a></p>
            </form>
        </section>
    </main>
    <!-- Validaciones en el navegador. El servidor vuelve a validarlo todo igualmente. -->
    <script src="../js/validaciones.js"></script>
</body>
</html>
