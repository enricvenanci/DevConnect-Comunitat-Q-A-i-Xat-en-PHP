<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

require_once '../bd/conexion.php';
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);

if (!$id_pregunta || $id_pregunta < 1) {
    http_response_code(400);
    exit('Pregunta no válida.');
}

try {
    $titulo = limpiarDato($_POST['titulo'] ?? '');
    $descripcion = limpiarDato($_POST['descripcion'] ?? '');

    if ($titulo === '' || mb_strlen($titulo) > 200 || $descripcion === '' || mb_strlen($descripcion) > 10000) {
        $_SESSION['error'] = 'El título es obligatorio (máximo 200 caracteres) y la descripción debe tener entre 1 y 10.000 caracteres.';
        header('Location: ../vistas/pregunta_form.php?id=' . (int) $id_pregunta);
        exit();
    }

    $stmt = $conexion->prepare(
        'UPDATE tbl_preguntas SET titulo = :titulo, descripcion = :descripcion
         WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
    );
    $stmt->execute(array(
        ':titulo' => $titulo,
        ':descripcion' => $descripcion,
        ':id_pregunta' => $id_pregunta,
        ':id_usuario' => $_SESSION['usuario']
    ));

    if ($stmt->rowCount() === 0) {
        $stmt = $conexion->prepare(
            'SELECT id_pregunta FROM tbl_preguntas
             WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
        );
        $stmt->execute(array(
            ':id_pregunta' => $id_pregunta,
            ':id_usuario' => $_SESSION['usuario']
        ));
        if (!$stmt->fetchColumn()) {
            http_response_code(403);
            exit('No tienes permiso para editar esta pregunta.');
        }
    }

    header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
    exit();
} catch (PDOException $e) {
    $_SESSION['error'] = 'No se pudo editar la pregunta. Inténtalo de nuevo.';
    header('Location: ../vistas/pregunta_form.php?id=' . (int) $id_pregunta);
    exit();
}
