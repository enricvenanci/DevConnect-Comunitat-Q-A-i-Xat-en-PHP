<?php
// VISTA: LOGIN
// Formulario de acceso del personal; envía los datos a procs/login_proc.php.

session_start();

// Si ya tiene la sesión iniciada, lo mandamos directamente al panel
if (isset($_SESSION['usuario'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body class="pagina-login">   

 



        <!-- Formulario: script.js comprueba los campos antes de enviarlo -->
        <form class="login-formulario" action="../procs/login_proc.php" method="POST" id=" " novalidate>
            <div class="campo">
                <label for="usuario">Usuario</label>
                <input type="text" id="usuario" name="usuario" maxlength="30" placeholder="username" required>
                <small id="usuario-error" class="aviso-campo-error"></small>
            </div>

            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" placeholder="••••••••" required>
                <small id="contrasena-error" class="aviso-campo-error"></small>
            </div>

            <button type="submit" class="boton-login">Iniciar sesión</button>
        </form>


</body>
</html>
