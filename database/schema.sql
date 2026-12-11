-- Schema y datos semilla reproducibles (MySQL/MariaDB)
-- Ejecutar manualmente: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS tickets CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tickets;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ticket_historial;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS ticket_consecutivos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS tecnicos;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    cargo VARCHAR(100) NOT NULL,
    area VARCHAR(100) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_codigo UNIQUE (codigo),
    INDEX idx_usuarios_activo (activo)
) ENGINE=InnoDB;

CREATE TABLE tecnicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    especialidad VARCHAR(100) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_tecnicos_codigo UNIQUE (codigo),
    INDEX idx_tecnicos_activo (activo)
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT uq_categorias_nombres UNIQUE (nombres),
    INDEX idx_categorias_activo (activo)
) ENGINE=InnoDB;

CREATE TABLE ticket_consecutivos (
    anio SMALLINT NOT NULL PRIMARY KEY,
    ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) NOT NULL,
    usuario_id INT NOT NULL,
    categoria_id INT NOT NULL,
    tecnico_id INT NOT NULL,
    descripcion VARCHAR(1000) NOT NULL,
    prioridad ENUM('Alta', 'Media', 'Baja') NOT NULL,
    estado ENUM('ABIERTO', 'EN CURSO', 'CERRADO') NOT NULL DEFAULT 'ABIERTO',
    solucion TEXT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_limite DATETIME NOT NULL,
    fecha_cierre DATETIME NULL,
    CONSTRAINT uq_tickets_numero UNIQUE (numero),
    CONSTRAINT fk_ticket_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_ticket_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id),
    CONSTRAINT fk_ticket_tecnico FOREIGN KEY (tecnico_id) REFERENCES tecnicos(id),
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
    tipo_evento ENUM('CREACION', 'CAMBIO_ESTADO', 'REASIGNACION') NOT NULL,
    estado_anterior ENUM('ABIERTO', 'EN CURSO', 'CERRADO') NULL,
    estado_nuevo ENUM('ABIERTO', 'EN CURSO', 'CERRADO') NULL,
    tecnico_anterior INT NULL,
    tecnico_nuevo INT NULL,
    observacion TEXT NULL,
    fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historial_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id),
    CONSTRAINT fk_historial_tecnico_anterior FOREIGN KEY (tecnico_anterior) REFERENCES tecnicos(id),
    CONSTRAINT fk_historial_tecnico_nuevo FOREIGN KEY (tecnico_nuevo) REFERENCES tecnicos(id),
    INDEX idx_historial_ticket (ticket_id),
    INDEX idx_historial_fecha (fecha_evento)
) ENGINE=InnoDB;

-- =========================
-- DATOS SEMILLA
-- =========================

INSERT INTO usuarios (id, codigo, nombres, apellidos, cargo, area, activo) VALUES
(1,  'U001', 'Ana',      'Gomez',     'Analista',            'Contabilidad', 1),
(2,  'U002', 'Luis',     'Martinez',  'Coordinador',         'Operaciones',  1),
(3,  'U003', 'Carla',    'Rojas',     'Auxiliar',            'RRHH',         1),
(4,  'U004', 'Pedro',    'Sanchez',   'Ingeniero',           'Sistemas',     1),
(5,  'U005', 'Maria',    'Lopez',     'Jefe de Area',        'Finanzas',     1),
(6,  'U006', 'Jorge',    'Castro',    'Asistente',           'Compras',      1),
(7,  'U007', 'Sofia',    'Herrera',   'Analista',            'Calidad',      1),
(8,  'U008', 'Diego',    'Vargas',    'Supervisor',          'Logistica',    1),
(9,  'U009', 'Elena',    'Mendoza',   'Profesional',         'Juridica',     1),
(10, 'U010', 'Ricardo',  'Perez',     'Contratista',         'Externo',      0); -- inactivo

INSERT INTO tecnicos (id, codigo, nombres, apellidos, especialidad, activo) VALUES
(1, 'T001', 'Juan',   'Perez',   'Soporte Hardware', 1),
(2, 'T002', 'Laura',  'Diaz',    'Aplicaciones',     1),
(3, 'T003', 'Miguel', 'Torres',  'Redes',            1),
(4, 'T004', 'Paula',  'Ramos',   'Mesa de ayuda',    0); -- inactivo

INSERT INTO categorias (id, nombres, descripcion, activo) VALUES
(1, 'Hardware', 'Fallas o solicitudes de equipos fisicos', 1),
(2, 'Software', 'Aplicaciones, sistemas y licencias', 1),
(3, 'Red',      'Conectividad, VPN, internet y redes', 1),
(4, 'Otro',     'Solicitudes generales de TI', 1);

-- 25 tickets. SLA: Alta=4h, Media=24h, Baja=72h.
-- Distribucion activos (ABIERTO/EN CURSO): T001=5, T002=5, T003=4 (total 14). T004 inactivo sin tickets activos.
-- Incluye tickets vencidos y por vencer (<25% tiempo restante) usando NOW().

INSERT INTO tickets (id, numero, usuario_id, categoria_id, tecnico_id, descripcion, prioridad, estado, solucion, fecha_creacion, fecha_limite, fecha_cierre) VALUES
-- T001 (5 activos: 1,2,3,4,5)
(1,  'TK-2026-000001', 1, 1, 1, 'El equipo no enciende y presenta olor a quemado al conectar la energia.', 'Alta',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR),  DATE_SUB(NOW(), INTERVAL 1 HOUR),  NULL), -- Alta vencido
(2,  'TK-2026-000002', 2, 2, 1, 'No abre el correo corporativo y muestra error de autenticacion.',          'Media', 'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 20 HOUR), DATE_ADD(NOW(), INTERVAL 2 HOUR),  NULL), -- Media por vencer (<6h)
(3,  'TK-2026-000003', 3, 4, 1, 'Solicita instalacion de impresora de red en puesto de trabajo.',          'Baja',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR),  DATE_ADD(NOW(), INTERVAL 70 HOUR), NULL), -- Baja a tiempo
(4,  'TK-2026-000004', 4, 1, 1, 'Pantalla parpadea de forma intermitente durante la jornada laboral.',     'Media', 'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 30 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR),  NULL), -- Media vencido
(5,  'TK-2026-000005', 5, 2, 1, 'Excel se cierra inesperadamente al abrir archivos compartidos.',          'Alta',  'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR),  DATE_ADD(NOW(), INTERVAL 30 MINUTE), NULL), -- Alta por vencer (<1h)

-- T002 (5 activos: 6,7,8,9,10)
(6,  'TK-2026-000006', 6, 3, 2, 'Sin acceso a internet en toda el ala norte del edificio.',               'Alta',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 6 HOUR),  DATE_SUB(NOW(), INTERVAL 2 HOUR),  NULL), -- Alta vencido
(7,  'TK-2026-000007', 7, 2, 2, 'Se requiere actualizacion de software contable a la ultima version.',      'Baja',  'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 60 HOUR), DATE_ADD(NOW(), INTERVAL 10 HOUR), NULL), -- Baja por vencer (<18h)
(8,  'TK-2026-000008', 8, 4, 2, 'Creacion de cuenta de acceso para nuevo colaborador del area.',           'Media', 'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR),  DATE_ADD(NOW(), INTERVAL 23 HOUR), NULL), -- Media a tiempo
(9,  'TK-2026-000009', 9, 3, 2, 'La VPN se desconecta cada 10 minutos al trabajar remotamente.',           'Media', 'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 25 HOUR), DATE_SUB(NOW(), INTERVAL 1 HOUR),  NULL), -- Media vencido
(10, 'TK-2026-000010', 1, 2, 2, 'Error al generar reporte mensual en el sistema ERP institucional.',       'Alta',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR),  DATE_ADD(NOW(), INTERVAL 2 HOUR),  NULL), -- Alta a tiempo

-- T003 (4 activos: 11,12,13,14)
(11, 'TK-2026-000011', 2, 1, 3, 'Teclado y mouse inalambricos no responden en sala de reuniones.',         'Baja',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 10 HOUR), DATE_ADD(NOW(), INTERVAL 62 HOUR), NULL), -- Baja a tiempo
(12, 'TK-2026-000012', 3, 3, 3, 'Punto de red sin conexion en oficina de gerencia general.',               'Media', 'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 5 HOUR),  DATE_ADD(NOW(), INTERVAL 19 HOUR), NULL), -- Media a tiempo
(13, 'TK-2026-000013', 4, 4, 3, 'Solicitud de permiso para acceso a carpeta compartida de proyectos.',     'Baja',  'ABIERTO',  NULL, DATE_SUB(NOW(), INTERVAL 80 HOUR), DATE_SUB(NOW(), INTERVAL 8 HOUR),  NULL), -- Baja vencido
(14, 'TK-2026-000014', 5, 1, 3, 'El proyector no reconoce la senal HDMI en sala de juntas.',               'Alta',  'EN CURSO', NULL, DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_ADD(NOW(), INTERVAL 150 MINUTE), NULL), -- Alta a tiempo

-- Cerrados (11 tickets: 15-25) distribuidos entre tecnicos activos
(15, 'TK-2026-000015', 6, 2, 1, 'Instalacion de antivirus corporativo en equipo nuevo de compras.',         'Media', 'CERRADO', 'Se instalo antivirus y se activo licencia corporativa.', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(16, 'TK-2026-000016', 7, 1, 1, 'Cambio de disco duro por falla y recuperacion de informacion.',           'Alta',  'CERRADO', 'Se reemplazo disco SSD y se restauro respaldo.',        DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 4 HOUR, DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 3 HOUR),
(17, 'TK-2026-000017', 8, 3, 2, 'Configuracion de router para nueva oficina administrativa.',              'Media', 'CERRADO', 'Router configurado y pruebas de conectividad exitosas.',DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)),
(18, 'TK-2026-000018', 9, 4, 2, 'Alta de usuario en plataforma de gestion documental.',                    'Baja',  'CERRADO', 'Usuario creado y permisos asignados.',                  DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
(19, 'TK-2026-000019', 1, 2, 3, 'Actualizacion de driver de impresora para sistema operativo.',           'Baja',  'CERRADO', 'Driver actualizado y prueba de impresion correcta.',    DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY)),
(20, 'TK-2026-000020', 2, 1, 3, 'Reemplazo de fuente de poder en equipo de escritorio.',                  'Alta',  'CERRADO', 'Fuente reemplazada y equipo operativo.',                DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 4 HOUR, DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 2 HOUR),
(21, 'TK-2026-000021', 3, 2, 1, 'Restablecimiento de contrasena del sistema de nomina.',                  'Media', 'CERRADO', 'Contrasena restablecida y usuario verificado.',        DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(22, 'TK-2026-000022', 4, 3, 2, 'Falla intermitente de red en puesto de trabajo de logistica.',           'Alta',  'CERRADO', 'Se cambio patch cord y se normalizo la conexion.',      DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 4 HOUR, DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 1 HOUR),
(23, 'TK-2026-000023', 5, 4, 3, 'Solicitud de acceso a sistema de indicadores de gestion.',               'Baja',  'CERRADO', 'Acceso concedido segun autorizacion del jefe de area.', DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY)),
(24, 'TK-2026-000024', 6, 1, 1, 'Mantenimiento preventivo de computador asignado a compras.',              'Baja',  'CERRADO', 'Mantenimiento realizado y equipo entregado.',           DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY)),
(25, 'TK-2026-000025', 7, 2, 2, 'Capacitacion de acceso a nueva herramienta de reportes.',                'Media', 'CERRADO', 'Se realizo acompanamiento y guia de uso.',              DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO ticket_historial (ticket_id, tipo_evento, estado_anterior, estado_nuevo, tecnico_anterior, tecnico_nuevo, observacion, fecha_evento) VALUES
-- Abiertos (solo creacion)
(1,  'CREACION', NULL, 'ABIERTO', NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3,  'CREACION', NULL, 'ABIERTO', NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4,  'CREACION', NULL, 'ABIERTO', NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 30 HOUR)),
(6,  'CREACION', NULL, 'ABIERTO', NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(8,  'CREACION', NULL, 'ABIERTO', NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(10, 'CREACION', NULL, 'ABIERTO', NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(11, 'CREACION', NULL, 'ABIERTO', NULL, 3, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(13, 'CREACION', NULL, 'ABIERTO', NULL, 3, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 80 HOUR)),

-- En curso (creacion + cambio estado, algunos con reasignacion)
(2,  'CREACION',      NULL,      'ABIERTO',  NULL, 1, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 20 HOUR)),
(2,  'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Tecnico inicia diagnostico.',          DATE_SUB(NOW(), INTERVAL 19 HOUR)),
(5,  'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(5,  'REASIGNACION',  NULL,      NULL,       2,    1, 'Reasignado por especialidad en ofimatica.', DATE_SUB(NOW(), INTERVAL 2 HOUR) - INTERVAL 30 MINUTE),
(5,  'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Tecnico revisa el equipo.',            DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(7,  'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 60 HOUR)),
(7,  'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'En proceso de actualizacion.',         DATE_SUB(NOW(), INTERVAL 58 HOUR)),
(9,  'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 25 HOUR)),
(9,  'REASIGNACION',  NULL,      NULL,       3,    2, 'Reasignado a especialista de redes.',  DATE_SUB(NOW(), INTERVAL 24 HOUR)),
(9,  'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Se revisa configuracion VPN.',         DATE_SUB(NOW(), INTERVAL 23 HOUR)),
(12, 'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(12, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Revision de cableado en sitio.',       DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(14, 'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.',                         DATE_SUB(NOW(), INTERVAL 90 MINUTE)),
(14, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Tecnico en sala de juntas.',           DATE_SUB(NOW(), INTERVAL 60 MINUTE)),

-- Cerrados (creacion + en curso + cierre)
(15, 'CREACION',      NULL,      'ABIERTO',  NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(15, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Instalacion en progreso.', DATE_SUB(NOW(), INTERVAL 5 DAY) + INTERVAL 1 HOUR),
(15, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Se instalo antivirus y se activo licencia corporativa.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(16, 'CREACION',      NULL,      'ABIERTO',  NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(16, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Diagnostico de almacenamiento.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 1 HOUR),
(16, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Se reemplazo disco SSD y se restauro respaldo.', DATE_SUB(NOW(), INTERVAL 6 DAY) + INTERVAL 3 HOUR),
(17, 'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(17, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Configuracion iniciada.', DATE_SUB(NOW(), INTERVAL 7 DAY) + INTERVAL 2 HOUR),
(17, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Router configurado y pruebas de conectividad exitosas.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(18, 'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(18, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Validando solicitud.', DATE_SUB(NOW(), INTERVAL 8 DAY) + INTERVAL 1 HOUR),
(18, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Usuario creado y permisos asignados.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(19, 'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(19, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Descarga de driver.', DATE_SUB(NOW(), INTERVAL 9 DAY) + INTERVAL 1 HOUR),
(19, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Driver actualizado y prueba de impresion correcta.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(20, 'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(20, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Revision de hardware.', DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 1 HOUR),
(20, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Fuente reemplazada y equipo operativo.', DATE_SUB(NOW(), INTERVAL 10 DAY) + INTERVAL 2 HOUR),
(21, 'CREACION',      NULL,      'ABIERTO',  NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(21, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Validacion de identidad.', DATE_SUB(NOW(), INTERVAL 4 DAY) + INTERVAL 1 HOUR),
(21, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Contrasena restablecida y usuario verificado.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(22, 'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(22, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Revision en punto de red.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 30 MINUTE),
(22, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Se cambio patch cord y se normalizo la conexion.', DATE_SUB(NOW(), INTERVAL 3 DAY) + INTERVAL 1 HOUR),
(23, 'CREACION',      NULL,      'ABIERTO',  NULL, 3, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(23, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Solicitud en validacion.', DATE_SUB(NOW(), INTERVAL 12 DAY) + INTERVAL 2 HOUR),
(23, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Acceso concedido segun autorizacion del jefe de area.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(24, 'CREACION',      NULL,      'ABIERTO',  NULL, 1, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(24, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Mantenimiento programado.', DATE_SUB(NOW(), INTERVAL 15 DAY) + INTERVAL 1 HOUR),
(24, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Mantenimiento realizado y equipo entregado.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(25, 'CREACION',      NULL,      'ABIERTO',  NULL, 2, 'Ticket creado.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(25, 'CAMBIO_ESTADO', 'ABIERTO', 'EN CURSO', NULL, NULL, 'Sesion agendada.', DATE_SUB(NOW(), INTERVAL 2 DAY) + INTERVAL 2 HOUR),
(25, 'CAMBIO_ESTADO', 'EN CURSO','CERRADO',  NULL, NULL, 'Se realizo acompanamiento y guia de uso.', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO ticket_consecutivos (anio, ultimo_numero) VALUES (2026, 25);