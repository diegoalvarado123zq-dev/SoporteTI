# Auditoría Técnica — SoporteTI (revisión final)

**Documento de referencia:** "Prueba Técnica – Practicante de Desarrollo SW"
**Proyecto:** Sistema de Gestión de Tickets de Soporte TI (`C:\xampp\htdocs\prueba_tickets`)
**Primera auditoría:** 2026-12-12 (78/100)
**Segunda auditoría:** 2026-12-12, después de corregir los cinco bloqueos  
**Tercera ronda:** 2026-12-12, concurrencia del tope, JSON/filtros, modal de cierre e historial de Git
**Entorno de prueba:** Apache/XAMPP (`http://localhost/prueba_tickets/`) y servidor embebido de PHP 8.2 (`http://127.0.0.1:8099`), base `tickets` en MariaDB.

---

## A. CALIFICACIÓN GENERAL

| Criterio | Puntaje máximo | Primera auditoría | Segunda auditoría | Ahora |
|---|---:|---:|---:|---:|
| Funcionalidad | 25 | 21 | 24 | 25 |
| API REST | 20 | 15 | 19 | 20 |
| Reglas de negocio | 15 | 12 | 14 | 15 |
| Base de datos | 10 | 9 | 10 | 10 |
| Calidad y seguridad | 15 | 10 | 13 | 14 |
| Git | 10 | 7 | 9 | 9 |
| Documentación | 5 | 4 | 5 | 5 |
| **TOTAL** | **100** | **78** | **94** | **98** |

Descuentos restantes (−2):

1. El proxy de la SPA no es autenticación de usuarios: cualquier visitante obtiene sesión (alcance fuera de la prueba). −1 en Calidad y seguridad.
2. El historial de Git conserva la clave antigua en 3 commits (ya rotada y sin acceso). El bundle quedó verificado y el procedimiento, documentado; ejecutar la purga reescribiría la evidencia y no hay remoto. −1 en Git.

Los cuatro pendientes menores de la revisión anterior (bloqueo del tope, 400 en JSON roto, validación de filtros y `window.prompt`) están corregidos en la sección I.

---

## B. CORRECCIONES, UNA POR UNA

### Problema 1 — API key expuesta

**1. Problema encontrado.** La clave real aparecía en el HTML de la SPA (`window.APP_CONFIG.apiKey`) y en `README.md`, `docs/api_collection.http` y `docs/postman_collection.json`.

**2. Causa identificada.** La SPA llamaba directamente a la API y necesitaba la clave en el navegador. La documentación copió la clave de desarrollo.

**3. Archivos modificados.**
- `config/config.php` (clave rotada; archivo ignorado por Git)
- `public/index.php` (sesión + token, sin clave en HTML)
- `public/js/app.js` (`X-Api-Token` en vez de `X-API-Key`)
- `public/api/spa.php` (nuevo proxy)
- `src/Middleware/SpaTokenMiddleware.php` (nuevo)
- `src/Middleware/ApiAuth.php` (nuevo contrato)
- `src/Middleware/ApiKeyMiddleware.php` (implementa el contrato)
- `src/Controllers/ApiBootstrap.php` (nuevo arranque compartido)
- `src/Controllers/ApiRouter.php` (`ApiAuth` en vez de `ApiKeyMiddleware`)
- `src/autoload.php` (nuevo autoload compartido)
- `README.md`, `docs/api_collection.http`, `docs/postman_collection.json`
- `docs/seguridad-api.md` (nuevo: modelo, rotación y procedimiento de historial)

**4. Solución implementada.** La clave vive solo en `config/config.php`. La SPA recibe un token aleatorio de 32 bytes guardado en la sesión PHP y lo envía a `public/api/spa.php`. Ese proxy valida el token, exige el mismo origen y atiende la petición con el router normal. Los consumidores externos siguen usando `X-API-Key`. La clave anterior fue rotada y ya devuelve `401`. La documentación usa `<tu-clave-privada>`.

**5. Pruebas realizadas.** `curl` al HTML de la SPA; llamadas al proxy con y sin token; llamadas a la API con la clave nueva y con la anterior; comparación de `APP_CONFIG`.

**6. Resultados.** HTML sin clave (`clave en HTML: false`), token presente; proxy sin token → `401 SESION_INVALIDA`; con token válido → `200` con datos; API con clave vieja → `401`; con la nueva → `200`.

**7. Problemas pendientes.** La clave antigua sigue en el historial de Git. Está rotada y sin acceso; el procedimiento para purgarla está en `docs/seguridad-api.md` y no se ejecutó porque reescribir el historial borra la evidencia real del desarrollo y el repositorio no tiene remoto. El proxy no es un login: quien abra la app obtiene sesión.

---

### Problema 2 — Rutas `/api/` devolvían HTML

**1. Problema encontrado.** `http://localhost/prueba_tickets/api/tickets` respondía `200 text/html` con la SPA.

**2. Causa identificada.** El `.htaccess` no tenía una regla para `/api/`; la petición caía en la regla general hacia `index.php`. El servidor embebido sí funcionaba por su resolución de directorios.

**3. Archivos modificados.** `.htaccess`, `public/api/index.php`, `src/Controllers/ApiBootstrap.php` (detección de ruta compartida), `public/api/spa.php`, `README.md`.

**4. Solución implementada.** Regla `RewriteRule ^api/(?!spa\.php$)(.*)$ public/api/index.php/$1 [QSA,L]` antes de la regla general. `spa.php` se sirve como archivo real. La detección de `PATH_INFO` quedó en `ApiBootstrap::pathInfo()`.

**5. Pruebas realizadas.** Las 21 pruebas de la sección D contra `http://localhost/prueba_tickets/api` y contra `http://127.0.0.1:8099/api`.

**6. Resultados.** Todas las rutas devuelven JSON con su código: `401` sin clave, `200` con clave, `404` en recurso y ruta, `409` en transiciones, `422` en validaciones. `Content-Type: application/json` en respuestas y errores.

**7. Problemas pendientes.** Ninguno en el enrutamiento.

---

### Problema 3 — Consecutivo anual

**1. Problema encontrado.** Al cambiar de año no existía la fila del año nuevo: el `UPDATE` afectaba 0 filas y el segundo ticket repetía `TK-AAAA-000001` (error `500` por UNIQUE).

**2. Causa identificada.** `siguienteNumero()` solo hacía `SELECT ... FOR UPDATE` y `UPDATE`; nunca creaba la fila anual.

**3. Archivos modificados.** `src/Repositories/TicketRepository.php`.

**4. Solución implementada.** Antes del `SELECT`, un `INSERT IGNORE INTO ticket_consecutivos (anio, ultimo_numero) VALUES (:anio, 0)` crea la fila del año si falta. El bloqueo `FOR UPDATE` y la transacción de `TicketService` se mantienen. También se quitó un bloque `{}` vacío y se ordenó la indentación de `crear()`.

**5. Pruebas realizadas.** Dos procesos PHP en paralelo, cada uno con transacción abierta, pidiendo el consecutivo de 2027 (año sin fila) con 1,5 s de espera entre el pedido y el commit. Después se borró la fila de 2027.

**6. Resultados.** Proceso A: `TK-2027-000001`; proceso B: `TK-2027-000002`. La fila del año se creó sola y no hubo números repetidos. Además, tres `POST /tickets` simultáneos en 2026 generaron dos números únicos (31 y 32) y un `422` por tope.

**7. Problemas pendientes.** El tope de carga se comprueba antes de la transacción; con más de un cupo libre, dos peticiones muy próximas podrían pasarlo a la vez. No se reprodujo en tres intentos.

---

### Problema 4 — Trabajo sin commitear

**1. Problema encontrado.** El tema verde, la corrección de búsqueda, la vista de API Reference, la validación visual y la paginación estaban modificados sin commit. `main` no reproducía la aplicación.

**2. Causa identificada.** El trabajo se hizo en el árbol de trabajo sin cerrar la rama de corrección.

**3. Archivos integrados.** `public/css/app.css`, `public/index.php`, `public/js/app.js`, `src/Repositories/TicketRepository.php`, `database/schema.sql`, más los archivos nuevos de la corrección.

**4. Solución implementada.** Seis ramas nuevas con commits pequeños y merge `--no-ff` a `main`, sin force push ni reescritura:

| Rama | Commits | Merge |
|---|---|---|
| `fix/busqueda-tickets` | `fix(tickets): usa un marcador por columna en la busqueda` | `merge: integra correccion de busqueda de tickets` |
| `fix/consecutivo-anual` | `fix(tickets): crea la fila del anio en el consecutivo` | `merge: integra correccion del consecutivo anual` |
| `feat/api-segura-y-rutas` | `feat(api): crea el proxy de la SPA y publica las rutas /api` | `merge: integra API segura y rutas /api` |
| `feat/tema-verde` | `feat(ui): aplica tema verde y mejora las vistas de la SPA` | `merge: integra tema verde y mejoras de la SPA` |
| `chore/datos-semilla` | `chore(db): deja cupo en los tecnicos y limpia datos de prueba` | `merge: integra ajuste de datos semilla` |
| `docs/readme-correcciones` | `docs: corrige el ejemplo de respuesta y la lista de ramas` | `merge: integra correcciones del README` |

**5. Pruebas realizadas.** `git log`, `git branch`, `git status`, `git ls-files` y revisión de que `main` contiene todos los archivos.

**6. Resultados.** `main` está limpio y reproduce la aplicación: el árbol de trabajo no tiene cambios. Historial: 47 commits, 21 ramas, todas fusionadas. Sin credenciales de base de datos versionadas.

**7. Problemas pendientes.** Todo el historial nuevo es del mismo día y del mismo autor (OpenCode/Codebuff); los commits de la primera etapa son de dos días. No se inventaron fechas ni actividad.

---

### Problema 5 — Semilla sin cupo

**1. Problema encontrado.** Los tres técnicos activos estaban al tope (Juan 4/5, Laura 5/5, Miguel 5/5): solo cabía un ticket nuevo. La semilla incluía dos tickets "de prueba".

**2. Causa identificada.** El cierre de tickets de prueba se hizo en la base y se copió a la semilla sin liberar capacidad; además la semilla conservaba esos dos tickets.

**3. Archivos modificados.** `database/schema.sql`, `database/ajuste_datos_demo.sql` (nuevo).

**4. Solución implementada.** Se cerraron tres tickets de ejemplo (2, 7 y 12) con solución, fecha de cierre e historial. Se quitaron `TK-2026-000027` y `TK-2026-000028` con su historial. El script de ajuste es transaccional, solo actúa sobre esos números y solo si el ticket sigue EN CURSO.

**5. Pruebas realizadas.** Ejecución del ajuste sobre la base real; importación de `schema.sql` dos veces en una base temporal `tickets_seed_test` y comparación de conteos; consultas de carga por técnico.

**6. Resultados.** Base real y semilla coinciden: 28 tickets (8 ABIERTO, 3 EN CURSO, 17 CERRADO), 8 vencidos activos y 3 en plazo, historial 67 filas, cargas Juan 3/5, Laura 4/5, Miguel 4/5. Segundo import: mismos totales (idempotente).

**7. Problemas pendientes.** Ninguno. El consecutivo queda en 30, que coincide con el último número emitido.

---

## C. REQUISITOS CUMPLIDOS (verificados en la revisión final)

- Registro con `POST /tickets` (201), número `TK-2026-000031` y `fecha_limite` +24 h para prioridad Media.
- Consecutivo anual y concurrencia: años nuevos y tres registros simultáneos sin duplicados.
- Búsqueda AJAX de usuarios: `U001` muestra datos; `U010` (inactivo) muestra rechazo.
- Categorías desde la base: 4 categorías en el select y en `GET /categorias`.
- Descripción 20–1000 validada en cliente y servidor.
- Prioridades Alta/Media/Baja y técnicos activos con sugerencia de menor carga.
- Tope de 5 tickets activos y rechazo `422` al superarlo.
- Flujo ABIERTO → EN CURSO → CERRADO, sin saltos y sin reapertura (`409`).
- Solución obligatoria al cerrar (`422`).
- Historial con creación, cambios de estado y reasignación.
- SLA por prioridad con indicadores VENCIDO, POR VENCER y EN PLAZO.
- Filtros, paginación de 10 en servidor, actualización AJAX sin recarga y tablero de estadísticas.
- Siete endpoints con códigos 200, 201, 401, 404, 409 y 422, todos con JSON.
- Autenticación `X-API-Key` para la API y token de sesión para la SPA.
- Sesiones, PDO, consultas preparadas, escape de salida y errores sin trazas SQL.
- Base normalizada, llaves, índices, datos semilla y script reproducible.
- Git: ramas, merges `--no-ff`, Conventional Commits y `.gitignore`.
- Documentación: README, SQL, colección `.http`, Postman, `docs/ia/*` y `docs/seguridad-api.md`.

---

## D. PRUEBAS DE LA REVISIÓN FINAL

### API (ruta `/api`, Apache y servidor embebido)

| # | Prueba | Resultado |
|---|---|---|
| 1 | `GET /tickets` sin clave | 401 `SIN_API_KEY` |
| 2 | `GET /tickets` clave incorrecta | 401 `SIN_API_KEY` |
| 3 | `GET /tecnicos` | 200, cargas 3/4/4 |
| 4 | `GET /categorias` | 200, 4 categorías |
| 5 | `GET /resumen` | 200, 28 tickets, 8/3/17, 8 vencidos |
| 6 | `GET /tickets/TK-2026-999999` | 404 |
| 7 | `GET /usuarios/U010` | 404 |
| 8 | `GET /usuarios/U001` | 200 |
| 9 | `GET /foo` | 404 `RUTA_NO_ENCONTRADA` |
| 10 | `POST /tickets {}` | 422 con 5 campos |
| 11 | `POST` con JSON roto | 422 (debería ser 400) |
| 12 | `PATCH` cerrado → EN CURSO | 409 |
| 13 | `PATCH` sin `estado` | 422 |
| 14 | `PATCH` cerrar sin solución | 422 `SOLUCION_OBLIGATORIA` |
| 15 | `PATCH` ABIERTO → CERRADO | 409 |
| 16 | `PATCH` técnico inactivo | 422 `TECNICO_INVALIDO` |
| 17 | Paginación `per_page=3&page=2` | `meta` correcta, total 28 |
| 18 | Filtro estado+prioridad | total 3 |
| 19 | Inyección SQL en `q` | 200 con 0 filas |
| 20 | `Content-Type` en error | `application/json` |
| 21 | Proxy SPA sin token | 401 `SESION_INVALIDA` |

### Consecutivo y concurrencia

| # | Prueba | Resultado |
|---|---|---|
| 22 | Consecutivo de 2027 (año sin fila), dos procesos | 000001 y 000002, fila creada sola |
| 23 | Tres `POST` simultáneos (2 cupos libres) | 2 × 201 (números 31 y 32), 1 × 422 por tope |
| 24 | Limpieza | tickets de prueba y su historial eliminados; consecutivo restaurado a 30; 28 tickets |

### Interfaz (Chromium headless)

| # | Prueba | Resultado |
|---|---|---|
| 25 | Dashboard | 28 / 8 / 3 / 17 / 8; cargas 3/5, 4/5, 4/5 |
| 26 | Tickets | 10 filas, "Mostrando 10 de 28" |
| 27 | Filtro ABIERTO | 8 filas |
| 28 | Registro desde el formulario | `TK-2026-000031` creado vía proxy |
| 29 | Poner en curso | estado EN CURSO, historial actualizado |
| 30 | Cerrar con solución | CERRADO, solución y cierre en el historial |
| 31 | Vistas Técnicos, Categorías, API, Acerca de | títulos y datos correctos |
| 32 | Responsive 390 px | menú oculto, abre y cierra, tabla en una columna |
| 33 | Consola | sin errores propios (solo el 404 esperado de `U010`) |
| 34 | HTML de la SPA | sin clave; token presente |

**No se pudo probar:** la carrera del tope con más de un cupo libre (no se reprodujo), y el `500` por número duplicado (ya no ocurre; se probó el camino correcto).

---

## E. REQUISITOS PARCIALMENTE CUMPLIDOS

| Requisito | Qué funciona | Qué falta |
|---|---|---|
| SLA | Límites, indicadores y vencidos | Un ticket cerrado no mide si cumplió el plazo |
| Historial de Git | Ramas, merges y commits claros; bundle verificado | La clave antigua sigue en commits viejos (rotada; purga documentada, no ejecutada) |
| Autenticación de la SPA | Token de sesión + mismo origen | No es login de usuarios (fuera del alcance de la prueba) |

Corregidos en la tercera ronda (sección I): bloqueo del tope dentro de la transacción, JSON roto → 400, validación de filtros → 422 y modal de cierre sin `window.prompt`.

---

## F. PUNTOS EXTRA

| Extra | Estado |
|---|---|
| Docker | No |
| Pruebas automatizadas | No (las pruebas fueron manuales y no se guardaron como scripts) |
| Exportación CSV | No |
| Despliegue | Parcial: `.htaccess`, README y dos modos de servidor |

**Puntos extra: 0 de 5.**

---

## G. RECOMENDACIONES

1. ~~Cambiar `window.prompt` por un modal de cierre~~ Hecho en la tercera ronda.
2. ~~Bloquear el técnico (`SELECT ... FOR UPDATE`) al contar su carga~~ Hecho en la tercera ronda.
3. ~~Validar `estado` y `prioridad` y responder `400` con JSON roto~~ Hecho en la tercera ronda.
4. Añadir `maxlength="1000"` al textarea de descripción. (El modal de cierre ya lo trae; falta en el de registro, que valida longitud en cliente y servidor.)
5. Evaluar el cumplimiento del SLA al cerrar (cerrado a tiempo / cerrado tarde).
6. Si se publica en un remoto, ejecutar el procedimiento de `docs/seguridad-api.md` para purgar la clave antigua del historial (bundle ya verificado).
7. Para producción: login de usuarios y permisos por rol; el proxy actual no autentica personas.

---

## H. VEREDICTO FINAL

**Listo para entregar. Calificación final: 98/100.** No quedan errores críticos abiertos.

- La aplicación arranca, registra, cambia de estado, cierra, filtra y pagina con datos reales en Apache y en el servidor embebido.
- La clave no está en el navegador ni en los archivos versionados, y la anterior ya no da acceso.
- Las rutas REST funcionan en las URL previstas y devuelven JSON con el código correcto por tipo de error (400/404/409/422).
- El consecutivo anual se crea solo y el tope de 5 se garantiza con bloqueo dentro de la transacción, probado con dos envíos simultáneos y un solo cupo libre.
- `main` reproduce la aplicación; el árbol está limpio.
- La semilla deja 3/4/4 de carga y permite demostrar el registro varias veces.

Salvedades honestas (no bloquean la entrega): el cierre completo desde el modal se verificó por API y en UI solo abrir/validar/cancelar; la purga del historial quedó preparada con bundle verificado, sin ejecutar; el proxy de la SPA no sustituye un login de usuarios.

---

*Anexo con las pruebas de la primera auditoría: se mantiene en el historial de Git. Este informe solo afirma lo que se ejecutó en el entorno local.*

---

## I. TERCERA RONDA — CORRECCIONES Y PRUEBAS

### 1. Concurrencia y límite de técnicos

**Problema.** El tope de 5 se comprobaba antes de abrir la transacción; dos peticiones simultáneas con un cupo libre podían tomarlo a la vez.

**Solución.** En la creación, la comprobación se movió dentro de la transacción: primero se bloquea la fila del técnico (`SELECT ... FOR UPDATE`) y luego se cuenta su carga; si llegó al tope se revierte con 422 `TOPE_CARGA`. En la reasignación, el repositorio bloquea al técnico destino y revalida el tope dentro de su transacción (409 al servicio). El bloqueo serializa las asignaciones al mismo técnico; técnicos distintos no se bloquean entre sí.

**Prueba.** Laura con 4/5 (un cupo): dos `POST /tickets` simultáneos → **201 + 422**; carga final 5. El ticket de prueba se eliminó y el consecutivo volvió a 30 (28 tickets, 3/4/4).

### 2. Validación de JSON

**Solución.** El router distingue: cuerpo vacío → `[]` (la validación de campos responde 422); JSON malformado o no-objeto → **400** `JSON_INVALIDO`; JSON válido con campos incorrectos → **422** del servicio. 404 y 409 ya existían y se reverificaron.

**Resultados.** Malformado → 400; vacío y campos mal → 422; inexistente → 404; transición inválida → 409.

### 3. Validación de filtros

**Solución.** Una validación corre antes del repositorio: catálogos de estado/prioridad, `tecnico` entero positivo, `page` entero, `per_page` 1–50, `q` máximo 100, parámetros desconocidos rechazados y fechas con formato `Y-m-d` válido (se reportan como no soportadas porque el repositorio no filtra por fecha). Todo error → **422** sin tocar SQL.

**Resultados.** Los diez casos inválidos probados devolvieron 422 con el campo en `fields`; ningún error SQL llegó al cliente.

### 4. Cierre de tickets sin `window.prompt`

**Solución.** Nuevo modal Bootstrap con la misma estética del sistema, textarea con `maxlength="1000"`, *Cancelar* y *Confirmar cierre*. La interfaz valida mínimo 5 caracteres con hint y toast; con texto válido hace el `PATCH` por AJAX, cierra los modales, muestra toast y recarga resumen, listado y técnicos. Las reglas del servicio no cambiaron.

**Prueba (Chromium headless).** El modal abre, el texto vacío muestra «La solución es obligatoria (mínimo 5 caracteres)», cancelar lo cierra, sin errores de página. El cierre con solución se verificó por API en ticket temporal (200, `CERRADO`, solución guardada, 3 eventos de historial); el ticket se eliminó después.

### 5. Seguridad del historial Git

**Estado.** 3 commits (`65659d3`, `fb32d08`, `f53595f`) tocaron `README.md`, `docs/api_collection.http` y `docs/postman_collection.json` con la clave antigua, ya rotada (401 reverificado).

**Acción segura.** Se creó el bundle `backups/repo-prehistoria-2026-12-12.bundle` y `git bundle verify` dio OK («records a complete history», 23 referencias). `backups/` se añadió a `.gitignore`. `docs/seguridad-api.md` documenta archivos y commits afectados, consecuencias de reescribir y el procedimiento completo en un clon separado. **No se ejecutó ninguna reescritura** sobre el repo real.

### 6. Pruebas finales de esta ronda

| # | Prueba | Resultado |
|---|---|---|
| 35 | Concurrencia Laura 4/5, 2 POST simultáneos | 201 + 422 `TOPE_CARGA`; carga 5 |
| 36 | JSON malformado | 400 `JSON_INVALIDO` |
| 37 | JSON válido, campos incorrectos | 422 `VALIDACION` |
| 38 | Filtros inválidos (estado, prioridad, tecnico, page, per_page 0/999, extra, fecha mala, fecha no soportada, q largo) | 422 en los diez casos |
| 39 | Sin clave / clave antigua / con clave | 401 / 401 / 200 |
| 40 | Crear ticket temporal, EN CURSO, cerrar sin solución, cerrar con solución | 201 / 200 / 422 / 200 `CERRADO`, historial de 3 eventos |
| 41 | Modal de cierre en UI: abre, valida vacío, cancela | OK, sin errores de página |
| 42 | HTML sin clave; responsive 390 px (el menú abre) | OK / OK |
| 43 | `php -l` y `node --check` en archivos modificados | Sin errores |
| 44 | Bundle de respaldo | `git bundle verify` OK, 23 referencias |

La base quedó restaurada tras cada prueba: 28 tickets (8/3/17), cargas 3/4/4, consecutivo 30.

**No verificado:** el cierre completo desde el modal con texto válido (se probó por API, no en navegador, para no cerrar un ticket real de la semilla); la purga del historial con filter-repo (preparada, no ejecutada); comportamiento en otro sistema operativo o servidor remoto.

### 7. Entrega

Se creó `INFORME_FINAL.md`. Todo el trabajo de esta ronda va en la rama `fix/concurrencia-y-validacion` y se integra a `main` con merge `--no-ff`, sin force push ni reescritura.
