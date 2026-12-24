<?php // admin.php ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Gestión de Repartidores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ── Tokens: mismo lenguaje visual que panel.php ───────────────────── */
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
            --money-costo: #92400e;
            --money-gasto: #b91c1c;
            --chip-ingreso: #166534;
            --chip-costo: #92400e;
            --chip-gasto: #991b1b;
            --chip-info: #1e40af;
            --shadow: 0 1px 2px rgba(16, 24, 40, .05), 0 8px 24px rgba(16, 24, 40, .06);
            --radius: 14px;
            /* alias para estilos inline heredados */
            --card-bg: var(--surface);
            --text: var(--ink);
            --border: rgba(16, 24, 40, .08);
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
            --border: rgba(255, 255, 255, .09);
            color-scheme: dark;
        }

        * { box-sizing: border-box; }
        html, body { margin: 0; }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--ink);
            transition: background .2s, color .2s;
        }
        h1, h2, h3, h4, h5, h6, p { margin: 0; }

        /* ── Barra superior ────────────────────────────────────────────────── */
        .top-nav {
            background: var(--surface);
            border: 0;
            border-radius: var(--radius);
            padding: 8px 10px;
            margin: 10px 10px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            box-shadow: var(--shadow);
        }
        .top-nav .nav-sub { color: var(--muted); font-size: .8rem; }
        .logo-img { height: 28px; width: 28px; object-fit: contain; }

        /* ── Layout sin márgenes externos ───────────────────────────────────── */
        .container-fluid.px-4 { padding: 0 10px 10px !important; }
        .row { --bs-gutter-x: 10px; --bs-gutter-y: 10px; margin-top: 0 !important; }

        /* ── Botones ───────────────────────────────────────────────────────── */
        .btn {
            border: 0;
            border-radius: 10px;
            font-weight: 700;
            font-size: .8rem;
            padding: 7px 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: transform .12s, filter .12s, background .12s, color .12s;
        }
        .btn:hover { filter: brightness(.96); }
        .btn:active { transform: scale(.97); }
        .btn:focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; box-shadow: none; }
        .btn-sm { padding: 5px 9px; font-size: .72rem; border-radius: 8px; }
        .btn-primary { background: var(--brand-solid); color: #fff; }
        .btn-primary:hover, .btn-primary:focus { background: var(--brand-solid); color: #fff; }
        .btn-outline-primary, .btn-outline-secondary { background: var(--surface-2); color: var(--ink); }
        .btn-outline-primary:hover, .btn-outline-secondary:hover { background: var(--surface-3); color: var(--ink); }
        .btn-outline-danger { background: rgba(220, 38, 38, .1); color: var(--chip-gasto); }
        .btn-outline-danger:hover { background: var(--money-gasto); color: #fff; }
        .btn-outline-warning { background: rgba(217, 119, 6, .12); color: var(--chip-costo); }
        .btn-outline-warning:hover { background: var(--money-costo); color: #fff; }

        /* ── Tarjetas ──────────────────────────────────────────────────────── */
        .card {
            background: var(--surface);
            border: 0;
            border-radius: var(--radius);
            color: var(--ink);
            box-shadow: var(--shadow);
        }
        .card-header {
            background: transparent !important;
            border: 0;
            padding: 14px 16px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .card-header h5 { font-size: .95rem; font-weight: 800; }
        .card-body { padding: 12px 16px 16px; display: flex; flex-direction: column; gap: 8px; }
        .card-body > * { margin: 0 !important; }
        .card-body.p-0 { padding: 8px 0 0 !important; }

        /* ── Tabla ─────────────────────────────────────────────────────────── */
        .table-responsive { border-radius: 12px; }
        .table { --bs-table-bg: transparent; --bs-table-color: var(--ink); margin: 0; }
        .table thead th,
        .table thead.table-light th {
            background: var(--surface-2);
            color: var(--muted);
            border: 0;
            font-size: .66rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 800;
            padding: 9px 12px;
        }
        .table tbody td { border: 0; padding: 10px 12px; vertical-align: middle; font-size: .82rem; }
        .table-hover > tbody > tr:hover > * { --bs-table-bg-state: var(--surface-2); }
        .table th.sortable { cursor: pointer; user-select: none; white-space: nowrap; }
        .table th.sortable:hover { color: var(--ink); }
        .sort-icon { margin-left: 4px; opacity: .4; font-style: normal; }
        .table th.asc .sort-icon, .table th.desc .sort-icon { opacity: 1; }

        /* ── Formularios y modales ─────────────────────────────────────────── */
        .form-label { font-size: .7rem; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .05em; }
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
        .form-control::placeholder { color: var(--muted); }
        .form-check-input { background-color: var(--surface-2); border: 0; }
        .form-check-input:checked { background-color: var(--brand-solid); }
        .form-check-input:focus { box-shadow: 0 0 0 2px var(--brand); }

        .modal-content { background: var(--surface); color: var(--ink); border: 0; border-radius: 16px; }
        .modal-header, .modal-footer { border: 0; padding: 14px 18px; }
        .modal-body { padding: 6px 18px 14px; }
        [data-theme="dark"] .btn-close { filter: invert(1) grayscale(1); }

        .alert { border: 0; border-radius: 10px; font-size: .8rem; padding: 8px 11px; }
        .alert-success { background: rgba(22, 163, 74, .14); color: var(--chip-ingreso); }
        .alert-danger  { background: rgba(220, 38, 38, .14); color: var(--chip-gasto); }
        hr { opacity: .1; }
        .status-badge { font-size: .68rem; }
        .text-success { color: var(--chip-ingreso) !important; }
        .text-primary { color: var(--chip-info) !important; }
        .badge.bg-success { background: #15803d !important; color: #fff !important; }
        .badge.bg-primary { background: #1d4ed8 !important; color: #fff !important; }
        .badge.bg-warning { background: #fbbf24 !important; color: #111827 !important; }
        .badge.bg-info { background: #0e7490 !important; color: #fff !important; }
        .badge.bg-secondary { background: #475569 !important; color: #fff !important; }
        .badge.bg-light { background: var(--surface-3) !important; color: var(--ink) !important; }

        /* Contraste en controles nativos: options, date pickers y autofill */
        option { background: var(--surface); color: var(--ink); }
        .form-control, .form-select { -webkit-text-fill-color: var(--ink); }
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover,
        .form-control:-webkit-autofill:focus {
            -webkit-text-fill-color: var(--ink);
            -webkit-box-shadow: 0 0 0 1000px var(--surface-2) inset;
            caret-color: var(--ink);
        }

        #toast-container { position: fixed; bottom: 16px; right: 16px; z-index: 9999; display: flex; flex-direction: column; gap: 6px; }
        #toast-container .alert { box-shadow: var(--shadow); margin: 0; }

        @media (max-width: 576px) {
            .top-nav { margin: 8px 8px 0; padding: 7px 8px; }
            .container-fluid.px-4 { padding: 0 8px 8px !important; }
            .card-header { padding: 12px 12px 0; }
            .card-body { padding: 10px 12px 12px; }
            .table tbody td { padding: 8px 9px; font-size: .78rem; }
        }
    </style>
</head>
<body>

<script>
    // Apply theme before render to avoid flash
    if (localStorage.getItem('theme') === 'dark') document.documentElement.setAttribute('data-theme', 'dark');

    // Use api_token (always set on login) with fallback to admin_token for legacy sessions
    const _tok = localStorage.getItem('api_token') || localStorage.getItem('admin_token');
    if (!_tok) window.location.href = 'login.php';
</script>

<!-- ── Navbar ─────────────────────────────────────────────────────────────── -->
<nav class="top-nav">
    <img src="assets/imgs/logo.png" class="logo-img" alt="Logo">
    <strong>Repartidores</strong>
    <span class="nav-sub">/ Gestión</span>
    <div class="ms-auto d-flex align-items-center gap-2">
        <a href="panel.php" class="btn btn-outline-primary btn-sm">🗺 Monitor</a>
        <a href="contabilidad.php" class="btn btn-outline-primary btn-sm">💵 Contabilidad</a>
        <a href="historial.php" class="btn btn-outline-primary btn-sm">📜 Historial</a>
        <button id="theme-btn" class="btn btn-outline-secondary btn-sm" onclick="toggleTheme()" title="Cambiar tema">🌙</button>
        <button class="btn btn-outline-danger btn-sm" onclick="logout()">Salir</button>
    </div>
</nav>

<!-- ── Content ────────────────────────────────────────────────────────────── -->
<div class="container-fluid px-4">
    <div class="row g-4">

        <!-- Tabla -->
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0">🚚 Repartidores</h5>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                        + Nuevo
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3 sortable" data-col="id_repartidor">ID <em class="sort-icon">↕</em></th>
                                    <th class="sortable" data-col="nombre_completo">Nombre <em class="sort-icon">↕</em></th>
                                    <th class="sortable" data-col="username">Usuario <em class="sort-icon">↕</em></th>
                                    <th class="sortable" data-col="telefono">Teléfono <em class="sort-icon">↕</em></th>
                                    <th class="sortable" data-col="estado">Estado <em class="sort-icon">↕</em></th>
                                    <th class="sortable" data-col="activo">Activo <em class="sort-icon">↕</em></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="tabla-repartidores">
                                <tr><td colspan="7" class="text-center py-5">
                                    <div class="spinner-border spinner-border-sm text-primary"></div>
                                </td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Resumen -->
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header py-3"><h5 class="mb-0">📊 Resumen</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span style="color:var(--muted)">Total registrados</span>
                        <strong id="stat-total">—</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span style="color:var(--muted)">Activos</span>
                        <strong id="stat-activos" class="text-success">—</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span style="color:var(--muted)">Disponibles ahora</span>
                        <strong id="stat-disponibles" class="text-primary">—</strong>
                    </div>
                    <hr style="border-color:var(--border)">
                    <p class="small mb-0" style="color:var(--muted)">Actualización automática cada 10 s.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Modal: nuevo repartidor ────────────────────────────────────────────── -->
<div class="modal fade" id="modalNuevo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-nuevo" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Repartidor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre completo <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="inp-nombre" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Usuario (login) <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inp-username" required autocomplete="off">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="inp-password" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="row g-3 mt-1">
                        <div class="col-6">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="inp-telefono">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="inp-email">
                        </div>
                    </div>
                    <div id="form-error" class="alert alert-danger mt-3 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="btn-guardar">Crear</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: editar perfil completo ─────────────────────────────────────── -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-edit" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title">✏️ Editar Repartidor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit-uid">
                    <div class="mb-3">
                        <label class="form-label">Nombre completo</label>
                        <input type="text" class="form-control" id="edit-nombre">
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Usuario (login)</label>
                            <input type="text" class="form-control" id="edit-username" autocomplete="off">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="edit-telefono">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" id="edit-email">
                    </div>
                    <div id="edit-error" class="alert alert-danger mt-3 d-none"></div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                    <button type="button" class="btn btn-outline-warning btn-sm" id="btn-cambiar-pwd-desde-edit">🔑 Cambiar contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: cambiar contraseña ─────────────────────────────────────────── -->
<div class="modal fade" id="modalPwd" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form id="form-pwd">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar Contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="pwd-id">
                    <input type="hidden" id="pwd-uid">
                    <label class="form-label">Nueva contraseña</label>
                    <input type="password" class="form-control" id="pwd-nueva" required minlength="8">
                    <div id="pwd-error" class="alert alert-danger mt-2 d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const token = localStorage.getItem('api_token') || localStorage.getItem('admin_token');

    function apiHeaders() {
        return { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token };
    }

    // ── Theme ─────────────────────────────────────────────────────────────────
    function applyTheme() {
        const dark = localStorage.getItem('theme') === 'dark';
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        document.getElementById('theme-btn').textContent = dark ? '☀️' : '🌙';
    }
    window.toggleTheme = function () {
        localStorage.setItem('theme', localStorage.getItem('theme') === 'dark' ? 'light' : 'dark');
        applyTheme();
    };
    applyTheme();

    // ── Toast ─────────────────────────────────────────────────────────────────
    function toast(msg, ok = true) {
        const el = document.createElement('div');
        el.className = `alert alert-${ok ? 'success' : 'danger'} py-2 px-3 shadow mb-0`;
        el.textContent = msg;
        document.getElementById('toast-container').appendChild(el);
        setTimeout(() => el.remove(), 3500);
    }

    // ── Estado de sort ────────────────────────────────────────────────────────
    let allRows = [];
    let sortCol = 'id_repartidor';
    let sortDir = 'asc';

    // ── Cargar tabla ──────────────────────────────────────────────────────────
    async function cargarRepartidores() {
        try {
            const res = await fetch('api/admin_repartidores.php?action=list', { headers: apiHeaders() });
            if (res.status === 401 || res.status === 403) { window.location.href = 'login.php'; return; }
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            allRows = data.repartidores;
            renderTabla();
        } catch (e) { console.error(e); }
    }

    function renderTabla() {
        const rows = [...allRows].sort((a, b) => {
            let va = a[sortCol] ?? '';
            let vb = b[sortCol] ?? '';
            if (sortCol === 'id_repartidor' || sortCol === 'activo') {
                va = Number(va); vb = Number(vb);
            } else {
                va = String(va).toLowerCase(); vb = String(vb).toLowerCase();
            }
            return sortDir === 'asc' ? (va > vb ? 1 : va < vb ? -1 : 0)
                                     : (va < vb ? 1 : va > vb ? -1 : 0);
        });

        document.getElementById('stat-total').textContent = rows.length;
        document.getElementById('stat-activos').textContent = rows.filter(r => r.activo == 1).length;
        document.getElementById('stat-disponibles').textContent = rows.filter(r => r.estado === 'Disponible' || r.estado === 'libre').length;

        const tbody = document.getElementById('tabla-repartidores');
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4" style="color:var(--muted)">Sin repartidores registrados.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(r => `
            <tr>
                <td class="ps-3" style="color:var(--muted)">#${r.uid || r.id_repartidor}</td>
                <td><strong>${esc(r.nombre_completo)}</strong></td>
                <td style="color:var(--muted)">${r.username ? esc(r.username) : '<em style="opacity:.4">sin usuario</em>'}</td>
                <td>${esc(r.telefono) || '—'}</td>
                <td><span class="badge status-badge ${estadoBadge(r.estado)}">${esc(r.estado)}</span></td>
                <td>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch"
                            ${r.activo == 1 ? 'checked' : ''}
                            onchange="toggleActivo(${Number(r.id_repartidor)}, ${Number(r.uid) || 0}, this)">
                    </div>
                </td>
                <td class="text-nowrap">
                    <button class="btn btn-outline-primary btn-sm"    data-action="edit"   data-uid="${Number(r.uid)}" title="Editar perfil">✏️</button>
                    <button class="btn btn-outline-secondary btn-sm ms-1" data-action="pwd"    data-uid="${Number(r.uid)}" title="Cambiar contraseña">🔑</button>
                    <button class="btn btn-outline-danger btn-sm ms-1"    data-action="delete" data-uid="${Number(r.uid)}" title="Eliminar">🗑</button>
                </td>
            </tr>
        `).join('');

        // Event delegation with data attributes: no user-controlled string ever
        // reaches an inline onclick handler (previous XSS vector).
        tbody.querySelectorAll('button[data-action]').forEach(btn => {
            btn.addEventListener('click', () => {
                const uid = Number(btn.dataset.uid);
                const row = allRows.find(x => Number(x.uid) === uid);
                if (!row) return;
                if (btn.dataset.action === 'edit') abrirEdit(uid);
                else if (btn.dataset.action === 'pwd') abrirCambioPwd(uid, uid);
                else if (btn.dataset.action === 'delete') eliminarRepartidor(uid, uid, row.nombre_completo || '');
            });
        });

        // Actualizar íconos de sort en headers
        document.querySelectorAll('th.sortable').forEach(th => {
            const icon = th.querySelector('.sort-icon');
            th.classList.remove('asc','desc');
            if (th.dataset.col === sortCol) {
                th.classList.add(sortDir);
                icon.textContent = sortDir === 'asc' ? '↑' : '↓';
            } else {
                icon.textContent = '↕';
            }
        });
    }

    // Listeners de sort
    document.querySelectorAll('th.sortable').forEach(th => {
        th.addEventListener('click', () => {
            if (sortCol === th.dataset.col) {
                sortDir = sortDir === 'asc' ? 'desc' : 'asc';
            } else {
                sortCol = th.dataset.col;
                sortDir = 'asc';
            }
            renderTabla();
        });
    });

    function estadoBadge(estado) {
        const m = { 'Disponible':'bg-success', 'No disponible':'bg-secondary',
                    'En camino a recoger':'bg-warning text-dark',
                    'En camino a entrega':'bg-info text-dark', 'Pedido Entregado':'bg-primary' };
        return m[estado] || 'bg-light text-dark';
    }

    function esc(str) {
        return str == null ? '' : String(str).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    // ── Crear ─────────────────────────────────────────────────────────────────
    document.getElementById('form-nuevo').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('form-error');
        errEl.classList.add('d-none');
        const btn = document.getElementById('btn-guardar');
        btn.disabled = true; btn.textContent = 'Guardando...';

        try {
            const res = await fetch('api/admin_repartidores.php?action=create', {
                method: 'POST', headers: apiHeaders(),
                body: JSON.stringify({
                    nombre_completo: document.getElementById('inp-nombre').value.trim(),
                    username:        document.getElementById('inp-username').value.trim(),
                    password:        document.getElementById('inp-password').value,
                    telefono:        document.getElementById('inp-telefono').value.trim(),
                    email:           document.getElementById('inp-email').value.trim(),
                })
            });
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            bootstrap.Modal.getInstance(document.getElementById('modalNuevo')).hide();
            document.getElementById('form-nuevo').reset();
            toast('Repartidor creado');
            cargarRepartidores();
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
        } finally {
            btn.disabled = false; btn.textContent = 'Crear';
        }
    });

    // ── Editar perfil ─────────────────────────────────────────────────────────
    window.abrirEdit = (uid) => {
        const r = allRows.find(x => x.uid == uid);
        if (!r) return;
        document.getElementById('edit-uid').value      = uid;
        document.getElementById('edit-nombre').value   = r.nombre_completo || '';
        document.getElementById('edit-username').value = r.username || '';
        document.getElementById('edit-telefono').value = r.telefono || '';
        document.getElementById('edit-email').value    = r.email || '';
        document.getElementById('edit-error').classList.add('d-none');
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    };

    document.getElementById('form-edit').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('edit-error');
        errEl.classList.add('d-none');
        const uid = parseInt(document.getElementById('edit-uid').value);
        try {
            const res = await fetch('api/admin_repartidores.php?action=update_user', {
                method: 'POST', headers: apiHeaders(),
                body: JSON.stringify({
                    uid,
                    nombre_completo: document.getElementById('edit-nombre').value.trim(),
                    username:        document.getElementById('edit-username').value.trim(),
                    telefono:        document.getElementById('edit-telefono').value.trim(),
                    email:           document.getElementById('edit-email').value.trim(),
                })
            });
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            bootstrap.Modal.getInstance(document.getElementById('modalEdit')).hide();
            toast('Perfil actualizado');
            cargarRepartidores();
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
        }
    });

    document.getElementById('btn-cambiar-pwd-desde-edit').addEventListener('click', () => {
        const uid = parseInt(document.getElementById('edit-uid').value);
        bootstrap.Modal.getInstance(document.getElementById('modalEdit')).hide();
        setTimeout(() => abrirCambioPwd(uid, uid), 300);
    });

    // ── Toggle activo ─────────────────────────────────────────────────────────
    window.toggleActivo = async (id, uid, cb) => {
        const activo = cb.checked ? 1 : 0;
        try {
            const res = await fetch('api/admin_repartidores.php?action=toggle', {
                method: 'POST', headers: apiHeaders(),
                body: JSON.stringify({ id_repartidor: id, uid: uid, activo })
            });
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            toast(activo ? 'Repartidor activado' : 'Repartidor desactivado');
        } catch (err) {
            cb.checked = !cb.checked;
            toast(err.message, false);
        }
    };

    // ── Cambiar pwd ───────────────────────────────────────────────────────────
    window.abrirCambioPwd = (id, uid) => {
        document.getElementById('pwd-id').value = id;
        document.getElementById('pwd-uid').value = uid;
        document.getElementById('pwd-nueva').value = '';
        document.getElementById('pwd-error').classList.add('d-none');
        new bootstrap.Modal(document.getElementById('modalPwd')).show();
    };

    document.getElementById('form-pwd').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errEl = document.getElementById('pwd-error');
        errEl.classList.add('d-none');
        try {
            const res = await fetch('api/admin_repartidores.php?action=change_password', {
                method: 'POST', headers: apiHeaders(),
                body: JSON.stringify({
                    id_repartidor: parseInt(document.getElementById('pwd-id').value),
                    uid:           parseInt(document.getElementById('pwd-uid').value),
                    password:      document.getElementById('pwd-nueva').value
                })
            });
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            bootstrap.Modal.getInstance(document.getElementById('modalPwd')).hide();
            toast('Contraseña actualizada');
        } catch (err) {
            errEl.textContent = err.message;
            errEl.classList.remove('d-none');
        }
    });

    // ── Eliminar ──────────────────────────────────────────────────────────────
    window.eliminarRepartidor = async (id, uid, nombre) => {
        if (!confirm(`¿Eliminar a "${nombre}"? Esta acción no se puede deshacer.`)) return;
        try {
            const res = await fetch('api/admin_repartidores.php?action=delete', {
                method: 'POST', headers: apiHeaders(),
                body: JSON.stringify({ id_repartidor: id, uid: uid })
            });
            const data = await res.json();
            if (data.status !== 'success') throw new Error(data.message);
            toast('Repartidor eliminado');
            cargarRepartidores();
        } catch (err) { toast(err.message, false); }
    };

    // ── Logout ────────────────────────────────────────────────────────────────
    window.logout = () => {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('api_token');
        localStorage.removeItem('rol');
        window.location.href = 'login.php';
    };

    cargarRepartidores();
    setInterval(cargarRepartidores, 10000);
})();
</script>

</body>
</html>
