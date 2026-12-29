<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Historial de pedidos · Repartidores</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #eef2f5;
            --surface: #ffffff;
            --surface-2: #f3f6f8;
            --surface-3: #e8edf1;
            --ink: #101828;
            --muted: #556070;
            --brand: #0f766e;
            --brand-solid: #0f766e;
            --blue: #2563eb;
            --green: #16a34a;
            --amber: #d97706;
            --red: #dc2626;
            --chip-ingreso: #166534;
            --chip-costo: #92400e;
            --chip-gasto: #991b1b;
            --chip-info: #1e40af;
            --money-gasto: #b91c1c;
            --shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 8px 24px rgba(16, 24, 40, .06);
            --radius: 14px;
            color-scheme: light;
        }
        [data-theme="dark"] {
            --bg: #0b0f14;
            --surface: #121820;
            --surface-2: #1a222d;
            --surface-3: #232d3a;
            --ink: #e6edf5;
            --muted: #98a6b7;
            --brand: #2dd4bf;
            --blue: #60a5fa;
            --green: #4ade80;
            --amber: #fbbf24;
            --red: #f87171;
            --chip-ingreso: #4ade80;
            --chip-costo: #fbbf24;
            --chip-gasto: #f87171;
            --chip-info: #60a5fa;
            --shadow: 0 1px 2px rgba(0, 0, 0, .4);
            color-scheme: dark;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--ink);
            min-height: 100dvh;
        }
        h1, h2, h3, h4, h5, h6, p { margin: 0; }

        .top-nav {
            position: sticky; top: 0; z-index: 50;
            background: var(--surface);
            border-radius: var(--radius);
            padding: 8px 10px;
            margin: 10px 10px 0;
            display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
            box-shadow: var(--shadow);
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand img { width: 30px; height: 30px; object-fit: contain; }
        .brand strong { font-size: .95rem; letter-spacing: -.01em; }
        .nav-links { display: flex; gap: 6px; flex-wrap: wrap; }
        .nav-actions { margin-left: auto; display: flex; gap: 6px; align-items: center; }

        .btn {
            border: 0; border-radius: 10px; padding: 7px 11px;
            font-weight: 700; font-size: .8rem;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            cursor: pointer; background: var(--surface-2); color: var(--ink);
            transition: transform .12s, filter .12s, background .12s, color .12s;
            white-space: nowrap;
        }
        .btn:hover { filter: brightness(.96); }
        .btn:active { transform: scale(.97); }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
        .btn-primary { background: var(--brand-solid); color: #fff; }
        .btn-danger { background: rgba(220, 38, 38, .1); color: var(--chip-gasto); }
        .btn-danger:hover { background: var(--money-gasto); color: #fff; }
        .btn-sm { padding: 5px 9px; font-size: .72rem; border-radius: 8px; }
        .btn-icon { width: 34px; height: 34px; padding: 0; font-size: .95rem; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }

        .page { padding: 10px; display: flex; flex-direction: column; gap: 10px; }

        .toolbar {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 10px;
            display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
            box-shadow: var(--shadow);
        }
        .tabs { display: flex; background: var(--surface-2); border-radius: 11px; padding: 3px; gap: 2px; }
        .tab {
            border: 0; background: transparent; color: var(--muted);
            padding: 6px 10px; border-radius: 9px; font-size: .74rem; font-weight: 700; cursor: pointer;
        }
        .tab.active { background: var(--surface); color: var(--ink); box-shadow: var(--shadow); }
        .field {
            background: var(--surface-2); border: 0; border-radius: 10px;
            color: var(--ink); padding: 8px 10px; font-size: .8rem; outline: 0; min-width: 0;
            -webkit-text-fill-color: var(--ink);
        }
        .field:focus { box-shadow: 0 0 0 2px var(--brand); background: var(--surface-3); }
        .field.search { flex: 1 1 220px; }
        .field::placeholder { color: var(--muted); opacity: 1; }
        option { background: var(--surface); color: var(--ink); }
        .range { display: flex; align-items: center; gap: 5px; color: var(--muted); font-size: .75rem; }

        .card { background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 14px; }
        .card-head h2 { font-size: .9rem; font-weight: 800; }
        .counter {
            font-size: .68rem; font-weight: 700; color: var(--muted);
            background: var(--surface-2); padding: 2px 8px; border-radius: 999px;
        }
        .table-wrap { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; min-width: 720px; }
        .data-table th {
            background: var(--surface-2); color: var(--muted);
            font-size: .62rem; text-transform: uppercase; letter-spacing: .07em; font-weight: 800;
            text-align: left; padding: 9px 12px; white-space: nowrap;
        }
        .data-table td { padding: 9px 12px; font-size: .79rem; vertical-align: middle; }
        .data-table tbody tr:hover { background: var(--surface-2); }
        .data-table .muted { color: var(--muted); }
        .data-table .empty { text-align: center; color: var(--muted); padding: 22px 0; }
        .data-table .right { text-align: right; }

        .chip {
            font-size: .64rem; font-weight: 700; padding: 3px 8px; border-radius: 999px;
            text-transform: capitalize; white-space: nowrap; display: inline-block;
        }
        .chip.pendiente  { background: rgba(217, 119, 6, .14); color: var(--chip-costo); }
        .chip.en-camino  { background: rgba(37, 99, 235, .14); color: var(--chip-info); }
        .chip.entregado  { background: rgba(22, 163, 74, .14); color: var(--chip-ingreso); }
        .chip.cancelado  { background: rgba(220, 38, 38, .14); color: var(--chip-gasto); }

        .pager { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 10px; }
        .pager span { font-size: .74rem; color: var(--muted); font-weight: 600; }

        @media (max-width: 560px) {
            .top-nav { margin: 8px 8px 0; }
            .page { padding: 8px; }
            .nav-links { order: 3; width: 100%; }
            .nav-links .btn { flex: 1; }
            .range { width: 100%; }
            .range .field { flex: 1; }
            .field.search { flex-basis: 100%; }
        }
    </style>
    <link rel="stylesheet" href="style-retro-pages.css?v=1103" />
    <script src="retro-theme.js?v=1103" defer></script>
    <link rel="stylesheet" href="style-ui.css?v=1200" />
</head>
<body>

<script>
    (function () {
        var tok = localStorage.getItem('api_token') || localStorage.getItem('admin_token');
        if (!tok) { window.location.replace('login.php'); return; }
        if (localStorage.getItem('rol') === 'repartidor') { window.location.replace('repartidor.html'); return; }
        (function(){ var t = localStorage.getItem('retro-theme') || (localStorage.getItem('theme') === 'dark' ? 'dark' : 'light'); document.documentElement.setAttribute('data-retro-theme', t); })();
    })();
</script>

<header class="top-nav">
    <a href="panel.php" class="brand" title="Inicio">
        <img src="assets/imgs/logo.png" alt="Logo">
        <strong>Historial</strong>
    </a>
    <nav class="nav-links">
        <a href="panel.php" class="btn btn-sm">🗺 Monitor</a>
        <a href="contabilidad.php" class="btn btn-sm">💵 Contabilidad</a>
        <a href="admin.php" class="btn btn-sm">⚙️ Gestión</a>
    </nav>
    <div class="nav-actions">
        <button id="refresh-btn" class="btn btn-icon" title="Refrescar">↻</button>
<label class="theme-switch" title="Cambiar tema día/noche">
            <input type="checkbox" id="retro-switch">
            <span class="theme-track"><span class="theme-knob"></span></span>
            <span class="theme-text" id="retro-switch-label">DÍA</span>
        </label>
        <button id="logout-btn" class="btn btn-icon btn-danger" title="Cerrar sesión">⏻</button>
    </div>
</header>

<main class="page">
    <section class="toolbar">
        <div class="tabs" id="period-tabs">
            <button class="tab active" data-period="today">Hoy</button>
            <button class="tab" data-period="week">Semana</button>
            <button class="tab" data-period="month">Mes</button>
            <button class="tab" data-period="all">Todo</button>
        </div>
        <div class="range">
            <input type="date" id="desde" class="field">
            <span>→</span>
            <input type="date" id="hasta" class="field">
        </div>
        <select id="filter-rider" class="field"><option value="">Todos los riders</option></select>
        <select id="filter-estado" class="field">
            <option value="">Todos los estados</option>
            <option value="activos">Activos</option>
            <option value="pendiente">Pendientes</option>
            <option value="en camino">En camino</option>
            <option value="entregado">Entregados</option>
            <option value="cancelado">Cancelados</option>
        </select>
        <input id="filter-q" class="field search" placeholder="Buscar cliente o dirección…" autocomplete="off">
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Pedidos</h2>
            <span class="counter" id="history-count">0</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Dirección</th>
                        <th>Estado</th>
                        <th>Rider</th>
                    </tr>
                </thead>
                <tbody id="history-body"></tbody>
            </table>
        </div>
        <div class="pager">
            <button id="prev-page" class="btn btn-sm">‹ Anterior</button>
            <span id="page-label">1 / 1</span>
            <button id="next-page" class="btn btn-sm">Siguiente ›</button>
        </div>
    </section>
</main>

<div id="toast-container" style="position:fixed;bottom:16px;right:16px;z-index:3000;display:flex;flex-direction:column;gap:6px;"></div>

<script>
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var token = function () { return localStorage.getItem('api_token') || localStorage.getItem('admin_token') || ''; };

    var state = {
        period: 'today', desde: '', hasta: '', rider: '', estado: '', q: '',
        page: 1, limit: 20, pages: 1, rows: []
    };

    function esc(value) {
        return value == null ? '' : String(value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function toast(message, ok) {
        var el = document.createElement('div');
        el.style.cssText = 'background:' + (ok === false ? 'var(--money-gasto)' : 'var(--ink)') + ';color:' + (ok === false ? '#fff' : 'var(--surface)') + ';padding:9px 13px;border-radius:10px;font-size:.8rem;font-weight:600;box-shadow:var(--shadow)';
        el.textContent = message;
        $('toast-container').appendChild(el);
        setTimeout(function () { el.remove(); }, 3500);
    }

    function logout() {
        ['admin_token', 'api_token', 'repartidor_id', 'rol'].forEach(function (k) { localStorage.removeItem(k); });
        window.location.replace('login.php');
    }

    async function apiGet(url) {
        var res = await fetch(url, { headers: { 'Authorization': 'Bearer ' + token() }, cache: 'no-store' });
        if (res.status === 401 || res.status === 403) { logout(); throw new Error('Sesión expirada'); }
        return res.json();
    }

    function query(extra) {
        var p = new URLSearchParams();
        if (state.desde && state.hasta) { p.set('desde', state.desde); p.set('hasta', state.hasta); }
        else { p.set('period', state.period); }
        if (state.rider)  p.set('id_repartidor', state.rider);
        if (state.estado) p.set('estado', state.estado);
        if (state.q)      p.set('q', state.q);
        Object.keys(extra || {}).forEach(function (k) { p.set(k, extra[k]); });
        return p.toString();
    }

    async function loadRiders() {
        try {
            var data = await apiGet('api/fleet.php');
            var options = '<option value="">Todos los riders</option>' + (data.repartidores || []).map(function (r) {
                return '<option value="' + Number(r.id_repartidor) + '">' + esc(r.nombre_completo) + '</option>';
            }).join('');
            var select = $('filter-rider');
            var previous = select.value;
            select.innerHTML = options;
            select.value = previous;
        } catch (e) { /* handled by apiGet */ }
    }

    async function loadHistory() {
        try {
            var data = await apiGet('api/pedidos.php?action=historial&' + query({ page: state.page, limit: state.limit }));
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            state.rows = data.pedidos || [];
            state.pages = data.pages || 1;
            state.page = data.page || 1;
            $('history-count').textContent = data.total || 0;
            render();
        } catch (e) {
            if (e.message !== 'Sesión expirada') toast(e.message, false);
        }
    }

    function estadoClass(estado) {
        return String(estado || '').toLowerCase().replace(/\s+/g, '-');
    }

    function render() {
        $('history-body').innerHTML = state.rows.length
            ? state.rows.map(function (p) {
                return '<tr>' +
                    '<td class="muted">' + esc(p.fecha_creacion) + '</td>' +
                    '<td>#' + Number(p.id_pedido) + '</td>' +
                    '<td><strong>' + esc(p.cliente_nombre) + '</strong></td>' +
                    '<td>' + esc(p.direccion_entrega) + '</td>' +
                    '<td><span class="chip ' + esc(estadoClass(p.estado)) + '">' + esc(p.estado) + '</span></td>' +
                    '<td>' + (p.repartidor_nombre ? esc(p.repartidor_nombre) : '<span class="muted">Sin asignar</span>') + '</td>' +
                '</tr>';
            }).join('')
            : '<tr><td colspan="6" class="empty">Sin pedidos en el rango seleccionado.</td></tr>';

        $('page-label').textContent = state.page + ' / ' + state.pages;
        $('prev-page').disabled = state.page <= 1;
        $('next-page').disabled = state.page >= state.pages;
    }

    function resetPaging() { state.page = 1; }

    $('period-tabs').addEventListener('click', function (e) {
        var tab = e.target.closest('[data-period]');
        if (!tab) return;
        state.period = tab.dataset.period;
        state.desde = ''; state.hasta = '';
        $('desde').value = ''; $('hasta').value = '';
        Array.prototype.forEach.call(document.querySelectorAll('#period-tabs .tab'), function (b) {
            b.classList.toggle('active', b === tab);
        });
        resetPaging();
        loadHistory();
    });

    function onRangeChange() {
        var desde = $('desde').value;
        var hasta = $('hasta').value;
        if (!desde && !hasta) return;
        if (!desde) desde = hasta;
        if (!hasta) hasta = desde;
        if (desde > hasta) { toast('El rango está invertido', false); return; }
        $('desde').value = desde; $('hasta').value = hasta;
        state.desde = desde; state.hasta = hasta;
        Array.prototype.forEach.call(document.querySelectorAll('#period-tabs .tab'), function (b) {
            b.classList.remove('active');
        });
        resetPaging();
        loadHistory();
    }
    $('desde').addEventListener('change', onRangeChange);
    $('hasta').addEventListener('change', onRangeChange);

    $('filter-rider').addEventListener('change', function (e) { state.rider = e.target.value; resetPaging(); loadHistory(); });
    $('filter-estado').addEventListener('change', function (e) { state.estado = e.target.value; resetPaging(); loadHistory(); });

    var searchTimer = null;
    $('filter-q').addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            state.q = e.target.value.trim();
            resetPaging();
            loadHistory();
        }, 350);
    });

    $('prev-page').addEventListener('click', function () { if (state.page > 1) { state.page--; loadHistory(); } });
    $('next-page').addEventListener('click', function () { if (state.page < state.pages) { state.page++; loadHistory(); } });
    $('refresh-btn').addEventListener('click', function () { loadRiders(); loadHistory(); });

    $('logout-btn').addEventListener('click', logout);

    loadRiders();
    loadHistory();

    setInterval(function () {
        if (!document.hidden) loadHistory();
    }, 30000);
})();
</script>

</body>
</html>
