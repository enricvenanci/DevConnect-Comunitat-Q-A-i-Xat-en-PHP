<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../vistas/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

require_once __DIR__ . '/../bd/conexion.php';
require_once __DIR__ . '/../includes/funciones.php';

$id_usuario = (int) $_SESSION['usuario'];
$username = limpiarDato($_POST['username'] ?? '');
$nombre = limpiarDato($_POST['nombre'] ?? '');
$descripcion = limpiarDato($_POST['descripcion'] ?? '');
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
$password2 = isset($_POST['password2']) && is_string($_POST['password2']) ? $_POST['password2'] : '';

if (
    !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username) ||
    mb_strlen($nombre) < 3 ||
    mb_strlen($nombre) > 100 ||
    mb_strlen($descripcion) > 255
) {
    $_SESSION['error'] = 'Revisa el nombre, el usuario y la descripción.';
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

if (($password !== '' || $password2 !== '') && (
    !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/', $password) ||
    $password !== $password2
)) {
    $_SESSION['error'] = 'La contraseña debe tener al menos 8 caracteres e incluir mayúsculas, minúsculas y números; ambas deben coincidir.';
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

$usernameStatement = $conexion->prepare(
    'SELECT id_usuario FROM tbl_usuarios
     WHERE username = :username AND id_usuario <> :id_usuario'
);
$usernameStatement->execute([
    ':username' => $username,
    ':id_usuario' => $id_usuario
]);
if ($usernameStatement->fetchColumn() !== false) {
    $_SESSION['error'] = 'Ese usuario ya está en uso.';
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

$imagePath = null;
$uploadedFile = null;
if (isset($_FILES['profile_image']['error']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
    if (
        !isset($_FILES['profile_image']['size'], $_FILES['profile_image']['tmp_name']) ||
        !is_int($_FILES['profile_image']['error']) ||
        !is_int($_FILES['profile_image']['size']) ||
        !is_string($_FILES['profile_image']['tmp_name']) ||
        $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK ||
        $_FILES['profile_image']['size'] > 2 * 1024 * 1024 ||
        !is_uploaded_file($_FILES['profile_image']['tmp_name'])
    ) {
        $_SESSION['error'] = 'La imagen no es válida o supera los 2 MB.';
        header('Location: ../vistas/editar_perfil.php');
        exit;
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($_FILES['profile_image']['tmp_name']);
    $tiposPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ];
    $imageInfo = getimagesize($_FILES['profile_image']['tmp_name']);

    if (
        !is_string($mimeType) ||
        !isset($tiposPermitidos[$mimeType]) ||
        $imageInfo === false ||
        $imageInfo[0] > 6000 ||
        $imageInfo[1] > 6000 ||
        $imageInfo[0] * $imageInfo[1] > 20000000
    ) {
        $_SESSION['error'] = 'La imagen no es válida o supera los límites permitidos.';
        header('Location: ../vistas/editar_perfil.php');
        exit;
    }

    $folder = __DIR__ . '/../fotos_perfil';
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        $_SESSION['error'] = 'No se pudo guardar la imagen.';
        header('Location: ../vistas/editar_perfil.php');
        exit;
    }

    $storedName = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$mimeType];
    $uploadedFile = $folder . '/' . $storedName;
    $imagePath = 'fotos_perfil/' . $storedName;

    if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadedFile)) {
        $_SESSION['error'] = 'No se pudo guardar la imagen.';
        header('Location: ../vistas/editar_perfil.php');
        exit;
    }
}

$oldImage = null;
if ($imagePath !== null) {
    $oldImageStatement = $conexion->prepare(
        'SELECT foto_perfil_ruta FROM tbl_usuarios WHERE id_usuario = :id_usuario'
    );
    $oldImageStatement->execute([':id_usuario' => $id_usuario]);
    $oldImage = $oldImageStatement->fetchColumn();
}

$sql = 'UPDATE tbl_usuarios
        SET username = :username, nombre = :nombre, descripcion = :descripcion';
if ($password !== '') {
    $sql .= ', password = :password';
}
if ($imagePath !== null) {
    $sql .= ', foto_perfil_ruta = :foto_perfil_ruta';
}
$sql .= ' WHERE id_usuario = :id_usuario';

$parameters = [
    ':username' => $username,
    ':nombre' => $nombre,
    ':descripcion' => $descripcion,
    ':id_usuario' => $id_usuario
];
if ($password !== '') {
    $parameters[':password'] = password_hash($password, PASSWORD_BCRYPT);
}
if ($imagePath !== null) {
    $parameters[':foto_perfil_ruta'] = $imagePath;
}

try {
    $updateStatement = $conexion->prepare($sql);
    $updateStatement->execute($parameters);
} catch (PDOException $exception) {
    if (is_string($uploadedFile) && is_file($uploadedFile)) {
        unlink($uploadedFile);
    }
    throw $exception;
}

if (
    $imagePath !== null &&
    is_string($oldImage) &&
    preg_match('/^fotos_perfil\/[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $oldImage)
) {
    $oldImagePath = __DIR__ . '/../' . $oldImage;
    if (is_file($oldImagePath)) {
        unlink($oldImagePath);
    }
}

$_SESSION['nom_real'] = $nombre;
header('Location: ../vistas/editar_perfil.php?updated=1');
exit;
