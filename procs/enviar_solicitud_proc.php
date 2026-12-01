<?php
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$idReceptor = filter_var($_POST['id_receptor'] ?? null, FILTER_VALIDATE_INT);
if ($idReceptor === false || $idReceptor === null || $idReceptor < 1) {
    $_SESSION['error'] = 'El usuario seleccionado no es válido.';
    header('Location: ../vistas/dashboard.php');
    exit;
}

require_once __DIR__ . '/../bd/conexion.php';

$usuarioEmisor = (int) $_SESSION['usuario'];
$usuarioStmt = $conexion->prepare(
    'SELECT id_usuario, username
     FROM tbl_usuarios
     WHERE id_usuario = :id_usuario'
);
$usuarioStmt->execute([':id_usuario' => $idReceptor]);
$receptor = $usuarioStmt->fetch(PDO::FETCH_ASSOC);

if (!$receptor) {
    $_SESSION['error'] = 'El usuario seleccionado ya no existe.';
    header('Location: ../vistas/dashboard.php');
    exit;
}

$perfilUrl = '../vistas/perfil.php?username=' . rawurlencode($receptor['username']);
if ($idReceptor === $usuarioEmisor) {
    $_SESSION['error'] = 'No puedes enviarte una solicitud de amistad a ti mismo.';
    header('Location: ' . $perfilUrl);
    exit;
}

try {
    $solicitudesStmt = $conexion->prepare(
        'SELECT id_solicitud, id_emisor, id_receptor, status
         FROM tbl_solicitudes
         WHERE (id_emisor = :id_emisor AND id_receptor = :id_receptor)
            OR (id_emisor = :id_receptor_inverso AND id_receptor = :id_emisor_inverso)'
    );
    $solicitudesStmt->execute([
        ':id_emisor' => $usuarioEmisor,
        ':id_receptor' => $idReceptor,
        ':id_receptor_inverso' => $idReceptor,
        ':id_emisor_inverso' => $usuarioEmisor
    ]);

    $solicitudEnviadaRechazada = null;
    foreach ($solicitudesStmt->fetchAll(PDO::FETCH_ASSOC) as $solicitud) {
        if ($solicitud['status'] === 'aceptada') {
            $_SESSION['error'] = 'Ya sois amigos.';
            header('Location: ' . $perfilUrl);
            exit;
        }

        if ($solicitud['status'] === 'pendiente') {
            $_SESSION['error'] = (int) $solicitud['id_emisor'] === $usuarioEmisor
                ? 'Ya has enviado una solicitud de amistad a este usuario.'
                : 'Este usuario ya te ha enviado una solicitud de amistad.';
            header('Location: ' . $perfilUrl);
            exit;
        }

        if ((int) $solicitud['id_emisor'] === $usuarioEmisor) {
            $solicitudEnviadaRechazada = (int) $solicitud['id_solicitud'];
        }
    }

    if ($solicitudEnviadaRechazada !== null) {
        $insertarSolicitud = $conexion->prepare(
            'UPDATE tbl_solicitudes
             SET status = :status, hora_subida = CURRENT_TIMESTAMP
             WHERE id_solicitud = :id_solicitud
               AND id_emisor = :id_emisor
               AND id_receptor = :id_receptor
               AND status = :status_rechazada'
        );
        $insertarSolicitud->execute([
            ':status' => 'pendiente',
            ':id_solicitud' => $solicitudEnviadaRechazada,
            ':id_emisor' => $usuarioEmisor,
            ':id_receptor' => $idReceptor,
            ':status_rechazada' => 'rechazada'
        ]);
    } else {
        $insertarSolicitud = $conexion->prepare(
            'INSERT INTO tbl_solicitudes (id_emisor, id_receptor, status)
             VALUES (:id_emisor, :id_receptor, :status)'
        );
        $insertarSolicitud->execute([
            ':id_emisor' => $usuarioEmisor,
            ':id_receptor' => $idReceptor,
            ':status' => 'pendiente'
        ]);
    }

    $_SESSION['mensaje'] = 'Solicitud de amistad enviada.';
} catch (PDOException $e) {
    error_log('No se pudo enviar la solicitud de amistad: ' . $e->getMessage());
    $_SESSION['error'] = 'No se pudo enviar la solicitud de amistad. Inténtalo de nuevo.';
}

header('Location: ' . $perfilUrl);
exit;
