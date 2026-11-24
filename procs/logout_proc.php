<?php
session_start();
require_once '../includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    exit('Solicitud no válida.');
}

$_SESSION = array();
session_destroy();
header('Location: ../vistas/login.php');
exit();
?>
