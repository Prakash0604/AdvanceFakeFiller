<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>FakeFiller — @yield('title', 'Dashboard')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600;700&family=Syne:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg: #0d0f14;
            --surface: #13161e;
            --card: #191c27;
            --card2: #1e2130;
            --border: #282d3e;
            --border2: #323748;
            --accent: #00e5ff;
            --accent2: #7c3aed;
            --accent3: #10b981;
            --danger: #f43f5e;
            --warning: #f59e0b;
            --text: #e2e8f0;
            --muted: #64748b;
            --muted2: #94a3b8;
            --mono: 'JetBrains Mono', monospace;
            --sans: 'Syne', sans-serif;
        }

        * { box-sizing: border-box; }
        body { background: var(--bg); color: var(--text); font-family: var(--sans); margin: 0; min-height: 100vh; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: var(--surface); }
        ::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

        /* Nav */
        .topnav {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            height: 56px;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .brand {
            font-family: var(--sans);
            font-weight: 800;
            font-size: 1.1rem;
            color: var(--accent) !important;
            text-decoration: none;
            letter-spacing: -.5px;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .brand-dot { width: 8px; height: 8px; background: var(--accent); border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.8)} }

        /* Sidebar */
        .sidebar {
            width: 220px;
            min-width: 220px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            min-height: calc(100vh - 56px);
            padding: 1.25rem 0;
            position: sticky;
            top: 56px;
            height: calc(100vh - 56px);
            overflow-y: auto;
        }
        .sidebar-label {
            font-size: .65rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--muted);
            padding: .75rem 1.25rem .3rem;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: .6rem;
            padding: .5rem 1.25rem;
            color: var(--muted2);
            text-decoration: none;
            font-size: .875rem;
            font-weight: 600;
            border-left: 2px solid transparent;
            transition: all .15s;
        }
        .sidebar a:hover { color: var(--text); background: var(--card); }
        .sidebar a.active { color: var(--accent); border-left-color: var(--accent); background: rgba(0,229,255,.06); }
        .sidebar a i { width: 16px; text-align: center; }

        /* Content */
        .content { flex: 1; padding: 2rem; overflow-x: hidden; min-width: 0; }

        /* Cards */
        .ff-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
        }
        .ff-card-header {
            padding: .875rem 1.25rem;
            border-bottom: 1px solid var(--border);
            font-weight: 700;
            font-size: .875rem;
            display: flex;
            align-items: center;
            gap: .5rem;
            color: var(--text);
        }
        .ff-card-body { padding: 1.25rem; }
        .ff-card-footer {
            padding: .875rem 1.25rem;
            border-top: 1px solid var(--border);
        }

        /* Form controls */
        .form-control, .form-select {
            background: var(--surface) !important;
            border: 1px solid var(--border2) !important;
            color: var(--text) !important;
            border-radius: 6px;
            font-size: .875rem;
            font-family: var(--sans);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent) !important;
            box-shadow: 0 0 0 2px rgba(0,229,255,.12) !important;
            outline: none;
        }
        .form-control::placeholder { color: var(--muted) !important; }
        .form-label { font-size: .8rem; font-weight: 700; color: var(--muted2); text-transform: uppercase; letter-spacing: .06em; margin-bottom: .35rem; }

        /* Buttons */
        .btn { font-family: var(--sans); font-weight: 700; border-radius: 6px; font-size: .825rem; letter-spacing: .02em; }
        .btn-accent { background: var(--accent); color: #000; border: none; }
        .btn-accent:hover { background: #00c8e0; color: #000; }
        .btn-primary { background: var(--accent2); border-color: var(--accent2); }
        .btn-primary:hover { background: #6d28d9; border-color: #6d28d9; }
        .btn-success { background: var(--accent3); border-color: var(--accent3); }
        .btn-success:hover { background: #059669; border-color: #059669; }
        .btn-outline-secondary {
            border-color: var(--border2) !important;
            color: var(--muted2) !important;
            background: transparent;
        }
        .btn-outline-secondary:hover { background: var(--card2) !important; color: var(--text) !important; }
        .btn-danger { background: var(--danger); border-color: var(--danger); }
        .btn-outline-danger { border-color: var(--danger) !important; color: var(--danger) !important; background: transparent; }
        .btn-outline-danger:hover { background: rgba(244,63,94,.1) !important; }

        /* Badges */
        .badge { font-family: var(--mono); font-size: .65rem; }
        .badge-connected { background: rgba(16,185,129,.15); color: var(--accent3); border: 1px solid rgba(16,185,129,.3); }
        .badge-error { background: rgba(244,63,94,.15); color: var(--danger); border: 1px solid rgba(244,63,94,.3); }
        .badge-pending { background: rgba(100,116,139,.15); color: var(--muted2); border: 1px solid var(--border2); }
        .badge-type { background: rgba(124,58,237,.15); color: #a78bfa; border: 1px solid rgba(124,58,237,.3); }

        /* Field rows */
        .field-row {
            background: var(--card2);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: .75rem;
            margin-bottom: .5rem;
            transition: border-color .15s;
        }
        .field-row:hover { border-color: var(--border2); }
        .drag-handle { color: var(--muted); cursor: grab; font-size: .75rem; }

        /* Connection cards */
        .conn-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.25rem;
            transition: border-color .2s;
        }
        .conn-card:hover { border-color: var(--border2); }
        .conn-card.is-default { border-color: rgba(0,229,255,.3); }

        /* Stat cards */
        .stat-card { border-radius: 10px; padding: 1.25rem; background: var(--card); border: 1px solid var(--border); }
        .stat-value { font-size: 2rem; font-weight: 800; font-family: var(--mono); }
        .stat-label { font-size: .7rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); }

        /* Progress */
        .progress { background: var(--surface); border-radius: 4px; }
        .progress-bar { border-radius: 4px; }

        /* Alert / toasts */
        .ff-alert {
            border-radius: 8px;
            padding: .75rem 1rem;
            font-size: .875rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: flex-start;
            gap: .6rem;
        }
        .ff-alert-success { background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.25); color: #6ee7b7; }
        .ff-alert-danger  { background: rgba(244,63,94,.1); border: 1px solid rgba(244,63,94,.25); color: #fda4af; }
        .ff-alert-warning { background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.25); color: #fde68a; }
        .ff-alert-info    { background: rgba(0,229,255,.08); border: 1px solid rgba(0,229,255,.2); color: #67e8f9; }

        /* Table */
        .ff-table { width: 100%; }
        .ff-table th { font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); padding: .6rem .75rem; border-bottom: 1px solid var(--border); }
        .ff-table td { padding: .55rem .75rem; border-bottom: 1px solid var(--border); font-size: .85rem; vertical-align: middle; }
        .ff-table tr:last-child td { border-bottom: none; }
        .ff-table tr:hover td { background: var(--card2); }
        .ff-table code { font-family: var(--mono); font-size: .8rem; color: var(--accent); background: rgba(0,229,255,.08); padding: .1rem .4rem; border-radius: 3px; }

        /* Test connection status inline */
        .conn-status-inline {
            font-size: .8rem;
            font-family: var(--mono);
            padding: .4rem .75rem;
            border-radius: 6px;
            display: none;
            align-items: center;
            gap: .4rem;
        }
        .conn-status-inline.show { display: flex; }
        .conn-status-inline.success { background: rgba(16,185,129,.12); color: #6ee7b7; border: 1px solid rgba(16,185,129,.25); }
        .conn-status-inline.error { background: rgba(244,63,94,.12); color: #fda4af; border: 1px solid rgba(244,63,94,.25); }
        .conn-status-inline.loading { background: rgba(0,229,255,.08); color: #67e8f9; border: 1px solid rgba(0,229,255,.2); }

        /* Error log panel */
        .error-log {
            background: rgba(244,63,94,.05);
            border: 1px solid rgba(244,63,94,.2);
            border-radius: 8px;
            max-height: 240px;
            overflow-y: auto;
            font-family: var(--mono);
            font-size: .75rem;
        }
        .error-log-row {
            padding: .4rem .75rem;
            border-bottom: 1px solid rgba(244,63,94,.1);
            display: flex;
            gap: .75rem;
        }
        .error-log-row:last-child { border-bottom: none; }
        .error-log-row .err-row { color: var(--muted2); min-width: 60px; }
        .error-log-row .err-msg { color: #fda4af; flex: 1; }

        /* Toast */
        #toastArea {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }
        .ff-toast {
            background: var(--card2);
            border: 1px solid var(--border2);
            border-radius: 8px;
            padding: .75rem 1rem;
            font-size: .875rem;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: .6rem;
            min-width: 260px;
            max-width: 380px;
            animation: slideIn .2s ease;
            box-shadow: 0 8px 24px rgba(0,0,0,.4);
        }
        .ff-toast.success { border-left: 3px solid var(--accent3); }
        .ff-toast.error   { border-left: 3px solid var(--danger); }
        .ff-toast.info    { border-left: 3px solid var(--accent); }
        @keyframes slideIn { from{transform:translateX(20px);opacity:0} to{transform:translateX(0);opacity:1} }

        /* mono inputs */
        input.mono, select.mono { font-family: var(--mono) !important; }

        /* Separator */
        .ff-sep { border: none; border-top: 1px solid var(--border); margin: 1rem 0; }

        .text-accent { color: var(--accent) !important; }
        .text-accent2 { color: #a78bfa !important; }
        .text-success-custom { color: var(--accent3) !important; }
        .text-muted { color: var(--muted) !important; }
    </style>
    @stack('styles')
</head>
<body>

<nav class="topnav">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-dot"></span>
        FakeFiller
    </a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span style="font-family:var(--mono);font-size:.7rem;color:var(--muted)">personal testing tool</span>
    </div>
</nav>

<div class="d-flex" style="min-height: calc(100vh - 56px);">
    <nav class="sidebar">
        <div class="sidebar-label">Overview</div>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="fas fa-chart-pie"></i> Dashboard
        </a>

        <div class="sidebar-label">Schemas</div>
        <a href="{{ route('schemas.index') }}" class="{{ request()->routeIs('schemas.index') ? 'active' : '' }}">
            <i class="fas fa-layer-group"></i> All Schemas
        </a>
        <a href="{{ route('schemas.create') }}" class="{{ request()->routeIs('schemas.create') ? 'active' : '' }}">
            <i class="fas fa-plus-square"></i> New Schema
        </a>

        <div class="sidebar-label">Database</div>
        <a href="{{ route('connections.index') }}" class="{{ request()->routeIs('connections.*') ? 'active' : '' }}">
            <i class="fas fa-database"></i> Connections
        </a>
        <a href="{{ route('logs.index') }}" class="{{ request()->routeIs('logs.*') ? 'active' : '' }}">
            <i class="fas fa-terminal"></i> Run Logs
        </a>
    </nav>

    <main class="content">
        @if(session('success'))
        <div class="ff-alert ff-alert-success">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
        @endif
        @if(session('error'))
        <div class="ff-alert ff-alert-danger">
            <i class="fas fa-times-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @yield('content')
    </main>
</div>

<div id="toastArea"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.2/Sortable.min.js"></script>
<script>
const CSRF = document.querySelector('meta[name=csrf-token]').content;

function showToast(msg, type = 'info', duration = 4000) {
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-circle-info' };
    const t = document.createElement('div');
    t.className = `ff-toast ${type}`;
    t.innerHTML = `<i class="fas ${icons[type] || icons.info}"></i><span>${msg}</span>`;
    document.getElementById('toastArea').appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transform='translateX(20px)'; t.style.transition='.3s'; setTimeout(()=>t.remove(), 300); }, duration);
}
</script>
@stack('scripts')
</body>
</html>
