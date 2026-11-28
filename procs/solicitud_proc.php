<?php
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$requestId = filter_var($_POST['id_solicitud'] ?? null, FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if ($requestId === false || $requestId === null || $requestId < 1 || !in_array($action, ['aceptar', 'rechazar'], true)) {
    $_SESSION['error'] = 'La solicitud no es válida.';
    header('Location: ../vistas/dashboard.php');
    exit;
}

require_once __DIR__ . '/../bd/conexion.php';

$newStatus = $action === 'aceptar' ? 'aceptada' : 'rechazada';
$statement = $conexion->prepare(
    'UPDATE tbl_solicitudes
     SET status = :status
     WHERE id_solicitud = :id_solicitud
       AND id_receptor = :id_receptor
       AND status = :pending_status'
);
$statement->execute([
    ':status' => $newStatus,
    ':id_solicitud' => $requestId,
    ':id_receptor' => (int) $_SESSION['usuario'],
    ':pending_status' => 'pendiente'
]);

if ($statement->rowCount() !== 1) {
    $_SESSION['error'] = 'La solicitud ya no está disponible.';
} else {
    $_SESSION['mensaje'] = $action === 'aceptar'
        ? 'Solicitud de amistad aceptada.'
        : 'Solicitud de amistad rechazada.';
}

header('Location: ../vistas/dashboard.php');
exit;
