<?php // panel.php ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Monitor de Repartidores</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --sb-bg: #ffffff;
            --sb-border: #eeeeee;
            --body-bg: #f4f7f6;
            --text: #212529;
            --muted: #6c757d;
        }
        [data-theme="dark"] {
            --sb-bg: #1e2130;
            --sb-border: #2e3347;
            --body-bg: #141722;
            --text: #e4e6eb;
            --muted: #8b949e;
        }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--body-bg);
            color: var(--text);
            transition: background 0.2s, color 0.2s;
        }
        /* ── Sidebar ── */
        #sidebar {
            width: 300px;
            min-width: 300px;
            height: 100vh;
            height: 100dvh;
            overflow-y: auto;
            overflow-x: hidden;
            background: var(--sb-bg);
            border-right: 1px solid var(--sb-border);
            padding: 20px;
            transition: width 0.25s ease, min-width 0.25s ease, padding 0.25s ease, opacity 0.2s;
            flex-shrink: 0;
        }
        #sidebar.collapsed {
            width: 0;
            min-width: 0;
            padding: 0;
            opacity: 0;
            pointer-events: none;
        }
        #sidebar-inner { min-width: 260px; }
        /* ── Layout ── */
        #layout { display: flex; height: 100vh; height: 100dvh; overflow: hidden; }
        #main-col { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 16px; }
        /* ── Toggle button ── */
        #sidebar-toggle {
            position: fixed;
            top: 50%;
            left: 300px;
            transform: translateY(-50%) translateX(-50%);
            z-index: 1000;
            background: var(--sb-bg);
            border: 1px solid var(--sb-border);
            border-radius: 50%;
            width: 28px; height: 28px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: left 0.25s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,.15);
            font-size: 12px;
            color: var(--muted);
            padding: 0;
        }
        #sidebar-toggle.collapsed { left: 0; }
        /* ── Map ── */
        #map { flex: 1; min-height: 400px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,.1); border: 2px solid var(--sb-bg); }
        /* ── Navbar ── */
        .top-bar {
            background: var(--sb-bg);
            border-bottom: 1px solid var(--sb-border);
            border-radius: 10px;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }
        /* ── Cards / table ── */
        .order-card { cursor: pointer; transition: 0.2s; border-left: 5px solid #0d6efd; margin-bottom: 10px; border-radius: 8px; background: var(--sb-bg); color: var(--text); }
        .order-card:hover { transform: translateX(4px); box-shadow: 0 4px 8px rgba(0,0,0,.1); }
        .driver-row { cursor: pointer; }
        .driver-row:hover { background: rgba(13,110,253,.06) !important; }
        .search-box { margin-bottom: 16px; }
        [data-theme="dark"] .table { --bs-table-color: var(--text); --bs-table-bg: transparent; }
        [data-theme="dark"] .table-light { --bs-table-bg: #252a3a; --bs-table-color: var(--text); }
        [data-theme="dark"] .form-control { background: #252a3a; color: var(--text); border-color: var(--sb-border); }
        [data-theme="dark"] .card { background: var(--sb-bg); border-color: var(--sb-border); color: var(--text); }
        /* ── Theme button ── */
        #theme-btn { font-size: 1rem; line-height: 1; padding: 4px 8px; }
        .logo-img { height: 28px; width: 28px; object-fit: contain; }
        /* ── Backdrop del drawer móvil ── */
        #sidebar-backdrop {
            position: fixed; inset: 0; background: rgba(0,0,0,.45);
            z-index: 1040; opacity: 0; pointer-events: none; transition: opacity .25s;
        }
        #sidebar-backdrop.show { opacity: 1; pointer-events: auto; }
        #menu-btn { display: none; }
        /* ── Móvil / tablet ── */
        @media (max-width: 991px) {
            #menu-btn { display: inline-flex; }
            #sidebar-toggle { display: none !important; }
            #sidebar {
                position: fixed; top: 0; left: 0; bottom: 0;
                width: min(85vw, 320px); min-width: 0;
                z-index: 1050;
                transform: translateX(-100%);
                transition: transform .25s ease;
                opacity: 1 !important; pointer-events: auto !important;
                padding: 20px !important;
                padding-top: calc(20px + env(safe-area-inset-top)) !important;
                box-shadow: 4px 0 24px rgba(0,0,0,.3);
            }
            #sidebar.open { transform: translateX(0); }
            #main-col { padding: 10px; gap: 10px; }
            #main-col { padding-top: calc(10px + env(safe-area-inset-top)); }
            .top-bar { flex-wrap: wrap; row-gap: 8px; padding: 8px 12px; }
            #map { min-height: 0; border-radius: 10px; }
        }
        @media (max-width: 480px) {
            .top-bar .fw-bold { font-size: .9rem; }
        }
    </style>
</head>
<body>

<script>
    if (!localStorage.getItem('admin_token') && !localStorage.getItem('api_token')) {
        window.location.href = 'login.php';
    }
    // Apply saved theme before render to avoid flash
    if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme','dark');
</script>

<div id="layout">

    <!-- ── Sidebar ─────────────────────────────────────────────── -->
    <div id="sidebar">
        <div id="sidebar-inner">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="d-flex align-items-center gap-2">
                    <img src="assets/imgs/logo.png" class="logo-img" alt="Logo">
                    <strong>Logística</strong>
                </div>
                <button class="btn btn-outline-danger btn-sm" onclick="logout()">Salir</button>
            </div>

            <div class="search-box">
                <input type="text" id="global-search" class="form-control form-control-sm"
                    placeholder="🔍 Buscar pedido o repartidor..." oninput="filterData()">
            </div>

            <h6 class="text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.06em;color:var(--muted)">Pedidos activos</h6>
            <div id="order-list">
                <div class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                </div>
            </div>

            <hr class="my-3">

            <h6 class="text-uppercase fw-semibold mb-3" style="font-size:.75rem;letter-spacing:.06em;color:var(--muted)">Estado de la flota</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Repartidor</th><th>Estado</th></tr>
                    </thead>
                    <tbody id="driver-table"></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ── Toggle button (desktop) ─────────────────────────────── -->
    <button id="sidebar-toggle" onclick="toggleSidebar()" title="Contraer panel">‹</button>
    <!-- ── Backdrop (móvil) ────────────────────────────────────── -->
    <div id="sidebar-backdrop" onclick="toggleSidebar()"></div>

    <!-- ── Main ────────────────────────────────────────────────── -->
    <div id="main-col">

        <div class="top-bar">
            <button id="menu-btn" class="btn btn-outline-secondary btn-sm" onclick="toggleSidebar()" title="Abrir panel">☰</button>
            <img src="assets/imgs/logo.png" class="logo-img" alt="Logo">
            <span class="fw-bold">Monitor de Repartidores</span>
            <div class="ms-auto d-flex align-items-center gap-2">
                <span id="status-tag" class="badge bg-success">Conectado</span>
                <a href="admin.php" class="btn btn-outline-secondary btn-sm">⚙️ Gestionar</a>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevoPedido">➕ Pedido</button>
                <button class="btn btn-primary btn-sm" onclick="fetchData()">↺ Refrescar</button>
                <button id="theme-btn" class="btn btn-outline-secondary btn-sm" onclick="toggleTheme()" title="Cambiar tema">🌙</button>
            </div>
        </div>

        <div id="map"></div>
    </div>
</div>

<!-- ── Modal: nuevo pedido ─────────────────────────────────── -->
<div class="modal fade" id="modalNuevoPedido" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-pedido">
                <div class="modal-header">
                    <h5 class="modal-title">➕ Nuevo pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Cliente</label>
                        <input id="pedido-cliente" class="form-control" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección de entrega</label>
                        <input id="pedido-direccion" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Repartidor (opcional)</label>
                        <select id="pedido-repartidor" class="form-select"></select>
                    </div>
                    <div id="pedido-error" class="alert alert-danger d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Crear pedido</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: asignar pedido ──────────────────────────────── -->
<div class="modal fade" id="modalAsignar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">👤 Asignar pedido <span id="asignar-titulo"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="asignar-id">
                <label class="form-label">Repartidor</label>
                <select id="asignar-repartidor" class="form-select"></select>
                <div id="asignar-error" class="alert alert-danger mt-3 d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btn-asignar">Asignar</button>
            </div>
        </div>
    </div>
</div>

<div id="toast-container"></div>

<style>
    #toast-container { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
</style>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    // ── Sidebar toggle ────────────────────────────────────────────────────────
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebar-toggle');
    const backdrop = document.getElementById('sidebar-backdrop');
    const mq = window.matchMedia('(max-width: 991px)');
    let sidebarOpen = mq.matches ? false : (localStorage.getItem('sidebar') !== 'closed');

    function applySidebar() {
        const mobile = mq.matches;
        // Drawer móvil
        sidebar.classList.toggle('open', mobile && sidebarOpen);
        backdrop.classList.toggle('show', mobile && sidebarOpen);
        // Colapso desktop
        sidebar.classList.toggle('collapsed', !mobile && !sidebarOpen);
        if (!mobile) {
            toggleBtn.classList.toggle('collapsed', !sidebarOpen);
            toggleBtn.textContent = sidebarOpen ? '‹' : '›';
            toggleBtn.style.left = sidebarOpen ? '300px' : '0';
        }
        setTimeout(() => map.invalidateSize(), 300);
    }

    window.toggleSidebar = function () {
        sidebarOpen = !sidebarOpen;
        if (!mq.matches) localStorage.setItem('sidebar', sidebarOpen ? 'open' : 'closed');
        applySidebar();
    };

    mq.addEventListener('change', function () {
        sidebarOpen = mq.matches ? false : (localStorage.getItem('sidebar') !== 'closed');
        applySidebar();
    });

    applySidebar();

    // ── Dark mode ─────────────────────────────────────────────────────────────
    function applyTheme() {
        const dark = localStorage.getItem('theme') === 'dark';
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        document.getElementById('theme-btn').textContent = dark ? '☀️' : '🌙';
    }

    window.toggleTheme = function () {
        const isDark = localStorage.getItem('theme') === 'dark';
        localStorage.setItem('theme', isDark ? 'light' : 'dark');
        applyTheme();
    };

    applyTheme();

    // ── Mapa ──────────────────────────────────────────────────────────────────
    var map = L.map('map').setView([3.68472, -76.31361], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            map.setView([pos.coords.latitude, pos.coords.longitude], 14);
        });
    }

    var markers = {};
    var lastData = { repartidores: [], pedidos: [] };

    // Escape everything that comes from the database before inserting it as HTML.
    function esc(value) {
        return value == null ? '' : String(value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // ── Datos ─────────────────────────────────────────────────────────────────
    async function fetchData() {
        const tag = document.getElementById('status-tag');
        try {
            const token = localStorage.getItem('api_token') || localStorage.getItem('admin_token') || '';
            const res = await fetch('api/get_admin_data.php', {
                headers: { 'Authorization': 'Bearer ' + token }
            });
            if (res.status === 401 || res.status === 403) {
                window.location.href = 'login.php';
                return;
            }
            const text = await res.text();
            let data;
            try { data = JSON.parse(text); } catch (_) {
                tag.className = 'badge bg-danger';
                tag.title = text.substring(0, 200);
                tag.textContent = 'Error PHP';
                return;
            }
            if (data.status === 'success') {
                lastData = data;
                filterData();
                renderMap(data.repartidores);
                tag.className = 'badge bg-success';
                tag.textContent = 'Conectado';
                tag.title = '';
            } else {
                tag.className = 'badge bg-danger';
                tag.textContent = 'Error BD';
                tag.title = data.message || '';
                console.error('get_admin_data error:', data.message);
            }
        } catch (e) {
            tag.className = 'badge bg-danger';
            tag.textContent = 'Sin conexión';
            tag.title = e.message;
        }
    }

    window.filterData = function () {
        const q = document.getElementById('global-search').value.toLowerCase();
        const fRep = lastData.repartidores.filter(r => (r.nombre_completo || '').toLowerCase().includes(q));
        const fPed = lastData.pedidos.filter(p =>
            (p.cliente_nombre || '').toLowerCase().includes(q) ||
            (p.direccion_entrega || '').toLowerCase().includes(q));
        renderOrders(fPed);
        renderTable(fRep);
    };

    function renderMap(repartidores) {
        const seen = {};
        repartidores.forEach(r => {
            const hasCoords = r.latitud !== null && r.latitud !== '' && r.longitud !== null && r.longitud !== '';
            if (!hasCoords) return;
            seen[r.id_repartidor] = true;
            const popup = `<b>${esc(r.nombre_completo)}</b><br>${esc(r.estado)}`;
            if (markers[r.id_repartidor]) {
                markers[r.id_repartidor].setLatLng([r.latitud, r.longitud]);
                markers[r.id_repartidor].getPopup().setContent(popup);
            } else {
                markers[r.id_repartidor] = L.marker([r.latitud, r.longitud])
                    .addTo(map)
                    .bindPopup(popup);
            }
        });
        // Remove markers of riders that went offline or were deleted.
        Object.keys(markers).forEach(id => {
            if (!seen[id]) {
                map.removeLayer(markers[id]);
                delete markers[id];
            }
        });
    }

    function renderOrders(pedidos) {
        const list = document.getElementById('order-list');
        list.innerHTML = pedidos.map(p => {
            const rider = lastData.repartidores.find(r => Number(r.id_repartidor) === Number(p.id_repartidor));
            return `
            <div class="card order-card shadow-sm p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <span class="fw-semibold small">#${esc(p.id_pedido)} ${esc(p.cliente_nombre)}</span>
                    <span class="badge bg-primary" style="font-size:.7rem">${esc(p.estado)}</span>
                </div>
                <p class="small mb-2" style="color:var(--muted)">${esc(p.direccion_entrega)}</p>
                <div class="d-flex justify-content-between align-items-center">
                    <small style="color:var(--muted)">${rider ? '🛵 ' + esc(rider.nombre_completo) : 'Sin asignar'}</small>
                    <button class="btn btn-outline-primary btn-sm py-0" data-assign="${Number(p.id_pedido)}">Asignar</button>
                </div>
            </div>`;
        }).join('') || '<p class="text-center py-4" style="color:var(--muted)">Sin pedidos activos</p>';

        list.querySelectorAll('button[data-assign]').forEach(btn => {
            btn.addEventListener('click', () => abrirAsignar(Number(btn.dataset.assign)));
        });
    }

    function renderTable(repartidores) {
        const table = document.getElementById('driver-table');
        table.innerHTML = repartidores.map(r => {
            const hasCoords = r.latitud !== null && r.latitud !== '' && r.longitud !== null && r.longitud !== '';
            const coords = hasCoords ? `data-lat="${esc(r.latitud)}" data-lng="${esc(r.longitud)}"` : '';
            const ok = r.estado === 'Disponible' || r.estado === 'libre';
            const updated = r.ultima_actualizacion ? ` · ${esc(r.ultima_actualizacion)}` : '';
            const last = r.ultima_actualizacion ? new Date(String(r.ultima_actualizacion).replace(' ', 'T')) : null;
            const stale = !last || isNaN(last.getTime()) || (Date.now() - last.getTime() > 5 * 60 * 1000);
            return `<tr class="driver-row" ${coords} title="Ver en mapa${updated}">
                <td><strong>${esc(r.nombre_completo)}</strong></td>
                <td><span class="badge ${ok ? 'bg-success' : 'bg-warning text-dark'}" style="font-size:.7rem">${esc(r.estado)}</span>${stale ? ' <span title="Sin señal reciente">⚠️</span>' : ''}</td>
            </tr>`;
        }).join('');

        table.querySelectorAll('tr[data-lat]').forEach(tr => {
            tr.addEventListener('click', () => {
                map.setView([Number(tr.dataset.lat), Number(tr.dataset.lng)], 16);
                if (mq.matches) toggleSidebar();
            });
        });
    }

    // ── Pedidos: crear / asignar ──────────────────────────────────────────────
    function authToken() {
        return localStorage.getItem('api_token') || localStorage.getItem('admin_token') || '';
    }

    async function apiPost(action, payload) {
        const res = await fetch('api/pedidos.php?action=' + encodeURIComponent(action), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + authToken() },
            body: JSON.stringify(payload)
        });
        if (res.status === 401 || res.status === 403) {
            window.location.href = 'login.php';
            throw new Error('Sesión expirada');
        }
        return res.json();
    }

    function toast(msg, ok = true) {
        const el = document.createElement('div');
        el.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' py-2 px-3 shadow mb-0';
        el.textContent = msg;
        document.getElementById('toast-container').appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    function fillRiderSelects() {
        const options = '<option value="">Sin asignar</option>' + lastData.repartidores
            .map(r => `<option value="${Number(r.id_repartidor)}">${esc(r.nombre_completo)}</option>`)
            .join('');
        document.getElementById('pedido-repartidor').innerHTML = options;
        document.getElementById('asignar-repartidor').innerHTML = options;
    }

    function abrirAsignar(id) {
        fillRiderSelects();
        const pedido = lastData.pedidos.find(p => Number(p.id_pedido) === Number(id));
        document.getElementById('asignar-id').value = id;
        document.getElementById('asignar-titulo').textContent = pedido
            ? '#' + id + ' · ' + (pedido.cliente_nombre || '')
            : '#' + id;
        document.getElementById('asignar-repartidor').value = pedido && pedido.id_repartidor
            ? String(pedido.id_repartidor)
            : '';
        document.getElementById('asignar-error').classList.add('d-none');
        new bootstrap.Modal(document.getElementById('modalAsignar')).show();
    }

    document.getElementById('modalNuevoPedido').addEventListener('show.bs.modal', fillRiderSelects);

    document.getElementById('form-pedido').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('pedido-error');
        errEl.classList.add('d-none');
        try {
            const data = await apiPost('crear', {
                cliente_nombre: document.getElementById('pedido-cliente').value.trim(),
                direccion_entrega: document.getElementById('pedido-direccion').value.trim(),
                id_repartidor: Number(document.getElementById('pedido-repartidor').value) || 0
            });
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance(document.getElementById('modalNuevoPedido')).hide();
            document.getElementById('form-pedido').reset();
            toast('Pedido creado');
            fetchData();
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
        }
    });

    document.getElementById('btn-asignar').addEventListener('click', async () => {
        const errEl = document.getElementById('asignar-error');
        errEl.classList.add('d-none');
        try {
            const data = await apiPost('asignar', {
                id_pedido: Number(document.getElementById('asignar-id').value),
                id_repartidor: Number(document.getElementById('asignar-repartidor').value) || 0
            });
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance(document.getElementById('modalAsignar')).hide();
            toast('Pedido asignado');
            fetchData();
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
        }
    });

    window.logout = function () {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('api_token');
        localStorage.removeItem('repartidor_id');
        window.location.href = 'login.php';
    };

    window.fetchData = fetchData;
    setInterval(fetchData, 5000);
    fetchData();
})();
</script>

</body>
</html>
