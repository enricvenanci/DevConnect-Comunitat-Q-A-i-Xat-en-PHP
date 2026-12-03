<?php
// PROCESO: ELIMINAR PREGUNTA
// Borra una pregunta con todo lo que depende de ella. Solo el autor puede hacerlo.
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

require_once __DIR__ . '/../bd/conexion.php';
$accion = $_POST['accion'] ?? '';
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$id_usuario = (int) $_SESSION['usuario'];

$rutas_adjuntos = array();
try {
    // Solo hacemos algo si el formulario indica la acción "eliminar".
    if ($accion === 'eliminar') {
        if (!$id_pregunta || $id_pregunta < 1) {
            http_response_code(400);
            exit('Pregunta no válida.');
        }
        // Usamos una transacción: si falla un DELETE, no se borra nada.
        $conexion->beginTransaction();
        $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
        // Si la consulta no devuelve nada, la pregunta no existe o no es tuya.
        if (!$stmt->fetchColumn()) {
            $conexion->rollBack();
            http_response_code(403);
            exit('No tienes permiso para eliminar esta pregunta.');
        }
        // Guarda las rutas antes de borrar los registros de los adjuntos.
        $stmt = $conexion->prepare('SELECT ruta_archivo FROM tbl_adjuntos_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $rutas_adjuntos = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $stmt = $conexion->prepare(
            'SELECT a.ruta_archivo FROM tbl_adjuntos_respuestas a
             INNER JOIN tbl_respuestas r ON r.id_respuesta = a.id_respuesta
             WHERE r.id_pregunta = :id_pregunta'
        );
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $rutas_adjuntos = array_merge($rutas_adjuntos, $stmt->fetchAll(PDO::FETCH_COLUMN));

        // Borramos en orden: primero lo que depende de la pregunta (likes, adjuntos,
        // respuestas) y al final la pregunta. Si lo hiciéramos al revés, las claves
        // foráneas (FOREIGN KEY) darían error.
        $stmt = $conexion->prepare('DELETE FROM tbl_likes_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $stmt = $conexion->prepare('DELETE lr FROM tbl_likes_respuestas lr INNER JOIN tbl_respuestas r ON r.id_respuesta = lr.id_respuesta WHERE r.id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        // Borra primero los registros de adjuntos para respetar las claves foráneas.
        $stmt = $conexion->prepare('DELETE FROM tbl_adjuntos_respuestas WHERE id_respuesta IN (SELECT id_respuesta FROM tbl_respuestas WHERE id_pregunta = :id_pregunta)');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $stmt = $conexion->prepare('DELETE FROM tbl_respuestas WHERE id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $stmt = $conexion->prepare('DELETE FROM tbl_adjuntos_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $stmt = $conexion->prepare('DELETE FROM tbl_preguntas WHERE id_pregunta = :id_pregunta');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        $conexion->commit();
        // Después de confirmar los cambios en la base de datos, elimina los archivos físicos.
        foreach ($rutas_adjuntos as $ruta) {
            $ruta_fisica = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ruta);
            // unlink() borra el archivo del disco si todavía existe.
            if (is_file($ruta_fisica) && !unlink($ruta_fisica)) {
                error_log('No se pudo eliminar el archivo adjunto: ' . $ruta_fisica);
            }
        }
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

// Si la acción no era "eliminar", la petición no es válida.
http_response_code(400);
exit('Acción no válida.');
?>
