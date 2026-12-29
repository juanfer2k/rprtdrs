<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Monitor de Repartidores</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <link rel="stylesheet" href="style-retro.css" />
    <style>
        /* ── Tokens: flat, solid colours, no borders ─────────────────────────── */
        :root {
            --bg: #f0f4f8;
            --surface: #ffffff;
            --surface-dark: #e8ecf0;
            --ink: #1d2939;
            --muted: #5a6b7d;
            --brand-primary: #0066cc;
            --brand-secondary: #0055aa;
            --brand-accent: #004477;
            --green: #00aa55;
            --red: #cc0000;
            --amber: #ddaa00;
            --blue: #0066ff;
            --money-ingreso: #009944;
            --money-costo: #995500;
            --money-gasto: #cc3300;
            --money-balance: #0066cc;
            --chip-ingreso: #006622;
            --chip-costo: #663300;
            --chip-gasto: #aa1100;
            --chip-info: #004477;
            --radius-sm: 2px;
            --radius-md: 4px;
            --radius-lg: 8px;
            --border-thin: 1px;
            --border-medium: 2px;
            --border-thick: 4px;
            --shadow-small: 0 1px 2px rgba(0,0,0,0.1);
            --shadow-medium: 0 2px 4px rgba(0,0,0,0.15);
            --shadow-large: 0 4px 8px rgba(0,0,0,0.2);
            color-scheme: light;
        }
        [data-theme="dark"] {
            --bg: #0b0f14;
            --surface: #121820;
            --surface-2: #1a222d;
            --surface-3: #232d3a;
            --ink: #e6edf5;
            --muted: #98a6b7;
            --brand-primary: #2dd4bf;
            --brand-secondary: #14b8a6;
            --chip-ingreso: #4ade80;
            --chip-costo: #fbbf24;
            --chip-gasto: #f87171;
            --chip-info: #60a5fa;
            --shadow-small: 0 1px 2px rgba(0, 0, 0, .4);
        }

        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--ink);
            overflow: hidden;
        }
        h1, h2, h3, h4, h5, h6, p { margin: 0; }
        button, input, select, textarea { font: inherit; }

        /* --- Brand / Logo --- */
.logo-link { display: inline-flex; align-items: center; gap: 6px; text-decoration: none; color: inherit; }
.logo-img { width: 32px; height: 32px; border-radius: var(--radius-sm); object-fit: contain; background: var(--surface); border: var(--border-thin) solid var(--muted); transition: transform .12s, border-color .12s; }
.logo-img:hover { transform: scale(1.05); border-color: var(--brand-primary); }
.logo-text { font-size: .9rem; font-weight: 600; color: var(--brand-primary); }

/* --- Analog 60-70s Theme Switch --- */
.analog-switch { display: flex; align-items: center; gap: 5px; }
.analog-switch input { display: none; }
.analog-switch .switch-ball { width: 18px; height: 18px; border: var(--border-thin) solid var(--muted); border-radius: 50%; background: var(--surface); transition: transform .2s, background .2s; cursor: pointer; }
.analog-switch input:checked + .switch-ball { transform: translateX(36px); background: var(--brand-primary); }

/* --- Shell --- */
        #layout { display: flex; height: 100dvh; width: 100%; }
        #main-col { flex: 1; display: flex; flex-direction: column; gap: 10px; padding: 10px; }

        /* --- Header / Top Bar --- */
        .app-header, .admin-nav, .top-bar {
            flex-shrink: 0;
            background: var(--surface-dark);
            color: var(--ink);
            padding: 8px 12px;
            padding-top: calc(8px + env(safe-area-inset-top));
            display: flex;
            align-items: center;
            border-bottom: var(--border-thick) solid var(--brand-primary);
            z-index: 1100;
        }
        .app-header .logo, .top-brand img { height: 32px; margin-right: 8px; }
        .app-header h1, .admin-nav h2, .top-brand strong { margin: 0; font-size: 1em; }

        /* --- Navigation --- */
        .admin-nav nav { margin-left: auto; }
        .admin-nav .nav-link {
            color: var(--muted); text-decoration: none; padding: 6px 10px;
            margin: 0 4px; border-radius: var(--radius-sm);
            border: var(--border-thin) solid transparent;
            font-size: .75rem; transition: all .12s;
        }
        .admin-nav .nav-link:hover { background: var(--surface); color: var(--brand-primary); border-color: var(--border-thin); }
        .admin-nav .nav-link.active {
            background: var(--brand-primary); color: #fff;
            border-color: var(--border-thin);
        }

        /* --- Sidebar --- */
        #sidebar {
            width: 320px; min-width: 320px; height: 100%;
            background: var(--surface); overflow-y: auto;
            border-right: var(--border-thick) solid var(--brand-primary);
            flex-shrink: 0; scrollbar-width: thin;
        }
        #sidebar.collapsed { width: 0; min-width: 0; opacity: 0; overflow: hidden; }
        #sidebar-inner { padding: 12px; }

        .side-head {
            display: flex; align-items: center; justify-content: space-between;
            gap: 6px; padding: 6px 12px; margin-bottom: 6px;
        }
        .side-title {
            font-size: .65rem; text-transform: uppercase; letter-spacing: .08em;
            color: var(--muted); font-weight: 700;
        }
        .counter {
            font-size: .62rem; font-weight: 700; color: var(--muted);
            background: var(--surface-dark); padding: 1px 6px;
            border-radius: 999px; margin-left: 6px;
        }

        /* --- Sections --- */
        .side-section { padding: 6px 10px; display: flex; flex-direction: column; gap: 6px; border-bottom: var(--border-thin) solid var(--surface-dark); }
        .side-section:last-child { border-bottom: none; }

        /* --- Stats --- */
        .stat-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; padding: 4px 10px 6px; }
        .stat {
            background: var(--surface); border-radius: var(--radius-sm);
            padding: 6px 8px; display: flex; flex-direction: column; gap: 1px;
        }
        .stat span { font-size: .58rem; text-transform: uppercase; letter-spacing: .07em; color: var(--muted); font-weight: 600; }
        .stat b { font-size: 1.1rem; letter-spacing: -.02em; }

        /* --- Money --- */
        .money-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; }
        .money {
            background: var(--surface); border-radius: var(--radius-sm);
            padding: 6px 8px; color: #fff; display: flex; flex-direction: column; gap: 1px; min-width: 0;
            border: var(--border-thin) solid var(--surface-dark);
        }
        .money span { font-size: .55rem; text-transform: uppercase; letter-spacing: .06em; opacity: .85; font-weight: 600; }
        .money b { font-size: .95rem; letter-spacing: -.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .money.ingreso { background: var(--money-ingreso); border-color: var(--money-ingreso); }
        .money.costo   { background: var(--money-costo); border-color: var(--money-costo); }
        .money.gasto   { background: var(--money-gasto); border-color: var(--money-gasto); }
        .money.balance { background: var(--money-balance); border-color: var(--money-balance); }

        /* --- Tabs --- */
        .tabs { display: flex; background: var(--surface-dark); border-radius: var(--radius-sm); padding: 2px 3px; gap: 1px; }
        .tab {
            flex: 1; border: 0; border-radius: var(--radius-sm);
            background: transparent; color: var(--muted);
            padding: 5px 4px; font-size: .68rem; font-weight: 600;
            cursor: pointer; transition: background .12s, color .12s;
        }
        .tab.active { background: var(--surface); color: var(--ink); box-shadow: var(--shadow-small); }

        /* --- Buttons --- */
        .btn {
            border: var(--border-thin) solid transparent;
            border-radius: var(--radius-sm);
            padding: 6px 10px; font-weight: 600; font-size: .78rem;
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            cursor: background: transparent; color: var(--muted);
            transition: all .12s; white-space: nowrap;
        }
        .btn:hover { background: var(--surface); color: var(--brand-primary); border-color: var(--border-thin); }
        .btn:active { background: var(--surface-dark); transform: scale(.98); }
        .btn:focus-visible { outline: 1px solid var(--brand-primary); outline-offset: 1px; }
        .btn-primary { background: var(--brand-primary); color: #fff; border-color: var(--border-thin); }
        .btn-primary:hover { background: var(--brand-secondary); }
        .btn-danger { background: var(--red); color: #fff; border-color: var(--border-thin); }
        .btn-ghost { background: transparent; color: var(--muted); border-color: var(--border-thin); }
        .btn-small { padding: 4px 8px; font-size: .68rem; border-radius: var(--radius-sm); }
        .btn-icon { width: 30px; height: 30px; padding: 0; border-radius: var(--radius-sm); font-size: .9rem; }

        /* --- Rider / order cards --- */
        .rider-card {
            background: var(--surface); border-radius: var(--radius-md);
            padding: 8px; display: flex; flex-direction: column; gap: 6px; cursor: pointer;
            border: var(--border-thin) solid var(--surface-dark);
            transition: border-color .12s, box-shadow .12s;
        }
        .rider-card:hover { border-color: var(--brand-primary); box-shadow: var(--shadow-small); }
        .rider-card:active { border-color: var(--brand-secondary); }
        .rider-top { display: flex; align-items: center; gap: 6px; min-width: 0; }
        .avatar {
            width: 32px; height: 32px; border-radius: var(--radius-sm);
            display: grid; place-items: center; color: #fff; font-weight: 600; font-size: .7rem;
            flex-shrink: 0; border: var(--border-thin) solid #fff;
        }
        .rider-name { display: flex; flex-direction: column; min-width: 0; gap: 1px; }
        .rider-name strong { font-size: .75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rider-name small { font-size: .58rem; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dot {
            width: 7px; height: 7px; border-radius: 50%; margin-left: auto; flex-shrink: 0;
            border: var(--border-thin) solid #fff; background: var(--green);
        }
        .dot.stale { background: var(--red); box-shadow: 0 0 0 2px rgba(204,0,0,0.16); }

        .rider-chips { display: flex; flex-wrap: wrap; gap: 3px; }
        .chip {
            font-size: .58rem; font-weight: 500; padding: 2px 6px;
            border-radius: 999px; background: var(--surface); color: var(--muted);
            white-space: nowrap; border: var(--border-thin) solid var(--surface-dark);
        }
        .chip.warn { background: rgba(204,0,0,0.12); color: var(--chip-gasto); border-color: var(--border-thin); }

        .rider-money { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px; }
        .rider-money div {
            background: var(--surface); border-radius: var(--radius-sm);
            padding: 4px 5px; display: flex; flex-direction: column; min-width: 0;
            border: var(--border-thin) solid var(--surface-dark);
        }
        .rider-money span { font-size: .5rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 600; }
        .rider-money b { font-size: .65rem; letter-spacing: -.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .rider-actions { display: flex; gap: 4px; }
        .rider-actions .btn { flex: 1; }

        .order-card {
            background: var(--surface); border-radius: var(--radius-md);
            padding: 8px; display: flex; flex-direction: column; gap: 4px;
            border: var(--border-thin) solid var(--surface-dark);
            transition: border-color .12s;
        }
        .order-card:hover { border-color: var(--brand-primary); }
        .order-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .order-dir { font-size: .68rem; color: var(--muted); }
        .order-foot { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .order-foot small { font-size: .58rem; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .empty { text-align: center; color: var(--muted); font-size: .78rem; padding: 12px 0; }

        /* --- Main column --- */
        #main-col {
            flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 10px; padding: 10px;
        }
        .top-bar {
            background: var(--surface); border-radius: var(--radius-lg);
            padding: 8px 10px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; flex-shrink: 0;
        }
        .top-brand { margin-right: auto; }
        .top-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

        /* --- Modals --- */
        .modal-content { background: var(--surface); color: var(--ink); border: 0; border-radius: var(--radius-md); }
        .modal-header, .modal-footer { border: 0; }
        .modal-body { display: flex; flex-direction: column; gap: 8px; }
        .form-label { font-size: .65rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; margin: 0; }
        .form-control, .form-select {
            width: 100%; padding: 6px 8px; border-radius: var(--radius-sm);
            border: var(--border-thin) solid var(--muted); background: var(--surface); color: var(--ink);
            font-size: .82rem; color-scheme: dark;
        }
        .form-control:focus, .form-select:focus {
            outline: 0; border-color: var(--brand-primary);
            box-shadow: 0 0 0 1px var(--brand-primary);
        }
        .form-control::placeholder, .search::placeholder { color: var(--muted); opacity: 1; }
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover,
        .form-control:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--ink);
            -webkit-box-shadow: 0 0 0 1000px var(--surface-2) inset; caret-color: var(--ink);
        }
        option { background: var(--surface); color: var(--ink); }

        /* --- Alerts --- */
        .alert {
            border: var(--border-thin) solid var(--muted);
            border-radius: var(--radius-sm);
            font-size: .75rem; padding: 6px 10px; background: var(--surface);
            color: var(--ink); transition: background .12s, border-color .12s;
        }
        .alert.bad { border-color: var(--red); background: rgba(204,0,0,0.08); color: var(--red); }

        /* --- Toast --- */
        #toast-container {
            position: fixed; bottom: 10px; right: 10px; z-index: 3000; display: flex; flex-direction: column; gap: 6px;
        }
        .toast-flat {
            background: var(--ink); color: var(--surface);
            padding: 8px 10px; border-radius: var(--radius-sm);
            font-size: .78rem; font-weight: 500;
            box-shadow: var(--shadow-medium); animation: toastIn .18s ease;
        }
        .toast-flat.bad { background: var(--money-gasto); color: #fff; }
        @keyframes toastIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

        /* --- Responsive --- */
        @media (max-width: 991px) {
            #sidebar {
                position: fixed; top: 0; bottom: 0; left: 0;
                width: min(90vw, 370px); min-width: 0;
                z-index: 1200; transform: translateX(-102%);
                transition: transform .22s ease;
                opacity: 1;
                box-shadow: var(--shadow-medium);
            }
            #sidebar.open { transform: translateX(0); }
            #sidebar.collapsed { width: min(90vw, 370px); min-width: 0; opacity: 1; }
            #sidebar-inner { min-width: 0; }
            #main-col { padding: 6px; }
            .top-bar { padding: 6px 6px; }
            .top-brand span { display: none; }
            .top-actions .hide-mobile { display: none; }
            #map { min-height: 220px; }
        }
        @media (max-width: 420px) {
            .stat-grid, .money-grid { grid-template-columns: repeat(2, 1fr); }
            .top-actions { gap: 4px; }
        }
    </style>
</head>

<body>

<!-- Auth gate + theme before first paint. -->
<script>
    (function () {
        if (!localStorage.getItem('admin_token') && !localStorage.getItem('api_token')) {
            window.location.replace('login.php');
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
            <a href="index.php" class="logo-link">
                <img src="assets/imgs/logo.png" alt="Logo" class="logo-img">
                <span class="logo-text">Monitor</span>
            </a>
            <div class="top-actions">
                <span id="status-tag" class="pill">Conectado</span>
                <span id="last-refresh" class="muted small hide-mobile">—</span>
                <button id="pause-btn" class="btn btn-icon" title="Pausar actualización">⏸</button>
                <button id="refresh-btn" class="btn btn-icon" title="Refrescar ahora">↻</button>
                <a href="contabilidad.php" class="btn btn-sm hide-mobile">💵 Caja</a>
                <a href="historial.php" class="btn btn-sm hide-mobile">📜 Historial</a>
                <a href="admin.php" class="btn btn-sm hide-mobile">⚙️ Gestión</a>
                <!-- Analog 60-70s style theme switch -->
                <div style="display:flex;align-items:center;gap:6px;margin-left:auto;background:var(--surface-dark);border:var(--border-thin) solid var(--muted);border-radius:var(--radius-sm);padding:4px 8px;">
                    <input type="checkbox" id="analog-switch" style="display:none;" onclick="toggleAnalogTheme(this.checked)">
                    <span class="switch-ball" style="width:18px;height:18px;border:var(--border-thin) solid var(--muted);border-radius:50%;background:var(--surface);transition:transform .2s;"></span>
                </div>
                <button id="theme-btn" class="btn btn-icon" title="Cambiar tema">🌙</button>
            </div>
        </header>

        <div id="map"></div>
    </main>
</div>

<!-- ── Modal: movimiento de caja ──────────────────────────────────────────── -->
<div class="modal-content" id="modalMovimiento" style="display:none;background:var(--surface);color:var(--ink);padding:20px;border-radius:var(--radius-md);width:90%;max-width:400px;margin:20px auto;">
    <form id="form-movimiento">
        <div class="modal-header">
            <h5 class="modal-title">💰 Movimiento de caja</h5>
            <button type="button" style="background:transparent;border:none;color:var(--muted);font-size:1.2rem;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">✕</button>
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
            <button type="button" style="width:48%;background:transparent;border:var(--border-thin) solid var(--muted);color:var(--muted);border-radius:var(--radius-sm);padding:6px 10px;float:left;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">Cancelar</button>
            <button type="submit" style="width:48%;background:var(--brand-primary);color:#fff;border:var(--border-thin) solid var(--brand-primary);border-radius:var(--radius-sm);padding:6px 10px;float:right;cursor:primary;" id="btn-save-mov">Guardar</button>
            <div style="clear:both;"></div>
        </div>
    </form>
</div>

<!-- ── Modal: nuevo pedido ────────────────────────────────────────────────── -->
<div class="modal-content" id="modalNuevoPedido" style="display:none;background:var(--surface);color:var(--ink);padding:20px;border-radius:var(--radius-md);width:90%;max-width:400px;margin:20px auto;">
    <form id="form-pedido">
        <div class="modal-header">
            <h5 class="modal-title">📦 Nuevo pedido</h5>
            <button type="button" style="background:transparent;border:none;color:var(--muted);font-size:1.2rem;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">✕</button>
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
            <button type="button" style="width:48%;background:transparent;border:var(--border-thin) solid var(--muted);color:var(--muted);border-radius:var(--radius-sm);padding:6px 10px;float:left;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">Cancelar</button>
            <button type="submit" style="width:48%;background:var(--brand-primary);color:#fff;border:var(--border-thin) solid var(--brand-primary);border-radius:var(--radius-sm);padding:6px 10px;float:right;cursor:pointer;" id="btn-save-pedido">Crear pedido</button>
            <div style="clear:both;"></div>
        </div>
    </form>
</div>

<!-- ── Modal: asignar pedido ──────────────────────────────────────────────── -->
<div class="modal-content" id="modalAsignar" style="display:none;background:var(--surface);color:var(--ink);padding:20px;border-radius:var(--radius-md);width:90%;max-width:400px;margin:20px auto;">
    <div class="modal-header">
        <h5 class="modal-title">👤 Asignar pedido <span id="asignar-titulo"></span></h5>
        <button type="button" style="background:transparent;border:none;color:var(--muted);font-size:1.2rem;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">✕</button>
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
        <button type="button" style="width:48%;background:transparent;border:var(--border-thin) solid var(--muted);color:var(--muted);border-radius:var(--radius-sm);padding:6px 10px;float:left;cursor:pointer;" onclick="this.parentNode.parentNode.style.display='none'">Cancelar</button>
        <button type="button" style="width:48%;background:var(--brand-primary);color:#fff;border:var(--border-thin) solid var(--brand-primary);border-radius:var(--radius-sm);padding:6px 10px;float:right;cursor:pointer;" id="btn-asignar">Asignar</button>
        <div style="clear:both;"></div>
    </div>
</div>

<div id="toast-container"></div>

<script>
    // Auth gate + theme before first paint.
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

        function initials(name) {
            return String(name || '?').trim().split(/\s+/).slice(0, 2).map(function (w) { return w.charAt(0); }).join('').toUpperCase() || '?';
        }

        function statusColor(estado) {
            var e = String(estado || '').toLowerCase();
            if (e.indexOf('disponible') !== -1 || e === 'libre') return '#00aa55';
            if (e.indexOf('entrega') !== -1 || e.indexOf('camino') !== -1) return '#0066cc';
            if (e.indexOf('entregado') !== -1) return '#0066cc';
            if (e.indexOf('no disponible') !== -1 || e.indexOf('desconectado') !== -1) return '#475569';
            return '#ddaa00';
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

        // ── Sound: button click ────────────────────────────────────────────────
        var soundsEnabled = true;
        function playSound() {
            if (!soundsEnabled) return;
            if (!window.Sounds) window.Sounds = window.Sounds || {};
            if (window.Sounds && window.Sounds.button) window.Sounds.button();
        }

        function playRegistradora() {
            if (!soundsEnabled) return;
            if (!window.Sounds) window.Sounds = window.Sounds || {};
            if (window.Sounds && window.Sounds.registradora) window.Sounds.registradora();
        }

        function playMoneda() {
            if (!soundsEnabled) return;
            if (!window.Sounds) window.Sounds = window.Sounds || {};
            if (window.Sounds && window.Sounds.moneda) window.Sounds.moneda();
        }

        function playStateBing(stateKey) {
            if (!soundsEnabled) return;
            if (!window.Sounds) window.Sounds = window.Sounds || {};
            if (window.Sounds && window.Sounds.stateBing) window.Sounds.stateBing(stateKey);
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

        // Sound-enhanced click handlers
        $('rider-cards').addEventListener('click', function (e) {
            var card = e.target.closest('.rider-card');
            if (!card) return;
            var uid = Number(card.dataset.uid);
            var action = e.target.closest('[data-action]');
            if (action && action.dataset.action === 'mov') {
                openMovimiento(uid);
                return;
            }
            playSound(); // Generic button click sound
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
            // Reset form
            var form = $('form-movimiento');
            if (form) { form.style.display = 'none'; }
            if (uid !== null) {
                $('mov-rider').innerHTML = riderOptions(uid);
                $('mov-error').classList.add('d-none');
                // Show modal
                $('modalMovimiento').style.display = 'block';
            }
        }
        $('btn-mov').addEventListener('click', function () { openMovimiento(null); });

        // Handle movimiento form submit
        var movForm = document.getElementById('form-movimiento');
        if (movForm) {
            movForm.addEventListener('submit', async function (e) {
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
                    $('modalMovimiento').style.display = 'none';
                    toast('Movimiento registrado');
                    playRegistradora(); // Sound effect
                    await fetchMoney();
                    render();
                } catch (error) {
                    err.textContent = error.message;
                    err.classList.remove('d-none');
                }
            });
        }

        // ── Order modals ───────────────────────────────────────────────────────
        var nuevoPedidoModal = document.getElementById('modalNuevoPedido');
        if (nuevoPedidoModal) {
            nuevoPedidoModal.addEventListener('show.bs.modal', function () {
                // Bootstrap events removed - handle manually
                var repOptions = $('pedido-repartidor');
                if (repOptions) {
                    repOptions.innerHTML = '<option value="">Sin asignar</option>' + riderOptions(null);
                }
            });
            var pedidoForm = document.getElementById('form-pedido');
            if (pedidoForm) {
                pedidoForm.addEventListener('submit', async function (e) {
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
                        // Hide modal
                        $('modalNuevoPedido').style.display = 'none';
                        toast('Pedido creado');
                        playSound(); // Button click sound
                        await fetchAdmin();
                        render();
                    } catch (error) {
                        err.textContent = error.message;
                        err.classList.remove('d-none');
                    }
                });
            }
        }

        function openAsignar(id) {
            var pedido = state.admin.pedidos.find(function (p) { return Number(p.id_pedido) === Number(id); });
            var hdn = $('asignar-id');
            if (hdn) hdn.value = id;
            var titulo = $('asignar-titulo');
            if (titulo) titulo.textContent = pedido ? '#' + id + ' · ' + (pedido.cliente_nombre || '') : '#' + id;
            var repSelect = $('asignar-repartidor');
            if (repSelect) {
                repSelect.innerHTML = '<option value="">Sin asignar</option>' + riderOptions(pedido ? pedido.id_repartidor : null);
            }
            var error = $('asignar-error');
            if (error) error.classList.add('d-none');
            $('modalAsignar').style.display = 'block';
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
                $('modalAsignar').style.display = 'none';
                toast('Pedido asignado');
                playSound(); // Button click sound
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

    $('theme-btn').addEventListener('click', function () {
        localStorage.setItem('theme', localStorage.getItem('theme') === 'dark' ? 'light' : 'dark');
        applyTheme();
    });

    // ── Analog 60-70s Theme Switch ─────────────────────────────────────────
    (function() {
        var html = document.documentElement;
        var currentTheme = localStorage.getItem('retro-theme') || 'dark';
        html.setAttribute('data-retro-theme', currentTheme);

        var switchInput = document.getElementById('analog-switch');
        var switchBall = document.querySelector('.analog-switch .switch-ball');
        if (switchInput && switchBall) {
            switchInput.checked = currentTheme === 'light';
            switchBall.style.transform = currentTheme === 'light' ? 'translateX(36px)' : 'translateX(0)';
        }

        window.toggleAnalogTheme = function(checked) {
            var newTheme = checked ? 'light' : 'dark';
            currentTheme = newTheme;
            html.setAttribute('data-retro-theme', newTheme);
            localStorage.setItem('retro-theme', newTheme);
            if (switchBall) switchBall.style.transform = newTheme === 'light' ? 'translateX(36px)' : 'translateX(0)';
        };
    })();

    // ── Boot ───────────────────────────────────────────────────────────────
        applyTheme();
        render();
    })();
</script>

</body>
</html>