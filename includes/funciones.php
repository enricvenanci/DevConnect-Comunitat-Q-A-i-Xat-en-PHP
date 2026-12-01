<?php
function limpiarDato($dato) {
    if (!is_scalar($dato)) {
        return '';
    }
    return trim((string) $dato);
}

function escapar($dato) {
    return htmlspecialchars((string) $dato, ENT_QUOTES, 'UTF-8');
}

function camposVacios($campo1, $campo2) {
    return trim((string) $campo1) === '' || trim((string) $campo2) === '';
}

function validar_registro($username, $nombre, $email, $password, $password2) {
    $errores = array();
    $username = is_string($username) ? trim($username) : '';
    $nombre = is_string($nombre) ? trim($nombre) : '';
    $email = is_string($email) ? trim($email) : '';
    $password = is_string($password) ? $password : '';
    $password2 = is_string($password2) ? $password2 : '';

    if ($username === '' || $nombre === '' || $email === '' || $password === '' || $password2 === '') {
        $errores[] = 'Todos los campos son obligatorios.';
    }
    if ($username !== '' && !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errores[] = 'El username debe tener entre 3 y 50 caracteres: letras, números o guion bajo.';
    }
    if ($nombre !== '' && (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100)) {
        $errores[] = 'El nombre real debe tener entre 3 y 100 caracteres.';
    }
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100)) {
        $errores[] = 'Introduce un email válido de hasta 100 caracteres.';
    }
    if ($password !== '' && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/', $password)) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres e incluir mayúsculas, minúsculas y números.';
    }
    if ($password !== $password2) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    return $errores;
}

function username_existe($conexion, $username) {
    $stmt = $conexion->prepare('SELECT id_usuario FROM tbl_usuarios WHERE username = :username');
    $stmt->bindParam(':username', $username, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetchColumn() !== false;
}

function email_existe($conexion, $email) {
    $stmt = $conexion->prepare('SELECT id_usuario FROM tbl_usuarios WHERE email = :email');
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->execute();
    return $stmt->fetchColumn() !== false;
}

function crear_usuario($conexion, $username, $nombre, $email, $password) {
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    $descripcion = '';
    $stmt = $conexion->prepare(
        'INSERT INTO tbl_usuarios (username, nombre, email, password, descripcion)
         VALUES (:username, :nombre, :email, :password, :descripcion)'
    );
    $stmt->bindParam(':username', $username, PDO::PARAM_STR);
    $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->bindParam(':password', $password_hash, PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
    $stmt->execute();
}

function exigir_login($destino) {
    if (!isset($_SESSION['usuario'])) {
        header('Location: ' . $destino);
        exit();
    }
}

function exigir_no_login($destino) {
    if (isset($_SESSION['usuario'])) {
        header('Location: ' . $destino);
        exit();
    }
}

function obtener_mensaje_error() {
    $mensaje = isset($_SESSION['error']) ? $_SESSION['error'] : '';
    unset($_SESSION['error']);
    return $mensaje;
}
?>