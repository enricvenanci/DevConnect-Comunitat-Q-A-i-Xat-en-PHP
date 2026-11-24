<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$contenido = limpiarDato($_POST['contenido'] ?? '');
if (!$id_pregunta || $id_pregunta < 1 || $contenido === '' || mb_strlen($contenido) > 500) {
    $_SESSION['error'] = 'La respuesta es obligatoria y no puede superar los 500 caracteres.';
    header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
    exit();
}

require_once '../bd/conexion.php';
try {
    $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta');
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->execute();
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        exit('Pregunta no encontrada.');
    }

    $stmt = $conexion->prepare(
        'INSERT INTO tbl_respuestas (id_pregunta, id_usuario, contenido)
         VALUES (:id_pregunta, :id_usuario, :contenido)'
    );
    $id_usuario = (int) $_SESSION['usuario'];
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $stmt->bindParam(':contenido', $contenido, PDO::PARAM_STR);
    $stmt->execute();
} catch (PDOException $e) {
    $_SESSION['error'] = 'No se pudo publicar la respuesta. Inténtalo de nuevo.';
}

header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
exit();
?>
