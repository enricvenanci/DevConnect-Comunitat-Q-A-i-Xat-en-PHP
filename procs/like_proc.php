<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no valida.');
}

require_once __DIR__ . '/../bd/conexion.php';

$tipo = $_POST['tipo'] ?? '';
$origen = $_POST['origen'] ?? '';
$id_usuario = (int) $_SESSION['usuario'];
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$id_respuesta = filter_var(limpiarDato($_POST['id_respuesta'] ?? ''), FILTER_VALIDATE_INT);

try {
    if ($tipo === 'pregunta') {
        if (!$id_pregunta || $id_pregunta < 1) {
            http_response_code(400);
            exit('Pregunta no valida.');
        }

        $stmt = $conexion->prepare(
            'SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta'
        );
        $stmt->execute(array(':id_pregunta' => $id_pregunta));
        if (!$stmt->fetchColumn()) {
            http_response_code(404);
            exit('Pregunta no encontrada.');
        }

        $stmt = $conexion->prepare(
            'DELETE FROM tbl_likes_preguntas
             WHERE id_usuario = :id_usuario AND id_pregunta = :id_pregunta'
        );
        $stmt->execute(array(
            ':id_usuario' => $id_usuario,
            ':id_pregunta' => $id_pregunta
        ));

        if ($stmt->rowCount() === 0) {
            $stmt = $conexion->prepare(
                'INSERT INTO tbl_likes_preguntas (id_usuario, id_pregunta)
                 VALUES (:id_usuario, :id_pregunta)'
            );
            $stmt->execute(array(
                ':id_usuario' => $id_usuario,
                ':id_pregunta' => $id_pregunta
            ));
        }

        if ($origen === 'dashboard') {
            header('Location: ../vistas/dashboard.php');
        } else {
            header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
        }
        exit();
    }

    if ($tipo === 'respuesta') {
        if (!$id_respuesta || $id_respuesta < 1) {
            http_response_code(400);
            exit('Respuesta no valida.');
        }

        $stmt = $conexion->prepare(
            'SELECT r.id_pregunta FROM tbl_respuestas r
             WHERE r.id_respuesta = :id_respuesta'
        );
        $stmt->execute(array(':id_respuesta' => $id_respuesta));
        $id_pregunta_respuesta = $stmt->fetchColumn();
        if (!$id_pregunta_respuesta) {
            http_response_code(404);
            exit('Respuesta no encontrada.');
        }

        $stmt = $conexion->prepare(
            'DELETE FROM tbl_likes_respuestas
             WHERE id_usuario = :id_usuario AND id_respuesta = :id_respuesta'
        );
        $stmt->execute(array(
            ':id_usuario' => $id_usuario,
            ':id_respuesta' => $id_respuesta
        ));

        if ($stmt->rowCount() === 0) {
            $stmt = $conexion->prepare(
                'INSERT INTO tbl_likes_respuestas (id_usuario, id_respuesta)
                 VALUES (:id_usuario, :id_respuesta)'
            );
            $stmt->execute(array(
                ':id_usuario' => $id_usuario,
                ':id_respuesta' => $id_respuesta
            ));
        }

        header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta_respuesta . '#respuesta-' . (int) $id_respuesta);
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'No se pudo actualizar el me gusta.';
    header('Location: ../vistas/dashboard.php');
    exit();
}

http_response_code(400);
exit('Accion no valida.');
