<?php

// PROCESO: REGISTRO
// Valida los datos del formulario de registro y crea el usuario.
session_start();

require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/register.php');
    exit();
}

// Si ya tienes sesión iniciada no tiene sentido registrarse: vamos al dashboard.
exigir_no_login('../vistas/dashboard.php');

$errores = array();

$username = '';
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = limpiarDato($_POST['username'] ?? '');
    $nombre = limpiarDato($_POST['nombre'] ?? '');
    $email = limpiarDato($_POST['email'] ?? '');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $password2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';

    // validar_registro() (en includes/funciones.php) devuelve un array con los errores.
    $errores = validar_registro($username, $nombre, $email, $password, $password2);

    if (empty($errores)) {

        try {

            // Comprobamos que el username y el email no estén ya en uso.
            if (username_existe($conexion, $username)) {
                $errores[] = 'Ese username ya está en uso.';
            }

            if (email_existe($conexion, $email)) {
                $errores[] = 'Ese email ya está registrado.';
            }

            if (empty($errores)) {

                crear_usuario($conexion, $username, $nombre, $email, $password);

                $_SESSION['mensaje'] = 'Cuenta creada correctamente. Ya puedes iniciar sesión.';

                header('Location: ../vistas/login.php');
                exit();
            }

        } catch (PDOException $excepcion) {
            // 1062 = clave duplicada: otro usuario se registró con el mismo username/email
            // justo entre las comprobaciones y el INSERT.
            if (isset($excepcion->errorInfo[1]) && $excepcion->errorInfo[1] == 1062) {
                $errores[] = 'Ese username o ese email ya están registrados.';
            } else {
                $errores[] = 'Ha ocurrido un error al guardar los datos. Inténtalo de nuevo.';
            }
        }
    }
}

// Si llegamos aquí es que ha habido errores. Los guardamos en la sesión junto
// con lo que escribió el usuario, para que el formulario no salga vacío.
// Datos que necesita la vista
$_SESSION['errores'] = $errores;
$_SESSION['form_username'] = $username;
$_SESSION['form_nombre'] = $nombre;
$_SESSION['form_email'] = $email;

header('Location: ../vistas/register.php');
exit();
