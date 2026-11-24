<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

require_once '../bd/conexion.php';
$accion = $_POST['accion'] ?? '';
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);

try {
    if ($accion === 'eliminar') {
        if (!$id_pregunta || $id_pregunta < 1) {
            http_response_code(400);
            exit('Pregunta no válida.');
        }
        $conexion->beginTransaction();
        $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario');
        $stmt->execute(array(':id_pregunta' => $id_pregunta, ':id_usuario' => $_SESSION['usuario']));
        if (!$stmt->fetchColumn()) {
            $conexion->rollBack();
            http_response_code(403);
            exit('No tienes permiso para eliminar esta pregunta.');
        }
        $stmt = $conexion->prepare('DELETE FROM tbl_likes_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $stmt = $conexion->prepare('DELETE lr FROM tbl_likes_respuestas lr INNER JOIN tbl_respuestas r ON r.id_respuesta = lr.id_respuesta WHERE r.id_pregunta = :id_pregunta');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $stmt = $conexion->prepare('DELETE FROM tbl_adjuntos_respuestas WHERE id_respuesta IN (SELECT id_respuesta FROM tbl_respuestas WHERE id_pregunta = :id_pregunta)');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $stmt = $conexion->prepare('DELETE FROM tbl_respuestas WHERE id_pregunta = :id_pregunta');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $stmt = $conexion->prepare('DELETE FROM tbl_adjuntos_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $stmt = $conexion->prepare('DELETE FROM tbl_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        $conexion->commit();
        header('Location: ../vistas/dashboard.php');
        exit();
    }
} catch (PDOException $e) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    $_SESSION['error'] = 'No se pudo eliminar la pregunta. Inténtalo de nuevo.';
    header('Location: ../vistas/dashboard.php');
    exit();
}

http_response_code(400);
exit('Acción no válida.');
?>
