<?php
// PROCESO: LOGIN
// Recibe el usuario y la contraseña del formulario de vistas/login.php.

session_start();

// Si alguien entra sin pasar por el formulario, lo devolvemos al login
if (!isset($_POST['username']) || !isset($_POST['contrasena'])) {
    header('Location: ../vistas/login.php');
    exit();
}

require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

$nombre_usuario = limpiarDato($_POST['username']);
// La contraseña no pasa por limpiarDato: si la modificamos,
// ya no coincidiría con el hash guardado en la BD
$contrasena = is_string($_POST['contrasena']) ? $_POST['contrasena'] : '';

// Comprobamos que no lleguen campos vacíos (el required del HTML se puede saltar)
if (camposVacios($nombre_usuario, $contrasena)) {
    $_SESSION['error'] = 'Tienes que rellenar todos los campos.';
    header('Location: ../vistas/login.php');
    exit();
}

// Los usernames pueden incluir letras, números y guion bajo.
if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $nombre_usuario)) {
    $_SESSION['error'] = 'El username debe tener entre 3 y 50 caracteres: letras, números o guion bajo.';
    header('Location: ../vistas/login.php');
    exit();
}

// Buscamos el usuario en la tabla definida por bd.sql.
try {
    $sql = "SELECT id_usuario, password, nombre FROM tbl_usuarios WHERE username = :username";
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':username', $nombre_usuario, PDO::PARAM_STR);
    $stmt->execute();
} catch (PDOException $e) {
    $_SESSION['error'] = 'No se ha podido iniciar sesión. Inténtalo de nuevo más tarde.';
    header('Location: ../vistas/login.php');
    exit();
}

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);
if ($usuario) {

    if (password_verify($contrasena, $usuario['password'])) {
        // Creamos un id de sesión nuevo al entrar: si alguien tenía el anterior,
        // ya no le sirve (el true borra la sesión vieja)
        session_regenerate_id(true);

        // Guardamos el id y el nombre para mostrar la sesión.
        $_SESSION['usuario'] = $usuario['id_usuario'];
        $_SESSION['nom_real'] = $usuario['nombre'];
        header('Location: ../vistas/dashboard.php');
        exit();
    }
}

// Mismo mensaje si falla el usuario o la contraseña, para no dar pistas
$_SESSION['error'] = 'Credenciales incorrectas';
header('Location: ../vistas/login.php');
exit();
?>