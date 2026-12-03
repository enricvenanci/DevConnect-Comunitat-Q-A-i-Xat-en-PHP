-- Crea la base de datos y la selecciona para crear las tablas dentro.
CREATE DATABASE db_dev_content;
USE db_dev_content;


-- USUARIOS registrados. username y email son UNIQUE: no se pueden repetir.
-- En password se guarda el hash, no la contraseña real.
CREATE TABLE tbl_usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    descripcion varchar(255) NOT NULL,
    foto_perfil_ruta VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;


-- SOLICITUDES DE AMISTAD. emisor = quien la envía, receptor = quien la recibe.
-- status indica si está pendiente, aceptada o rechazada.
-- El CHECK impide enviarse una solicitud a uno mismo.
CREATE TABLE tbl_solicitudes (
    id_solicitud INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    status ENUM('pendiente', 'aceptada', 'rechazada') NOT NULL DEFAULT 'pendiente',
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_emisor) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_receptor) REFERENCES tbl_usuarios(id_usuario),
    CHECK (id_emisor <> id_receptor),
    UNIQUE(id_emisor, id_receptor),
    INDEX idx_solicitudes_receptor (id_receptor)
) ENGINE=InnoDB;


-- MENSAJES DEL CHAT entre dos usuarios.
CREATE TABLE tbl_mensajes (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    hora_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_emisor) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_receptor) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


-- PREGUNTAS del foro. Cada pregunta pertenece a un usuario (id_usuario).
CREATE TABLE tbl_preguntas (
    id_pregunta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


-- RESPUESTAS a las preguntas.
CREATE TABLE tbl_respuestas (
    id_respuesta INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    id_usuario INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta)REFERENCES tbl_preguntas(id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


-- ARCHIVOS ADJUNTOS de las preguntas.
-- Aquí solo se guarda la ruta; el archivo de verdad está en la carpeta uploads/adjuntos.
CREATE TABLE tbl_adjuntos_preguntas (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(100) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta) REFERENCES tbl_preguntas(id_pregunta)
        
) ENGINE=InnoDB;


-- ARCHIVOS ADJUNTOS de las respuestas (igual que la tabla anterior).
CREATE TABLE tbl_adjuntos_respuestas (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_respuesta INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(100) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_respuesta) REFERENCES tbl_respuestas(id_respuesta)
) ENGINE=InnoDB;


-- LIKES de las preguntas: guarda qué usuario ha dado like a qué pregunta.
CREATE TABLE tbl_likes_preguntas (
    id_usuario INT NOT NULL,
    id_pregunta INT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_pregunta) REFERENCES tbl_preguntas(id_pregunta),
    PRIMARY KEY (id_usuario, id_pregunta)
    -- Para que una misma persona no de like mas de una vez
) ENGINE=InnoDB;


-- LIKES de las respuestas: guarda qué usuario ha dado like a qué respuesta.
CREATE TABLE tbl_likes_respuestas (
    id_usuario INT NOT NULL,
    id_respuesta INT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_respuesta) REFERENCES tbl_respuestas(id_respuesta),
    PRIMARY KEY (id_usuario, id_respuesta)
    -- Para que una misma persona no de like mas de una vez
) ENGINE=InnoDB;