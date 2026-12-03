<?php
// PROCESO: CERRAR SESIÓN
// Se llama desde el botón "Cerrar sesión" del panel.

// NOTA: este archivo no se usa en ningún sitio.
// El botón "Cerrar sesión" de las páginas llama a procs/logout_proc.php.
session_start();
session_unset();
session_destroy();

header('Location: ../vistas/login.php');
exit();
?>