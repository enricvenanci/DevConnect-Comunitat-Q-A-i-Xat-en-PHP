<?php
// PROCESO: ACEPTAR O RECHAZAR SOLICITUD DE AMISTAD
// Se llama desde los botones "Aceptar" y "Rechazar" del dashboard.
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

// Convertimos el botón pulsado en el estado que se guarda en la base de datos.
$newStatus = $action === 'aceptar' ? 'aceptada' : 'rechazada';
$idUsuario = (int) $_SESSION['usuario'];
$estadoPendiente = 'pendiente';
// Solo se actualiza si la solicitud es para mí (id_receptor) y sigue pendiente.
$statement = $conexion->prepare(
    'UPDATE tbl_solicitudes
     SET status = :status
     WHERE id_solicitud = :id_solicitud
       AND id_receptor = :id_receptor
       AND status = :pending_status'
);
$statement->bindParam(':status', $newStatus, PDO::PARAM_STR);
$statement->bindParam(':id_solicitud', $requestId, PDO::PARAM_INT);
$statement->bindParam(':id_receptor', $idUsuario, PDO::PARAM_INT);
$statement->bindParam(':pending_status', $estadoPendiente, PDO::PARAM_STR);
$statement->execute();

// rowCount() dice cuántas filas se han cambiado. Si no es 1, la solicitud
// no existía, no era para mí o ya estaba respondida.
if ($statement->rowCount() !== 1) {
    $_SESSION['error'] = 'La solicitud ya no está disponible.';
} else {
    $_SESSION['mensaje'] = $action === 'aceptar'
        ? 'Solicitud de amistad aceptada.'
        : 'Solicitud de amistad rechazada.';
}

header('Location: ../vistas/dashboard.php');
exit;
