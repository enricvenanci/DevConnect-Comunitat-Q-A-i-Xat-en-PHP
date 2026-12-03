<?php
// PROCESO: DAR O QUITAR LIKE
// Funciona como un interruptor: si ya tenías like, lo quita; si no, lo pone.
// Se puede llamar desde JavaScript (AJAX, sin recargar) o con el formulario normal.
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Solicitud no valida.');
}

require_once __DIR__ . '/../bd/conexion.php';

// tipo dice si el like es para una "pregunta" o para una "respuesta".
// origen dice a qué página volver si no se usa AJAX.
$tipo = $_POST['tipo'] ?? '';
$origen = $_POST['origen'] ?? '';
// El formulario añade "ajax=1" cuando el like se envía sin recargar la página.
$es_ajax = isset($_POST['ajax']) && $_POST['ajax'] === '1';
$id_usuario = (int) $_SESSION['usuario'];
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$id_respuesta = filter_var(limpiarDato($_POST['id_respuesta'] ?? ''), FILTER_VALIDATE_INT);

try {
    // ===== LIKE EN UNA PREGUNTA =====
    if ($tipo === 'pregunta') {
        if (!$id_pregunta || $id_pregunta < 1) {
            if ($es_ajax) {
                exit('ERROR|Pregunta no valida.');
            }
            exit('Pregunta no valida.');
        }

        $stmt = $conexion->prepare(
            'SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta'
        );
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();
        if (!$stmt->fetchColumn()) {
            if ($es_ajax) {
                exit('ERROR|Pregunta no encontrada.');
            }
            exit('Pregunta no encontrada.');
        }

        // Primero intentamos borrar el like, por si ya existía.
        $stmt = $conexion->prepare(
            'DELETE FROM tbl_likes_preguntas
             WHERE id_usuario = :id_usuario AND id_pregunta = :id_pregunta'
        );
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->execute();

        // Si no había like para borrar, el usuario todavía no había dado like y lo añadimos.
        if ($stmt->rowCount() === 0) {
            $stmt = $conexion->prepare(
                'INSERT INTO tbl_likes_preguntas (id_usuario, id_pregunta)
                 VALUES (:id_usuario, :id_pregunta)'
            );
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
            $stmt->execute();
        }

        if ($es_ajax) {
            // Consultamos el contador y si el usuario sigue teniendo like.
            $stmt = $conexion->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM tbl_likes_preguntas WHERE id_pregunta = :id_pregunta) AS total_likes,
                    (SELECT COUNT(*) FROM tbl_likes_preguntas
                     WHERE id_pregunta = :id_pregunta_usuario AND id_usuario = :id_usuario) AS ha_dado_like'
            );
            $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
            $stmt->bindParam(':id_pregunta_usuario', $id_pregunta, PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->execute();
            $estado = $stmt->fetch(PDO::FETCH_ASSOC);
            // Enviamos "1|contador" si tiene like o "0|contador" si lo quitó.
            echo ((int) $estado['ha_dado_like'] === 1 ? '1' : '0') . '|' . (int) $estado['total_likes'];
            exit();
        }

        // Si el envío no es AJAX, volvemos a la página como en un formulario normal.
        if ($origen === 'dashboard') {
            header('Location: ../vistas/dashboard.php');
        } else {
            header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
        }
        exit();
    }

    // ===== LIKE EN UNA RESPUESTA =====
    if ($tipo === 'respuesta') {
        if (!$id_respuesta || $id_respuesta < 1) {
            if ($es_ajax) {
                exit('ERROR|Respuesta no valida.');
            }
            exit('Respuesta no valida.');
        }

        $stmt = $conexion->prepare(
            'SELECT r.id_pregunta FROM tbl_respuestas r
             WHERE r.id_respuesta = :id_respuesta'
        );
        $stmt->bindParam(':id_respuesta', $id_respuesta, PDO::PARAM_INT);
        $stmt->execute();
        $id_pregunta_respuesta = $stmt->fetchColumn();
        if (!$id_pregunta_respuesta) {
            if ($es_ajax) {
                exit('ERROR|Respuesta no encontrada.');
            }
            exit('Respuesta no encontrada.');
        }

        // Primero intentamos borrar el like, por si ya existía.
        $stmt = $conexion->prepare(
            'DELETE FROM tbl_likes_respuestas
             WHERE id_usuario = :id_usuario AND id_respuesta = :id_respuesta'
        );
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->bindParam(':id_respuesta', $id_respuesta, PDO::PARAM_INT);
        $stmt->execute();

        // Si no había like para borrar, el usuario todavía no había dado like y lo añadimos.
        if ($stmt->rowCount() === 0) {
            $stmt = $conexion->prepare(
                'INSERT INTO tbl_likes_respuestas (id_usuario, id_respuesta)
                 VALUES (:id_usuario, :id_respuesta)'
            );
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->bindParam(':id_respuesta', $id_respuesta, PDO::PARAM_INT);
            $stmt->execute();
        }

        if ($es_ajax) {
            // Consultamos el contador y si el usuario sigue teniendo like.
            $stmt = $conexion->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM tbl_likes_respuestas WHERE id_respuesta = :id_respuesta) AS total_likes,
                    (SELECT COUNT(*) FROM tbl_likes_respuestas
                     WHERE id_respuesta = :id_respuesta_usuario AND id_usuario = :id_usuario) AS ha_dado_like'
            );
            $stmt->bindParam(':id_respuesta', $id_respuesta, PDO::PARAM_INT);
            $stmt->bindParam(':id_respuesta_usuario', $id_respuesta, PDO::PARAM_INT);
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->execute();
            $estado = $stmt->fetch(PDO::FETCH_ASSOC);
            // Enviamos "1|contador" si tiene like o "0|contador" si lo quitó.
            echo ((int) $estado['ha_dado_like'] === 1 ? '1' : '0') . '|' . (int) $estado['total_likes'];
            exit();
        }

        // Sin AJAX, recargamos la pregunta y volvemos a la respuesta correspondiente.
        header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta_respuesta . '#respuesta-' . (int) $id_respuesta);
        exit();
    }
} catch (PDOException $e) {
    if ($es_ajax) {
        exit('ERROR|No se pudo actualizar el me gusta.');
    }
    $_SESSION['error'] = 'No se pudo actualizar el me gusta.';
    header('Location: ../vistas/dashboard.php');
    exit();
}

if ($es_ajax) {
    exit('ERROR|Accion no valida.');
}
exit('Accion no valida.');
