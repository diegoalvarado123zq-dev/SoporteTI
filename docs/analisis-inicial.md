# Analisis inicial del entorno

Fecha: 2026-12-12

## Estado del repositorio

- Directorio de trabajo: `C:\xampp\htdocs\prueba_tickets`.
- Rama inicial: `main` con historial previo (commit `0de1591` y anteriores).
- En disco solo existia `.git`: 30 archivos del proyecto anterior aparecian como
  eliminados (`D`) sin confirmar. **No se restauraron ni se modificaron**; se
  respeto la instruccion del desarrollador de no sobrescribir informacion sin
  autorizacion.
- Todo el trabajo nuevo se desarrolla en ramas propias, sin tocar `main`
  directamente.

## Estado de la base de datos `tickets` (XAMPP / MariaDB)

Se inspecciono en modo solo lectura. La base de datos ya existe y contiene un
esquema funcional con datos semilla:

| Tabla | Columnas relevantes | Estado |
|---|---|---|
| `usuarios` | id, codigo (UNIQUE), nombres, apellidos, cargo, area, activo | 10 filas, 1 inactiva (U010) |
| `tecnicos` | id, codigo (UNIQUE), nombres, apellidos, especialidad, activo | 4 filas, 1 inactivo (T004) |
| `categorias` | id, nombres (UNIQUE), descripcion, activo | 4 filas (Hardware, Software, Red, Otro) |
| `tickets` | numero (UNIQUE), FKs a usuario/categoria/tecnico, prioridad ENUM, estado ENUM, solucion, fecha_creacion, fecha_limite, fecha_cierre | 28 filas: 9 ABIERTO, 6 EN CURSO, 13 CERRADO |
| `ticket_historial` | ticket_id FK, tipo_evento, estado_anterior/nuevo, tecnico_anterior/nuevo, observacion, fecha_evento | 62 filas |
| `ticket_consecutivos` | anio (PK), ultimo_numero | 2026 -> 28 |

### Indices existentes

- `uq_usuarios_codigo`, `uq_tecnicos_codigo`, `uq_categorias_nombres`, `uq_tickets_numero`.
- `idx_usuarios_activo`, `idx_tecnicos_activo`, `idx_categorias_activo`.
- `idx_ticket_estado`, `idx_ticket_prioridad`, `idx_ticket_tecnico`,
  `idx_ticket_usuario`, `idx_ticket_fecha`, `idx_ticket_sla`, `fk_ticket_categoria`.
- `idx_historial_ticket`, `idx_historial_fecha`.

### Conclusiones

1. El esquema cumple con los requisitos minimos: llaves primarias, foraneas,
   restricciones UNIQUE/NOT NULL e indices para los filtros.
2. Los datos semilla exigidos por la prueba ya estan cargados y **no se
   eliminaran**. El script `database/schema.sql` se construira de forma
   reproducible (`CREATE TABLE IF NOT EXISTS` + `INSERT ... ON DUPLICATE KEY
   UPDATE`) para poder recrear el esquema sin destruir informacion existente.
3. El consecutivo se gestiona con la tabla `ticket_consecutivos`; el servicio de
   numeracion usara `SELECT ... FOR UPDATE` dentro de una transaccion para
   garantizar unicidad bajo concurrencia.
4. La aplicacion construira toda su informacion consumiendo la API REST, sin
   consultas SQL desde las vistas.
