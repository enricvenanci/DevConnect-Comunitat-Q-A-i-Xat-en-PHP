<?php
// PROCESO: EDITAR PREGUNTA
// Guarda los cambios de una pregunta. Solo el autor puede editarla.
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

require_once __DIR__ . '/../bd/conexion.php';
// Comprobamos que el id recibido sea un número entero válido.
$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$id_usuario = (int) $_SESSION['usuario'];

if (!$id_pregunta || $id_pregunta < 1) {
    http_response_code(400);
    exit('Pregunta no válida.');
}

$ruta_archivo_guardado = ''; // Ruta física para borrar el archivo si falla la base de datos.
try {
    $titulo = limpiarDato($_POST['titulo'] ?? '');
    $descripcion = limpiarDato($_POST['descripcion'] ?? '');

    // Validamos en el servidor: título y descripción obligatorios y sin pasarse de largo.
    if ($titulo === '' || mb_strlen($titulo) > 200 || $descripcion === '' || mb_strlen($descripcion) > 10000) {
        $_SESSION['error'] = 'El título es obligatorio (máximo 200 caracteres) y la descripción debe tener entre 1 y 10.000 caracteres.';
        header('Location: ../vistas/pregunta_form.php?id=' . (int) $id_pregunta);
        exit();
    }

    // Empezamos una transacción: o se guarda todo o no se guarda nada.
    $conexion->beginTransaction();
    $stmt = $conexion->prepare(
        'UPDATE tbl_preguntas SET titulo = :titulo, descripcion = :descripcion
         WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
    );
    $stmt->bindParam(':titulo', $titulo, PDO::PARAM_STR);
    $stmt->bindParam(':descripcion', $descripcion, PDO::PARAM_STR);
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $stmt->execute();

    // El UPDATE tiene "AND id_usuario", así que solo cambia la pregunta si es tuya.
    // Si no ha cambiado ninguna fila puede ser porque no es tuya o porque no has
    // modificado nada; con este SELECT lo comprobamos.
    if ($stmt->rowCount() === 0) {
        $stmt = $conexion->prepare(
            'SELECT id_pregunta FROM tbl_preguntas
             WHERE id_pregunta = :id_pregunta AND id_usuario = :id_usuario'
        );
        $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
        $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
        $stmt->execute();
        if (!$stmt->fetchColumn()) {
            $conexion->rollBack();
            http_response_code(403);
            exit('No tienes permiso para editar esta pregunta.');
        }
    }

    // Comprueba si el usuario seleccionó un archivo nuevo.
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Rechaza errores de subida y archivos mayores de 2 MB.
        if ($_FILES['archivo']['error'] !== UPLOAD_ERR_OK || $_FILES['archivo']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = 'El archivo no se pudo subir o supera los 2 MB.';
        } else {
            // Tipos de archivo permitidos y la extensión que se guardará.
            $tipos_permitidos = array(
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                'application/pdf' => 'pdf'
            );
            // Comprueba el tipo real del archivo temporal, no solo su nombre.
            $tipo_archivo = mime_content_type($_FILES['archivo']['tmp_name']);
            if (!isset($tipos_permitidos[$tipo_archivo])) {
                $_SESSION['error'] = 'Solo se permiten imágenes JPG, PNG, GIF, WEBP o archivos PDF.';
            } else {
                // Crea la carpeta de adjuntos si aún no existe.
                $directorio = __DIR__ . '/../uploads/adjuntos';
                if (!is_dir($directorio)) {
                    mkdir($directorio, 0777, true);
                }
                // Usa un nombre nuevo para no sobrescribir otros archivos.
                $nombre_archivo = uniqid() . '.' . $tipos_permitidos[$tipo_archivo];
                $ruta_archivo_guardado = $directorio . '/' . $nombre_archivo;
                // Mueve el archivo temporal y guarda sus datos en la tabla de adjuntos.
                if (move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_archivo_guardado)) {
                    $ruta = 'uploads/adjuntos/' . $nombre_archivo;
                    $nombre_original = basename($_FILES['archivo']['name']);
                    $stmt = $conexion->prepare(
                        'INSERT INTO tbl_adjuntos_preguntas
                         (id_pregunta, ruta_archivo, nombre_original_archivo, tipo_archivo)
                         VALUES (:id_pregunta, :ruta, :nombre, :tipo)'
                    );
                    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
                    $stmt->bindParam(':ruta', $ruta, PDO::PARAM_STR);
                    $stmt->bindParam(':nombre', $nombre_original, PDO::PARAM_STR);
                    $stmt->bindParam(':tipo', $tipo_archivo, PDO::PARAM_STR);
                    $stmt->execute();
                } else {
                    $_SESSION['error'] = 'No se pudo guardar el archivo.';
                    $ruta_archivo_guardado = '';
                }
            }
        }
    }

    // Todo ha ido bien: confirmamos los cambios.
    $conexion->commit();
    header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
    exit();
} catch (PDOException $e) {
    // Si algo ha fallado, deshacemos los cambios (rollBack).
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    // Si falla la base de datos, elimina el archivo para no dejarlo suelto.
    if ($ruta_archivo_guardado !== '' && is_file($ruta_archivo_guardado)) {
        unlink($ruta_archivo_guardado);
    }
    $_SESSION['error'] = 'No se pudo editar la pregunta. Inténtalo de nuevo.';
    header('Location: ../vistas/pregunta_form.php?id=' . (int) $id_pregunta);
    exit();
}
