-- =============================================================
-- Ajuste de datos de demostracion para una base ya creada.
--
-- Que hace:
--   1. Cierra tres tickets de ejemplo (2, 7 y 12) para dejar cupo en los
--      tecnicos: Juan 3/5, Laura 4/5, Miguel 4/5.
--   2. Quita los dos tickets de prueba de desarrollo TK-2026-000027 y
--      TK-2026-000028 y su historial.
--
-- Que NO hace:
--   - No borra usuarios, tecnicos, categorias ni tickets reales.
--   - No reinicia el consecutivo ni toca ticket_consecutivos.
--   - No elimina nada fuera de los numeros indicados.
--
-- Es seguro repetirlo: solo actua si el ticket sigue EN CURSO y el historial
-- de cierre todavia no existe.
-- Ejecutar: mysql -u root tickets < database/ajuste_datos_demo.sql
-- =============================================================

USE tickets;

START TRANSACTION;

-- 1. Cierre controlado de los tres tickets de demostracion.
UPDATE tickets
   SET estado = 'CERRADO',
       solucion = 'Cierre de demostracion: solucion aplicada y validada con el usuario.',
       fecha_cierre = '2026-12-12 10:05:00'
 WHERE numero IN ('TK-2026-000002', 'TK-2026-000007', 'TK-2026-000012')
   AND estado = 'EN CURSO';

INSERT INTO ticket_historial (ticket_id, tipo_evento, estado_anterior, estado_nuevo, observacion, fecha_evento)
SELECT t.id, 'CAMBIO_ESTADO', 'EN CURSO', 'CERRADO',
       'Cierre de demostracion: solucion aplicada y validada con el usuario.',
       t.fecha_cierre
  FROM tickets t
 WHERE t.numero IN ('TK-2026-000002', 'TK-2026-000007', 'TK-2026-000012')
   AND t.estado = 'CERRADO'
   AND NOT EXISTS (
       SELECT 1 FROM ticket_historial h
        WHERE h.ticket_id = t.id
          AND h.tipo_evento = 'CAMBIO_ESTADO'
          AND h.estado_nuevo = 'CERRADO'
   );

-- 2. Retiro de los dos tickets de prueba del desarrollo y su historial.
DELETE FROM ticket_historial
 WHERE ticket_id IN (
     SELECT id FROM tickets
      WHERE numero IN ('TK-2026-000027', 'TK-2026-000028')
 );

DELETE FROM tickets
 WHERE numero IN ('TK-2026-000027', 'TK-2026-000028');

COMMIT;

-- Verificacion
SELECT estado, COUNT(*) AS total FROM tickets GROUP BY estado;
SELECT t.codigo, t.nombres,
       (SELECT COUNT(*) FROM tickets tk WHERE tk.tecnico_id = t.id AND tk.estado <> 'CERRADO') AS carga
  FROM tecnicos t
 WHERE t.activo = 1;
