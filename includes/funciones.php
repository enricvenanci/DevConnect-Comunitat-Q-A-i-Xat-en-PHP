<?php
    // FUNCIONES
    // Funciones sencillas que usamos en varias páginas (sin consultas ni redirecciones).

    // Quitamos espacios y convertimos < > " ' & en texto normal para evitar XSS
    function limpiarDato($dato) {
        $dato = trim($dato);
        $dato = htmlspecialchars($dato);
        return $dato;
    }

    // Devuelve true si alguno de los dos campos está vacío
    function camposVacios($campo1, $campo2) {
        if (empty($campo1) || empty($campo2)) {
            $error = true;
        } else {
            $error = false;
        }
        return $error;
}
?>