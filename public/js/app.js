/* ============================================================
   Soporte TI — SPA (Fetch API). Toda la info viene de /api/*.
   ============================================================ */
(() => {
    'use strict';

    const API = (window.APP_CONFIG && window.APP_CONFIG.apiBase) || 'api/index.php';
    const KEY = (window.APP_CONFIG && window.APP_CONFIG.apiKey) || '';
    const state = {
        page: 1,
        perPage: 10,
        filtros: { estado: '', prioridad: '', tecnico: '', q: '' },
        tecnicos: [],
        categorias: [],
        currentTicket: null,
        modalNuevo: null,
        modalDetalle: null,
        modalReasignar: null,
    };

    const $ = (id) => document.getElementById(id);
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);

    async function api(path, options = {}) {
        const opts = { ...options, headers: { 'X-API-Key': KEY, ...(options.headers || {}) } };
        if (opts.body && typeof opts.body !== 'string') {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(opts.body);
        }
        const res = await fetch(`${API}${path}`, opts);
        let data;
        try { data = await res.json(); } catch { data = { error: { message: 'Respuesta inválida del servidor.' } }; }
        if (!res.ok) {
            const err = new Error(data.error?.message || 'Error en la solicitud');
            err.code = data.error?.code;
            err.fields = data.error?.fields || {};
            err.status = res.status;
            throw err;
        }
        return data;
    }

    function toast(message, type = '') {
        const el = document.createElement('div');
        el.className = `toast-custom ${type}`;
        el.innerHTML = `<i class="bi ${type === 'error' ? 'bi-exclamation-octagon' : type === 'success' ? 'bi-check-circle' : 'bi-info-circle'}"></i><span>${esc(message)}</span>`;
        $('toastStack').appendChild(el);
        setTimeout(() => el.remove(), 3800);
    }

    const badgeEstado = (e) => {
        const cls = e === 'ABIERTO' ? 'st-abierto' : e === 'EN CURSO' ? 'st-curso' : 'st-cerrado';
        const label = e === 'EN CURSO' ? 'EN CURSO' : e;
        return `<span class="badge-status ${cls}">${esc(label)}</span>`;
    };
    const badgePrioridad = (p) => {
        const cls = p === 'Alta' ? 'p-alta' : p === 'Media' ? 'p-media' : 'p-baja';
        return `<span class="badge-prio ${cls}">${esc(p)}</span>`;
    };
    const badgeSla = (s) => {
        if (!s) return '';
        const map = {
            'VENCIDO': ['sla-bad', 'bi-exclamation-triangle-fill', 'VENCIDO'],
            'POR VENCER': ['sla-warn', 'bi-clock-history', 'POR VENCER'],
            'EN PLAZO': ['sla-ok', 'bi-check2-circle', 'EN PLAZO'],
            'CERRADO': ['sla-done', 'bi-check-circle', 'CERRADO'],
        };
        const [cls, icon, label] = map[s.indicador] || map['EN PLAZO'];
        return `<span class="badge-sla ${cls}"><i class="bi ${icon}"></i>${label}</span>`;
    };

    /* ---------- Navegacion ---------- */
    function setView(view) {
        document.querySelectorAll('.view').forEach((v) => v.classList.add('d-none'));
        const target = $(`view-${view}`);
        if (target) target.classList.remove('d-none');
        document.querySelectorAll('.sidebar-nav .nav-link').forEach((a) => a.classList.remove('active'));
        const link = document.querySelector(`.sidebar-nav .nav-link[data-view="${view}"]`);
        if (link) link.classList.add('active');
        const titles = {
            dashboard: ['Panel de control', 'Dashboard'],
            tickets: ['Gestión', 'Tickets'],
            tecnicos: ['Gestión', 'Técnicos'],
            categorias: ['Gestión', 'Categorías'],
            acerca: ['Sistema', 'Acerca de'],
        };
        const [k, t] = titles[view] || titles.dashboard;
        $('pageKicker').textContent = k;
        $('pageTitle').textContent = t;
        $('sidebar').classList.remove('open');
        if (view === 'tickets') cargarTickets();
        if (view === 'tecnicos') renderTeamCards();
        if (view === 'categorias') renderCategoryCards();
    }

    document.querySelectorAll('[data-view]').forEach((el) => el.addEventListener('click', (e) => {
        e.preventDefault();
        setView(el.dataset.view);
    }));

    $('sidebarToggle').addEventListener('click', () => $('sidebar').classList.toggle('open'));
    $('btnRefresh').addEventListener('click', async () => {
        await Promise.all([cargarResumen(), cargarRecientes(), cargarTickets(), cargarTecnicos()]);
        toast('Datos actualizados', 'success');
    });

    /* ---------- Catalogos ---------- */
    async function cargarTecnicos() {
        try {
            const res = await api('/tecnicos');
            state.tecnicos = res.data || [];
            const sel = $('filterTecnico');
            sel.innerHTML = '<option value="">Todos</option>' + state.tecnicos
                .map((t) => `<option value="${t.id}">${esc(t.nombres)} ${esc(t.apellidos)}</option>`).join('');
            renderTeamLoad();
        } catch (e) { toast(e.message, 'error'); }
    }

    async function cargarCategorias() {
        try {
            const res = await api('/categorias');
            state.categorias = res.data || [];
        } catch (e) { toast(e.message, 'error'); }
    }

    /* ---------- Dashboard ---------- */
    async function cargarResumen() {
        try {
            const r = await api('/resumen');
            const p = r.por_estado || {};
            $('statsGrid').innerHTML = [
                statCard('bi-collection-fill', r.total, 'Total tickets', 'blue'),
                statCard('bi-hourglass-split', p.ABIERTO || 0, 'Abiertos', 'navy'),
                statCard('bi-gear-wide-connected', p['EN CURSO'] || 0, 'En curso', 'amber'),
                statCard('bi-check2-square', p.CERRADO || 0, 'Cerrados', 'green'),
                statCard('bi-exclamation-triangle-fill', r.vencidos, 'Vencidos', 'red'),
            ].join('');
        } catch (e) { toast(e.message, 'error'); }
    }

    function statCard(icon, value, label, tone) {
        return `<div class="stat-card stat-tone-${tone}">
            <div class="stat-icon"><i class="bi ${icon}"></i></div>
            <div class="stat-body"><div class="stat-value">${value}</div><div class="stat-label">${label}</div></div>
        </div>`;
    }

    function renderTeamLoad() {
        const el = $('teamLoad');
        if (!state.tecnicos.length) { el.innerHTML = '<p class="text-muted">Sin datos</p>'; return; }
        el.innerHTML = state.tecnicos.map((t) => {
            const pct = Math.min(100, (t.carga / 5) * 100);
            const color = t.carga >= 5 ? 'var(--red)' : t.carga >= 3 ? 'var(--amber)' : 'var(--green)';
            return `<div class="load-item">
                <div class="load-head"><span class="load-name">${esc(t.nombres)} ${esc(t.apellidos)}</span>
                <span class="load-count">${t.carga} / 5</span></div>
                <div class="progress"><div class="progress-bar" style="width:${pct}%;background:${color}"></div></div>
            </div>`;
        }).join('');
    }

    function renderTeamCards() {
        $('teamCards').innerHTML = state.tecnicos.map((t) => {
            const pct = Math.min(100, (t.carga / 5) * 100);
            const color = t.carga >= 5 ? 'var(--red)' : t.carga >= 3 ? 'var(--amber)' : 'var(--green)';
            return `<div class="mini-card">
                <div class="mini-card-head">
                    <div class="mini-avatar">${esc(t.nombres[0])}${esc(t.apellidos[0])}</div>
                    <div><h6>${esc(t.nombres)} ${esc(t.apellidos)}</h6><small>${esc(t.especialidad || 'Soporte general')}</small></div>
                </div>
                <div class="load-head mt-3"><span class="load-count">Carga activa</span><span class="load-count">${t.carga}/5</span></div>
                <div class="progress"><div class="progress-bar" style="width:${pct}%;background:${color}"></div></div>
                <small class="text-muted d-block mt-2">Código ${esc(t.codigo)}</small>
            </div>`;
        }).join('');
    }

    function renderCategoryCards() {
        $('categoryCards').innerHTML = state.categorias.map((c) => `
            <div class="mini-card"><div class="mini-card-head">
                <div class="mini-avatar"><i class="bi bi-tag"></i></div>
                <div><h6>${esc(c.nombres)}</h6><small>ID ${c.id} · Activa</small></div>
            </div></div>`).join('');
    }

    async function cargarRecientes() {
        try {
            const r = await api('/tickets?per_page=6');
            $('recentTickets').innerHTML = (r.data || []).map((t) => `
                <div class="recent-row" data-numero="${esc(t.numero)}">
                    <div class="recent-main">
                        <div class="recent-num">${esc(t.numero)}</div>
                        <div class="recent-desc">${esc(t.descripcion)}</div>
                    </div>
                    ${badgeEstado(t.estado)}${badgeSla(t.sla)}
                </div>`).join('') || '<p class="text-muted">No hay tickets.</p>';
            document.querySelectorAll('.recent-row').forEach((row) => row.addEventListener('click', () => abrirDetalle(row.dataset.numero)));
        } catch (e) { toast(e.message, 'error'); }
    }

    /* ---------- Tabla ---------- */
    async function cargarTickets() {
        const q = new URLSearchParams({
            estado: state.filtros.estado, prioridad: state.filtros.prioridad,
            tecnico: state.filtros.tecnico, q: state.filtros.q,
            page: String(state.page), per_page: String(state.perPage),
        });
        try {
            const r = await api(`/tickets?${q}`);
            const rows = r.data || [];
            $('ticketsBody').innerHTML = rows.length ? rows.map((t) => `
                <tr data-numero="${esc(t.numero)}">
                    <td><span class="ticket-num">${esc(t.numero)}</span></td>
                    <td>${esc(t.usuario)}</td>
                    <td>${esc(t.categoria)}</td>
                    <td>${badgePrioridad(t.prioridad)}</td>
                    <td>${esc(t.tecnico)}</td>
                    <td>${badgeEstado(t.estado)}</td>
                    <td>${esc(t.fecha_creacion)}</td>
                    <td>${badgeSla(t.sla)}</td>
                </tr>`).join('') : '<tr><td colspan="8" class="text-center py-5 text-muted">No se encontraron tickets</td></tr>';
            document.querySelectorAll('#ticketsBody tr[data-numero]').forEach((tr) =>
                tr.addEventListener('click', () => abrirDetalle(tr.dataset.numero)));

            const m = r.meta || {};
            $('tableInfo').textContent = `Mostrando ${rows.length} de ${m.total || 0} tickets · Página ${m.page || 1}`;
            $('navTicketsCount').textContent = m.total || 0;
            renderPaginacion(m.page || 1, Math.ceil((m.total || 0) / (m.per_page || state.perPage)));
        } catch (e) { toast(e.message, 'error'); }
    }

    function renderPaginacion(page, pages) {
        const el = $('pagination');
        let html = `<button ${page <= 1 ? 'disabled' : ''} data-page="${page - 1}">‹</button>`;
        for (let i = 1; i <= pages; i++) {
            html += `<button class="${i === page ? 'active' : ''}" data-page="${i}">${i}</button>`;
        }
        html += `<button ${page >= pages ? 'disabled' : ''} data-page="${page + 1}">›</button>`;
        el.innerHTML = html;
        el.querySelectorAll('button[data-page]').forEach((b) => b.addEventListener('click', () => {
            state.page = Number(b.dataset.page);
            cargarTickets();
        }));
    }

    let debounce;
    ['filterEstado', 'filterPrioridad', 'filterTecnico'].forEach((id) =>
        $(id).addEventListener('change', () => {
            state.filtros[id.replace('filter', '').toLowerCase()] = $(id).value;
            state.page = 1; cargarTickets();
        }));
    $('filterQ').addEventListener('input', (e) => {
        clearTimeout(debounce);
        debounce = setTimeout(() => { state.filtros.q = e.target.value; state.page = 1; cargarTickets(); }, 300);
    });
    $('btnLimpiar').addEventListener('click', () => {
        ['filterEstado', 'filterPrioridad', 'filterTecnico', 'filterQ', 'globalSearch'].forEach((id) => { $(id).value = ''; });
        state.filtros = { estado: '', prioridad: '', tecnico: '', q: '' };
        state.page = 1; cargarTickets();
    });
    $('globalSearch').addEventListener('input', (e) => {
        clearTimeout(debounce);
        debounce = setTimeout(() => {
            $('filterQ').value = e.target.value;
            state.filtros.q = e.target.value; state.page = 1;
            if ($('view-tickets').classList.contains('d-none')) setView('tickets'); else cargarTickets();
        }, 300);
    });

    /* ---------- Registro ---------- */
    function abrirNuevo() {
        $('formNuevo').reset();
        $('usuarioHint').textContent = '';
        $('usuarioHint').className = 'field-hint';
        $('formError').classList.add('d-none');
        $('charCount').textContent = '0 / 1000';
        $('nuevoCategoria').innerHTML = '<option value="">Seleccionar</option>' + state.categorias
            .map((c) => `<option value="${c.id}">${esc(c.nombres)}</option>`).join('');
        actualizarOpcionesTecnico();
        state.modalNuevo.show();
    }

    function actualizarOpcionesTecnico() {
        const disp = state.tecnicos.filter((t) => t.carga < 5);
        const sugerido = disp.length ? disp[0] : null;
        $('nuevoTecnico').innerHTML = '<option value="">Seleccionar</option>' + state.tecnicos.map((t) => `
            <option value="${t.id}" ${t.carga >= 5 ? 'disabled' : ''}>
                ${esc(t.nombres)} ${esc(t.apellidos)} — ${t.carga}/5 ${t.carga >= 5 ? '(tope)' : ''}
            </option>`).join('');
        if (sugerido) {
            $('nuevoTecnico').value = String(sugerido.id);
            $('tecnicoHint').textContent = `Sugerido: ${sugerido.nombres} (menor carga: ${sugerido.carga}/5)`;
            $('tecnicoHint').className = 'field-hint ok';
        } else {
            $('tecnicoHint').textContent = 'Todos los técnicos están al tope de carga.';
            $('tecnicoHint').className = 'field-hint bad';
        }
    }

    $('navNuevo').addEventListener('click', (e) => { e.preventDefault(); abrirNuevo(); });
    $('btnNuevoTop').addEventListener('click', abrirNuevo);

    let userDebounce;
    $('nuevoCodigo').addEventListener('input', (e) => {
        clearTimeout(userDebounce);
        const codigo = e.target.value.trim();
        const hint = $('usuarioHint');
        if (!codigo) { hint.textContent = ''; hint.className = 'field-hint'; return; }
        userDebounce = setTimeout(async () => {
            try {
                const u = await api(`/usuarios/${encodeURIComponent(codigo)}`);
                hint.innerHTML = `<div class="usuario-card"><strong>${esc(u.nombres)} ${esc(u.apellidos)}</strong><br>${esc(u.cargo)} · ${esc(u.area)}</div>`;
                hint.className = 'field-hint ok';
            } catch {
                hint.innerHTML = '<div class="usuario-card bad">Código no existe o usuario inactivo.</div>';
                hint.className = 'field-hint bad';
            }
        }, 250);
    });

    $('nuevoDescripcion').addEventListener('input', (e) => {
        const n = e.target.value.length;
        $('charCount').textContent = `${n} / 1000`;
        $('charCount').style.color = n < 20 ? 'var(--red)' : 'var(--muted)';
    });

    $('formNuevo').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = $('btnGuardar');
        const errorBox = $('formError');
        errorBox.classList.add('d-none');
        btn.disabled = true;
        try {
            const ticket = await api('/tickets', {
                method: 'POST',
                body: {
                    codigo_usuario: $('nuevoCodigo').value.trim(),
                    categoria_id: Number($('nuevoCategoria').value),
                    descripcion: $('nuevoDescripcion').value.trim(),
                    prioridad: $('nuevoPrioridad').value,
                    tecnico_id: Number($('nuevoTecnico').value),
                },
            });
            state.modalNuevo.hide();
            toast(`Ticket ${ticket.numero} registrado`, 'success');
            await Promise.all([cargarResumen(), cargarRecientes(), cargarTickets(), cargarTecnicos(), cargarCategorias()]);
        } catch (err) {
            const campos = Object.values(err.fields || {});
            errorBox.innerHTML = `<strong>${esc(err.message)}</strong>${campos.length ? '<ul class="mb-0 mt-2">' + campos.map((c) => `<li>${esc(c)}</li>`).join('') + '</ul>' : ''}`;
            errorBox.classList.remove('d-none');
        } finally { btn.disabled = false; }
    });

    /* ---------- Detalle ---------- */
    async function abrirDetalle(numero) {
        try {
            const t = await api(`/tickets/${encodeURIComponent(numero)}`);
            state.currentTicket = t;
            $('detalleNumero').innerHTML = `<i class="bi bi-ticket-detailed"></i> ${esc(t.numero)} ${badgeEstado(t.estado)} ${badgeSla(t.sla)}`;
            $('detalleMeta').textContent = `Creado ${t.fecha_creacion} · Límite SLA ${t.fecha_limite}`;
            $('detalleBody').innerHTML = `
                <div class="detail-grid">
                    ${field('Solicitante', t.usuario)}${field('Categoría', t.categoria)}
                    ${field('Prioridad', t.prioridad)}${field('Técnico', t.tecnico)}
                    ${field('Fecha límite', t.fecha_limite)}${field('Cierre', t.fecha_cierre || '—')}
                </div>
                <div class="detail-section-title">Descripción</div>
                <div class="tl-obs">${esc(t.descripcion)}</div>
                ${t.solucion ? `<div class="detail-section-title">Solución aplicada</div><div class="tl-obs">${esc(t.solucion)}</div>` : ''}
                <div class="detail-section-title">Historial de cambios</div>
                <div class="timeline">${(t.historial || []).map((h) => `
                    <div class="tl-item">
                        <div class="tl-title">${esc(h.tipo_evento.replace('_', ' '))}
                            ${h.estado_anterior ? `<span class="text-muted">(${esc(h.estado_anterior)} → ${esc(h.estado_nuevo)})</span>` : ''}</div>
                        <div class="tl-meta">${esc(h.fecha_evento)}${h.tecnico_anterior || h.tecnico_nuevo ? ` · ${esc(h.tecnico_anterior || '—')} → ${esc(h.tecnico_nuevo || '—')}` : ''}</div>
                        <div class="tl-obs">${esc(h.observacion || '—')}</div>
                    </div>`).join('')}</div>`;

            const footer = $('detalleFooter');
            let botones = '<button class="btn btn-outline-custom" data-bs-dismiss="modal">Cerrar</button>';
            if (t.estado === 'ABIERTO') {
                botones += `<button class="btn btn-primary-custom" id="btnIniciar"><i class="bi bi-play-fill"></i> Poner en curso</button>`;
            }
            if (t.estado === 'EN CURSO') {
                botones += `<button class="btn btn-outline-custom" id="btnReasignarOpen"><i class="bi bi-arrow-left-right"></i> Reasignar</button>
                    <button class="btn btn-primary-custom" id="btnCerrarOpen"><i class="bi bi-check2"></i> Cerrar ticket</button>`;
            }
            footer.innerHTML = botones;

            if ($('btnIniciar')) $('btnIniciar').addEventListener('click', () => cambiarEstado(t.numero, 'EN CURSO', 'Técnico inicia diagnóstico.'));
            if ($('btnReasignarOpen')) $('btnReasignarOpen').addEventListener('click', () => abrirReasignar(t));
            if ($('btnCerrarOpen')) $('btnCerrarOpen').addEventListener('click', () => cerrarTicket(t));

            state.modalDetalle.show();
        } catch (err) { toast(err.message, 'error'); }
    }

    function field(label, value) {
        return `<div class="detail-field"><small>${esc(label)}</small><strong>${esc(value ?? '—')}</strong></div>`;
    }

    async function cambiarEstado(numero, estado, observacion, solucion) {
        try {
            const body = { estado, observacion };
            if (solucion !== undefined) body.solucion = solucion;
            await api(`/tickets/${encodeURIComponent(numero)}/estado`, { method: 'PATCH', body });
            state.modalDetalle.hide();
            toast(`Ticket ${numero} actualizado a ${estado}`, 'success');
            await Promise.all([cargarResumen(), cargarRecientes(), cargarTickets(), cargarTecnicos()]);
        } catch (err) { toast(err.message, 'error'); }
    }

    function cerrarTicket(t) {
        const solucion = window.prompt('Solución aplicada (obligatoria):');
        if (solucion === null) return;
        if (solucion.trim().length < 5) { toast('La solución debe tener al menos 5 caracteres.', 'error'); return; }
        cambiarEstado(t.numero, 'CERRADO', 'Solución registrada por el auxiliar de TI.', solucion.trim());
    }

    function abrirReasignar(t) {
        const disp = state.tecnicos.filter((x) => x.id !== t.tecnico_id && x.carga < 5);
        $('reasignarTecnico').innerHTML = disp.map((x) => `<option value="${x.id}">${esc(x.nombres)} ${esc(x.apellidos)} — ${x.carga}/5</option>`).join('');
        $('reasignarObs').value = '';
        $('reasignarError').classList.add('d-none');
        state.modalReasignar.show();
    }

    $('btnReasignar').addEventListener('click', async () => {
        const t = state.currentTicket;
        if (!t) return;
        $('btnReasignar').disabled = true;
        try {
            await api(`/tickets/${encodeURIComponent(t.numero)}/tecnico`, {
                method: 'PATCH',
                body: { tecnico_id: Number($('reasignarTecnico').value), observacion: $('reasignarObs').value.trim() },
            });
            state.modalReasignar.hide();
            state.modalDetalle.hide();
            toast(`Ticket ${t.numero} reasignado`, 'success');
            await Promise.all([cargarResumen(), cargarRecientes(), cargarTickets(), cargarTecnicos()]);
        } catch (err) {
            $('reasignarError').textContent = err.message;
            $('reasignarError').classList.remove('d-none');
        } finally { $('btnReasignar').disabled = false; }
    });

    /* ---------- Init ---------- */
    document.addEventListener('DOMContentLoaded', async () => {
        state.modalNuevo = new bootstrap.Modal($('modalNuevo'));
        state.modalDetalle = new bootstrap.Modal($('modalDetalle'));
        state.modalReasignar = new bootstrap.Modal($('modalReasignar'));
        await Promise.all([cargarCategorias(), cargarTecnicos(), cargarResumen(), cargarRecientes(), cargarTickets()]);
    });
})();
