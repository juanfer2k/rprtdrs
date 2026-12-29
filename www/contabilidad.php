<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Contabilidad · Repartidores</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
            --money-ingreso: #15803d;
            --money-costo: #92400e;
            --money-gasto: #b91c1c;
            --money-balance: #1d4ed8;
            --chip-ingreso: #166534;
            --chip-costo: #92400e;
            --chip-gasto: #991b1b;
            --chip-info: #1e40af;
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
        button, input, select { font: inherit; }

        /* ── Barra superior ────────────────────────────────────────────────── */
        .top-nav {
            position: sticky;
            top: 0;
            z-index: 50;
            background: var(--surface);
            border-radius: var(--radius);
            padding: 8px 10px;
            margin: 10px 10px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            box-shadow: var(--shadow);
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand img { width: 30px; height: 30px; object-fit: contain; }
        .brand strong { font-size: .95rem; letter-spacing: -.01em; }
        .nav-links { display: flex; gap: 6px; flex-wrap: wrap; }
        .nav-actions { margin-left: auto; display: flex; gap: 6px; align-items: center; }

        /* ── Botones ──────────────────────────────────────────────────────── */
        .btn {
            border: 0;
            border-radius: 10px;
            padding: 7px 11px;
            font-weight: 700;
            font-size: .8rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            background: var(--surface-2);
            color: var(--ink);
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
        .btn-xs { padding: 3px 7px; font-size: .68rem; border-radius: 7px; }
        .btn-icon { width: 34px; height: 34px; padding: 0; font-size: .95rem; }
        .btn:disabled { opacity: .45; cursor: not-allowed; }

        /* ── Página ───────────────────────────────────────────────────────── */
        .page { padding: 10px; display: flex; flex-direction: column; gap: 10px; }

        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .money {
            border-radius: var(--radius);
            padding: 12px 14px;
            color: #fff;
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
            box-shadow: var(--shadow);
        }
        .money span { font-size: .64rem; text-transform: uppercase; letter-spacing: .07em; opacity: .9; font-weight: 700; }
        .money b { font-size: 1.25rem; letter-spacing: -.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .money small { font-size: .66rem; opacity: .8; }
        .money.ingreso { background: var(--money-ingreso); }
        .money.costo   { background: var(--money-costo); }
        .money.gasto   { background: var(--money-gasto); }
        .money.balance { background: var(--money-balance); }

        /* ── Filtros ──────────────────────────────────────────────────────── */
        .toolbar {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            box-shadow: var(--shadow);
        }
        .tabs { display: flex; background: var(--surface-2); border-radius: 11px; padding: 3px; gap: 2px; }
        .tab {
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: 6px 10px;
            border-radius: 9px;
            font-size: .74rem;
            font-weight: 700;
            cursor: pointer;
        }
        .tab.active { background: var(--surface); color: var(--ink); box-shadow: var(--shadow); }
        .field {
            background: var(--surface-2);
            border: 0;
            border-radius: 10px;
            color: var(--ink);
            padding: 8px 10px;
            font-size: .8rem;
            outline: 0;
            min-width: 0;
        }
        .field:focus { box-shadow: 0 0 0 2px var(--brand); background: var(--surface-3); }
        .field.search { flex: 1 1 200px; }
        .range { display: flex; align-items: center; gap: 5px; color: var(--muted); font-size: .75rem; }
        .toolbar-actions { display: flex; gap: 6px; margin-left: auto; }

        /* ── Tarjetas / tablas ────────────────────────────────────────────── */
        .card { background: var(--surface); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 14px;
        }
        .card-head h2 { font-size: .9rem; font-weight: 800; }
        .counter {
            font-size: .68rem;
            font-weight: 700;
            color: var(--muted);
            background: var(--surface-2);
            padding: 2px 8px;
            border-radius: 999px;
        }
        .table-wrap { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; min-width: 660px; }
        .data-table th {
            background: var(--surface-2);
            color: var(--muted);
            font-size: .62rem;
            text-transform: uppercase;
            letter-spacing: .07em;
            font-weight: 800;
            text-align: left;
            padding: 9px 12px;
            white-space: nowrap;
        }
        .data-table td { padding: 9px 12px; font-size: .79rem; vertical-align: middle; }
        .data-table tbody tr:hover { background: var(--surface-2); }
        .data-table .right { text-align: right; }
        .data-table .muted { color: var(--muted); }
        .data-table .empty { text-align: center; color: var(--muted); padding: 22px 0; }

        .chip {
            font-size: .64rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 999px;
            text-transform: capitalize;
            white-space: nowrap;
            display: inline-block;
        }
        .chip.ingreso { background: rgba(22, 163, 74, .14); color: var(--chip-ingreso); }
        .chip.costo   { background: rgba(217, 119, 6, .14); color: var(--chip-costo); }
        .chip.gasto   { background: rgba(220, 38, 38, .14); color: var(--chip-gasto); }
        .amount { font-weight: 700; white-space: nowrap; }
        .amount.ingreso { color: var(--chip-ingreso); }
        .amount.costo   { color: var(--chip-costo); }
        .amount.gasto   { color: var(--chip-gasto); }
        .negative { color: var(--chip-gasto); }
        .positive { color: var(--chip-ingreso); }

        .pager { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 10px; }
        .pager span { font-size: .74rem; color: var(--muted); font-weight: 600; }

        /* ── Modales / formularios ───────────────────────────────────────── */
        .modal-content { background: var(--surface); color: var(--ink); border: 0; border-radius: 16px; }
        .modal-header, .modal-footer { border: 0; padding: 14px 18px; }
        .modal-body { padding: 6px 18px 14px; display: flex; flex-direction: column; gap: 10px; }
        .form-label { font-size: .7rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .form-control, .form-select {
            background: var(--surface-2);
            border: 0;
            border-radius: 10px;
            color: var(--ink);
            padding: 9px 11px;
            font-size: .85rem;
        }
        .form-control:focus, .form-select:focus {
            background: var(--surface-3);
            color: var(--ink);
            box-shadow: 0 0 0 2px var(--brand);
        }
        .form-control::placeholder { color: var(--muted); opacity: 1; }
        /* Contraste en controles nativos: options, date pickers y autofill */
        option { background: var(--surface); color: var(--ink); }
        .form-control, .form-select, .field { -webkit-text-fill-color: var(--ink); }
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover,
        .form-control:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--ink);
            -webkit-box-shadow: 0 0 0 1000px var(--surface-2) inset;
            caret-color: var(--ink);
        }
        .alert { border: 0; border-radius: 10px; font-size: .8rem; padding: 8px 11px; }
        .alert-danger { background: rgba(220, 38, 38, .14); color: var(--chip-gasto); }
        [data-theme="dark"] .btn-close { filter: invert(1) grayscale(1); }

        #toast-container { position: fixed; bottom: 16px; right: 16px; z-index: 3000; display: flex; flex-direction: column; gap: 6px; }
        .toast-flat {
            background: var(--ink);
            color: var(--surface);
            padding: 9px 13px;
            border-radius: 10px;
            font-size: .8rem;
            font-weight: 600;
            box-shadow: var(--shadow);
        }
        .toast-flat.bad { background: var(--money-gasto); color: #fff; }

        /* ── Responsive ──────────────────────────────────────────────────── */
        @media (max-width: 900px) {
            .summary-grid { grid-template-columns: repeat(2, 1fr); }
            .toolbar-actions { margin-left: 0; width: 100%; }
            .toolbar-actions .btn { flex: 1; }
        }
        @media (max-width: 560px) {
            .top-nav { margin: 8px 8px 0; }
            .page { padding: 8px; }
            .nav-links { order: 3; width: 100%; }
            .nav-links .btn { flex: 1; }
            .money b { font-size: 1.05rem; }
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
        <strong>Contabilidad</strong>
    </a>
    <nav class="nav-links">
        <a href="panel.php" class="btn btn-sm">🗺 Monitor</a>
        <a href="historial.php" class="btn btn-sm">📜 Historial</a>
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

    <!-- Resumen global -->
    <section class="summary-grid">
        <div class="money ingreso"><span>Ingresos</span><b id="sum-ingresos">$0</b><small id="cnt-ingresos">0 movimientos</small></div>
        <div class="money costo"><span>Costos</span><b id="sum-costos">$0</b><small id="cnt-costos">0 movimientos</small></div>
        <div class="money gasto"><span>Gastos</span><b id="sum-gastos">$0</b><small id="cnt-gastos">0 movimientos</small></div>
        <div class="money balance"><span>Balance</span><b id="sum-balance">$0</b><small id="range-label">Hoy</small></div>
    </section>

    <!-- Filtros -->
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
        <select id="filter-tipo" class="field">
            <option value="">Todos</option>
            <option value="ingreso">Ingresos</option>
            <option value="costo">Costos</option>
            <option value="gasto">Gastos</option>
        </select>
        <input id="filter-q" class="field search" placeholder="Buscar concepto o rider…" autocomplete="off">
        <div class="toolbar-actions">
            <button id="export-btn" class="btn btn-sm">⬇ CSV</button>
            <button id="new-btn" class="btn btn-sm btn-primary">＋ Movimiento</button>
        </div>
    </section>

    <!-- Resumen por rider -->
    <section class="card">
        <div class="card-head">
            <h2>Resumen por rider</h2>
            <span class="counter" id="summary-count">0</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rider</th>
                        <th class="right">Ingresos</th>
                        <th class="right">Costos</th>
                        <th class="right">Gastos</th>
                        <th class="right">Balance</th>
                    </tr>
                </thead>
                <tbody id="summary-body"></tbody>
            </table>
        </div>
    </section>

    <!-- Libro de movimientos -->
    <section class="card">
        <div class="card-head">
            <h2>Libro de movimientos</h2>
            <span class="counter" id="ledger-count">0</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Rider</th>
                        <th>Tipo</th>
                        <th>Concepto</th>
                        <th class="right">Monto</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="ledger-body"></tbody>
            </table>
        </div>
        <div class="pager">
            <button id="prev-page" class="btn btn-sm">‹ Anterior</button>
            <span id="page-label">1 / 1</span>
            <button id="next-page" class="btn btn-sm">Siguiente ›</button>
        </div>
    </section>

</main>

<!-- ── Modal movimiento ──────────────────────────────────────────────────── -->
<div class="modal fade" id="modalMov" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-mov">
                <div class="modal-header">
                    <h5 class="modal-title" id="mov-title">Nuevo movimiento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="mov-id">
                    <div>
                        <label class="form-label" for="mov-tipo">Tipo</label>
                        <select id="mov-tipo" class="form-select">
                            <option value="gasto">Gasto</option>
                            <option value="costo">Costo</option>
                            <option value="ingreso">Ingreso</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="mov-rider">Repartidor</label>
                        <select id="mov-rider" class="form-select"></select>
                    </div>
                    <div>
                        <label class="form-label" for="mov-concepto">Concepto</label>
                        <input id="mov-concepto" class="form-control" maxlength="160" placeholder="Combustible, almuerzo, domicilio…" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label" for="mov-monto">Monto</label>
                            <input id="mov-monto" type="number" min="1" step="100" class="form-control" placeholder="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="mov-fecha">Fecha</label>
                            <input id="mov-fecha" type="date" class="form-control" required>
                        </div>
                    </div>
                    <div id="mov-error" class="alert alert-danger d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var token = function () { return localStorage.getItem('api_token') || localStorage.getItem('admin_token') || ''; };
    var isAdmin = localStorage.getItem('rol') === 'admin';

    var state = {
        period: 'today',
        desde: '',
        hasta: '',
        rider: '',
        tipo: '',
        q: '',
        page: 1,
        limit: 20,
        pages: 1,
        rows: [],
        summary: { totales: {}, repartidores: [] },
        riders: []
    };

    // ── Helpers ─────────────────────────────────────────────────────────────
    function esc(value) {
        return value == null ? '' : String(value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function fmtMoney(value) {
        var n = Number(value) || 0;
        return (n < 0 ? '-' : '') + '$' + Math.abs(n).toLocaleString('es-CO', { maximumFractionDigits: 0 });
    }

    function todayLocal() {
        var now = new Date();
        return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    }

    function toast(message, ok) {
        var el = document.createElement('div');
        el.className = 'toast-flat' + (ok === false ? ' bad' : '');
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

    async function apiPost(url, payload) {
        var res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token() },
            body: JSON.stringify(payload)
        });
        if (res.status === 401 || res.status === 403) { logout(); throw new Error('Sesión expirada'); }
        return res.json();
    }

    // ── Query builder ──────────────────────────────────────────────────────
    function query(extra) {
        var p = new URLSearchParams();
        if (state.desde && state.hasta) {
            p.set('desde', state.desde);
            p.set('hasta', state.hasta);
        } else {
            p.set('period', state.period);
        }
        if (state.rider) p.set('id_repartidor', state.rider);
        if (state.tipo) p.set('tipo', state.tipo);
        if (state.q) p.set('q', state.q);
        Object.keys(extra || {}).forEach(function (k) { p.set(k, extra[k]); });
        return p.toString();
    }

    // ── Loaders ────────────────────────────────────────────────────────────
    async function loadRiders() {
        try {
            var data = await apiGet('api/fleet.php');
            state.riders = data.repartidores || [];
            var options = '<option value="">Todos los riders</option>' + state.riders.map(function (r) {
                return '<option value="' + Number(r.id_repartidor) + '">' + esc(r.nombre_completo) + '</option>';
            }).join('');
            var filter = $('filter-rider');
            var previous = filter.value;
            filter.innerHTML = options;
            filter.value = previous;
            $('mov-rider').innerHTML = state.riders.map(function (r) {
                return '<option value="' + Number(r.id_repartidor) + '">' + esc(r.nombre_completo) + '</option>';
            }).join('') || '<option value="">Sin riders activos</option>';
        } catch (e) { /* logged out already if auth failed */ }
    }

    async function loadSummary() {
        var data = await apiGet('api/movimientos.php?action=resumen&' + query());
        if (data.status === 'success') {
            state.summary = data;
            renderSummary();
        }
    }

    async function loadList() {
        var data = await apiGet('api/movimientos.php?action=list&' + query({ page: state.page, limit: state.limit }));
        if (data.status !== 'success') return;
        state.rows = data.movimientos || [];
        state.pages = data.pages || 1;
        state.page = data.page || 1;
        $('ledger-count').textContent = data.total || 0;
        renderList();
    }

    async function loadAll() {
        await Promise.allSettled([loadSummary(), loadList()]);
    }

    // ── Render ─────────────────────────────────────────────────────────────
    function renderSummary() {
        var totals = state.summary.totales || {};
        var rows = state.summary.repartidores || [];

        $('sum-ingresos').textContent = fmtMoney(totals.ingresos);
        $('sum-costos').textContent   = fmtMoney(totals.costos);
        $('sum-gastos').textContent   = fmtMoney(totals.gastos);
        $('sum-balance').textContent  = fmtMoney(totals.balance);
        $('sum-balance').className = '';

        var count = { ingreso: 0, costo: 0, gasto: 0 };
        rows.forEach(function (r) {
            count.ingreso += Number(r.ingresos) > 0 ? 1 : 0;
            count.costo += Number(r.costos) > 0 ? 1 : 0;
            count.gasto += Number(r.gastos) > 0 ? 1 : 0;
        });
        $('cnt-ingresos').textContent = count.ingreso + ' riders';
        $('cnt-costos').textContent   = count.costo + ' riders';
        $('cnt-gastos').textContent   = count.gasto + ' riders';
        $('range-label').textContent  = (state.summary.desde || '') + ' → ' + (state.summary.hasta || '');
        $('summary-count').textContent = rows.length;

        $('summary-body').innerHTML = rows.length
            ? rows.map(function (r) {
                var balance = Number(r.balance) || 0;
                return '<tr>' +
                    '<td><strong>' + esc(r.nombre_completo) + '</strong></td>' +
                    '<td class="right">' + fmtMoney(r.ingresos) + '</td>' +
                    '<td class="right">' + fmtMoney(r.costos) + '</td>' +
                    '<td class="right">' + fmtMoney(r.gastos) + '</td>' +
                    '<td class="right ' + (balance < 0 ? 'negative' : 'positive') + '"><strong>' + fmtMoney(balance) + '</strong></td>' +
                '</tr>';
            }).join('')
            : '<tr><td colspan="5" class="empty">Sin movimientos en el rango seleccionado.</td></tr>';
    }

    function renderList() {
        var body = $('ledger-body');
        body.innerHTML = state.rows.length
            ? state.rows.map(function (m) {
                return '<tr data-id="' + Number(m.id) + '">' +
                    '<td class="muted">' + esc(m.fecha) + '</td>' +
                    '<td>' + esc(m.repartidor_nombre) + '</td>' +
                    '<td><span class="chip ' + esc(m.tipo) + '">' + esc(m.tipo) + '</span></td>' +
                    '<td>' + esc(m.concepto) + '</td>' +
                    '<td class="right amount ' + esc(m.tipo) + '">' + fmtMoney(m.monto) + '</td>' +
                    '<td class="right">' +
                        '<button class="btn btn-xs" data-action="edit">✏️</button> ' +
                        '<button class="btn btn-xs btn-danger" data-action="delete">🗑</button>' +
                    '</td>' +
                '</tr>';
            }).join('')
            : '<tr><td colspan="6" class="empty">Sin movimientos.</td></tr>';

        $('page-label').textContent = state.page + ' / ' + state.pages;
        $('prev-page').disabled = state.page <= 1;
        $('next-page').disabled = state.page >= state.pages;
    }

    // ── Filters ────────────────────────────────────────────────────────────
    function resetPaging() { state.page = 1; }

    $('period-tabs').addEventListener('click', function (e) {
        var tab = e.target.closest('[data-period]');
        if (!tab) return;
        state.period = tab.dataset.period;
        state.desde = '';
        state.hasta = '';
        $('desde').value = '';
        $('hasta').value = '';
        Array.prototype.forEach.call(document.querySelectorAll('#period-tabs .tab'), function (b) {
            b.classList.toggle('active', b === tab);
        });
        resetPaging();
        loadAll();
    });

    function onRangeChange() {
        var desde = $('desde').value;
        var hasta = $('hasta').value;
        if (!desde && !hasta) return;
        if (!desde) desde = hasta;
        if (!hasta) hasta = desde;
        if (desde > hasta) { toast('El rango está invertido', false); return; }
        $('desde').value = desde;
        $('hasta').value = hasta;
        state.desde = desde;
        state.hasta = hasta;
        Array.prototype.forEach.call(document.querySelectorAll('#period-tabs .tab'), function (b) {
            b.classList.remove('active');
        });
        resetPaging();
        loadAll();
    }
    $('desde').addEventListener('change', onRangeChange);
    $('hasta').addEventListener('change', onRangeChange);

    $('filter-rider').addEventListener('change', function (e) { state.rider = e.target.value; resetPaging(); loadAll(); });
    $('filter-tipo').addEventListener('change', function (e) { state.tipo = e.target.value; resetPaging(); loadAll(); });

    var searchTimer = null;
    $('filter-q').addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            state.q = e.target.value.trim();
            resetPaging();
            loadAll();
        }, 350);
    });

    $('prev-page').addEventListener('click', function () { if (state.page > 1) { state.page--; loadList(); } });
    $('next-page').addEventListener('click', function () { if (state.page < state.pages) { state.page++; loadList(); } });
    $('refresh-btn').addEventListener('click', function () { loadRiders(); loadAll(); });

    // ── Ledger actions ────────────────────────────────────────────────────
    $('ledger-body').addEventListener('click', async function (e) {
        var btn = e.target.closest('[data-action]');
        if (!btn) return;
        var tr = btn.closest('tr');
        var id = Number(tr.dataset.id);
        var row = state.rows.find(function (m) { return Number(m.id) === id; });
        if (!row) return;

        if (btn.dataset.action === 'edit') {
            openModal(row);
            return;
        }
        if (btn.dataset.action === 'delete') {
            if (!window.confirm('¿Eliminar el movimiento "' + row.concepto + '"?')) return;
            try {
                var data = await apiPost('api/movimientos.php?action=eliminar', { id: id });
                if (data.status !== 'success') throw new Error(data.message || 'Error');
                toast('Movimiento eliminado');
                await loadAll();
            } catch (err) { toast(err.message, false); }
        }
    });

    // ── Modal ─────────────────────────────────────────────────────────────
    function openModal(row) {
        $('form-mov').reset();
        $('mov-error').classList.add('d-none');
        $('mov-id').value = row ? row.id : '';
        $('mov-title').textContent = row ? 'Editar movimiento #' + row.id : 'Nuevo movimiento';
        $('mov-tipo').value = row ? row.tipo : 'gasto';
        $('mov-rider').value = row ? String(row.id_repartidor) : ($('mov-rider').options[0] ? $('mov-rider').options[0].value : '');
        $('mov-concepto').value = row ? row.concepto : '';
        $('mov-monto').value = row ? Number(row.monto) : '';
        $('mov-fecha').value = row ? row.fecha : todayLocal();
        new bootstrap.Modal($('modalMov')).show();
    }

    $('new-btn').addEventListener('click', function () { openModal(null); });

    $('form-mov').addEventListener('submit', async function (e) {
        e.preventDefault();
        var err = $('mov-error');
        err.classList.add('d-none');
        var id = Number($('mov-id').value) || 0;
        var payload = {
            tipo: $('mov-tipo').value,
            id_repartidor: Number($('mov-rider').value),
            concepto: $('mov-concepto').value.trim(),
            monto: Number($('mov-monto').value),
            fecha: $('mov-fecha').value
        };
        if (id) payload.id = id;
        try {
            var data = await apiPost('api/movimientos.php?action=' + (id ? 'editar' : 'crear'), payload);
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance($('modalMov')).hide();
            toast(id ? 'Movimiento actualizado' : 'Movimiento registrado');
            await loadAll();
        } catch (error) {
            err.textContent = error.message;
            err.classList.remove('d-none');
        }
    });

    // ── Export ────────────────────────────────────────────────────────────
    $('export-btn').addEventListener('click', async function () {
        try {
            var res = await fetch('api/movimientos.php?action=export&' + query(), {
                headers: { 'Authorization': 'Bearer ' + token() }
            });
            if (res.status === 401 || res.status === 403) { logout(); return; }
            if (!res.ok) throw new Error('No se pudo exportar');
            var blob = await res.blob();
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'movimientos.csv';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
        } catch (e) { toast(e.message, false); }
    });

    // ── Tema / sesión ─────────────────────────────────────────────────────
    $('logout-btn').addEventListener('click', logout);

    // ── Boot ─────────────────────────────────────────────────────────────
    if (!isAdmin) {
        // Legacy session without role: let the API decide, but hide admin-only actions.
        $('new-btn').style.display = 'none';
    }
    loadRiders().then(loadAll);

    setInterval(function () {
        if (document.hidden) return;
        if (document.querySelector('.modal.show')) return;
        loadAll();
    }, 30000);
})();
</script>

</body>
</html>
