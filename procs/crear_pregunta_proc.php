<?php
session_start();
require_once '../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

require_once '../bd/conexion.php';

try {
    $titulo = limpiarDato($_POST['titulo'] ?? '');
    $descripcion = limpiarDato($_POST['descripcion'] ?? '');

    if ($titulo === '' || mb_strlen($titulo) > 200 || $descripcion === '' || mb_strlen($descripcion) > 10000) {
        $_SESSION['error'] = 'El título es obligatorio (máximo 200 caracteres) y la descripción debe tener entre 1 y 10.000 caracteres.';
        header('Location: ../vistas/pregunta_form.php');
        exit();
    }

    $stmt = $conexion->prepare(
        'INSERT INTO tbl_preguntas (id_usuario, titulo, descripcion)
         VALUES (:id_usuario, :titulo, :descripcion)'
    );
    $stmt->execute(array(
        ':id_usuario' => $_SESSION['usuario'],
        ':titulo' => $titulo,
        ':descripcion' => $descripcion
    ));
    $id_pregunta = (int) $conexion->lastInsertId();

    header('Location: ../vistas/pregunta.php?id=' . $id_pregunta);
    exit();
} catch (PDOException $e) {
    $_SESSION['error'] = 'No se pudo crear la pregunta. Inténtalo de nuevo.';
    header('Location: ../vistas/pregunta_form.php');
    exit();
}
