# Prueba Tickets (SPA + API REST PHP/MySQL)

Aplicacion SPA para gestion de tickets de soporte TI (PHP 8.2 sin frameworks, MySQL/MariaDB, Bootstrap 5, JS Vanilla).

## Tecnologias
- Backend: PHP 8.2, PDO (consultas preparadas), arquitectura por capas.
- Base de datos: MySQL/MariaDB (InnoDB).
- Frontend: HTML5, Bootstrap 5, JavaScript Vanilla (`fetch`), SPA sin recarga.
- API: REST JSON bajo `/api/*` con autenticacion por header `X-API-Key`.

## Requisitos
- XAMPP (Apache + MySQL/MariaDB) con PHP 8.2+
- Navegador moderno
- Git (opcional, para flujo de ramas)

## Estructura
- `public/`: front controller y SPA (`index.php`, `views/`, `js/`, `css/`, `.htaccess`)
- `src/`: `Database/`, `Repositories/`, `Services/`, `Controllers/`, `Middleware/`
- `config/`: `conf.php` (local, no versionado) y `conf.example.php`
- `database/schema.sql`: esquema + datos semilla reproducibles
- `docs/`: coleccion API y documentos IA

## Instalacion en XAMPP/Apache
1. Copiar el proyecto en `C:\xampp\htdocs\prueba_tickets`.
2. Iniciar **Apache** y **MySQL** desde XAMPP.
3. Importar BD (phpMyAdmin o consola):
   ```bash
   mysql -u root -p < database/schema.sql
   ```
4. Configurar credenciales:
   - Copiar `config/conf.example.php` a `config/conf.php`
   - Ajustar `db.host/db.name/db.user/db.pass` y `api_key`
5. Abrir la app:
   - `http://localhost/prueba_tickets/` (usa `.htaccess` raiz)
   - Recomendado en produccion/local limpio: VirtualHost apuntando a `.../prueba_tickets/public`

## Configuracion (`config/conf.php`)
```php
return [
  'db' => [
    'host' => 'localhost',
    'name' => 'tickets',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
  ],
  'api_key' => 'TU_API_KEY',
];
```
Notas:
- `config/conf.php` esta en `.gitignore`.
- Nunca exponer la API key en repositorios publicos.

## API REST (resumen)
- Auth: `X-API-Key: <api_key>` (si falta/invalida => 401 JSON)
- Formato error:
```json
{"error":{"code":"CODIGO_ERROR","message":"Mensaje claro","fields":{}}}
```

### Endpoints
- `GET /api/usuarios/{codigo}` -> 200 / 404
- `GET /api/tecnicos` -> 200 (tecnicos activos + `tickets_activos`)
- `GET /api/categorias` -> 200
- `GET /api/tickets?page=&per_page=&estado=&prioridad=&tecnico=&q=` -> 200 `{data, meta:{page,per_page,total}}`
- `GET /api/tickets/{numero}` -> 200 / 404
- `POST /api/tickets` -> 201 / 422
- `PATCH /api/tickets/{numero}/estado` -> 200 / 409 / 422
- `PATCH /api/tickets/{numero}/tecnico` -> 200 / 409 / 422

## Reglas de negocio
- Consecutivo: `TK-AAAA-NNNNNN` (transaccion + `SELECT ... FOR UPDATE` en `ticket_consecutivos`).
- SLA por prioridad al crear: Alta=4h, Media=24h, Baja=72h.
- Maximo 5 tickets activos por tecnico (ABIERTO/EN CURSO).
- Flujo de estado: `ABIERTO -> EN CURSO -> CERRADO` (transiciones invalidas: 409 `TRANSICION_INVALIDA`).
- Cierre requiere observacion/solucion (422 si falta).
- No se reasigna ticket cerrado (409).
- Toda operacion clave registra `ticket_historial`.

## Ejemplos curl
> Ajusta `BASE_URL` y `API_KEY`.

```bash
BASE_URL="http://localhost/prueba_tickets"
API_KEY="mi-clave-secreta-ti-2026"
```

### 401 - sin API key
```bash
curl -i "$BASE_URL/api/tecnicos"
```

### Consultar usuario (200/404)
```bash
curl -s "$BASE_URL/api/usuarios/U001" -H "X-API-Key: $API_KEY"
curl -s "$BASE_URL/api/usuarios/NO_EXISTE" -H "X-API-Key: $API_KEY"
```

### Listar tecnicos/categorias
```bash
curl -s "$BASE_URL/api/tecnicos" -H "X-API-Key: $API_KEY"
curl -s "$BASE_URL/api/categorias" -H "X-API-Key: $API_KEY"
```

### Listar tickets (paginado + filtros)
```bash
curl -s "$BASE_URL/api/tickets?page=1&per_page=10&estado=ABIERTO&prioridad=Alta&tecnico=1&q=correo" \
  -H "X-API-Key: $API_KEY"
```

### Crear ticket (201)
```bash
curl -s -X POST "$BASE_URL/api/tickets" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"usuario_codigo":"U001","categoria_id":2,"tecnico_id":3,"prioridad":"Alta","descripcion":"El equipo presenta fallas intermitentes al iniciar sesion en la red corporativa."}'
```

### Crear ticket (422 validacion)
```bash
curl -s -X POST "$BASE_URL/api/tickets" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"usuario_codigo":"U001","categoria_id":1,"tecnico_id":1,"prioridad":"Alta","descripcion":"muy corta"}'
```

### Detalle ticket (200/404)
```bash
curl -s "$BASE_URL/api/tickets/TK-2026-000001" -H "X-API-Key: $API_KEY"
curl -s "$BASE_URL/api/tickets/TK-2099-999999" -H "X-API-Key: $API_KEY"
```

### Cambio de estado (200)
```bash
curl -s -X PATCH "$BASE_URL/api/tickets/TK-2026-000001/estado" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"estado":"EN CURSO","observacion":"Tecnico inicia diagnostico."}'
```

### Cambio de estado (409 transicion invalida)
```bash
curl -s -X PATCH "$BASE_URL/api/tickets/TK-2026-000003/estado" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"estado":"CERRADO","observacion":"Intento de saltar flujo."}'
```

### Cambio de estado (422 cierre sin solucion)
```bash
curl -s -X PATCH "$BASE_URL/api/tickets/TK-2026-000002/estado" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"estado":"CERRADO","observacion":""}'
```

### Reasignar tecnico (200)
```bash
curl -s -X PATCH "$BASE_URL/api/tickets/TK-2026-000003/tecnico" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"tecnico_id":3,"observacion":"Reasignado por balance de carga."}'
```

### Reasignar tecnico (409 tope/cerrado)
```bash
curl -s -X PATCH "$BASE_URL/api/tickets/TK-2026-000011/tecnico" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: $API_KEY" \
  -d '{"tecnico_id":1,"observacion":"Prueba de tope de carga."}'
```

## Estrategia de ramas y commits
- Ramas por funcionalidad: `feature/database-schema`, `feature/api-core`, `feature/registro-ticket`, `feature/consulta-tickets`, `feature/flujo-estados-reasignacion`, `feature/frontend-spa`, `docs/documentacion-entrega`.
- Commits atomicos con Conventional Commits (`feat:`, `fix:`, `docs:`, `chore:`).
- Integracion a `main` con `merge --no-ff` (sin borrar ramas feature).

## Uso de IA
Se utilizo IA durante el desarrollo en OpenCode.
- Modelo declarado en esta sesion: `opencode/iceman-free` (OpenCode).
- Uso: apoyo para scaffolding de arquitectura por capas, implementacion incremental de endpoints/reglas de negocio, frontend SPA y documentacion.
- Validacion humana requerida: revisar codigo, ejecutar pruebas manuales y verificar reglas de negocio/seguridad antes de entrega.

Ver detalle en `docs/ia/prompts.md` y `docs/ia/metodologia.md`.