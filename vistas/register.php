<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';

exigir_no_login('dashboard.php');

// Recogemos los errores y los datos que guardó register_proc.php,
// para volver a rellenar el formulario si algo salió mal.
$errores = $_SESSION['errores'] ?? array();
$username = $_SESSION['form_username'] ?? '';
$nombre = $_SESSION['form_nombre'] ?? '';
$email = $_SESSION['form_email'] ?? '';

// Los borramos de la sesión para que no vuelvan a salir al recargar.
unset(
    $_SESSION['errores'],
    $_SESSION['form_username'],
    $_SESSION['form_nombre'],
    $_SESSION['form_email']
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta - DevConnect</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-auth">
    <main class="auth-layout">
        <section class="auth-presentacion" aria-label="Información de DevConnect">
            <div class="marca">
                <span class="marca-icono">D</span>
                <span>DevConnect</span>
            </div>
            <h1>Crea tu perfil y empieza a conectar.</h1>
            <p>Publica preguntas, responde a la comunidad y encuentra a otros desarrolladores.</p>
        </section>

        <section class="auth-contenedor">
            <form id="formularioRegistro" class="auth-formulario" action="../procs/register_proc.php" method="POST">
                <div class="auth-cabecera">
                    <span class="auth-etiqueta">Únete a DevConnect</span>
                    <h2>Crear cuenta</h2>
                    <p>Todos los campos son obligatorios.</p>
                </div>

                <!-- Lista de errores del registro (solo si hay alguno) -->
                <?php if (!empty($errores)): ?>
                    <div class="alerta alerta-error" role="alert">
                        <ul>
                            <?php foreach ($errores as $error): ?>
                                <li><?php echo escapar($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="campo">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" minlength="3" maxlength="50"
                           pattern="[A-Za-z0-9_]{3,50}" title="Usa entre 3 y 50 letras, números o guiones bajos."
                           value="<?php echo escapar($username); ?>"
                           placeholder="Ej: guille2834" autocomplete="username" aria-describedby="username-error" required>
                    <span class="aviso-campo-error" id="username-error" aria-live="polite"></span>
                </div>

                <div class="campo">
                    <label for="nombre">Nombre real</label>
                    <input type="text" id="nombre" name="nombre" minlength="3" maxlength="100"
                           value="<?php echo escapar($nombre); ?>"
                           placeholder="Ej: Guillem" autocomplete="name" aria-describedby="nombre-error" required>
                    <span class="aviso-campo-error" id="nombre-error" aria-live="polite"></span>
                </div>

                <div class="campo">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="100"
                           value="<?php echo escapar($email); ?>"
                           placeholder="guillem@ejemplo.com" autocomplete="email" aria-describedby="email-error" required>
                    <span class="aviso-campo-error" id="email-error" aria-live="polite"></span>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}"
                           title="Incluye al menos 8 caracteres, una mayúscula, una minúscula y un número."
                           placeholder="Mínimo 8 caracteres, mayúscula, minúscula y número" autocomplete="new-password" aria-describedby="password-error" required>
                    <span class="aviso-campo-error" id="password-error" aria-live="polite"></span>
                </div>

                <div class="campo">
                    <label for="password2">Repite la contraseña</label>
                    <input type="password" id="password2" name="password2"
                           minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}"
                           title="Incluye al menos 8 caracteres, una mayúscula, una minúscula y un número."
                           placeholder="Introduce de nuevo la contraseña" autocomplete="new-password" aria-describedby="password2-error" required>
                    <span class="aviso-campo-error" id="password2-error" aria-live="polite"></span>
                </div>

                <button type="submit" class="boton-principal">Crear cuenta</button>

                <p class="auth-cambio">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
            </form>
        </section>
    </main>
    <!-- Validaciones en el navegador. El servidor vuelve a validarlo todo igualmente. -->
    <script src="../js/validaciones.js"></script>
</body>
</html>
