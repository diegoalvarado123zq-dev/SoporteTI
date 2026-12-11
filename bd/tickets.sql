-- Script de esquema (referencia). Ejecutar manualmente en entorno local.
CREATE DATABASE IF NOT EXISTS tickets;
USE tickets;

CREATE TABLE usuarios(
id INT AUTO_INCREMENT PRIMARY KEY,
codigo VARCHAR(20) NOT NULL UNIQUE,
nombres VARCHAR(100) NOT NULL,
apellidos VARCHAR(100) NOT NULL,
cargo VARCHAR(100) NOT NULL,
area VARCHAR(100) NOT NULL,
activo TINYINT(1) NOT NULL DEFAULT 1,
fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)ENGINE=InnoDB;

CREATE TABLE tecnicos(
 id INT AUTO_INCREMENT PRIMARY KEY,
codigo VARCHAR(20) NOT NULL UNIQUE,
nombres VARCHAR(100) NOT NULL,
apellidos VARCHAR(100) NOT NULL,
especialidad VARCHAR(100),
activo TINYINT(1) NOT NULL DEFAULT 1,
fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)ENGINE=InnoDB;

CREATE TABLE categorias(
id INT AUTO_INCREMENT PRIMARY KEY,
nombres VARCHAR(100) NOT NULL UNIQUE,
descripcion VARCHAR(255),
activo TINYINT(1) NOT NULL DEFAULT 1
)ENGINE=InnoDB;

CREATE TABLE ticket_consecutivos (
    anio SMALLINT NOT NULL PRIMARY KEY,
    ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE tickets (
id INT AUTO_INCREMENT PRIMARY KEY,
numero VARCHAR(20) NOT NULL UNIQUE,
usuario_id INT NOT NULL,
categoria_id INT NOT NULL,
tecnico_id INT NOT NULL,
descripcion VARCHAR(1000) NOT NULL,
prioridad ENUM('Alta', 'Media', 'Baja') NOT NULL,
    estado ENUM(
        'ABIERTO',
        'EN CURSO',
        'CERRADO'
    ) NOT NULL DEFAULT 'ABIERTO',

    solucion TEXT NULL,

    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    fecha_limite DATETIME NOT NULL,

    fecha_cierre DATETIME NULL,

    CONSTRAINT fk_ticket_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_ticket_categoria
        FOREIGN KEY (categoria_id)
        REFERENCES categorias(id),

    CONSTRAINT fk_ticket_tecnico
        FOREIGN KEY (tecnico_id)
        REFERENCES tecnicos(id),

    INDEX idx_ticket_estado (estado),

    INDEX idx_ticket_prioridad (prioridad),

    INDEX idx_ticket_tecnico (tecnico_id),

    INDEX idx_ticket_usuario (usuario_id),

    INDEX idx_ticket_fecha (fecha_creacion),

    INDEX idx_ticket_sla (fecha_limite, estado)

) ENGINE=InnoDB;

CREATE TABLE ticket_historial (
    id INT AUTO_INCREMENT PRIMARY KEY,

    ticket_id INT NOT NULL,

    tipo_evento ENUM(
        'CREACION',
        'CAMBIO_ESTADO',
        'REASIGNACION'
    ) NOT NULL,

    estado_anterior ENUM(
        'ABIERTO',
        'EN CURSO',
        'CERRADO'
    ) NULL,

    estado_nuevo ENUM(
        'ABIERTO',
        'EN CURSO',
        'CERRADO'
    ) NULL,

    tecnico_anterior INT NULL,

    tecnico_nuevo INT NULL,

    observacion TEXT NULL,

    fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historial_ticket
        FOREIGN KEY (ticket_id)
        REFERENCES tickets(id),

    CONSTRAINT fk_historial_tecnico_anterior
        FOREIGN KEY (tecnico_anterior)
        REFERENCES tecnicos(id),

    CONSTRAINT fk_historial_tecnico_nuevo
        FOREIGN KEY (tecnico_nuevo)
        REFERENCES tecnicos(id),

    INDEX idx_historial_ticket (ticket_id),

    INDEX idx_historial_fecha (fecha_evento)

) ENGINE=InnoDB;