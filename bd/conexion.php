<?php
// CONEXIÓN A LA BASE DE DATOS
// La incluyen con require_once las vistas y los procesos que usan la BD.
// hola

$servidor = 'localhost';
$nombre_bd = 'db_dev_content';
$usuario_bd = 'root';
$contrasena_bd = '';

// Conectamos con utf8mb4 (tildes y eñes) y hacemos que los errores de SQL salten como excepción
try {
    $conexion = new PDO("mysql:host=$servidor;dbname=$nombre_bd;charset=utf8mb4", $usuario_bd, $contrasena_bd);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    http_response_code(500);
    exit('No se pudo conectar con la base de datos. Comprueba la configuración e inténtalo de nuevo.');
}
?>