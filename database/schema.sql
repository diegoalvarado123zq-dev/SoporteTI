-- =============================================================
-- tickets: esquema completo y datos semilla (reproducible)
-- MariaDB / MySQL. Ejecutar: mysql -u root tickets < database/schema.sql
-- Seguro ante ejecuciones repetidas: CREATE TABLE IF NOT EXISTS e
-- INSERT IGNORE (no elimina ni sobrescribe datos existentes).
-- Semilla: 10 usuarios (1 inactivo), 4 tecnicos (1 inactivo),
-- 4 categorias, 28 tickets y su historial.
-- =============================================================

CREATE DATABASE IF NOT EXISTS tickets
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tickets;

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  cargo VARCHAR(100) NOT NULL,
  area VARCHAR(100) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  UNIQUE KEY uq_usuarios_codigo (codigo),
  KEY idx_usuarios_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS tecnicos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL,
  nombres VARCHAR(100) NOT NULL,
  apellidos VARCHAR(100) NOT NULL,
  especialidad VARCHAR(100) DEFAULT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  UNIQUE KEY uq_tecnicos_codigo (codigo),
  KEY idx_tecnicos_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombres VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_categorias_nombres (nombres),
  KEY idx_categorias_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ticket_consecutivos (
  anio SMALLINT NOT NULL PRIMARY KEY,
  ultimo_numero INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) NOT NULL,
  usuario_id INT NOT NULL,
  categoria_id INT NOT NULL,
  tecnico_id INT NOT NULL,
  descripcion VARCHAR(1000) NOT NULL,
  prioridad ENUM('Alta','Media','Baja') NOT NULL,
  estado ENUM('ABIERTO','EN CURSO','CERRADO') NOT NULL DEFAULT 'ABIERTO',
  solucion TEXT DEFAULT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  fecha_limite DATETIME NOT NULL,
  fecha_cierre DATETIME DEFAULT NULL,
  UNIQUE KEY uq_tickets_numero (numero),
  KEY fk_ticket_categoria (categoria_id),
  KEY idx_ticket_estado (estado),
  KEY idx_ticket_prioridad (prioridad),
  KEY idx_ticket_tecnico (tecnico_id),
  KEY idx_ticket_usuario (usuario_id),
  KEY idx_ticket_fecha (fecha_creacion),
  KEY idx_ticket_sla (fecha_limite, estado),
  CONSTRAINT fk_ticket_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id),
  CONSTRAINT fk_ticket_tecnico FOREIGN KEY (tecnico_id) REFERENCES tecnicos (id),
  CONSTRAINT fk_ticket_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ticket_historial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  tipo_evento ENUM('CREACION','CAMBIO_ESTADO','REASIGNACION') NOT NULL,
  estado_anterior ENUM('ABIERTO','EN CURSO','CERRADO') DEFAULT NULL,
  estado_nuevo ENUM('ABIERTO','EN CURSO','CERRADO') DEFAULT NULL,
  tecnico_anterior INT DEFAULT NULL,
  tecnico_nuevo INT DEFAULT NULL,
  observacion TEXT DEFAULT NULL,
  fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP(),
  KEY fk_historial_tecnico_anterior (tecnico_anterior),
  KEY fk_historial_tecnico_nuevo (tecnico_nuevo),
  KEY idx_historial_ticket (ticket_id),
  KEY idx_historial_fecha (fecha_evento),
  CONSTRAINT fk_historial_tecnico_anterior FOREIGN KEY (tecnico_anterior) REFERENCES tecnicos (id),
  CONSTRAINT fk_historial_tecnico_nuevo FOREIGN KEY (tecnico_nuevo) REFERENCES tecnicos (id),
  CONSTRAINT fk_historial_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
-- Datos semilla: INSERT IGNORE evita duplicar/sobrescribir filas
-- ya existentes. No se elimina ninguna informacion.
-- =============================================================

INSERT IGNORE INTO `usuarios` VALUES (1,'U001','Ana','Gomez','Analista','Contabilidad',1,'2026-12-11 06:20:10'),(2,'U002','Luis','Martinez','Coordinador','Operaciones',1,'2026-12-11 06:20:10'),(3,'U003','Carla','Rojas','Auxiliar','RRHH',1,'2026-12-11 06:20:10'),(4,'U004','Pedro','Sanchez','Ingeniero','Sistemas',1,'2026-12-11 06:20:10'),(5,'U005','Maria','Lopez','Jefe de Area','Finanzas',1,'2026-12-11 06:20:10'),(6,'U006','Jorge','Castro','Asistente','Compras',1,'2026-12-11 06:20:10'),(7,'U007','Sofia','Herrera','Analista','Calidad',1,'2026-12-11 06:20:10'),(8,'U008','Diego','Vargas','Supervisor','Logistica',1,'2026-12-11 06:20:10'),(9,'U009','Elena','Mendoza','Profesional','Juridica',1,'2026-12-11 06:20:10'),(10,'U010','Ricardo','Perez','Contratista','Externo',0,'2026-12-11 06:20:10');
INSERT IGNORE INTO `tecnicos` VALUES (1,'T001','Juan','Perez','Soporte Hardware',1,'2026-12-11 06:20:10'),(2,'T002','Laura','Diaz','Aplicaciones',1,'2026-12-11 06:20:10'),(3,'T003','Miguel','Torres','Redes',1,'2026-12-11 06:20:10'),(4,'T004','Paula','Ramos','Mesa de ayuda',0,'2026-12-11 06:20:10');
INSERT IGNORE INTO `categorias` VALUES (1,'Hardware','Fallas o solicitudes de equipos fisicos',1),(2,'Software','Aplicaciones, sistemas y licencias',1),(3,'Red','Conectividad, VPN, internet y redes',1),(4,'Otro','Solicitudes generales de TI',1);
INSERT IGNORE INTO `ticket_consecutivos` VALUES (2026,30);
INSERT IGNORE INTO `tickets` VALUES (1,'TK-2026-000001',1,1,1,'El equipo no enciende y presenta olor a quemado al conectar la energia.','Alta','CERRADO','Se reemplazo el cable de red y se verifico conectividad','2026-12-10 20:20:10','2026-12-11 00:20:10','2026-12-12 15:44:10'),(2,'TK-2026-000002',2,2,1,'No abre el correo corporativo y muestra error de autenticacion.','Media','EN CURSO',NULL,'2026-12-10 05:20:10','2026-12-11 03:20:10',NULL),(3,'TK-2026-000003',3,4,1,'Solicita instalacion de impresora de red en puesto de trabajo.','Baja','CERRADO','Solucion verificada con el usuario final','2026-12-10 23:20:10','2026-12-13 23:20:10','2026-12-12 15:44:46'),(4,'TK-2026-000004',4,1,1,'Pantalla parpadea de forma intermitente durante la jornada laboral.','Media','ABIERTO',NULL,'2026-12-09 19:20:10','2026-12-10 19:20:10',NULL),(5,'TK-2026-000005',5,2,1,'Excel se cierra inesperadamente al abrir archivos compartidos.','Alta','EN CURSO',NULL,'2026-12-10 22:20:10','2026-12-11 01:50:10',NULL),(6,'TK-2026-000006',6,3,2,'Sin acceso a internet en toda el ala norte del edificio.','Alta','ABIERTO',NULL,'2026-12-10 19:20:10','2026-12-10 23:20:10',NULL),(7,'TK-2026-000007',7,2,2,'Se requiere actualizacion de software contable a la ultima version.','Baja','EN CURSO',NULL,'2026-12-08 13:20:10','2026-12-11 11:20:10',NULL),(8,'TK-2026-000008',8,4,2,'Creacion de cuenta de acceso para nuevo colaborador del area.','Media','ABIERTO',NULL,'2026-12-11 00:20:10','2026-12-12 00:20:10',NULL),(9,'TK-2026-000009',9,3,2,'La VPN se desconecta cada 10 minutos al trabajar remotamente.','Media','EN CURSO',NULL,'2026-12-10 00:20:10','2026-12-11 00:20:10',NULL),(10,'TK-2026-000010',1,2,2,'Error al generar reporte mensual en el sistema ERP institucional.','Alta','ABIERTO',NULL,'2026-12-10 23:20:10','2026-12-11 03:20:10',NULL),(11,'TK-2026-000011',2,1,3,'Teclado y mouse inalambricos no responden en sala de reuniones.','Baja','ABIERTO',NULL,'2026-12-10 15:20:10','2026-12-13 15:20:10',NULL),(12,'TK-2026-000012',3,3,3,'Punto de red sin conexion en oficina de gerencia general.','Media','EN CURSO',NULL,'2026-12-10 20:20:10','2026-12-11 20:20:10',NULL),(13,'TK-2026-000013',4,4,3,'Solicitud de permiso para acceso a carpeta compartida de proyectos.','Baja','ABIERTO',NULL,'2026-12-07 17:20:10','2026-12-10 17:20:10',NULL),(14,'TK-2026-000014',5,1,3,'El proyector no reconoce la senal HDMI en sala de juntas.','Alta','EN CURSO',NULL,'2026-12-10 23:50:10','2026-12-11 03:50:10',NULL),(15,'TK-2026-000015',6,2,1,'Instalacion de antivirus corporativo en equipo nuevo de compras.','Media','CERRADO','Se instalo antivirus y se activo licencia corporativa.','2026-12-06 01:20:10','2026-12-07 01:20:10','2026-12-07 01:20:10'),(16,'TK-2026-000016',7,1,1,'Cambio de disco duro por falla y recuperacion de informacion.','Alta','CERRADO','Se reemplazo disco SSD y se restauro respaldo.','2026-12-05 01:20:10','2026-12-05 05:20:10','2026-12-05 04:20:10'),(17,'TK-2026-000017',8,3,2,'Configuracion de router para nueva oficina administrativa.','Media','CERRADO','Router configurado y pruebas de conectividad exitosas.','2026-12-04 01:20:10','2026-12-05 01:20:10','2026-12-05 01:20:10'),(18,'TK-2026-000018',9,4,2,'Alta de usuario en plataforma de gestion documental.','Baja','CERRADO','Usuario creado y permisos asignados.','2026-12-03 01:20:10','2026-12-06 01:20:10','2026-12-04 01:20:10'),(19,'TK-2026-000019',1,2,3,'Actualizacion de driver de impresora para sistema operativo.','Baja','CERRADO','Driver actualizado y prueba de impresion correcta.','2026-12-02 01:20:10','2026-12-05 01:20:10','2026-12-03 01:20:10'),(20,'TK-2026-000020',2,1,3,'Reemplazo de fuente de poder en equipo de escritorio.','Alta','CERRADO','Fuente reemplazada y equipo operativo.','2026-12-01 01:20:10','2026-12-01 05:20:10','2026-12-01 03:20:10'),(21,'TK-2026-000021',3,2,1,'Restablecimiento de contrasena del sistema de nomina.','Media','CERRADO','Contrasena restablecida y usuario verificado.','2026-12-07 01:20:10','2026-12-08 01:20:10','2026-12-08 01:20:10'),(22,'TK-2026-000022',4,3,2,'Falla intermitente de red en puesto de trabajo de logistica.','Alta','CERRADO','Se cambio patch cord y se normalizo la conexion.','2026-12-08 01:20:10','2026-12-08 05:20:10','2026-12-08 02:20:10'),(23,'TK-2026-000023',5,4,3,'Solicitud de acceso a sistema de indicadores de gestion.','Baja','CERRADO','Acceso concedido segun autorizacion del jefe de area.','2026-11-29 01:20:10','2026-12-02 01:20:10','2026-11-30 01:20:10'),(24,'TK-2026-000024',6,1,1,'Mantenimiento preventivo de computador asignado a compras.','Baja','CERRADO','Mantenimiento realizado y equipo entregado.','2026-11-26 01:20:10','2026-11-29 01:20:10','2026-11-27 01:20:10'),(25,'TK-2026-000025',7,2,2,'Capacitacion de acceso a nueva herramienta de reportes.','Media','CERRADO','Se realizo acompanamiento y guia de uso.','2026-12-09 01:20:10','2026-12-10 01:20:10','2026-12-10 01:20:10'),(35,'TK-2026-000026',2,3,3,'Falla de conectividad en el area de operaciones','Alta','ABIERTO',NULL,'2026-12-12 15:44:04','2026-12-12 19:44:04',NULL),(36,'TK-2026-000027',4,2,1,'Registro concurrente de prueba con numero secuencial 1','Baja','CERRADO','Cierre de datos de prueba con SLA vencido.','2026-12-12 15:44:50','2026-12-15 15:44:50','2026-12-12 15:56:10'),(37,'TK-2026-000028',4,2,1,'Registro concurrente de prueba con numero secuencial 2','Baja','CERRADO','Cierre de datos de prueba con SLA vencido.','2026-12-12 15:44:51','2026-12-15 15:44:51','2026-12-12 15:56:10'),(38,'TK-2026-000029',5,3,1,'Falla de conectividad reportada por el area de finanzas','Alta','CERRADO','Se reinicio el switch del pasillo','2026-12-12 20:57:05','2026-12-12 19:57:05','2026-12-12 20:57:28'),(39,'TK-2026-000030',2,1,1,'Se solicita revision del equipo de escritorio del area','Media','ABIERTO',NULL,'2026-12-12 15:57:39','2026-12-13 15:57:39',NULL);
INSERT IGNORE INTO `ticket_historial` VALUES (1,1,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-10 20:20:10'),(2,3,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-10 23:20:10'),(3,4,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-09 19:20:10'),(4,6,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-10 19:20:10'),(5,8,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-11 00:20:10'),(6,10,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-10 23:20:10'),(7,11,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-10 15:20:10'),(8,13,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-07 17:20:10'),(9,2,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-10 05:20:10'),(10,2,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Tecnico inicia diagnostico.','2026-12-10 06:20:10'),(11,5,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-10 22:20:10'),(12,5,'REASIGNACION',NULL,NULL,2,1,'Reasignado por especialidad en ofimatica.','2026-12-10 22:50:10'),(13,5,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Tecnico revisa el equipo.','2026-12-10 23:20:10'),(14,7,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-08 13:20:10'),(15,7,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'En proceso de actualizacion.','2026-12-08 15:20:10'),(16,9,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-10 00:20:10'),(17,9,'REASIGNACION',NULL,NULL,3,2,'Reasignado a especialista de redes.','2026-12-10 01:20:10'),(18,9,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Se revisa configuracion VPN.','2026-12-10 02:20:10'),(19,12,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-10 20:20:10'),(20,12,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Revision de cableado en sitio.','2026-12-10 21:20:10'),(21,14,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-10 23:50:10'),(22,14,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Tecnico en sala de juntas.','2026-12-11 00:20:10'),(23,15,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-06 01:20:10'),(24,15,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Instalacion en progreso.','2026-12-06 02:20:10'),(25,15,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Se instalo antivirus y se activo licencia corporativa.','2026-12-07 01:20:10'),(26,16,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-05 01:20:10'),(27,16,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Diagnostico de almacenamiento.','2026-12-05 02:20:10'),(28,16,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Se reemplazo disco SSD y se restauro respaldo.','2026-12-05 04:20:10'),(29,17,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-04 01:20:10'),(30,17,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Configuracion iniciada.','2026-12-04 03:20:10'),(31,17,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Router configurado y pruebas de conectividad exitosas.','2026-12-05 01:20:10'),(32,18,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-03 01:20:10'),(33,18,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Validando solicitud.','2026-12-03 02:20:10'),(34,18,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Usuario creado y permisos asignados.','2026-12-04 01:20:10'),(35,19,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-02 01:20:10'),(36,19,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Descarga de driver.','2026-12-02 02:20:10'),(37,19,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Driver actualizado y prueba de impresion correcta.','2026-12-03 01:20:10'),(38,20,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-12-01 01:20:10'),(39,20,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Revision de hardware.','2026-12-01 02:20:10'),(40,20,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Fuente reemplazada y equipo operativo.','2026-12-01 03:20:10'),(41,21,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-12-07 01:20:10'),(42,21,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Validacion de identidad.','2026-12-07 02:20:10'),(43,21,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Contrasena restablecida y usuario verificado.','2026-12-08 01:20:10'),(44,22,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-08 01:20:10'),(45,22,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Revision en punto de red.','2026-12-08 01:50:10'),(46,22,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Se cambio patch cord y se normalizo la conexion.','2026-12-08 02:20:10'),(47,23,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket creado.','2026-11-29 01:20:10'),(48,23,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Solicitud en validacion.','2026-11-29 03:20:10'),(49,23,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Acceso concedido segun autorizacion del jefe de area.','2026-11-30 01:20:10'),(50,24,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket creado.','2026-11-26 01:20:10'),(51,24,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Mantenimiento programado.','2026-11-26 02:20:10'),(52,24,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Mantenimiento realizado y equipo entregado.','2026-11-27 01:20:10'),(53,25,'CREACION',NULL,'ABIERTO',NULL,2,'Ticket creado.','2026-12-09 01:20:10'),(54,25,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Sesion agendada.','2026-12-09 03:20:10'),(55,25,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Se realizo acompanamiento y guia de uso.','2026-12-10 01:20:10'),(98,35,'CREACION',NULL,'ABIERTO',NULL,3,'Ticket registrado por el auxiliar de TI.','2026-12-12 15:44:04'),(99,1,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Tomando el ticket','2026-12-12 15:44:10'),(100,1,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Solucionado','2026-12-12 15:44:10'),(101,3,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'liberando carga','2026-12-12 15:44:46'),(102,3,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'cerrado','2026-12-12 15:44:46'),(103,36,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket registrado por el auxiliar de TI.','2026-12-12 15:44:50'),(104,37,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket registrado por el auxiliar de TI.','2026-12-12 15:44:51'),(105,36,'CAMBIO_ESTADO','ABIERTO','CERRADO',NULL,NULL,'Cierre de datos de prueba.','2026-12-12 15:56:10'),(106,37,'CAMBIO_ESTADO','ABIERTO','CERRADO',NULL,NULL,'Cierre de datos de prueba.','2026-12-12 15:56:10'),(108,38,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket registrado por el auxiliar de TI.','2026-12-12 20:57:05'),(109,38,'CAMBIO_ESTADO','ABIERTO','EN CURSO',NULL,NULL,'Tomando el ticket','2026-12-12 20:57:28'),(110,38,'CAMBIO_ESTADO','EN CURSO','CERRADO',NULL,NULL,'Solucion aplicada','2026-12-12 20:57:28'),(111,39,'CREACION',NULL,'ABIERTO',NULL,1,'Ticket registrado por el auxiliar de TI.','2026-12-12 15:57:39');
-- Fin del script
