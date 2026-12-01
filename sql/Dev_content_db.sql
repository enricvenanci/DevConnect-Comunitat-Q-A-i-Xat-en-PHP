CREATE DATABASE db_dev_content;
USE db_dev_content;


CREATE TABLE tbl_usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    descripcion varchar(255) NOT NULL,
    foto_perfil_ruta VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;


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


CREATE TABLE tbl_mensajes (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY,
    id_emisor INT NOT NULL,
    id_receptor INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    hora_envio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_emisor) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_receptor) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


CREATE TABLE tbl_preguntas (
    id_pregunta INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    descripcion TEXT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


CREATE TABLE tbl_respuestas (
    id_respuesta INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    id_usuario INT NOT NULL,
    contenido VARCHAR(500) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta)REFERENCES tbl_preguntas(id_pregunta),
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario)
) ENGINE=InnoDB;


CREATE TABLE tbl_adjuntos_preguntas (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(100) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta) REFERENCES tbl_preguntas(id_pregunta)
        
) ENGINE=InnoDB;


CREATE TABLE tbl_adjuntos_respuestas (
    id_adjunto INT AUTO_INCREMENT PRIMARY KEY,
    id_respuesta INT NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    nombre_original_archivo VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(100) NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_respuesta) REFERENCES tbl_respuestas(id_respuesta)
) ENGINE=InnoDB;


CREATE TABLE tbl_likes_preguntas (
    id_usuario INT NOT NULL,
    id_pregunta INT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_pregunta) REFERENCES tbl_preguntas(id_pregunta),
    PRIMARY KEY (id_usuario, id_pregunta)
    -- Para que una misma persona no de like mas de una vez
) ENGINE=InnoDB;


CREATE TABLE tbl_likes_respuestas (
    id_usuario INT NOT NULL,
    id_respuesta INT NOT NULL,
    hora_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES tbl_usuarios(id_usuario),
    FOREIGN KEY (id_respuesta) REFERENCES tbl_respuestas(id_respuesta),
    PRIMARY KEY (id_usuario, id_respuesta)
    -- Para que una misma persona no de like mas de una vez
) ENGINE=InnoDB;