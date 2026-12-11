const API_BASE = (() => {
  const base = window.location.pathname.replace(/\/$/, "");
  return base.endsWith("/public") ? base.replace(/\/public$/, "") : base;
})();

const state = {
  page: 1,
  perPage: 10,
  total: 0,
  filters: { q: "", estado: "", prioridad: "", tecnico: "" },
  tecnicos: [],
  categorias: [],
  tickets: [],
  selectedNumero: null,
  usuario: { codigo: "", valido: false, data: null }
};

function esc(value) {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

function qs(id) { return document.getElementById(id); }

function showAlert(type, message) {
  const box = qs("alerts");
  const wrap = document.createElement("div");
  wrap.className = `alert alert-${type} alert-dismissible fade show`;
  wrap.innerHTML = `<span>${esc(message)}</span><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>`;
  box.appendChild(wrap);
  setTimeout(() => { if (wrap.isConnected) wrap.remove(); }, 4500);
}

async function apiFetch(path, options = {}) {
  const apiKey = (window.APP_CONFIG && window.APP_CONFIG.apiKey) || "";
  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers: {
      "Content-Type": "application/json",
      "X-API-Key": apiKey,
      ...(options.headers || {})
    }
  });
  const data = await response.json().catch(() => null);
  if (!response.ok) {
    const err = data && data.error ? data.error : null;
    const message = err && err.message ? err.message : "Error de API";
    const fields = err && err.fields && typeof err.fields === "object" ? Object.values(err.fields) : [];
    const detail = fields.length ? ` (${fields.join(" ")})` : "";
    const error = new Error(message + detail);
    error.payload = data;
    error.status = response.status;
    throw error;
  }
  return data;
}

function badgeEstado(estado) {
  const map = { "ABIERTO": "warning", "EN CURSO": "primary", "CERRADO": "success" };
  const cls = map[estado] || "secondary";
  return `<span class="badge text-bg-${cls}">${esc(estado)}</span>`;
}

function badgePrioridad(prioridad) {
  const map = { "Alta": "danger", "Media": "warning", "Baja": "secondary" };
  const cls = map[prioridad] || "secondary";
  return `<span class="badge text-bg-${cls}">${esc(prioridad)}</span>`;
}

function badgeSla(sla) {
  if (!sla) return '<span class="text-muted small">-</span>';
  if (sla === "Vencido") return '<span class="badge badge-sla-vencido">Vencido</span>';
  if (sla === "Por vencer") return '<span class="badge badge-sla-por-vencer">Por vencer</span>';
  if (sla === "A tiempo") return '<span class="badge badge-sla-a-tiempo">A tiempo</span>';
  return `<span class="badge text-bg-secondary">${esc(sla)}</span>`;
}

function fmtDate(value) {
  if (!value) return "-";
  return String(value);
}

function setSelectOptions(select, items, placeholder, getValue, getLabel, getDisabled) {
  const prev = select.value;
  select.innerHTML = "";
  const first = document.createElement("option");
  first.value = "";
  first.textContent = placeholder;
  select.appendChild(first);
  for (const item of items) {
    const opt = document.createElement("option");
    opt.value = String(getValue(item));
    opt.textContent = getLabel(item);
    if (getDisabled && getDisabled(item)) opt.disabled = true;
    select.appendChild(opt);
  }
  if ([...select.options].some((o) => o.value === prev && !o.disabled)) {
    select.value = prev;
  }
}function setUsuarioEstado({ codigo = "", valido = false, data = null, message = "", type = "muted" }) {
  state.usuario = { codigo, valido, data };
  const info = qs("usuario-info");
  const detalle = qs("usuario-detalle");
  info.textContent = message;
  info.className = `form-text text-${type}`;
  if (valido && data) {
    detalle.textContent = `${data.nombre_completo} | ${data.cargo} | ${data.area}`;
    detalle.className = "form-control bg-light";
  } else {
    detalle.textContent = "Sin validar";
    detalle.className = "form-control bg-light text-muted";
  }
}

async function loadCatalogos() {
  const [catsRes, techRes] = await Promise.all([
    apiFetch("/api/categorias"),
    apiFetch("/api/tecnicos")
  ]);
  state.categorias = catsRes.data || [];
  state.tecnicos = techRes.data || [];
  renderTecnicosSelects();
  renderCategoriasSelect();
}

function renderCategoriasSelect() {
  setSelectOptions(qs("categoria_id"), state.categorias, "Selecciona una categoria...", (c) => c.id, (c) => c.nombres);
}

function tecnicoLabel(t) {
  const carga = Number(t.tickets_activos || 0);
  return `${t.nombre_completo} (${carga}/5 activos)`;
}

function renderTecnicosSelects() {
  const tecnicos = [...state.tecnicos].sort((a, b) => {
    const da = Number(a.tickets_activos || 0) - Number(b.tickets_activos || 0);
    if (da !== 0) return da;
    return String(a.nombre_completo).localeCompare(String(b.nombre_completo));
  });
  setSelectOptions(
    qs("tecnico_id"),
    tecnicos,
    "Selecciona un tecnico...",
    (t) => t.id,
    (t) => tecnicoLabel(t),
    (t) => Number(t.tickets_activos || 0) >= 5
  );
  // filtro (sin deshabilitar)
  setSelectOptions(qs("f-tecnico"), tecnicos, "Todos los tecnicos", (t) => t.id, (t) => t.nombre_completo);
  // preseleccionar menor carga disponible
  const current = qs("tecnico_id").value;
  const currentOk = tecnicos.some((t) => String(t.id) === current && Number(t.tickets_activos || 0) < 5);
  if (!currentOk) {
    const disponible = tecnicos.find((t) => Number(t.tickets_activos || 0) < 5);
    qs("tecnico_id").value = disponible ? String(disponible.id) : "";
  }
}

function renderDashboardCarga() {
  const box = qs("card-carga-tecnicos");
  if (!state.tecnicos.length) {
    box.innerHTML = '<span class="text-muted">Sin tecnicos activos</span>';
    return;
  }
  box.innerHTML = state.tecnicos.map((t) => {
    const carga = Number(t.tickets_activos || 0);
    const cls = carga >= 5 ? "danger" : (carga >= 4 ? "warning text-dark" : "success");
    return `<span class="badge text-bg-${cls}">${esc(t.nombre_completo)}: ${carga}/5</span>`;
  }).join("");
}

async function fetchAllTicketsByEstado(estado) {
  let page = 1;
  let total = 0;
  const items = [];
  while (true) {
    const res = await apiFetch(`/api/tickets?estado=${encodeURIComponent(estado)}&page=${page}&per_page=50`);
    const data = res.data || [];
    const meta = res.meta || { total: 0, page: 1, per_page: 50 };
    total = Number(meta.total || 0);
    items.push(...data);
    if (items.length >= total || data.length === 0) break;
    page += 1;
    if (page > 20) break;
  }
  return { total, items };
}

async function loadDashboard() {
  try {
    const [abiertos, enCurso, cerrados, tecnicosRes] = await Promise.all([
      apiFetch("/api/tickets?estado=ABIERTO&per_page=1&page=1"),
      apiFetch("/api/tickets?estado=EN%20CURSO&per_page=1&page=1"),
      apiFetch("/api/tickets?estado=CERRADO&per_page=1&page=1"),
      apiFetch("/api/tecnicos")
    ]);
    state.tecnicos = tecnicosRes.data || [];
    renderTecnicosSelects();
    renderDashboardCarga();

    qs("card-abiertos").textContent = String(abiertos.meta?.total ?? 0);
    qs("card-en-curso").textContent = String(enCurso.meta?.total ?? 0);
    qs("card-cerrados").textContent = String(cerrados.meta?.total ?? 0);

    // vencidos: contar sobre tickets no cerrados
    const [abiertosAll, enCursoAll] = await Promise.all([
      fetchAllTicketsByEstado("ABIERTO"),
      fetchAllTicketsByEstado("EN CURSO")
    ]);
    const vencidos = [...abiertosAll.items, ...enCursoAll.items].filter((t) => t.sla === "Vencido").length;
    qs("card-vencidos").textContent = String(vencidos);
  } catch (e) {
    // no bloquear la pantalla por dashboard
    qs("card-carga-tecnicos").innerHTML = '<span class="text-danger">No se pudo cargar</span>';
  }
}async function loadTickets() {
  const params = new URLSearchParams();
  params.set("page", String(state.page));
  params.set("per_page", String(state.perPage));
  if (state.filters.q) params.set("q", state.filters.q);
  if (state.filters.estado) params.set("estado", state.filters.estado);
  if (state.filters.prioridad) params.set("prioridad", state.filters.prioridad);
  if (state.filters.tecnico) params.set("tecnico", state.filters.tecnico);

  const res = await apiFetch(`/api/tickets?${params.toString()}`);
  state.tickets = res.data || [];
  const meta = res.meta || { page: 1, per_page: 10, total: 0 };
  state.page = Number(meta.page || 1);
  state.perPage = Number(meta.per_page || 10);
  state.total = Number(meta.total || 0);
  renderTickets();
}

function renderTickets() {
  const tbody = qs("tickets-tbody");
  if (!state.tickets.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Sin tickets</td></tr>';
  } else {
    tbody.innerHTML = state.tickets.map((t) => `
      <tr class="clickable-row" data-numero="${esc(t.numero)}">
        <td><div class="fw-semibold">${esc(t.numero)}</div><div class="small text-muted">${esc(fmtDate(t.fecha_creacion))}</div></td>
        <td><div>${esc(t.usuario?.nombre_completo || "")}</div><div class="small text-muted">${esc(t.usuario?.codigo || "")}</div></td>
        <td>${badgeEstado(t.estado)}</td>
        <td>${badgePrioridad(t.prioridad)}</td>
        <td class="small">${esc(t.tecnico?.nombre_completo || "")}</td>
        <td>${badgeSla(t.sla)}</td>
        <td class="small">${esc(fmtDate(t.fecha_limite))}</td>
      </tr>
    `).join("");
  }

  const totalPages = Math.max(1, Math.ceil(state.total / state.perPage));
  qs("tickets-meta").textContent = `${state.total} tickets - pagina ${state.page} de ${totalPages}`;
  qs("btn-prev").disabled = state.page <= 1;
  qs("btn-next").disabled = state.page >= totalPages;
}

async function buscarUsuarioPorCodigo() {
  const codigo = qs("usuario_codigo").value.trim();
  if (!codigo) {
    setUsuarioEstado({ message: "El codigo es obligatorio.", type: "danger" });
    return false;
  }
  if (!/^[A-Za-z0-9_-]+$/.test(codigo)) {
    setUsuarioEstado({ codigo, message: "Formato de codigo invalido.", type: "danger" });
    return false;
  }
  try {
    const res = await apiFetch(`/api/usuarios/${encodeURIComponent(codigo)}`);
    const u = res.data;
    if (!u.activo) {
      setUsuarioEstado({ codigo, valido: false, data: u, message: "El usuario existe pero esta inactivo. No puede registrar tickets.", type: "danger" });
      return false;
    }
    setUsuarioEstado({ codigo, valido: true, data: u, message: "Usuario valido.", type: "success" });
    return true;
  } catch (e) {
    setUsuarioEstado({ codigo, message: e.message || "Usuario no encontrado.", type: "danger" });
    return false;
  }
}

function validarFormulario() {
  const codigo = qs("usuario_codigo").value.trim();
  const categoria = qs("categoria_id").value;
  const tecnico = qs("tecnico_id").value;
  const prioridad = qs("prioridad").value;
  const descripcion = qs("descripcion").value.trim();
  const errores = [];

  if (!codigo) errores.push("El codigo de usuario es obligatorio.");
  if (!state.usuario.valido || state.usuario.codigo !== codigo) errores.push("Debes validar un usuario activo antes de registrar.");
  if (!categoria) errores.push("Selecciona una categoria.");
  if (!tecnico) errores.push("Selecciona un tecnico.");
  else {
    const t = state.tecnicos.find((x) => String(x.id) === String(tecnico));
    if (t && Number(t.tickets_activos || 0) >= 5) errores.push("El tecnico seleccionado ya tiene 5 tickets activos.");
  }
  if (!prioridad) errores.push("Selecciona una prioridad.");
  if (descripcion.length < 20 || descripcion.length > 1000) errores.push("La descripcion debe tener entre 20 y 1000 caracteres.");

  qs("form-error").textContent = errores.join(" ");
  return errores.length === 0;
}

async function crearTicket(event) {
  event.preventDefault();
  const okUser = await buscarUsuarioPorCodigo();
  if (!okUser) { validarFormulario(); return; }
  if (!validarFormulario()) return;

  const btn = qs("btn-submit-ticket");
  btn.disabled = true;
  try {
    const payload = {
      usuario_codigo: qs("usuario_codigo").value.trim(),
      categoria_id: Number(qs("categoria_id").value),
      tecnico_id: Number(qs("tecnico_id").value),
      prioridad: qs("prioridad").value,
      descripcion: qs("descripcion").value.trim()
    };
    const res = await apiFetch("/api/tickets", { method: "POST", body: JSON.stringify(payload) });
    showAlert("success", `Ticket creado: ${res.data.numero}`);
    bootstrap.Modal.getInstance(qs("modalCrear"))?.hide();
    resetForm();
    state.page = 1;
    await refreshAll();
    await verDetalle(res.data.numero);
  } catch (e) {
    qs("form-error").textContent = e.message;
    showAlert("danger", e.message);
  } finally {
    btn.disabled = false;
  }
}

function resetForm() {
  qs("ticket-form").reset();
  qs("form-error").textContent = "";
  qs("desc-count").textContent = "0/1000";
  setUsuarioEstado({ message: "Escribe el codigo y sal del campo para validar.", type: "muted" });
  renderTecnicosSelects();
}async function verDetalle(numero) {
  try {
    const res = await apiFetch(`/api/tickets/${encodeURIComponent(numero)}`);
    renderDetalle(res.data);
    const modal = bootstrap.Modal.getOrCreateInstance(qs("modalDetalle"));
    modal.show();
  } catch (e) {
    showAlert("danger", e.message);
  }
}

function renderHistorial(historial) {
  if (!historial || historial.length === 0) {
    return '<p class="text-muted mb-0">Sin eventos registrados.</p>';
  }
  return `<div class="historial-list">${historial.map((h) => {
    let detalle = "";
    if (h.tipo_evento === "CREACION") {
      detalle = `Ticket creado en estado <strong>${esc(h.estado_nuevo || "")}</strong>`;
      if (h.tecnico_nuevo) detalle += ` y asignado a <strong>${esc(h.tecnico_nuevo.nombre_completo || "")}</strong>`;
    } else if (h.tipo_evento === "CAMBIO_ESTADO") {
      detalle = `Cambio de estado: <strong>${esc(h.estado_anterior || "-")}</strong> &rarr; <strong>${esc(h.estado_nuevo || "-")}</strong>`;
    } else if (h.tipo_evento === "REASIGNACION") {
      const ant = h.tecnico_anterior ? h.tecnico_anterior.nombre_completo : "-";
      const nue = h.tecnico_nuevo ? h.tecnico_nuevo.nombre_completo : "-";
      detalle = `Reasignacion: <strong>${esc(ant)}</strong> &rarr; <strong>${esc(nue)}</strong>`;
    } else {
      detalle = esc(h.tipo_evento);
    }
    const obs = h.observacion ? `<div class="small mt-1"><span class="text-muted">Observacion/solucion:</span> ${esc(h.observacion)}</div>` : "";
    return `
      <div class="historial-item">
        <div class="small text-muted">${esc(fmtDate(h.fecha_evento))}</div>
        <div>${detalle}</div>
        ${obs}
      </div>`;
  }).join("")}</div>`;
}

function renderDetalle(t) {
  state.selectedNumero = t.numero;
  qs("detalle-numero").textContent = t.numero;
  qs("detalle-subtitulo").textContent = `Creado: ${fmtDate(t.fecha_creacion)} | Limite SLA: ${fmtDate(t.fecha_limite)}`;

  const puedeCambiarEstado = t.estado !== "CERRADO";
  const puedeReasignar = t.estado !== "CERRADO";
  const siguienteEstados = t.estado === "ABIERTO" ? ["EN CURSO"] : (t.estado === "EN CURSO" ? ["CERRADO"] : []);
  const opcionesEstado = siguienteEstados.map((e) => `<option value="${e}">${e}</option>`).join("");

  const tecnicosDisponibles = state.tecnicos.filter((tec) => Number(tec.id) !== Number(t.tecnico.id));
  const opcionesTecnico = tecnicosDisponibles.map((tec) => {
    const carga = Number(tec.tickets_activos || 0);
    const disabled = carga >= 5 ? " disabled" : "";
    return `<option value="${tec.id}"${disabled}>${esc(tec.nombre_completo)} (${carga}/5 activos)${carga >= 5 ? " - Tope" : ""}</option>`;
  }).join("");

  qs("detalle-panel").innerHTML = `
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="d-flex flex-wrap gap-2 mb-3">
          ${badgeEstado(t.estado)}
          ${badgePrioridad(t.prioridad)}
          ${badgeSla(t.sla)}
        </div>

        <div class="row g-2 mb-3 small">
          <div class="col-md-6"><div class="text-muted">Solicitante</div><div class="fw-semibold">${esc(t.usuario.nombre_completo)}</div><div>${esc(t.usuario.codigo)} | ${esc(t.usuario.cargo)} | ${esc(t.usuario.area)}</div></div>
          <div class="col-md-3"><div class="text-muted">Categoria</div><div class="fw-semibold">${esc(t.categoria.nombre)}</div></div>
          <div class="col-md-3"><div class="text-muted">Tecnico</div><div class="fw-semibold">${esc(t.tecnico.nombre_completo)}</div><div>${esc(t.tecnico.especialidad || "-")}</div></div>
          <div class="col-md-4"><div class="text-muted">Fecha creacion</div><div>${esc(fmtDate(t.fecha_creacion))}</div></div>
          <div class="col-md-4"><div class="text-muted">Fecha limite SLA</div><div>${esc(fmtDate(t.fecha_limite))}</div></div>
          <div class="col-md-4"><div class="text-muted">Fecha cierre</div><div>${esc(fmtDate(t.fecha_cierre))}</div></div>
        </div>

        <div class="mb-3">
          <div class="fw-semibold mb-1">Descripcion</div>
          <pre class="bg-light border rounded p-3 small">${esc(t.descripcion)}</pre>
        </div>
        ${t.solucion ? `<div class="mb-3"><div class="fw-semibold mb-1">Solucion</div><pre class="bg-light border rounded p-3 small">${esc(t.solucion)}</pre></div>` : ""}

        <div class="border rounded p-3 mb-3">
          <div class="fw-semibold mb-2">Cambiar estado</div>
          ${puedeCambiarEstado ? `
            <form id="form-estado">
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label form-label-sm" for="estado-nuevo">Nuevo estado</label>
                  <select class="form-select form-select-sm" id="estado-nuevo" required>
                    <option value="">Selecciona...</option>
                    ${opcionesEstado}
                  </select>
                </div>
                <div class="col-md-8">
                  <label class="form-label form-label-sm" for="estado-observacion">Observacion / solucion <span id="obs-required" class="text-danger d-none">*</span></label>
                  <textarea class="form-control form-control-sm" id="estado-observacion" rows="3" maxlength="1000" placeholder="Describe la accion o la solucion"></textarea>
                </div>
                <div class="col-12">
                  <button class="btn btn-sm btn-primary" type="submit">Actualizar estado</button>
                  <span class="small text-muted ms-2">Flujo permitido: ABIERTO &rarr; EN CURSO &rarr; CERRADO</span>
                </div>
              </div>
            </form>` : `<div class="text-muted small">El ticket esta cerrado. No se permiten mas cambios de estado.</div>`}
        </div>

        <div class="border rounded p-3">
          <div class="fw-semibold mb-2">Reasignar tecnico</div>
          ${puedeReasignar ? `
            <form id="form-reasignar">
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label form-label-sm" for="tecnico-nuevo">Nuevo tecnico</label>
                  <select class="form-select form-select-sm" id="tecnico-nuevo" required>
                    <option value="">Selecciona...</option>
                    ${opcionesTecnico}
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label form-label-sm" for="tecnico-observacion">Observacion (opcional)</label>
                  <input class="form-control form-control-sm" id="tecnico-observacion" maxlength="1000" placeholder="Motivo de reasignacion">
                </div>
                <div class="col-12">
                  <button class="btn btn-sm btn-outline-primary" type="submit">Reasignar</button>
                </div>
              </div>
            </form>` : `<div class="text-muted small">El ticket esta cerrado. No se puede reasignar.</div>`}
        </div>
      </div>

      <div class="col-lg-5">
        <div class="fw-semibold mb-3">Historial</div>
        ${renderHistorial(t.historial)}
      </div>
    </div>
  `;

  const formEstado = qs("form-estado");
  if (formEstado) {
    const selectEstado = qs("estado-nuevo");
    const obs = qs("estado-observacion");
    const obsReq = qs("obs-required");
    const syncReq = () => {
      const cierre = selectEstado.value === "CERRADO";
      obs.required = cierre;
      obsReq.classList.toggle("d-none", !cierre);
      obs.placeholder = cierre ? "Obligatoria: describe la solucion aplicada" : "Describe la accion o la solucion";
    };
    selectEstado.addEventListener("change", syncReq);
    syncReq();
    formEstado.addEventListener("submit", async (e) => {
      e.preventDefault();
      await cambiarEstado(t.numero);
    });
  }

  const formReasignar = qs("form-reasignar");
  if (formReasignar) {
    formReasignar.addEventListener("submit", async (e) => {
      e.preventDefault();
      await reasignarTecnico(t.numero);
    });
  }
}async function cambiarEstado(numero) {
  const estado = qs("estado-nuevo").value;
  const observacion = qs("estado-observacion").value.trim();
  if (!estado) {
    showAlert("warning", "Selecciona el nuevo estado.");
    return;
  }
  if (estado === "CERRADO" && !observacion) {
    showAlert("warning", "La observacion/solucion es obligatoria para cerrar el ticket.");
    qs("estado-observacion").focus();
    return;
  }
  try {
    await apiFetch(`/api/tickets/${encodeURIComponent(numero)}/estado`, {
      method: "PATCH",
      body: JSON.stringify({ estado, observacion })
    });
    showAlert("success", "Estado actualizado.");
    await refreshAll();
    await verDetalle(numero);
  } catch (e) {
    showAlert("danger", e.message);
  }
}

async function reasignarTecnico(numero) {
  const tecnicoId = Number(qs("tecnico-nuevo").value);
  const observacion = qs("tecnico-observacion").value.trim();
  if (!tecnicoId) {
    showAlert("warning", "Selecciona un tecnico.");
    return;
  }
  try {
    await apiFetch(`/api/tickets/${encodeURIComponent(numero)}/tecnico`, {
      method: "PATCH",
      body: JSON.stringify({ tecnico_id: tecnicoId, observacion })
    });
    showAlert("success", "Tecnico reasignado.");
    await refreshAll();
    await verDetalle(numero);
  } catch (e) {
    showAlert("danger", e.message);
  }
}

async function refreshAll() {
  await Promise.all([loadDashboard(), loadTickets()]);
}

function bindEvents() {
  qs("btn-refrescar").addEventListener("click", async () => {
    try { await refreshAll(); showAlert("success", "Datos actualizados."); } catch (e) { showAlert("danger", e.message); }
  });

  qs("filtros-form").addEventListener("submit", async (e) => {
    e.preventDefault();
    state.filters.q = qs("f-q").value.trim();
    state.filters.estado = qs("f-estado").value;
    state.filters.prioridad = qs("f-prioridad").value;
    state.filters.tecnico = qs("f-tecnico").value;
    state.page = 1;
    try { await loadTickets(); } catch (err) { showAlert("danger", err.message); }
  });

  qs("btn-prev").addEventListener("click", async () => {
    if (state.page <= 1) return;
    state.page -= 1;
    try { await loadTickets(); } catch (e) { showAlert("danger", e.message); }
  });

  qs("btn-next").addEventListener("click", async () => {
    const totalPages = Math.max(1, Math.ceil(state.total / state.perPage));
    if (state.page >= totalPages) return;
    state.page += 1;
    try { await loadTickets(); } catch (e) { showAlert("danger", e.message); }
  });

  qs("tickets-tbody").addEventListener("click", async (e) => {
    const row = e.target.closest("tr[data-numero]");
    if (!row) return;
    await verDetalle(row.getAttribute("data-numero"));
  });

  // Registro
  const codigoInput = qs("usuario_codigo");
  codigoInput.addEventListener("blur", () => { if (codigoInput.value.trim()) buscarUsuarioPorCodigo(); });
  codigoInput.addEventListener("input", () => {
    if (state.usuario.codigo && codigoInput.value.trim() !== state.usuario.codigo) {
      setUsuarioEstado({ message: "Codigo modificado. Debes validarlo nuevamente.", type: "warning" });
    }
  });

  qs("descripcion").addEventListener("input", () => {
    const len = qs("descripcion").value.length;
    qs("desc-count").textContent = `${len}/1000`;
  });

  qs("ticket-form").addEventListener("submit", crearTicket);
  qs("btn-reset-form").addEventListener("click", resetForm);

  qs("modalCrear").addEventListener("show.bs.modal", async () => {
    try {
      await loadCatalogos();
      renderTecnicosSelects();
      if (!state.usuario.valido) setUsuarioEstado({ message: "Escribe el codigo y sal del campo para validar.", type: "muted" });
    } catch (e) {
      showAlert("danger", e.message);
    }
  });
}

async function init() {
  bindEvents();
  setUsuarioEstado({ message: "Escribe el codigo y sal del campo para validar.", type: "muted" });
  try {
    await loadCatalogos();
    await refreshAll();
  } catch (e) {
    showAlert("danger", e.message);
    qs("tickets-tbody").innerHTML = '<tr><td colspan="7" class="text-center text-danger py-4">No se pudieron cargar los datos.</td></tr>';
  }
}

document.addEventListener("DOMContentLoaded", init);