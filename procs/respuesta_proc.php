<?php
// PROCESO: PUBLICAR RESPUESTA
// Guarda una respuesta a una pregunta y, si hay, su archivo adjunto.
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

$id_pregunta = filter_var(limpiarDato($_POST['id_pregunta'] ?? ''), FILTER_VALIDATE_INT);
$contenido = limpiarDato($_POST['contenido'] ?? '');
// La pregunta tiene que ser válida y la respuesta debe tener entre 1 y 500 caracteres.
if (!$id_pregunta || $id_pregunta < 1 || $contenido === '' || mb_strlen($contenido) > 500) {
    $_SESSION['error'] = 'La respuesta es obligatoria y no puede superar los 500 caracteres.';
    header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
    exit();
}

require_once __DIR__ . '/../bd/conexion.php';
$ruta_archivo_guardado = ''; // Ruta física para borrar el archivo si falla la base de datos.
try {
    // Comprobamos que la pregunta exista antes de responder.
    $stmt = $conexion->prepare('SELECT id_pregunta FROM tbl_preguntas WHERE id_pregunta = :id_pregunta');
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->execute();
    if (!$stmt->fetchColumn()) {
        http_response_code(404);
        exit('Pregunta no encontrada.');
    }

    // Empezamos una transacción: o se guarda todo (respuesta + adjunto) o nada.
    $conexion->beginTransaction();
    $stmt = $conexion->prepare(
        'INSERT INTO tbl_respuestas (id_pregunta, id_usuario, contenido)
         VALUES (:id_pregunta, :id_usuario, :contenido)'
    );
    $id_usuario = (int) $_SESSION['usuario'];
    $stmt->bindParam(':id_pregunta', $id_pregunta, PDO::PARAM_INT);
    $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
    $stmt->bindParam(':contenido', $contenido, PDO::PARAM_STR);
    $stmt->execute();
    $id_respuesta = (int) $conexion->lastInsertId();

    // Comprueba si el usuario seleccionó un archivo.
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
                        'INSERT INTO tbl_adjuntos_respuestas
                         (id_respuesta, ruta_archivo, nombre_original_archivo, tipo_archivo)
                         VALUES (:id_respuesta, :ruta, :nombre, :tipo)'
                    );
                    $stmt->bindParam(':id_respuesta', $id_respuesta, PDO::PARAM_INT);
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
} catch (PDOException $e) {
    // Si algo ha fallado, deshacemos los cambios (rollBack).
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    // Si falla la base de datos, elimina el archivo para no dejarlo suelto.
    if ($ruta_archivo_guardado !== '' && is_file($ruta_archivo_guardado)) {
        unlink($ruta_archivo_guardado);
    }
    $_SESSION['error'] = 'No se pudo publicar la respuesta. Inténtalo de nuevo.';
}

header('Location: ../vistas/pregunta.php?id=' . (int) $id_pregunta);
exit();
?>
