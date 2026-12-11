<?php
$apiKey = isset($config['api_key']) ? (string) $config['api_key'] : '';
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion de Tickets TI</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-light">
  <nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid px-4">
      <span class="navbar-brand mb-0 h1">Mesa de Ayuda TI</span>
      <button class="btn btn-primary btn-sm" id="btn-open-create" type="button" data-bs-toggle="modal" data-bs-target="#modalCrear">Nuevo ticket</button>
    </div>
  </nav>

  <main class="container-fluid px-4 pb-4">
    <div id="alerts" class="mb-3"></div>

    <section class="mb-4">
      <div class="row g-3" id="dashboard-cards">
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card shadow-sm h-100 border-0"><div class="card-body"><div class="text-muted small">Abiertos</div><div class="fs-3 fw-bold text-warning" id="card-abiertos">-</div></div></div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card shadow-sm h-100 border-0"><div class="card-body"><div class="text-muted small">En curso</div><div class="fs-3 fw-bold text-primary" id="card-en-curso">-</div></div></div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card shadow-sm h-100 border-0"><div class="card-body"><div class="text-muted small">Cerrados</div><div class="fs-3 fw-bold text-success" id="card-cerrados">-</div></div></div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
          <div class="card shadow-sm h-100 border-0"><div class="card-body"><div class="text-muted small">Vencidos</div><div class="fs-3 fw-bold text-danger" id="card-vencidos">-</div></div></div>
        </div>
        <div class="col-12 col-md-8 col-xl-4">
          <div class="card shadow-sm h-100 border-0">
            <div class="card-body">
              <div class="text-muted small mb-2">Carga activa por tecnico</div>
              <div id="card-carga-tecnicos" class="d-flex flex-wrap gap-2 small text-muted">Cargando...</div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="card shadow-sm border-0">
      <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <strong>Tickets</strong>
          <button class="btn btn-sm btn-outline-secondary" id="btn-refrescar" type="button">Refrescar</button>
        </div>
        <form id="filtros-form" class="row g-2">
          <div class="col-12 col-md-4">
            <input class="form-control form-control-sm" id="f-q" name="q" placeholder="Buscar por numero o usuario" maxlength="100">
          </div>
          <div class="col-6 col-md-2">
            <select class="form-select form-select-sm" id="f-estado" name="estado">
              <option value="">Todos los estados</option>
              <option value="ABIERTO">ABIERTO</option>
              <option value="EN CURSO">EN CURSO</option>
              <option value="CERRADO">CERRADO</option>
            </select>
          </div>
          <div class="col-6 col-md-2">
            <select class="form-select form-select-sm" id="f-prioridad" name="prioridad">
              <option value="">Todas las prioridades</option>
              <option value="Alta">Alta</option>
              <option value="Media">Media</option>
              <option value="Baja">Baja</option>
            </select>
          </div>
          <div class="col-8 col-md-3">
            <select class="form-select form-select-sm" id="f-tecnico" name="tecnico">
              <option value="">Todos los tecnicos</option>
            </select>
          </div>
          <div class="col-4 col-md-1 d-grid">
            <button class="btn btn-sm btn-secondary" type="submit">Filtrar</button>
          </div>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Numero</th>
              <th>Solicitante</th>
              <th>Estado</th>
              <th>Prioridad</th>
              <th>Tecnico</th>
              <th>SLA</th>
              <th>Fecha limite</th>
            </tr>
          </thead>
          <tbody id="tickets-tbody">
            <tr><td colspan="7" class="text-center text-muted py-4">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
      <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted" id="tickets-meta">0 tickets</small>
        <div class="btn-group btn-group-sm">
          <button class="btn btn-outline-secondary" id="btn-prev" type="button">Anterior</button>
          <button class="btn btn-outline-secondary" id="btn-next" type="button">Siguiente</button>
        </div>
      </div>
    </section>
  </main>

  <!-- Modal Crear -->
  <div class="modal fade" id="modalCrear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Registrar ticket</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <form id="ticket-form" novalidate>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label" for="usuario_codigo">Codigo de usuario *</label>
                <input class="form-control" id="usuario_codigo" name="usuario_codigo" maxlength="20" autocomplete="off" required>
                <div class="form-text" id="usuario-info">Escribe el codigo y sal del campo para validar.</div>
              </div>
              <div class="col-md-8">
                <label class="form-label">Datos del solicitante</label>
                <div id="usuario-detalle" class="form-control bg-light text-muted">Sin validar</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="categoria_id">Categoria *</label>
                <select class="form-select" id="categoria_id" name="categoria_id" required></select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="tecnico_id">Tecnico asignado *</label>
                <select class="form-select" id="tecnico_id" name="tecnico_id" required></select>
                <div class="form-text">Se preselecciona el tecnico activo con menor carga. Maximo 5 activos.</div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="prioridad">Prioridad *</label>
                <select class="form-select" id="prioridad" name="prioridad" required>
                  <option value="">Selecciona...</option>
                  <option value="Alta">Alta (SLA 4h)</option>
                  <option value="Media">Media (SLA 24h)</option>
                  <option value="Baja">Baja (SLA 72h)</option>
                </select>
              </div>
              <div class="col-md-8">
                <label class="form-label" for="descripcion">Descripcion *</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="4" minlength="20" maxlength="1000" required></textarea>
                <div class="d-flex justify-content-between">
                  <div class="form-text">Minimo 20, maximo 1000 caracteres.</div>
                  <div class="form-text" id="desc-count">0/1000</div>
                </div>
              </div>
            </div>
            <div id="form-error" class="text-danger small mt-3"></div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" id="btn-reset-form">Limpiar</button>
          <button type="submit" form="ticket-form" class="btn btn-primary" id="btn-submit-ticket">Crear ticket</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Detalle -->
  <div class="modal fade" id="modalDetalle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <h5 class="modal-title mb-0">Detalle de ticket <span id="detalle-numero" class="text-primary"></span></h5>
            <small class="text-muted" id="detalle-subtitulo"></small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" id="detalle-panel">
          <p class="text-muted mb-0">Cargando...</p>
        </div>
      </div>
    </div>
  </div>

  <script>
    window.APP_CONFIG = { apiKey: <?php echo json_encode($apiKey, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> };
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="js/app.js"></script>
</body>
</html>