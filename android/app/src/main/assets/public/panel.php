<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Monitor de Repartidores</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* ── Tokens: flat, solid colours, no borders ─────────────────────────── */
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
            --brand-2: #14b8a6;
            --chip-ingreso: #4ade80;
            --chip-costo: #fbbf24;
            --chip-gasto: #f87171;
            --chip-info: #60a5fa;
            --shadow: 0 1px 2px rgba(0, 0, 0, .4);
            color-scheme: dark;
        }

        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--ink);
            overflow: hidden;
        }
        h1, h2, h3, h4, h5, h6, p { margin: 0; }
        button, input, select, textarea { font: inherit; }

        /* ── Shell ───────────────────────────────────────────────────────────── */
        #layout { display: flex; height: 100dvh; width: 100%; }

        #sidebar {
            width: 350px;
            min-width: 350px;
            height: 100%;
            overflow-y: auto;
            background: var(--surface);
            transition: width .22s ease, min-width .22s ease, opacity .18s ease;
            flex-shrink: 0;
            scrollbar-width: thin;
        }
        #sidebar.collapsed { width: 0; min-width: 0; opacity: 0; overflow: hidden; }
        #sidebar-inner { min-width: 350px; padding-bottom: 28px; }

        .side-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 16px 16px 10px;
        }
        .brand { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .brand img { width: 30px; height: 30px; object-fit: contain; }
        .brand strong { font-size: .95rem; letter-spacing: -.01em; }

        .side-section { padding: 8px 16px 14px; display: flex; flex-direction: column; gap: 10px; }
        .side-title {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .09em;
            color: var(--muted);
            font-weight: 800;
        }
        .counter {
            font-size: .68rem;
            font-weight: 700;
            color: var(--muted);
            background: var(--surface-2);
            padding: 2px 8px;
            border-radius: 999px;
        }

        /* ── Stats ──────────────────────────────────────────────────────────── */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            padding: 4px 16px 10px;
        }
        .stat {
            background: var(--surface-2);
            border-radius: 12px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .stat span { font-size: .64rem; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); font-weight: 700; }
        .stat b { font-size: 1.18rem; letter-spacing: -.02em; }

        /* ── Money ──────────────────────────────────────────────────────────── */
        .tabs { display: flex; background: var(--surface-2); border-radius: 11px; padding: 3px; gap: 2px; }
        .tab {
            flex: 1;
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: 7px 6px;
            border-radius: 9px;
            font-size: .74rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .tab.active { background: var(--surface); color: var(--ink); box-shadow: var(--shadow); }

        .money-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; }
        .money {
            border-radius: 12px;
            padding: 10px 12px;
            color: #fff;
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .money span { font-size: .63rem; text-transform: uppercase; letter-spacing: .07em; opacity: .88; font-weight: 700; }
        .money b { font-size: 1rem; letter-spacing: -.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .money.ingreso { background: var(--money-ingreso); }
        .money.costo   { background: var(--money-costo); }
        .money.gasto   { background: var(--money-gasto); }
        .money.balance { background: var(--money-balance); }

        /* ── Search ─────────────────────────────────────────────────────────── */
        .search {
            width: 100%;
            border: 0;
            outline: 0;
            background: var(--surface-2);
            color: var(--ink);
            border-radius: 11px;
            padding: 10px 13px;
            font-size: .82rem;
            transition: box-shadow .15s, background .15s;
        }
        .search::placeholder { color: var(--muted); }
        .search:focus { background: var(--surface-3); box-shadow: 0 0 0 2px var(--brand); }

        /* ── Buttons ────────────────────────────────────────────────────────── */
        .btn {
            border: 0;
            border-radius: 10px;
            padding: 8px 12px;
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
        .btn-blue { background: var(--blue); color: #fff; }
        .btn-danger { background: var(--red); color: #fff; }
        .btn-ghost { background: transparent; }
        .btn-icon { width: 34px; height: 34px; padding: 0; border-radius: 10px; font-size: .95rem; }
        .btn-sm { padding: 5px 9px; font-size: .72rem; border-radius: 8px; }
        .btn:disabled { opacity: .55; cursor: not-allowed; }

        /* ── Rider / order cards ────────────────────────────────────────────── */
        .stack { display: flex; flex-direction: column; gap: 8px; }

        .rider-card {
            background: var(--surface-2);
            border-radius: var(--radius);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 9px;
            cursor: pointer;
            transition: background .15s, transform .15s;
        }
        .rider-card:hover { background: var(--surface-3); transform: translateY(-1px); }
        .rider-card:active { transform: scale(.995); }
        .rider-top { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .avatar {
            width: 38px; height: 38px; border-radius: 12px;
            display: grid; place-items: center;
            color: #fff; font-weight: 800; font-size: .78rem;
            flex-shrink: 0;
        }
        .rider-name { display: flex; flex-direction: column; min-width: 0; gap: 1px; }
        .rider-name strong { font-size: .85rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rider-name small { font-size: .68rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dot { width: 9px; height: 9px; border-radius: 50%; margin-left: auto; flex-shrink: 0; background: var(--green); box-shadow: 0 0 0 3px rgba(22, 163, 74, .16); }
        .dot.stale { background: var(--red); box-shadow: 0 0 0 3px rgba(220, 38, 38, .16); }

        .rider-chips { display: flex; flex-wrap: wrap; gap: 5px; }
        .chip {
            font-size: .66rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 999px;
            background: var(--surface);
            color: var(--muted);
            white-space: nowrap;
        }
        .chip.warn { background: rgba(220, 38, 38, .12); color: var(--chip-gasto); }

        .rider-money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px; }
        .rider-money div { background: var(--surface); border-radius: 9px; padding: 6px 7px; display: flex; flex-direction: column; min-width: 0; }
        .rider-money span { font-size: .58rem; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 700; }
        .rider-money b { font-size: .74rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rider-actions { display: flex; gap: 6px; }
        .rider-actions .btn { flex: 1; }

        .order-card {
            background: var(--surface-2);
            border-radius: var(--radius);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .order-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .order-top strong { font-size: .8rem; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .order-dir { font-size: .73rem; color: var(--muted); }
        .order-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .order-foot small { font-size: .68rem; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .empty { text-align: center; color: var(--muted); font-size: .78rem; padding: 14px 0; }

        /* ── Main column ────────────────────────────────────────────────────── */
        #main-col {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 10px;
        }
        .top-bar {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 8px 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        .top-brand { margin-right: auto; }
        .top-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .pill {
            font-size: .68rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(22, 163, 74, .14);
            color: var(--chip-ingreso);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        .pill::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .pill.bad { background: rgba(220, 38, 38, .14); color: var(--chip-gasto); }
        .muted { color: var(--muted); }
        .small { font-size: .7rem; }

        #map {
            flex: 1;
            min-height: 280px;
            border-radius: var(--radius);
            background: var(--surface-2);
            z-index: 1;
        }
        .map-pop { display: flex; flex-direction: column; gap: 2px; min-width: 150px; }
        .map-pop strong { font-size: .85rem; }
        .map-pop span { font-size: .75rem; color: #475569; }
        .map-pop small { font-size: .68rem; color: #64748b; }

        #sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 1100;
        }
        #sidebar-backdrop.show { display: block; }

        /* ── Modals ─────────────────────────────────────────────────────────── */
        .modal-content { background: var(--surface); color: var(--ink); border: 0; border-radius: 16px; }
        .modal-header, .modal-footer { border: 0; }
        .modal-body { display: flex; flex-direction: column; gap: 10px; }
        .form-label { font-size: .72rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .form-control, .form-select {
            background: var(--surface-2);
            color: var(--ink);
            border: 0;
            border-radius: 10px;
            padding: 9px 11px;
            font-size: .85rem;
        }
        .form-control:focus, .form-select:focus {
            background: var(--surface-3);
            color: var(--ink);
            box-shadow: 0 0 0 2px var(--brand);
            border: 0;
        }
        .form-control::placeholder { color: var(--muted); opacity: 1; }
        /* Contraste en controles nativos: options, date pickers y autofill */
        option { background: var(--surface); color: var(--ink); }
        .form-control, .form-select, .search { -webkit-text-fill-color: var(--ink); }
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover,
        .form-control:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--ink);
            -webkit-box-shadow: 0 0 0 1000px var(--surface-2) inset;
            caret-color: var(--ink);
        }
        .alert { border: 0; border-radius: 10px; font-size: .8rem; padding: 8px 11px; }

        #toast-container { position: fixed; bottom: 16px; right: 16px; z-index: 3000; display: flex; flex-direction: column; gap: 6px; }
        .toast-flat {
            background: var(--ink);
            color: var(--surface);
            padding: 9px 13px;
            border-radius: 10px;
            font-size: .8rem;
            font-weight: 600;
            box-shadow: var(--shadow);
            animation: toastIn .18s ease;
        }
        .toast-flat.bad { background: var(--money-gasto); color: #fff; }
        @keyframes toastIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

        /* ── Responsive ─────────────────────────────────────────────────────── */
        @media (max-width: 991px) {
            #sidebar {
                position: fixed;
                top: 0; bottom: 0; left: 0;
                width: min(90vw, 370px);
                min-width: 0;
                z-index: 1200;
                transform: translateX(-102%);
                transition: transform .22s ease;
                opacity: 1;
                box-shadow: var(--shadow);
            }
            #sidebar.open { transform: translateX(0); }
            #sidebar.collapsed { width: min(90vw, 370px); min-width: 0; opacity: 1; }
            #sidebar-inner { min-width: 0; }
            #main-col { padding: 8px; }
            .top-bar { padding: 7px 8px; }
            .top-brand span { display: none; }
            .top-actions .hide-mobile { display: none; }
            #map { min-height: 220px; }
        }
        @media (max-width: 420px) {
            .stat-grid, .money-grid { grid-template-columns: repeat(2, 1fr); }
            .top-actions { gap: 4px; }
            .pill { padding: 3px 8px; }
        }
    </style>
</head>
<body>

<script>
    // Auth gate + theme before first paint.
    (function () {
        if (!localStorage.getItem('admin_token') && !localStorage.getItem('api_token')) {
            window.location.replace('login.php');
        }
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
</script>

<div id="layout">

    <!-- ── Sidebar ─────────────────────────────────────────────────────────── -->
    <aside id="sidebar">
        <div id="sidebar-inner">

            <div class="side-head">
                <div class="brand">
                    <img src="assets/imgs/logo.png" alt="Logo">
                    <strong>Logística</strong>
                </div>
                <button class="btn btn-icon btn-ghost" id="logout-btn" title="Cerrar sesión">⏻</button>
            </div>

            <div class="stat-grid">
                <div class="stat"><span>Riders</span><b id="stat-riders">0</b></div>
                <div class="stat"><span>En línea</span><b id="stat-online">0</b></div>
                <div class="stat"><span>Pedidos</span><b id="stat-orders">0</b></div>
                <div class="stat"><span>Balance</span><b id="stat-balance">$0</b></div>
            </div>

            <section class="side-section">
                <div class="side-head" style="padding:0">
                    <h6 class="side-title">Caja · costos y gastos</h6>
                    <button class="btn btn-sm btn-primary" id="btn-mov">＋</button>
                </div>
                <div class="tabs" id="period-tabs">
                    <button class="tab active" data-period="today">Hoy</button>
                    <button class="tab" data-period="week">Semana</button>
                    <button class="tab" data-period="month">Mes</button>
                </div>
                <div class="money-grid">
                    <div class="money ingreso"><span>Ingresos</span><b id="money-ingresos">$0</b></div>
                    <div class="money costo"><span>Costos</span><b id="money-costos">$0</b></div>
                    <div class="money gasto"><span>Gastos</span><b id="money-gastos">$0</b></div>
                    <div class="money balance"><span>Balance</span><b id="money-balance">$0</b></div>
                </div>
            </section>

            <section class="side-section">
                <input id="global-search" class="search" type="search" placeholder="Buscar rider, pedido o cliente…" autocomplete="off">
            </section>

            <section class="side-section">
                <div class="side-head" style="padding:0">
                    <h6 class="side-title">Flota</h6>
                    <span class="counter" id="fleet-count">0</span>
                </div>
                <div id="rider-cards" class="stack"></div>
            </section>

            <section class="side-section">
                <div class="side-head" style="padding:0">
                    <h6 class="side-title">Pedidos activos</h6>
                    <span class="counter" id="order-count">0</span>
                </div>
                <div id="order-list" class="stack"></div>
            </section>

        </div>
    </aside>

    <div id="sidebar-backdrop"></div>

    <!-- ── Main ────────────────────────────────────────────────────────────── -->
    <main id="main-col">
        <header class="top-bar">
            <button id="menu-btn" class="btn btn-icon" title="Menú">☰</button>
            <div class="brand top-brand">
                <img src="assets/imgs/logo.png" alt="Logo">
                <span><strong>Monitor</strong></span>
            </div>
            <div class="top-actions">
                <span id="status-tag" class="pill">Conectado</span>
                <span id="last-refresh" class="muted small hide-mobile">—</span>
                <button id="pause-btn" class="btn btn-icon" title="Pausar actualización">⏸</button>
                <button id="refresh-btn" class="btn btn-icon" title="Refrescar ahora">↻</button>
                <a href="contabilidad.php" class="btn btn-sm hide-mobile">💵 Caja</a>
                <a href="historial.php" class="btn btn-sm hide-mobile">📜 Historial</a>
                <a href="admin.php" class="btn btn-sm hide-mobile">⚙️ Gestión</a>
                <button id="theme-btn" class="btn btn-icon" title="Cambiar tema">🌙</button>
            </div>
        </header>

        <div id="map"></div>
    </main>
</div>

<!-- ── Modal: movimiento de caja ──────────────────────────────────────────── -->
<div class="modal fade" id="modalMovimiento" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-movimiento">
                <div class="modal-header">
                    <h5 class="modal-title">💰 Movimiento de caja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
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

<!-- ── Modal: nuevo pedido ────────────────────────────────────────────────── -->
<div class="modal fade" id="modalNuevoPedido" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-pedido">
                <div class="modal-header">
                    <h5 class="modal-title">📦 Nuevo pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div>
                        <label class="form-label" for="pedido-cliente">Cliente</label>
                        <input id="pedido-cliente" class="form-control" maxlength="120" required>
                    </div>
                    <div>
                        <label class="form-label" for="pedido-direccion">Dirección de entrega</label>
                        <input id="pedido-direccion" class="form-control" maxlength="255" required>
                    </div>
                    <div>
                        <label class="form-label" for="pedido-repartidor">Repartidor (opcional)</label>
                        <select id="pedido-repartidor" class="form-select"></select>
                    </div>
                    <div id="pedido-error" class="alert alert-danger d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Crear pedido</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: asignar pedido ──────────────────────────────────────────────── -->
<div class="modal fade" id="modalAsignar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">👤 Asignar pedido <span id="asignar-titulo"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="asignar-id">
                <div>
                    <label class="form-label" for="asignar-repartidor">Repartidor</label>
                    <select id="asignar-repartidor" class="form-select"></select>
                </div>
                <div id="asignar-error" class="alert alert-danger d-none"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btn-asignar">Asignar</button>
            </div>
        </div>
    </div>
</div>

<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(function () {
    'use strict';

    var $ = function (id) { return document.getElementById(id); };
    var token = function () { return localStorage.getItem('api_token') || localStorage.getItem('admin_token') || ''; };

    var state = {
        admin: { repartidores: [], pedidos: [] },
        money: { totales: {}, repartidores: [] },
        period: 'today',
        markers: {},
        paused: false,
        search: ''
    };

    var map = null;

    // ── Helpers ──────────────────────────────────────────────────────────────
    function esc(value) {
        return value == null ? '' : String(value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function fmtMoney(value) {
        var n = Number(value) || 0;
        var sign = n < 0 ? '-' : '';
        return sign + '$' + Math.abs(n).toLocaleString('es-CO', { maximumFractionDigits: 0 });
    }

    // YYYY-MM-DD in the browser's timezone (not UTC).
    function todayLocal() {
        var now = new Date();
        return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    }

    function initials(name) {        return String(name || '?').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase() || '?';
    }

    function statusColor(estado) {
        var e = String(estado || '').toLowerCase();
        if (e.indexOf('disponible') !== -1 || e === 'libre') return '#15803d';
        if (e.indexOf('entrega') !== -1 || e.indexOf('camino') !== -1) return '#1d4ed8';
        if (e.indexOf('entregado') !== -1) return '#0f766e';
        if (e.indexOf('no disponible') !== -1 || e.indexOf('desconectado') !== -1) return '#475569';
        return '#b45309';
    }

    function lastSeen(row) {
        var s = row.segundos_desde_actualizacion;
        if (s === null || s === undefined || s === '') {
            return { text: 'Sin ubicación', short: 'sin señal', stale: true, clock: '—' };
        }
        var secs = Math.max(0, Number(s));
        var when = new Date(Date.now() - secs * 1000);
        var clock = when.toLocaleTimeString('es-CO', { hour12: false });
        var short = secs < 60 ? 'hace ' + secs + ' s'
            : secs < 3600 ? 'hace ' + Math.floor(secs / 60) + ' min'
            : 'hace ' + Math.floor(secs / 3600) + ' h';
        return { text: short + ' · ' + clock, short: short, stale: secs > 300, clock: clock };
    }

    function toast(message, ok) {
        var el = document.createElement('div');
        el.className = 'toast-flat' + (ok === false ? ' bad' : '');
        el.textContent = message;
        $('toast-container').appendChild(el);
        setTimeout(function () { el.remove(); }, 3500);
    }

    function logout() {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('api_token');
        localStorage.removeItem('repartidor_id');
        localStorage.removeItem('rol');
        window.location.replace('login.php');
    }

    // ── API ─────────────────────────────────────────────────────────────────
    async function apiGet(url) {
        var res = await fetch(url, {
            headers: { 'Authorization': 'Bearer ' + token() },
            cache: 'no-store'
        });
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

    function setConnection(ok, detail) {
        var tag = $('status-tag');
        tag.className = 'pill' + (ok ? '' : ' bad');
        tag.textContent = ok ? 'Conectado' : 'Sin conexión';
        tag.title = detail || '';
        if (ok) $('last-refresh').textContent = new Date().toLocaleTimeString('es-CO', { hour12: false });
    }

    async function fetchAdmin() {
        try {
            var data = await apiGet('api/get_admin_data.php');
            if (data.status !== 'success') throw new Error(data.message || 'Error de datos');
            state.admin = data;
            setConnection(true);
        } catch (e) {
            if (e.message !== 'Sesión expirada') setConnection(false, e.message);
        }
    }

    async function fetchMoney() {
        try {
            var data = await apiGet('api/movimientos.php?action=resumen&period=' + encodeURIComponent(state.period));
            if (data.status !== 'success') throw new Error(data.message || 'Error de caja');
            state.money = data;
        } catch (e) {
            if (e.message !== 'Sesión expirada') console.error('Caja:', e);
        }
    }

    async function refreshAll() {
        await Promise.allSettled([fetchAdmin(), fetchMoney()]);
        render();
    }

    // ── Render ─────────────────────────────────────────────────────────────
    function ridersById() {
        var m = new Map();
        state.admin.repartidores.forEach(function (r) { m.set(Number(r.id_repartidor), r); });
        return m;
    }

    function moneyById() {
        var m = new Map();
        (state.money.repartidores || []).forEach(function (r) { m.set(Number(r.id_repartidor), r); });
        return m;
    }

    function ordersByRider() {
        var m = new Map();
        state.admin.pedidos.forEach(function (p) {
            if (p.estado === 'entregado' || !p.id_repartidor) return;
            var id = Number(p.id_repartidor);
            m.set(id, (m.get(id) || 0) + 1);
        });
        return m;
    }

    function render() {
        renderStats();
        renderMoney();
        renderRiders();
        renderOrders();
        renderMap();
    }

    function renderStats() {
        var riders = state.admin.repartidores;
        var online = riders.filter(function (r) { return !lastSeen(r).stale; }).length;
        $('stat-riders').textContent = riders.length;
        $('stat-online').textContent = online;
        $('stat-orders').textContent = state.admin.pedidos.length;
        $('stat-balance').textContent = fmtMoney((state.money.totales || {}).balance || 0);
        $('fleet-count').textContent = riders.length;
        $('order-count').textContent = state.admin.pedidos.length;
    }

    function renderMoney() {
        var t = state.money.totales || {};
        $('money-ingresos').textContent = fmtMoney(t.ingresos || 0);
        $('money-costos').textContent = fmtMoney(t.costos || 0);
        $('money-gastos').textContent = fmtMoney(t.gastos || 0);
        $('money-balance').textContent = fmtMoney(t.balance || 0);
    }

    function riderCard(r) {
        var seen = lastSeen(r);
        var money = moneyById().get(Number(r.id_repartidor)) || {};
        var orders = ordersByRider().get(Number(r.id_repartidor)) || 0;
        var hasCoords = r.latitud !== null && r.latitud !== '' && r.longitud !== null && r.longitud !== '';
        return '' +
            '<article class="rider-card" data-uid="' + Number(r.id_repartidor) + '"' +
                (hasCoords ? ' data-lat="' + Number(r.latitud) + '" data-lng="' + Number(r.longitud) + '"' : '') + '>' +
                '<div class="rider-top">' +
                    '<span class="avatar" style="background:' + statusColor(r.estado) + '">' + esc(initials(r.nombre_completo)) + '</span>' +
                    '<div class="rider-name">' +
                        '<strong>' + esc(r.nombre_completo) + '</strong>' +
                        '<small title="' + esc(r.ultima_actualizacion || '') + '">' + esc(seen.text) + '</small>' +
                    '</div>' +
                    '<span class="dot' + (seen.stale ? ' stale' : '') + '" title="' + (seen.stale ? 'Sin señal reciente' : 'En línea') + '"></span>' +
                '</div>' +
                '<div class="rider-chips">' +
                    '<span class="chip">' + esc(r.estado) + '</span>' +
                    '<span class="chip">' + orders + ' pedido' + (orders === 1 ? '' : 's') + '</span>' +
                    (seen.stale ? '<span class="chip warn">sin señal</span>' : '') +
                '</div>' +
                '<div class="rider-money">' +
                    '<div><span>Ingreso</span><b>' + fmtMoney(money.ingresos) + '</b></div>' +
                    '<div><span>Costo</span><b>' + fmtMoney(money.costos) + '</b></div>' +
                    '<div><span>Gasto</span><b>' + fmtMoney(money.gastos) + '</b></div>' +
                '</div>' +
                '<div class="rider-actions">' +
                    '<button class="btn btn-sm" data-action="focus">🗺 Ver en mapa</button>' +
                    '<button class="btn btn-sm btn-primary" data-action="mov">＋ Movimiento</button>' +
                '</div>' +
            '</article>';
    }

    function renderRiders() {
        var q = state.search;
        var rows = state.admin.repartidores.filter(function (r) {
            if (!q) return true;
            return String(r.nombre_completo || '').toLowerCase().indexOf(q) !== -1
                || String(r.estado || '').toLowerCase().indexOf(q) !== -1;
        });
        $('rider-cards').innerHTML = rows.length
            ? rows.map(riderCard).join('')
            : '<div class="empty">Sin repartidores que coincidan.</div>';
    }

    function orderCard(p) {
        var rider = ridersById().get(Number(p.id_repartidor));
        return '' +
            '<article class="order-card" data-order="' + Number(p.id_pedido) + '">' +
                '<div class="order-top">' +
                    '<strong>#' + Number(p.id_pedido) + ' · ' + esc(p.cliente_nombre) + '</strong>' +
                    '<span class="chip">' + esc(p.estado) + '</span>' +
                '</div>' +
                '<p class="order-dir">📍 ' + esc(p.direccion_entrega) + '</p>' +
                '<div class="order-foot">' +
                    '<small>' + (rider ? '🛵 ' + esc(rider.nombre_completo) : 'Sin asignar') + '</small>' +
                    '<button class="btn btn-sm" data-action="assign">Asignar</button>' +
                '</div>' +
            '</article>';
    }

    function renderOrders() {
        var q = state.search;
        var rows = state.admin.pedidos.filter(function (p) {
            if (!q) return true;
            return String(p.cliente_nombre || '').toLowerCase().indexOf(q) !== -1
                || String(p.direccion_entrega || '').toLowerCase().indexOf(q) !== -1
                || String(p.estado || '').toLowerCase().indexOf(q) !== -1;
        });
        $('order-list').innerHTML = rows.length
            ? rows.map(orderCard).join('')
            : '<div class="empty">Sin pedidos activos.</div>';
    }

    function renderMap() {
        if (!map) return;
        var seen = {};
        state.admin.repartidores.forEach(function (r) {
            if (r.latitud === null || r.latitud === '' || r.longitud === null || r.longitud === '') return;
            var id = Number(r.id_repartidor);
            var lat = Number(r.latitud);
            var lng = Number(r.longitud);
            var seenInfo = lastSeen(r);
            var popup = '<div class="map-pop">' +
                '<strong>' + esc(r.nombre_completo) + '</strong>' +
                '<span>' + esc(r.estado) + '</span>' +
                '<small>Última ubicación: ' + esc(seenInfo.clock) + ' (' + esc(seenInfo.short) + ')</small>' +
                '</div>';
            seen[id] = true;
            if (state.markers[id]) {
                state.markers[id].setLatLng([lat, lng]);
                state.markers[id].setStyle({ fillColor: statusColor(r.estado) });
                state.markers[id].getPopup().setContent(popup);
            } else {
                state.markers[id] = L.circleMarker([lat, lng], {
                    radius: 9, weight: 2, color: '#fff',
                    fillColor: statusColor(r.estado), fillOpacity: 1
                }).addTo(map).bindPopup(popup);
            }
        });
        Object.keys(state.markers).forEach(function (id) {
            if (!seen[Number(id)]) {
                map.removeLayer(state.markers[id]);
                delete state.markers[id];
            }
        });
    }

    function focusRider(uid) {
        var rider = ridersById().get(uid);
        var marker = state.markers[uid];
        if (!rider || !marker) { toast('Ese rider no tiene ubicación todavía', false); return; }
        map.setView(marker.getLatLng(), 17);
        marker.openPopup();
        if (window.matchMedia('(max-width: 991px)').matches) {
            sidebarOpen = false;
            applySidebar();
        }
    }

    // ── Interaction ────────────────────────────────────────────────────────
    $('rider-cards').addEventListener('click', function (e) {
        var card = e.target.closest('.rider-card');
        if (!card) return;
        var uid = Number(card.dataset.uid);
        var action = e.target.closest('[data-action]');
        if (action && action.dataset.action === 'mov') {
            openMovimiento(uid);
            return;
        }
        focusRider(uid);
    });

    $('order-list').addEventListener('click', function (e) {
        var card = e.target.closest('.order-card');
        if (!card) return;
        if (e.target.closest('[data-action="assign"]')) {
            openAsignar(Number(card.dataset.order));
        }
    });

    $('global-search').addEventListener('input', function (e) {
        state.search = e.target.value.trim().toLowerCase();
        renderRiders();
        renderOrders();
    });

    $('period-tabs').addEventListener('click', function (e) {
        var tab = e.target.closest('[data-period]');
        if (!tab) return;
        state.period = tab.dataset.period;
        Array.prototype.forEach.call(document.querySelectorAll('#period-tabs .tab'), function (b) {
            b.classList.toggle('active', b === tab);
        });
        fetchMoney().then(render);
    });

    $('pause-btn').addEventListener('click', function () {
        state.paused = !state.paused;
        $('pause-btn').textContent = state.paused ? '▶' : '⏸';
        $('pause-btn').classList.toggle('btn-primary', state.paused);
        toast(state.paused ? 'Actualización pausada' : 'Actualización reanudada');
    });

    $('refresh-btn').addEventListener('click', refreshAll);
    $('logout-btn').addEventListener('click', logout);

    // ── Theme ──────────────────────────────────────────────────────────────
    function applyTheme() {
        var dark = localStorage.getItem('theme') === 'dark';
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        $('theme-btn').textContent = dark ? '☀️' : '🌙';
    }
    $('theme-btn').addEventListener('click', function () {
        localStorage.setItem('theme', localStorage.getItem('theme') === 'dark' ? 'light' : 'dark');
        applyTheme();
    });

    // ── Sidebar ────────────────────────────────────────────────────────────
    var mq = window.matchMedia('(max-width: 991px)');
    var sidebarOpen = !mq.matches;

    function applySidebar() {
        var sidebar = $('sidebar');
        if (mq.matches) {
            sidebar.classList.toggle('open', sidebarOpen);
            sidebar.classList.remove('collapsed');
            $('sidebar-backdrop').classList.toggle('show', sidebarOpen);
        } else {
            sidebar.classList.toggle('collapsed', !sidebarOpen);
            sidebar.classList.remove('open');
            $('sidebar-backdrop').classList.remove('show');
        }
        setTimeout(function () { if (map) map.invalidateSize(); }, 250);
    }

    $('menu-btn').addEventListener('click', function () { sidebarOpen = !sidebarOpen; applySidebar(); });
    $('sidebar-backdrop').addEventListener('click', function () { sidebarOpen = false; applySidebar(); });
    mq.addEventListener('change', function () { sidebarOpen = !mq.matches; applySidebar(); });

    // ── Rider options ──────────────────────────────────────────────────────
    function riderOptions(selected) {
        var rows = state.admin.repartidores;
        if (!rows.length) return '<option value="">Sin repartidores activos</option>';
        return rows.map(function (r) {
            var id = Number(r.id_repartidor);
            return '<option value="' + id + '"' + (id === Number(selected) ? ' selected' : '') + '>' + esc(r.nombre_completo) + '</option>';
        }).join('');
    }

    // ── Movimiento modal ───────────────────────────────────────────────────
    function openMovimiento(uid) {
        if (!state.admin.repartidores.length) { toast('No hay repartidores activos', false); return; }
        $('form-movimiento').reset();
        $('mov-rider').innerHTML = riderOptions(uid);
        $('mov-fecha').value = todayLocal();
        $('mov-error').classList.add('d-none');
        new bootstrap.Modal($('modalMovimiento')).show();
    }
    $('btn-mov').addEventListener('click', function () { openMovimiento(null); });

    $('form-movimiento').addEventListener('submit', async function (e) {
        e.preventDefault();
        var err = $('mov-error');
        err.classList.add('d-none');
        try {
            var data = await apiPost('api/movimientos.php?action=crear', {
                tipo: $('mov-tipo').value,
                id_repartidor: Number($('mov-rider').value),
                concepto: $('mov-concepto').value.trim(),
                monto: Number($('mov-monto').value),
                fecha: $('mov-fecha').value
            });
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance($('modalMovimiento')).hide();
            toast('Movimiento registrado');
            await fetchMoney();
            render();
        } catch (error) {
            err.textContent = error.message;
            err.classList.remove('d-none');
        }
    });

    // ── Order modals ───────────────────────────────────────────────────────
    $('modalNuevoPedido').addEventListener('show.bs.modal', function () {
        $('pedido-repartidor').innerHTML = '<option value="">Sin asignar</option>' + riderOptions(null);
    });
    $('form-pedido').addEventListener('submit', async function (e) {
        e.preventDefault();
        var err = $('pedido-error');
        err.classList.add('d-none');
        try {
            var data = await apiPost('api/pedidos.php?action=crear', {
                cliente_nombre: $('pedido-cliente').value.trim(),
                direccion_entrega: $('pedido-direccion').value.trim(),
                id_repartidor: Number($('pedido-repartidor').value) || 0
            });
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance($('modalNuevoPedido')).hide();
            $('form-pedido').reset();
            toast('Pedido creado');
            await fetchAdmin();
            render();
        } catch (error) {
            err.textContent = error.message;
            err.classList.remove('d-none');
        }
    });

    function openAsignar(id) {
        var pedido = state.admin.pedidos.find(function (p) { return Number(p.id_pedido) === Number(id); });
        $('asignar-id').value = id;
        $('asignar-titulo').textContent = pedido ? '#' + id + ' · ' + (pedido.cliente_nombre || '') : '#' + id;
        $('asignar-repartidor').innerHTML = '<option value="">Sin asignar</option>' + riderOptions(pedido ? pedido.id_repartidor : null);
        $('asignar-error').classList.add('d-none');
        new bootstrap.Modal($('modalAsignar')).show();
    }

    $('btn-asignar').addEventListener('click', async function () {
        var err = $('asignar-error');
        err.classList.add('d-none');
        try {
            var data = await apiPost('api/pedidos.php?action=asignar', {
                id_pedido: Number($('asignar-id').value),
                id_repartidor: Number($('asignar-repartidor').value) || 0
            });
            if (data.status !== 'success') throw new Error(data.message || 'Error');
            bootstrap.Modal.getInstance($('modalAsignar')).hide();
            toast('Pedido asignado');
            await fetchAdmin();
            render();
        } catch (error) {
            err.textContent = error.message;
            err.classList.remove('d-none');
        }
    });

    // ── Map ────────────────────────────────────────────────────────────────
    map = L.map('map', { zoomControl: false }).setView([3.68472, -76.31361], 14);
    L.control.zoom({ position: 'bottomright' }).addTo(map);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    // ── Boot ───────────────────────────────────────────────────────────────
    applyTheme();
    applySidebar();
    refreshAll();

    setInterval(function () {
        if (!document.hidden && !state.paused) fetchAdmin().then(render);
    }, 5000);

    setInterval(function () {
        if (!document.hidden) fetchMoney().then(render);
    }, 15000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refreshAll();
    });
})();
</script>

</body>
</html>
