<?php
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
    if ($accion === 'crear' || $accion === 'editar') {
        $titulo = limpiarDato($_POST['titulo'] ?? '');
        $descripcion = limpiarDato($_POST['descripcion'] ?? '');
        if ($titulo === '' || mb_strlen($titulo) > 200 || $descripcion === '' || mb_strlen($descripcion) > 10000) {
            $_SESSION['error'] = 'El título es obligatorio (máximo 200 caracteres) y la descripción debe tener entre 1 y 10.000 caracteres.';
            header('Location: ../vistas/pregunta_form.php' . ($accion === 'editar' && $id_pregunta ? '?id=' . $id_pregunta : ''));
            exit();
        }

        if ($accion === 'crear') {
            $stmt = $conexion->prepare(
                'INSERT INTO tbl_preguntas (id_usuario, titulo, descripcion)
                 VALUES (:id_usuario, :titulo, :descripcion)'
            );
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->bindParam(':titulo', $titulo, PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->execute();
            $id_pregunta = $conexion->lastInsertId();
        } else {
            if (!$id_pregunta || $id_pregunta < 1) {
                http_response_code(400);
                exit('Pregunta no válida.');
            }
            $stmt = $conexion->prepare(
                'UPDATE tbl_preguntas SET titulo = :titulo, descripcion = :descripcion
                 WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
            );
            $stmt->bindParam(':titulo', $titulo, PDO::PARAM_STR);
            $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
            $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario');
                $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
                $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
                $stmt->execute();
                if (!$stmt->fetchColumn()) {
                    http_response_code(403);
                    exit('No tienes permiso para editar esta pregunta.');
                }
            }
        }
        header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
        exit();
    }

    if ($accion === 'eliminar') {
        if (!$id_pregunta || $id_pregunta < 1) {
            http_response_code(400);
            exit('Pregunta no válida.');
        }
        $conexion->beginTransaction();
        $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario');
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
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

http_response_code(400);
exit('Acción no válida.');
?>
