<?php

declare(strict_types=1);

// Token de sesion para el proxy de la API. La clave real nunca sale del servidor.
session_name('soporteti_spa');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (!isset($_SESSION['api_token']) || !is_string($_SESSION['api_token'])) {
    $_SESSION['api_token'] = bin2hex(random_bytes(32));
}
$apiToken = $_SESSION['api_token'];

// Base URL automatica: funciona tanto en /prueba_tickets/ como en /prueba_tickets/public/
// y tambien cuando el document root apunta directamente a la carpeta public/.
$projectRoot = dirname(__DIR__);
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = str_replace('/public/index.php', '', $scriptName);
$basePath = str_replace('/index.php', '', $basePath);
$basePath = rtrim($basePath, '/');

$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$publicDir = realpath($projectRoot . '/public');
$servingPublic = $docRoot !== false && $publicDir !== false
    && strcasecmp(str_replace('\\', '/', $docRoot), str_replace('\\', '/', $publicDir)) === 0;

$assetBase = $basePath . ($servingPublic ? '' : '/public');
$apiBase = $assetBase . '/api/spa.php';
$docsLink = $servingPublic ? '' : $basePath . '/docs/api_collection.http';

$appVersion = '1.0';
?>

<!-- base: <?= htmlspecialchars($assetBase, ENT_QUOTES) ?> -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Soporte TI · Gestión de Tickets</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($assetBase, ENT_QUOTES) ?>/css/app.css" rel="stylesheet">
    <script>
        window.APP_CONFIG = {
            apiBase: <?= json_encode($apiBase, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            apiToken: <?= json_encode($apiToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        };
    </script>
</head>
<body>
<div class="app-shell">
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="bi bi-headset"></i></div>
            <div>
                <div class="brand-title">Soporte<span>TI</span></div>
                <div class="brand-sub">Centro de tickets</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-section">PRINCIPAL</div>
            <a href="#" class="nav-link active" data-view="dashboard">
                <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
            </a>
            <a href="#" class="nav-link" data-view="tickets">
                <i class="bi bi-ticket-detailed-fill"></i><span>Tickets</span>
                <span class="nav-badge" id="navTicketsCount">0</span>
            </a>
            <a href="#" class="nav-link" id="navNuevo">
                <i class="bi bi-plus-circle-fill"></i><span>Nuevo ticket</span>
            </a>

            <div class="nav-section mt-4">GESTIÓN</div>
            <a href="#" class="nav-link" data-view="tecnicos">
                <i class="bi bi-people-fill"></i><span>Técnicos</span>
            </a>
            <a href="#" class="nav-link" data-view="categorias">
                <i class="bi bi-tags-fill"></i><span>Categorías</span>
            </a>

            <div class="nav-section mt-4">SISTEMA</div>
            <a href="#" class="nav-link" data-view="api">
                <i class="bi bi-braces"></i><span>API Reference</span>
            </a>
            <a href="#" class="nav-link" data-view="acerca">
                <i class="bi bi-info-circle"></i><span>Acerca de</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-tip"><i class="bi bi-lightning-charge-fill"></i> SLA activo 24/7</div>
            <div class="sidebar-version">v1.0 · 2026</div>
        </div>
    </aside>

    <!-- Content -->
    <div class="main-wrap">
        <header class="topbar">
            <button class="btn btn-link sidebar-toggle" id="sidebarToggle" aria-label="Menú">
                <i class="bi bi-list"></i>
            </button>
            <div class="topbar-title">
                <span class="topbar-kicker" id="pageKicker">Panel de control</span>
                <h1 id="pageTitle">Dashboard</h1>
            </div>
            <div class="topbar-actions">
                <div class="topbar-search">
                    <i class="bi bi-search"></i>
                    <input type="text" id="globalSearch" placeholder="Buscar ticket o usuario...">
                </div>
                <button class="btn btn-icon" id="btnRefresh" title="Actualizar datos">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <div class="user-chip">
                    <div class="avatar">AT</div>
                    <div class="user-meta">
                        <strong>Auxiliar TI</strong>
                        <small>Administrador</small>
                    </div>
                </div>
            </div>
        </header>

        <main class="content" id="content">
            <!-- Dashboard -->
            <section class="view" id="view-dashboard">
                <div class="stats-grid" id="statsGrid">
                    <div class="stat-card skeleton"></div>
                    <div class="stat-card skeleton"></div>
                    <div class="stat-card skeleton"></div>
                    <div class="stat-card skeleton"></div>
                </div>

                <div class="row g-4 mt-1">
                    <div class="col-xl-8">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2 class="panel-title">Tickets recientes</h2>
                                    <p class="panel-sub">Últimos movimientos registrados</p>
                                </div>
                                <a href="#" class="panel-link" data-view="tickets">Ver todos <i class="bi bi-arrow-right"></i></a>
                            </div>
                            <div id="recentTickets" class="panel-body"></div>
                        </div>
                    </div>
                    <div class="col-xl-4">
                        <div class="panel h-100">
                            <div class="panel-head">
                                <div>
                                    <h2 class="panel-title">Carga por técnico</h2>
                                    <p class="panel-sub">Tickets activos (máx. 5)</p>
                                </div>
                            </div>
                            <div id="teamLoad" class="panel-body"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Tickets -->
            <section class="view d-none" id="view-tickets">
                <div class="panel">
                    <div class="panel-head">
                        <div>
                            <h2 class="panel-title">Listado de tickets</h2>
                            <p class="panel-sub">Gestiona, filtra y da seguimiento</p>
                        </div>
                        <button class="btn btn-primary-custom" id="btnNuevoTop">
                            <i class="bi bi-plus-lg"></i> Nuevo ticket
                        </button>
                    </div>
                    <div class="filters-bar">
                        <div class="filter-group">
                            <label>Estado</label>
                            <select id="filterEstado" class="form-select-custom">
                                <option value="">Todos</option>
                                <option value="ABIERTO">Abierto</option>
                                <option value="EN CURSO">En curso</option>
                                <option value="CERRADO">Cerrado</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Prioridad</label>
                            <select id="filterPrioridad" class="form-select-custom">
                                <option value="">Todas</option>
                                <option value="Alta">Alta</option>
                                <option value="Media">Media</option>
                                <option value="Baja">Baja</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Técnico</label>
                            <select id="filterTecnico" class="form-select-custom"><option value="">Todos</option></select>
                        </div>
                        <div class="filter-group flex-grow">
                            <label>Buscar</label>
                            <input type="text" id="filterQ" class="form-input-custom" placeholder="Número o nombre de usuario">
                        </div>
                        <button class="btn btn-outline-custom" id="btnLimpiar"><i class="bi bi-x-circle"></i> Limpiar</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table tickets-table">
                            <thead>
                            <tr>
                                <th>Número</th><th>Usuario</th><th>Categoría</th><th>Prioridad</th>
                                <th>Técnico</th><th>Estado</th><th>Creación</th><th>SLA</th>
                            </tr>
                            </thead>
                            <tbody id="ticketsBody">
                            <tr><td colspan="8" class="text-center py-5 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="table-footer">
                        <span id="tableInfo">—</span>
                        <div class="pagination-custom" id="pagination"></div>
                    </div>
                </div>
            </section>

            <!-- Tecnicos -->
            <section class="view d-none" id="view-tecnicos">
                <div class="panel mb-4">
                    <div class="panel-head"><div><h2 class="panel-title">Equipo de soporte</h2><p class="panel-sub">Disponibilidad y carga de trabajo actual</p></div></div>
                    <div class="panel-body">
                        <div class="team-summary" id="teamSummary"></div>
                    </div>
                </div>
                <div class="panel">
                    <div class="panel-head"><div><h2 class="panel-title">Técnicos activos</h2><p class="panel-sub">Máximo de 5 tickets activos por técnico</p></div></div>
                    <div id="teamCards" class="panel-body grid-cards"></div>
                </div>
            </section>

            <!-- Categorias -->
            <section class="view d-none" id="view-categorias">
                <div class="panel">
                    <div class="panel-head">
                        <div><h2 class="panel-title">Categorías</h2><p class="panel-sub">Catálogo activo registrado en la base de datos</p></div>
                        <span class="chip chip-neutral"><i class="bi bi-shield-lock"></i> Catálogo administrado en base de datos</span>
                    </div>
                    <div id="categoryCards" class="panel-body grid-cards"></div>
                </div>
            </section>

            <!-- API Reference -->
            <section class="view d-none" id="view-api">
                <div class="panel mb-4">
                    <div class="panel-head">
                        <div><h2 class="panel-title">API REST</h2><p class="panel-sub">Endpoints disponibles en esta instalación</p></div>
                        <?php if ($docsLink !== ''): ?>
                            <a class="btn btn-outline-custom" href="<?= htmlspecialchars($docsLink, ENT_QUOTES) ?>" target="_blank" rel="noopener"><i class="bi bi-filetype-http"></i> Colección .http</a>
                        <?php endif; ?>
                    </div>
                    <div class="panel-body">
                        <div class="api-intro">
                            <div class="api-note"><span class="meta-label">Base URL</span><code><?= htmlspecialchars($apiBase, ENT_QUOTES) ?></code></div>
                            <div class="api-note"><span class="meta-label">Autenticación</span>Encabezado <code>X-API-Key</code> obligatorio en todas las peticiones.</div>
                            <div class="api-note"><span class="meta-label">Formato</span>Peticiones y respuestas en JSON. Fechas en formato <code>Y-m-d H:i:s</code>.</div>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="api-group-title">Tickets</div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/tickets</span>
                            <span class="endpoint-desc">Lista paginada con filtros</span>
                            <span class="endpoint-code">200 · 401</span>
                        </div>
                        <div class="endpoint-body">
                            <div class="meta-label">Query params</div>
                            <div class="endpoint-desc">estado, prioridad, tecnico, q, page, per_page</div>
                            <pre class="code-block">GET <?= htmlspecialchars($apiBase, ENT_QUOTES) ?>/tickets?estado=ABIERTO&amp;prioridad=Alta&amp;page=1&amp;per_page=10
X-API-Key: &lt;clave&gt;

{
  "data": [
    {
      "numero": "TK-2026-000001",
      "usuario": "Ana Rojas",
      "categoria": "Hardware",
      "prioridad": "Alta",
      "tecnico": "Juan Perez",
      "estado": "ABIERTO",
      "fecha_creacion": "2026-12-12 09:15:00",
      "fecha_limite": "2026-12-12 13:15:00",
      "sla": { "indicador": "EN PLAZO", "vencido": false, "horas_restantes": 3 }
    }
  ],
  "meta": { "total": 1, "page": 1, "per_page": 10 }
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/tickets/{numero}</span>
                            <span class="endpoint-desc">Detalle con historial de cambios</span>
                            <span class="endpoint-code">200 · 404</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">GET <?= htmlspecialchars($apiBase, ENT_QUOTES) ?>/tickets/TK-2026-000001
X-API-Key: &lt;clave&gt;

{
  "numero": "TK-2026-000001",
  "descripcion": "Falla de conectividad intermitente",
  "estado": "EN CURSO",
  "sla": { "indicador": "EN PLAZO", "vencido": false },
  "historial": [
    { "tipo_evento": "CREACION", "fecha_evento": "2026-12-12 09:15:00" }
  ]
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-post">POST</span>
                            <span class="endpoint-path">/tickets</span>
                            <span class="endpoint-desc">Registrar ticket</span>
                            <span class="endpoint-code">201 · 422</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">POST <?= htmlspecialchars($apiBase, ENT_QUOTES) ?>/tickets
X-API-Key: &lt;clave&gt;
Content-Type: application/json

{
  "codigo_usuario": "U001",
  "categoria_id": 3,
  "descripcion": "Falla de conectividad intermitente en el puesto de trabajo",
  "prioridad": "Alta",
  "tecnico_id": 1
}</pre>
                            <div class="meta-label mt-3">Error de validación</div>
                            <pre class="code-block">{
  "error": {
    "code": "VALIDACION",
    "message": "No fue posible registrar el ticket.",
    "fields": { "descripcion": "La descripcion debe tener entre 20 y 1000 caracteres." }
  }
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-patch">PATCH</span>
                            <span class="endpoint-path">/tickets/{numero}/estado</span>
                            <span class="endpoint-desc">Cambiar estado (ABIERTO → EN CURSO → CERRADO)</span>
                            <span class="endpoint-code">200 · 409 · 422</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">PATCH <?= htmlspecialchars($apiBase, ENT_QUOTES) ?>/tickets/TK-2026-000004/estado
X-API-Key: &lt;clave&gt;
Content-Type: application/json

{
  "estado": "CERRADO",
  "observacion": "Se reemplazo el cable de red",
  "solucion": "Cambio de cable UTP y prueba de conectividad"
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-patch">PATCH</span>
                            <span class="endpoint-path">/tickets/{numero}/tecnico</span>
                            <span class="endpoint-desc">Reasignar técnico</span>
                            <span class="endpoint-code">200 · 409</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">PATCH <?= htmlspecialchars($apiBase, ENT_QUOTES) ?>/tickets/TK-2026-000004/tecnico
X-API-Key: &lt;clave&gt;
Content-Type: application/json

{ "tecnico_id": 2, "observacion": "Reasignado por especialidad" }</pre>
                        </div>
                    </div>

                    <div class="api-group-title">Catálogos y consultas</div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/tecnicos</span>
                            <span class="endpoint-desc">Técnicos activos con carga</span>
                            <span class="endpoint-code">200</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">{
  "data": [
    { "id": 1, "codigo": "T001", "nombres": "Juan", "apellidos": "Perez",
      "especialidad": "Soporte Hardware", "carga": 4 }
  ]
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/categorias</span>
                            <span class="endpoint-desc">Categorías activas</span>
                            <span class="endpoint-code">200</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">{ "data": [ { "id": 1, "nombres": "Hardware" } ] }</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/usuarios/{codigo}</span>
                            <span class="endpoint-desc">Buscar usuario activo</span>
                            <span class="endpoint-code">200 · 404</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">{
  "id": 1, "codigo": "U001", "nombres": "Ana", "apellidos": "Rojas",
  "cargo": "Analista", "area": "Finanzas"
}</pre>
                        </div>
                    </div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-get">GET</span>
                            <span class="endpoint-path">/resumen</span>
                            <span class="endpoint-desc">Totales del tablero</span>
                            <span class="endpoint-code">200</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">{
  "total": 28,
  "por_estado": { "ABIERTO": 9, "EN CURSO": 6, "CERRADO": 13 },
  "vencidos": 11
}</pre>
                        </div>
                    </div>

                    <div class="api-group-title">Errores</div>
                    <div class="endpoint" data-endpoint>
                        <div class="endpoint-head">
                            <span class="method method-error">401</span>
                            <span class="endpoint-path">SIN_API_KEY</span>
                            <span class="endpoint-desc">Falta el encabezado X-API-Key o la clave no es válida</span>
                        </div>
                        <div class="endpoint-body">
                            <pre class="code-block">{ "error": { "code": "SIN_API_KEY", "message": "Se requiere una clave X-API-Key valida." } }</pre>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Acerca -->
            <section class="view d-none" id="view-acerca">
                <div class="panel"><div class="panel-body about">
                    <span class="version-badge"><i class="bi bi-box-seam"></i> Versión <?= htmlspecialchars($appVersion, ENT_QUOTES) ?> · <?= date('Y') ?></span>
                    <h2 class="mt-3">Sistema de Gestión de Tickets TI</h2>
                    <p>Aplicación de una sola página para registrar, asignar y dar seguimiento a los tickets de soporte interno. Toda la información de las pantallas se obtiene de la API REST propia, sin consultas SQL en las vistas.</p>

                    <div class="about-grid">
                        <div class="about-card">
                            <h3><i class="bi bi-stack"></i> Tecnologías</h3>
                            <ul>
                                <li><i class="bi bi-check2"></i> PHP 8.x sin framework de backend</li>
                                <li><i class="bi bi-check2"></i> MariaDB / MySQL con PDO y sentencias preparadas</li>
                                <li><i class="bi bi-check2"></i> HTML5, CSS3 y JavaScript con Fetch API</li>
                                <li><i class="bi bi-check2"></i> Bootstrap 5 e iconografía Bootstrap Icons</li>
                            </ul>
                        </div>
                        <div class="about-card">
                            <h3><i class="bi bi-diagram-3"></i> Arquitectura</h3>
                            <ul>
                                <li><i class="bi bi-check2"></i> Controladores, servicios y repositorios separados</li>
                                <li><i class="bi bi-check2"></i> API REST protegida con X-API-Key</li>
                                <li><i class="bi bi-check2"></i> Respuestas JSON uniformes con códigos de error</li>
                                <li><i class="bi bi-check2"></i> Base URL: <code><?= htmlspecialchars($apiBase, ENT_QUOTES) ?></code></li>
                            </ul>
                        </div>
                        <div class="about-card">
                            <h3><i class="bi bi-info-circle"></i> Datos del sistema</h3>
                            <ul>
                                <li><i class="bi bi-check2"></i> Ticket: TK-AÑO-NUMERO con consecutivo seguro</li>
                                <li><i class="bi bi-check2"></i> Prioridades: Alta (4 h), Media (24 h), Baja (72 h)</li>
                                <li><i class="bi bi-check2"></i> Estados: ABIERTO, EN CURSO, CERRADO</li>
                                <li><i class="bi bi-check2"></i> Tope de carga: 5 tickets activos por técnico</li>
                            </ul>
                        </div>
                    </div>

                    <div class="detail-section-title">Reglas de negocio</div>
                    <div class="about-rule"><i class="bi bi-hash"></i><div>La numeración de tickets es concurrente y segura: se genera dentro de una transacción con bloqueo de fila.</div></div>
                    <div class="about-rule"><i class="bi bi-clock-history"></i><div>El SLA se calcula por prioridad al crear el ticket y se vigila mientras el ticket siga abierto.</div></div>
                    <div class="about-rule"><i class="bi bi-arrow-right-circle"></i><div>Las transiciones de estado no se pueden saltar: ABIERTO → EN CURSO → CERRADO. Un ticket cerrado no se reabre.</div></div>
                    <div class="about-rule"><i class="bi bi-person-check"></i><div>Solo se asignan técnicos activos y con menos de 5 tickets activos.</div></div>
                </div></div>
            </section>
        </main>
    </div>
</div>

<!-- Modal: Registro -->
<div class="modal fade" id="modalNuevo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content custom-modal">
            <div class="modal-header">
                <div><h5 class="modal-title"><i class="bi bi-plus-circle"></i> Registrar ticket</h5><p class="modal-sub">Completa los datos de la solicitud</p></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formNuevo" novalidate>
                <div class="modal-body">
                    <div class="form-section">
                        <div class="form-section-title"><i class="bi bi-person-badge"></i> Solicitante <span class="step">1 de 3</span></div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label-custom" for="nuevoCodigo">Código del solicitante <span class="req">*</span></label>
                                <input type="text" class="form-input-custom" id="nuevoCodigo" placeholder="Ej. U001" autocomplete="off">
                                <div id="usuarioHint" class="field-hint"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title"><i class="bi bi-sliders"></i> Clasificación <span class="step">2 de 3</span></div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label-custom" for="nuevoCategoria">Categoría <span class="req">*</span></label>
                                <select class="form-select-custom" id="nuevoCategoria"><option value="">Cargando...</option></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-custom" for="nuevoPrioridad">Prioridad <span class="req">*</span></label>
                                <select class="form-select-custom" id="nuevoPrioridad">
                                    <option value="">Seleccionar</option>
                                    <option value="Alta">Alta (4 h)</option>
                                    <option value="Media">Media (24 h)</option>
                                    <option value="Baja">Baja (72 h)</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label-custom" for="nuevoTecnico">Técnico asignado <span class="req">*</span></label>
                                <select class="form-select-custom" id="nuevoTecnico"><option value="">Cargando...</option></select>
                                <div id="tecnicoHint" class="field-hint"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title"><i class="bi bi-card-text"></i> Detalle de la solicitud <span class="step">3 de 3</span></div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label-custom" for="nuevoDescripcion">Descripción <span class="req">*</span></label>
                                <textarea class="form-input-custom" id="nuevoDescripcion" rows="4" placeholder="Describe el problema con al menos 20 caracteres"></textarea>
                                <div class="d-flex justify-content-between"><div id="descripcionHint" class="field-hint"></div><small class="char-count" id="charCount">0 / 1000</small></div>
                            </div>
                        </div>
                    </div>
                    <div id="formError" class="alert alert-danger-custom d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary-custom" id="btnGuardar"><i class="bi bi-check-lg"></i> Registrar ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Detalle -->
<div class="modal fade" id="modalDetalle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content custom-modal">
            <div class="modal-header">
                <div><h5 class="modal-title" id="detalleNumero">—</h5><p class="modal-sub" id="detalleMeta">—</p></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detalleBody"></div>
            <div class="modal-footer" id="detalleFooter"></div>
        </div>
    </div>
</div>

<!-- Modal: Reasignar -->
<div class="modal fade" id="modalReasignar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content custom-modal">
            <div class="modal-header"><div><h5 class="modal-title">Reasignar técnico</h5><p class="modal-sub">Selecciona el nuevo responsable</p></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label-custom">Nuevo técnico</label>
                <select class="form-select-custom" id="reasignarTecnico"></select>
                <label class="form-label-custom mt-3">Observación</label>
                <textarea class="form-input-custom" id="reasignarObs" rows="3" placeholder="Motivo de la reasignación"></textarea>
                <div id="reasignarError" class="alert alert-danger-custom d-none"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-custom" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary-custom" id="btnReasignar">Confirmar</button></div>
        </div>
    </div>
</div>

<!-- Modal: Cerrar ticket -->
<div class="modal fade" id="modalCerrar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content custom-modal">
            <div class="modal-header"><div><h5 class="modal-title">Cerrar ticket <span id="cerrarNumero"></span></h5><p class="modal-sub">Describe la solución aplicada</p></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label-custom" for="cerrarSolucion">Solución aplicada <span class="req">*</span></label>
                <textarea class="form-input-custom" id="cerrarSolucion" rows="4" maxlength="1000" placeholder="Solución aplicada (mínimo 5 caracteres)"></textarea>
                <div id="cerrarHint" class="field-hint"></div>
                <div id="cerrarError" class="alert alert-danger-custom d-none"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-custom" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary-custom" id="btnCerrarConfirm">Confirmar cierre</button></div>
        </div>
    </div>
</div>

<!-- Toast container -->
<div class="toast-stack" id="toastStack"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($assetBase, ENT_QUOTES) ?>/js/app.js"></script>
</body>
</html>
