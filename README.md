# Sistema de Gestión de Tickets de Soporte TI

Aplicación web de una sola página (SPA) para registrar, asignar y hacer seguimiento
a los tickets de soporte interno. La interfaz consume **exclusivamente** una API REST
propia mediante Fetch API; no hay consultas SQL en las vistas.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.x sin framework de backend |
| Base de datos | MariaDB / MySQL con PDO (sentencias preparadas) |
| Frontend | HTML5, CSS3, JavaScript (Fetch API), Bootstrap 5 + Bootstrap Icons |
| Servidor | XAMPP / servidor embebido de PHP |

## Requisitos

- PHP 8.1 o superior (probado con PHP 8.2 de XAMPP).
- MariaDB/MySQL con la base de datos `tickets`.
- Composer: **no es necesario** (autoload PSR-4 incluido en `public/api/index.php`).

## Instalación

1. Clonar/copiar el proyecto en `C:\xampp\htdocs\prueba_tickets`.
2. Crear la base de datos y cargar esquema + datos semilla:

   ```powershell
   & 'C:\xampp\mysql\bin\mysql.exe' -u root tickets < database/schema.sql
   ```

   El script es **idempotente**: usa `CREATE TABLE IF NOT EXISTS` e
   `INSERT IGNORE`, por lo que no elimina ni sobrescribe datos existentes.

3. Copiar el archivo de ejemplo de configuración:

   ```powershell
   Copy-Item config/config.example.php config/config.php
   ```

   Ajustar credenciales de BD, `api_key` y `timezone`. `config/config.php`
   está ignorado por Git: **nunca se versiona**.

4. Levantar XAMPP (Apache + MySQL) o el servidor embebido:

   ```powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:8099 -t public
   ```

5. Abrir la aplicación con Apache/XAMPP:

   ```
   http://localhost/prueba_tickets/
   ```

   El `.htaccess` de la raíz dirige al front controller `public/index.php`.
   También funciona con el servidor embebido:
   `http://127.0.0.1:8099/index.php`.

   La SPA no conoce la clave de la API. El navegador envía el token de su
   sesión (`X-Api-Token`) a `public/api/spa.php`, y ese proxy agrega la clave
   privada en el servidor antes de llamar al mismo router de la API.
   Las rutas CSS/JS/API se calculan automáticamente según la URL base.

   La API pública queda en `/api/`:
   `http://localhost/prueba_tickets/api/tickets` (Apache, regla del
   `.htaccess`) o `http://127.0.0.1:8099/api/tickets` (servidor embebido).

## Estructura del proyecto

```
config/
  config.example.php       Ejemplo versionado (sin credenciales reales)
  config.php               Configuración real (ignorado por Git)
database/
  schema.sql               Esquema completo + datos semilla (reproducible)
  ajuste_datos_demo.sql    Ajuste seguro para una base ya creada (cupos y limpieza)
docs/
  analisis-inicial.md      Resultado de la inspección del entorno y la BD
  api_collection.http      Todas las peticiones de la API, incluidos errores
  ia/prompts.md            Prompts registrados (uso de IA)
  ia/metodologia.md        Metodología de trabajo con IA
public/
  index.php                Entrada de la SPA (crea la sesión y el token)
  api/index.php            API REST para consumidores externos (X-API-Key)
  api/spa.php              Proxy de la SPA (token de sesión, sin clave en el cliente)
  css/app.css              Diseño del sistema
  js/app.js                Lógica de la SPA
src/
  autoload.php              Autoload PSR-4 mínimo
  Database/Conexion.php    Fabrica PDO
  Repositories/            Acceso a datos (SQL parametrizado)
  Services/                Reglas de negocio, SLA y validación
  Controllers/             ApiRouter, ApiResponder y ApiBootstrap
  Middleware/              ApiKeyMiddleware, SpaTokenMiddleware y ApiAuth
```

## API REST

Base: `/api/`. Todas las respuestas son JSON (`Content-Type: application/json`)
y requieren el encabezado `X-API-Key`. Sin clave o con clave inválida: **401**.
La clave vive solo en `config/config.php` y nunca se envía al navegador.
La SPA usa el proxy `public/api/spa.php` con el token de su sesión.

| Método | Ruta | Descripción | Códigos |
|---|---|---|---|
| GET | `/tickets` | Lista paginada; filtros `estado`, `prioridad`, `tecnico`, `q`, `page`, `per_page` | 200 |
| GET | `/tickets/{numero}` | Detalle con historial | 200, 404 |
| POST | `/tickets` | Crea ticket | 201, 422 |
| PATCH | `/tickets/{numero}/estado` | Cambia estado (`{"estado":"EN CURSO","observacion":"..."}`) | 200, 404, 409, 422 |
| PATCH | `/tickets/{numero}/tecnico` | Reasigna técnico | 200, 404, 409, 422 |
| GET | `/usuarios/{codigo}` | Datos del solicitante | 200, 404 |
| GET | `/tecnicos` | Técnicos activos con carga | 200 |
| GET | `/categorias` | Categorías desde BD | 200 |
| GET | `/resumen` | Tablero resumen | 200 |

### Ejemplos de llamada

```powershell
$h = @{ 'X-API-Key' = '<tu-clave-privada>' }  # la de config/config.php

# Lista paginada
Invoke-RestMethod 'http://127.0.0.1:8099/api/tickets?page=1&per_page=10' -Headers $h

# Registrar ticket
$body = @{
  codigo_usuario = 'U001'; categoria_id = 3
  descripcion = 'Falla de conectividad intermitente en el puesto'
  prioridad = 'Alta'; tecnico_id = 1
} | ConvertTo-Json
Invoke-RestMethod -Method Post 'http://127.0.0.1:8099/api/tickets' -Headers $h -Body $body -ContentType 'application/json'

# Cambiar estado
$estado = @{ estado = 'EN CURSO'; observacion = 'Diagnóstico iniciado' } | ConvertTo-Json
Invoke-RestMethod -Method Patch 'http://127.0.0.1:8099/api/tickets/TK-2026-000004/estado' -Headers $h -Body $estado -ContentType 'application/json'
```

Respuesta de lista (campos reales de la API):

```json
{
  "data": [{
    "id": 42, "numero": "TK-2026-000042", "usuario": "Ana Gomez",
    "categoria": "Red", "prioridad": "Alta", "tecnico": "Juan Perez",
    "estado": "EN CURSO", "fecha_creacion": "2026-12-12 09:30:00",
    "fecha_limite": "2026-12-12 13:30:00", "fecha_cierre": null,
    "sla": { "indicador": "EN PLAZO", "vencido": false, "por_vencer": false,
             "horas_restantes": 3.5 }
  }],
  "meta": { "page": 1, "per_page": 10, "total": 28 }
}
```

Formato único de error:

```json
{ "error": { "code": "TRANSICION_INVALIDA",
  "message": "Un ticket ABIERTO no puede pasar a CERRADO", "fields": {} } }
```

La colección completa, incluidos casos de error (401, 404, 409, 422), está en
`docs/api_collection.http`.

## Reglas de negocio

- **Numeración concurrente:** tabla `ticket_consecutivos` (por año) con
  `SELECT ultimo_numero ... FOR UPDATE` dentro de la transacción de creación.
  El consecutivo se reinicia cada año y no se repite aunque dos usuarios
  registren al mismo tiempo. Formato `TK-AAAA-NNNNNN`.
- **Usuario:** búsqueda AJAX por código; se rechaza si no existe o está inactivo.
- **Categorías:** leídas desde BD, nunca quemadas en el HTML.
- **Técnicos:** solo activos; se sugiere el de menor carga; tope de 5 tickets
  activos (ABIERTO o EN CURSO).
- **Estados:** `ABIERTO → EN CURSO → CERRADO`. No se permite saltar ni reabrir.
  Para cerrar es obligatoria la solución. Cada cambio queda en `ticket_historial`.
- **SLA:** Alta 4 h, Media 24 h, Baja 72 h. Indicadores VENCIDO y POR VENCER
  (menos del 25 % del tiempo restante) en tickets no cerrados.
- **Seguridad:** PDO con sentencias preparadas, salida escapada en el navegador,
  credenciales y API key fuera del código, sin trazas SQL en las respuestas.

## Estrategia de ramas y convención de commits

- `main` contiene únicamente código estable; nunca se desarrolla directamente.
- Cada funcionalidad/corrección se trabaja en su propia rama con prefijo:
  `feature/...`, `fix/...`, `docs/...`, `chore/...`.
- Las ramas se integran a `main` mediante merge (`--no-ff`), **sin eliminarlas**
  ni reescribir el historial (sin squash, rebase destructivo ni force push).
- Commits pequeños y atómicos con **Conventional Commits**:
  `feat:`, `fix:`, `docs:`, `refactor:`, `chore:`, `test:`.

Ramas utilizadas: `chore/inspeccion-inicial`, `feature/esquema-bd`,
`feature/nucleo-backend`, `feature/api-rest`, `feature/frontend-spa-v2` y
`docs/readme-ia` (primera etapa); `fix/busqueda-tickets`,
`fix/consecutivo-anual`, `feat/api-segura-y-rutas`, `feat/tema-verde` y
`chore/datos-semilla` (correcciones de la auditoría).

## Uso de IA

Se declaró el uso de las siguientes herramientas de IA:

1. **ChatGPT (modelo GPT-6, versión 2026)** — utilizado en modalidad de chat
   para orientación técnica, diseño y creación de la base de datos, y apoyo en
   la estructuración de procesos y la generación de ideas de desarrollo.
2. **OpenCode** (agente de codificación; modelo `hy4-flash-free`) — utilizado
   como herramienta de implementación del proyecto: inspección del entorno,
   escritura de código, pruebas de los endpoints, corrección de errores y
   documentación. Las decisiones de diseño visual y funcionales fueron
   revisadas y aprobadas por el desarrollador antes de su implementación.

Los prompts registrados y la metodología de trabajo se encuentran en
`docs/ia/prompts.md` y `docs/ia/metodologia.md`. Solo se documentan las
actividades que realmente se llevaron a cabo.
