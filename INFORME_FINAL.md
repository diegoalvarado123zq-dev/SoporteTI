# Informe final — SoporteTI

Sistema de Gestión de Tickets de Soporte TI. Última ronda de mejoras previa a la entrega definitiva (diciembre de 2026).

Este informe describe solo lo que se verificó en el entorno local. No declara pruebas que no se ejecutaron.

---

## 1. Descripción del proyecto

Aplicación web de una sola página (SPA) para registrar, asignar y dar seguimiento a tickets de soporte técnico interno. La interfaz consume exclusivamente una API REST propia por Fetch API; no hay consultas SQL en las vistas.

Un auxiliar TI registra solicitudes, el sistema numera cada ticket (`TK-AÑO-NNNNNN`), calcula un límite según la prioridad y solo permite técnicos activos con menos de 5 tickets activos. El flujo de estados es `ABIERTO → EN CURSO → CERRADO`; no se puede saltar ni reabrir. Para cerrar se exige la solución aplicada. Cada cambio queda en el historial del ticket.

## 2. Tecnologías utilizadas

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.x sin framework (probado con PHP 8.2 de XAMPP) |
| Base de datos | MariaDB / MySQL con PDO y sentencias preparadas |
| Frontend | HTML5, CSS3, JavaScript (Fetch API), Bootstrap 5, Bootstrap Icons |
| Servidor | Apache/XAMPP y servidor embebido de PHP (`php -S`) |

Sin Composer obligatorio: autoload PSR-4 propio en `src/autoload.php`.

## 3. Funcionalidades implementadas

- Registro de ticket con búsqueda AJAX del solicitante por código (rechaza inexistente o inactivo), categoría y prioridades leídas de la base, técnico activo sugerido por menor carga y descripción validada en cliente y servidor (20–1000 caracteres).
- Numeración anual concurrente y segura con transacción y bloqueo de fila; la fila del año se crea sola si falta.
- Tope de 5 tickets activos por técnico, revalidado **dentro** de la transacción con el técnico bloqueado (`SELECT ... FOR UPDATE`) en creación y reasignación.
- Filtros por estado, prioridad, técnico y texto; paginación en servidor (10 por página en la SPA; `per_page` entre 1 y 50 en la API).
- Detalle con historial de creación, cambios de estado y reasignaciones.
- Cierre por modal profesional (sin `window.prompt`): pide la solución, valida que no esté vacía (mínimo 5 caracteres), muestra errores, permite cancelar y confirmar, y actualiza la interfaz por AJAX.
- SLA por prioridad: Alta 4 h, Media 24 h, Baja 72 h, con indicadores VENCIDO, POR VENCER y EN PLAZO en tickets no cerrados.
- Tablero resumen, tarjetas de técnicos con carga y vista de categorías desde la base.
- Siete vistas: Dashboard, Tickets, Técnicos, Categorías, API Reference, Acerca de y la navegación principal con menú responsive.

## 4. Estructura del sistema

```text
config/
  config.example.php       Ejemplo versionado (sin credenciales)
  config.php               Real, ignorado por Git
database/
  schema.sql               Esquema + datos semilla idempotente
  ajuste_datos_demo.sql    Ajuste seguro para base ya creada
docs/
  seguridad-api.md         Modelo de seguridad, rotación y purga de historial
  api_collection.http      Colección de peticiones, incluidos errores
  ia/                      Prompts y metodología de uso de IA
public/
  index.php                SPA; crea sesión/token, nunca envía la clave
  api/index.php            API externa con X-API-Key
  api/spa.php              Proxy de la SPA (token de sesión)
  css/app.css              Diseño
  js/app.js                Lógica de la SPA
src/
  autoload.php
  Database/Conexion.php
  Repositories/            SQL parametrizado
  Services/                Reglas de negocio, SLA y validación
  Controllers/             ApiRouter, ApiResponder, ApiBootstrap
  Middleware/              ApiKeyMiddleware, SpaTokenMiddleware, ApiAuth
AUDITORIA_TECNICA.md       Auditorías técnicas (78 → 94 → esta ronda)
INFORME_FINAL.md           Este documento
backups/                   Bundle de respaldo verificado (ignorado por Git)
```

## 5. Base de datos

MariaDB, base `tickets`, motor InnoDB, `utf8mb4`.

| Tabla | Contenido |
|---|---|
| `usuarios` | Solicitantes por código único; campo `activo` |
| `tecnicos` | Técnicos por código único; campo `activo` |
| `categorias` | Catálogo activo (Hardware, Software, Red, Otro) |
| `ticket_consecutivos` | `anio` (PK) y `ultimo_numero`; base de la numeración |
| `tickets` | Número único, prioridad ENUM, estado ENUM, solución, fechas y SLA (`fecha_limite`) |
| `ticket_historial` | Eventos CREACION, CAMBIO_ESTADO y REASIGNACION por ticket |

Datos semilla en `database/schema.sql` (idempotente, `INSERT IGNORE`): 10 usuarios (1 inactivo), 4 técnicos (1 inactivo), 4 categorías, 28 tickets (8 ABIERTO, 3 EN CURSO, 17 CERRADO), 8 vencidos activos y cargas Juan 3/5, Laura 4/5, Miguel 4/5. El consecutivo queda en 30.

## 6. API REST

Base `/api/`. Todas las respuestas son JSON con `Content-Type: application/json`. Errores con formato único `{ "error": { "code", "message", "fields" } }`.

| Método | Ruta | Códigos |
|---|---|---|
| GET | `/tickets` | 200 |
| GET | `/tickets/{numero}` | 200, 404 |
| POST | `/tickets` | 201, 400, 409, 422 |
| PATCH | `/tickets/{numero}/estado` | 200, 400, 404, 409, 422 |
| PATCH | `/tickets/{numero}/tecnico` | 200, 400, 404, 409, 422 |
| GET | `/usuarios/{codigo}` | 200, 404 |
| GET | `/tecnicos` | 200 |
| GET | `/categorias` | 200 |
| GET | `/resumen` | 200 |

Códigos por tipo de error, verificados en esta ronda:

- JSON malformado → **400** `JSON_INVALIDO`.
- JSON válido con campos incorrectos → **422** `VALIDACION` (y `SOLUCION_OBLIGATORIA` al cerrar sin solución).
- Recurso o ruta inexistente → **404**.
- Conflicto de negocio → **409** (transición inválida, reasignación al límite, ticket cerrado).

Validación de filtros de `GET /tickets` (antes de tocar la base, **422** si falla): estado y prioridad dentro de catálogo; `tecnico` entero positivo; `page` entero; `per_page` entre 1 y 50; `q` máximo 100 caracteres; fechas `desde`/`hasta`/`fecha_*` con formato `Y-m-d` válido (hoy se reportan como no soportadas, porque el repositorio no filtra por fecha); parámetros desconocidos rechazados. Ningún valor inválido llega a SQL.

## 7. Seguridad

- La clave de la API vive **solo** en `config/config.php` (ignorado por Git). La SPA nunca la recibe: `public/index.php` crea sesión PHP y un token aleatorio de 32 bytes; `public/api/spa.php` valida token y mismo origen, y atiende con el router normal. Los consumidores externos usan `X-API-Key`.
- La clave anterior fue rotada: hoy devuelve `401`. En esta ronda se confirmó de nuevo (con clave vieja: 401; sin clave: 401; con clave: 200). El HTML de la SPA no contiene la clave ni `apiKey`.
- PDO con sentencias preparadas, salida escapada en el navegador, errores sin trazas SQL ni detalles internos al cliente.
- Límite conocido: el proxy de la SPA **no es login de usuarios**. Quien abra la app obtiene sesión. Para producción se necesita autenticación por persona y roles; ese alcance está fuera de la prueba técnica.

### Historial de Git y clave antigua

La clave antigua sigue en 3 commits viejos (`65659d3`, `fb32d08`, `f53595f`) que tocaron `README.md`, `docs/api_collection.http` y `docs/postman_collection.json`. Ya está rotada y sin acceso.

En esta ronda se preparó el procedimiento seguro **sin ejecutarlo**:

1. Respaldo creado y verificado: `backups/repo-prehistoria-2026-12-12.bundle` (`git bundle verify` OK, “records a complete history”, 23 referencias = todas las ramas). La carpeta `backups/` quedó en `.gitignore` para no versionar el bundle.
2. Identificados archivos y commits afectados (comandos en `docs/seguridad-api.md`).
3. Documentadas las consecuencias de reescribir (cambian todos los hashes posteriores, referencias obsoletas, necesidad de `force-with-lease` y aviso al equipo) y el procedimiento completo en un clon separado, con rotación posterior.
4. **No se reescribió el historial real**: no hay remoto, la reescritura borraría la evidencia del desarrollo y la protección real ya la da la rotación.

## 8. Pruebas realizadas (esta ronda)

Entorno: servidor embebido `http://127.0.0.1:8099` y Apache (`http://localhost/prueba_tickets/`), PHP 8.2, MariaDB local. Solo se afirma lo ejecutado.

### Concurrencia y límite de técnicos

- Laura con 4/5 (un cupo libre): dos `POST /tickets` simultáneos → **201 + 422 `TOPE_CARGA`**; la carga quedó en 5. Solo una solicitud ocupó el último cupo. El ticket de prueba se eliminó y el consecutivo volvió a 30.

### Validación JSON y errores

| Prueba | Resultado |
|---|---|
| JSON malformado | 400 `JSON_INVALIDO` |
| Cuerpo vacío / JSON válido con campos mal | 422 `VALIDACION` |
| Detalle y usuario inexistentes, ruta desconocida | 404 |
| Transición CERRADO → EN CURSO | 409 `TRANSICION_INVALIDA` |
| Cerrar sin solución | 422 `SOLUCION_OBLIGATORIA` |
| PATCH sin `estado` | 422 |

### Filtros

Todos con **422** y sin error SQL: `estado` fuera de catálogo, `prioridad` inválida, `tecnico=abc`, `page=abc`, `per_page=0`, `per_page=999`, parámetro extra `foo`, fecha `2026-99-99`, fecha válida no soportada, `q` de 101 caracteres.

### API REST y flujo de tickets

- Sin clave → 401; con clave → 200; clave antigua → 401.
- Lista, detalle, técnicos, categorías, resumen y usuario U001 → 200; usuario inexistente → 404.
- Creación de ticket temporal → 201 `TK-2026-000031`; pase a EN CURSO → 200; cierre sin solución → 422; cierre con solución → 200 `CERRADO` con la solución guardada y 3 eventos en el historial (CREACION, CAMBIO_ESTADO, CAMBIO_ESTADO). El ticket temporal se eliminó; la base quedó en 28 tickets, cargas 3/4/4, consecutivo 30.

### Interfaz, cierre e historial

Chromium headless (Playwright Core) contra el servidor embebido:

- Dashboard y lista cargan; detalle de un ticket EN CURSO muestra el botón *Cerrar ticket*.
- El modal de cierre **abre** (`.show`), la validación con texto vacío muestra «La solución es obligatoria (mínimo 5 caracteres)», y *Cancelar* cierra el modal. Sin errores de página.
- Ya no existe `window.prompt` en `public/` ni `src/` (búsqueda sin resultados) y `node --check public/js/app.js` pasa.
- PHP: `php -l` sin errores en los archivos modificados.

### Seguridad y responsive

- HTML de la SPA sin clave (búsqueda de la clave y de `apiKey`: sin resultados); token de sesión presente.
- Responsive 390 px: el botón de menú abre el sidebar (`.open` confirmado en headless). En la auditoría anterior ya se había verificado el menú off-canvas y la tabla en una columna a 390 px; en esta ronda se reverificó la apertura del menú.

### No verificado en esta ronda

- El cierre completo **desde el modal** (confirmar con texto válido) no se ejecutó en el navegador: se verificó abrir, validar vacío y cancelar en UI, y el cierre equivalente por API en ticket temporal. No se cierra un ticket real de la semilla para no alterar los datos de entrega.
- La reescritura del historial con `git filter-repo` no se ejecutó (solo se preparó y documentó, con bundle verificado).
- No se probó en un segundo sistema operativo ni en un servidor remoto: el repo no tiene remoto.

## 9. Uso de ChatGPT y OpenCode

Declarado también en `README.md`, `docs/ia/prompts.md` y `docs/ia/metodologia.md`:

1. **ChatGPT** — en modalidad de chat, para orientación técnica, diseño y creación de la base de datos, y apoyo en estructuración y generación de ideas.
2. **OpenCode** (agente de codificación) — para inspección del entorno, escritura de código, pruebas de endpoints, corrección de errores y documentación, incluidas las tres rondas de auditoría y esta última de mejoras. Las decisiones de diseño y funcionales fueron revisadas y aprobadas por el desarrollador antes de implementarse.

Solo se documentan actividades realmente realizadas. No se inventaron commits ni fechas.

## 10. Participación del desarrollador

El desarrollador planteó los requerimientos de la prueba y de cada auditoría, revisó y aprobó las decisiones de diseño, ejecutó las correcciones en su entorno local (XAMPP) y validó los resultados antes de cada entrega. La implementación se realizó con apoyo de las herramientas de IA declaradas en la sección anterior; el criterio de aceptación, las restricciones (no sacrificar funcionalidad, no reescribir historial sin respaldo, no inventar resultados) y la revisión final fueron del desarrollador.

## 11. Instrucciones de instalación y ejecución

Requisitos: PHP 8.1+ (probado 8.2), MariaDB/MySQL, XAMPP o servidor embebido.

```powershell
# 1. Base de datos y semilla (idempotente: no borra ni sobrescribe)
& 'C:\xampp\mysql\bin\mysql.exe' -u root tickets < database/schema.sql

# 2. Configuración local (nunca versionada)
Copy-Item config/config.example.php config/config.php
#    Ajustar db, api_key y timezone en config/config.php

# 3a. Apache/XAMPP
#    http://localhost/prueba_tickets/

# 3b. Servidor embebido (alternativa)
& 'C:\xampp\php\php.exe' -S 127.0.0.1:8099 -t public
#    http://127.0.0.1:8099/index.php
```

API: `GET http://127.0.0.1:8099/api/tickets` con el encabezado `X-API-Key: <clave de config.php>`. La SPA usa el proxy con token de sesión y no necesita la clave.

## 12. Resultados de la auditoría

Progresión de calificaciones sobre 100 (detalle en `AUDITORIA_TECNICA.md`):

| Revisión | Calificación |
|---|---:|
| Primera auditoría | 78/100 |
| Segunda auditoría (tras corregir los 5 bloqueos) | 94/100 |
| Esta ronda (concurrencia, JSON/filtros, modal, historial) | Ver sección H de `AUDITORIA_TECNICA.md` |

Veredicto de esta ronda: **listo para entregar**, con las salvedades honestas de la sección 8 («No verificado»): no hay errores críticos abiertos. Quedan como mejoras futuras, fuera de la prueba: login de usuarios con roles, cumplimiento de SLA al cerrar un ticket, filtro por fecha en el repositorio, ejecutar la purga del historial solo si se publica en un remoto (procedimiento y bundle ya preparados en `docs/seguridad-api.md`).
