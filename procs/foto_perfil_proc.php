<?php
// PROCESO: EDITAR PERFIL
// Aunque se llama foto_perfil_proc, guarda todo el perfil: nombre, username,
// descripción, contraseña (opcional) y foto de perfil (opcional).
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

// Recogemos los datos del formulario.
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

// La contraseña solo se valida si el usuario ha escrito algo.
// Si la deja vacía, no se cambia.
if (($password !== '' || $password2 !== '') && (
    !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$/', $password) ||
    $password !== $password2
)) {
    $_SESSION['error'] = 'La contraseña debe tener al menos 8 caracteres e incluir mayúsculas, minúsculas y números; ambas deben coincidir.';
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

// Comprobamos que el nuevo username no lo esté usando otra persona.
$usernameStatement = $conexion->prepare(
    'SELECT id_usuario FROM tbl_usuarios
     WHERE username = :username AND id_usuario <> :id_usuario'
);
$usernameStatement->bindParam(':username', $username, PDO::PARAM_STR);
$usernameStatement->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
$usernameStatement->execute();
if ($usernameStatement->fetchColumn() !== false) {
    $_SESSION['error'] = 'Ese usuario ya está en uso.';
    header('Location: ../vistas/editar_perfil.php');
    exit;
}

// FOTO DE PERFIL: si se ha subido una, comprobamos que sea una imagen válida
// y que no pase de 2 MB.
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

    // finfo mira el contenido real del archivo para saber su tipo
    // (no se fía de la extensión, que se puede cambiar).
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

    // Le damos un nombre aleatorio para que no se repita ni se pueda adivinar.
    $storedName = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$mimeType];
    $uploadedFile = $folder . '/' . $storedName;
    $imagePath = 'fotos_perfil/' . $storedName;

    if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadedFile)) {
        $_SESSION['error'] = 'No se pudo guardar la imagen.';
        header('Location: ../vistas/editar_perfil.php');
        exit;
    }
}

// Guardamos la ruta de la foto antigua para poder borrarla después.
$oldImage = null;
if ($imagePath !== null) {
    $oldImageStatement = $conexion->prepare(
        'SELECT foto_perfil_ruta FROM tbl_usuarios WHERE id_usuario = :id_usuario'
    );
    $oldImageStatement->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $oldImageStatement->execute();
    $oldImage = $oldImageStatement->fetchColumn();
}

// Montamos el UPDATE poco a poco: la contraseña y la foto solo se añaden
// a la consulta si han cambiado.
$sql = 'UPDATE tbl_usuarios
        SET username = :username, nombre = :nombre, descripcion = :descripcion';
if ($password !== '') {
    $sql .= ', password = :password';
}
if ($imagePath !== null) {
    $sql .= ', foto_perfil_ruta = :foto_perfil_ruta';
}
$sql .= ' WHERE id_usuario = :id_usuario';

if ($password !== '') {
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
}

try {
    $updateStatement = $conexion->prepare($sql);
    $updateStatement->bindParam(':username', $username, PDO::PARAM_STR);
    $updateStatement->bindParam(':nombre', $nombre, PDO::PARAM_STR);
    $updateStatement->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
    $updateStatement->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    if ($password !== '') {
        $updateStatement->bindParam(':password', $passwordHash, PDO::PARAM_STR);
    }
    if ($imagePath !== null) {
        $updateStatement->bindParam(':foto_perfil_ruta', $imagePath, PDO::PARAM_STR);
    }
    $updateStatement->execute();
} catch (PDOException $exception) {
    if (is_string($uploadedFile) && is_file($uploadedFile)) {
        unlink($uploadedFile);
    }
    throw $exception;
}

// Si se ha guardado una foto nueva, borramos la antigua del disco.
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

// Actualizamos el nombre de la sesión para que la cabecera muestre el nuevo.
$_SESSION['nom_real'] = $nombre;
header('Location: ../vistas/editar_perfil.php?updated=1');
exit;
