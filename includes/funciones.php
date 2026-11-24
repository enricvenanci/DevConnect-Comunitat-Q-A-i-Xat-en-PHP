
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

    function validar_registro($username, $nombre, $email, $password, $password2) {
        $errores = array();

        if ($username === '' || $nombre === '' || $email === '' || $password === '' || $password2 === '') {
            $errores[] = 'Todos los campos son obligatorios.';
        }

        if ($username !== '' && !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $errores[] = 'El username debe tener entre 3 y 30 caracteres: letras, números o guion bajo.';
        }

        if ($nombre !== '' && mb_strlen($nombre) < 3) {
            $errores[] = 'El nombre real debe tener al menos 3 caracteres.';
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Introduce un email válido.';
        }

        if (strlen($password) < 8) {
            $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
        }

        if ($password !== $password2) {
            $errores[] = 'Las contraseñas no coinciden.';
        }

        return $errores;
    }

    function username_existe($conexion, $username) {
        $sql = "SELECT id_usuario FROM tbl_usuarios WHERE username = :username";
        $stmt = $conexion->prepare($sql);
        $stmt->execute(array(':username' => $username));
        return $stmt->fetchColumn() !== false;
    }

    function email_existe($conexion, $email) {
        $sql = "SELECT id_usuarios FROM tbl_usuarios WHERE email = :email";
        $stmt = $conexion->prepare($sql);
        $stmt->execute(array(':email' => $email));
        return $stmt->fetchColumn() !== false;
    }

    function crear_usuario($conexion, $username, $nombre, $email, $password) {
        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $sql = "INSERT INTO tbl_usuarios (nombre, username, email, password)
                VALUES (:nombre, :username, :email, :password)";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password_hash);
        $stmt->execute();
    }
?>