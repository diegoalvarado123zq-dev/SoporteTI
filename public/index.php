<?php

declare(strict_types=1);

$configFile = dirname(__DIR__) . '/config/config.php';
$apiKey = '';
if (is_file($configFile)) {
    $config = require $configFile;
    $apiKey = (string) ($config['api_key'] ?? '');
}

// Base URL automatica: funciona tanto en /prueba_tickets/ como en /prueba_tickets/public/.
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$basePath = str_replace('/public/index.php', '', $scriptName);
$basePath = str_replace('/index.php', '', $basePath);
if ($basePath === '') {
    $basePath = '';
}
$assetBase = rtrim($basePath, '/');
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
    <link href="<?= htmlspecialchars($assetBase, ENT_QUOTES) ?>/public/css/app.css" rel="stylesheet">
    <script>
        window.APP_CONFIG = {
            apiKey: <?= json_encode($apiKey, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
            apiBase: <?= json_encode($assetBase . '/public/api/index.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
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
            <a href="<?= htmlspecialchars($assetBase, ENT_QUOTES) ?>/docs/api_collection.http" target="_blank" class="nav-link">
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
                <div class="panel">
                    <div class="panel-head"><div><h2 class="panel-title">Equipo de soporte</h2><p class="panel-sub">Disponibilidad y carga actual</p></div></div>
                    <div id="teamCards" class="panel-body grid-cards"></div>
                </div>
            </section>

            <!-- Categorias -->
            <section class="view d-none" id="view-categorias">
                <div class="panel">
                    <div class="panel-head"><div><h2 class="panel-title">Categorías</h2><p class="panel-sub">Catalogo configurado en base de datos</p></div></div>
                    <div id="categoryCards" class="panel-body grid-cards"></div>
                </div>
            </section>

            <!-- Acerca -->
            <section class="view d-none" id="view-acerca">
                <div class="panel"><div class="panel-body about">
                    <h2>Sistema de Gestión de Tickets TI</h2>
                    <p>SPA construida con PHP 8.x, MariaDB, PDO, JavaScript Fetch API y Bootstrap 5.</p>
                    <p>Toda la información se obtiene consumiendo la API REST protegida con X-API-Key.</p>
                    <p>Reglas: numeración concurrente segura, SLA por prioridad y transiciones ABIERTO → EN CURSO → CERRADO.</p>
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
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label-custom">Código del solicitante <span class="req">*</span></label>
                            <input type="text" class="form-input-custom" id="nuevoCodigo" placeholder="Ej. U001" autocomplete="off">
                            <div id="usuarioHint" class="field-hint"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Categoría <span class="req">*</span></label>
                            <select class="form-select-custom" id="nuevoCategoria"><option value="">Cargando...</option></select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Prioridad <span class="req">*</span></label>
                            <select class="form-select-custom" id="nuevoPrioridad">
                                <option value="">Seleccionar</option>
                                <option value="Alta">Alta (4 h)</option>
                                <option value="Media">Media (24 h)</option>
                                <option value="Baja">Baja (72 h)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label-custom">Técnico asignado <span class="req">*</span></label>
                            <select class="form-select-custom" id="nuevoTecnico"><option value="">Cargando...</option></select>
                            <div id="tecnicoHint" class="field-hint"></div>
                        </div>
                        <div class="col-12">
                            <label class="form-label-custom">Descripción <span class="req">*</span></label>
                            <textarea class="form-input-custom" id="nuevoDescripcion" rows="4" placeholder="Describe el problema con al menos 20 caracteres"></textarea>
                            <div class="d-flex justify-content-between"><div id="descripcionHint" class="field-hint"></div><small class="char-count" id="charCount">0 / 1000</small></div>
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

<!-- Toast container -->
<div class="toast-stack" id="toastStack"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($assetBase, ENT_QUOTES) ?>/public/js/app.js"></script>
</body>
</html>
