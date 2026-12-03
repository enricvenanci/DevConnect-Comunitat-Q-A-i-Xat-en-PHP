<?php
// PROCESO: CERRAR SESIÓN
// Se llama desde el botón "Cerrar sesión" de la cabecera.
session_start();
require_once __DIR__ . '/../includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

// Vaciamos todos los datos de la sesión, la destruimos y volvemos al login.
$_SESSION = array();
session_destroy();
header('Location: ../vistas/login.php');
exit();
?>
