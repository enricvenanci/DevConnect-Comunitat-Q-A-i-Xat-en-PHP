<?php
session_start();

$errores = $_SESSION['errores'] ?? array();
$username = $_SESSION['form_username'] ?? '';
$nombre = $_SESSION['form_nombre'] ?? '';
$email = $_SESSION['form_email'] ?? '';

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
            <form class="auth-formulario" action="../procs/register_proc.php" method="POST">
                <div class="auth-cabecera">
                    <span class="auth-etiqueta">Únete a DevConnect</span>
                    <h2>Crear cuenta</h2>
                    <p>Todos los campos son obligatorios.</p>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="alerta alerta-error" role="alert">
                        <ul>
                            <?php foreach ($errores as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="campo">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" maxlength="30"
                           value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Ej: guille2834" autocomplete="username" required>
                </div>

                <div class="campo">
                    <label for="nombre">Nombre real</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100"
                           value="<?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Ej: Guillem" autocomplete="name" required>
                </div>

                <div class="campo">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="150"
                           value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="guillem@ejemplo.com" autocomplete="email" required>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           minlength="8" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
                </div>

                <div class="campo">
                    <label for="password2">Repite la contraseña</label>
                    <input type="password" id="password2" name="password2"
                           minlength="8" placeholder="Introduce de nuevo la contraseña" autocomplete="new-password" required>
                </div>

                <button type="submit" class="boton-principal">Crear cuenta</button>

                <p class="auth-cambio">¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
            </form>
        </section>
    </main>
</body>
</html>
