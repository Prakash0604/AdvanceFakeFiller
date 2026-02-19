@extends('layouts.app')
@section('title', 'Database Connections')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">Database Connections</h4>
        <p class="text-muted mb-0" style="font-size:.85rem">Add and test connections to any database. Schemas can target any saved connection.</p>
    </div>
    <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#addConnModal">
        <i class="fas fa-plus me-2"></i>Add Connection
    </button>
</div>

{{-- Default env connection --}}
<div class="mb-3">
    <div class="conn-card is-default">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="fas fa-star text-accent" style="font-size:.8rem"></i>
                    <span style="font-weight:700">Default Connection</span>
                    <span class="badge badge-connected">ACTIVE</span>
                </div>
                <p class="text-muted mb-2" style="font-size:.8rem">
                    Loaded from your <code style="color:var(--accent);font-family:var(--mono)">.env</code> file —
                    <code style="color:var(--accent);font-family:var(--mono)">DB_CONNECTION={{ config('database.default') }}</code>
                </p>
                <div id="defaultStatus" class="conn-status-inline"></div>
            </div>
            <button class="btn btn-outline-secondary btn-sm" onclick="testDefaultConnection()">
                <i class="fas fa-plug me-1"></i>Test Connection
            </button>
        </div>
    </div>
</div>

{{-- Saved connections --}}
<div class="row g-3 mb-4">
    @forelse($connections as $conn)
    <div class="col-md-6" id="conn-card-{{ $conn->id }}">
        <div class="conn-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span style="font-weight:700">{{ $conn->name }}</span>
                        @if($conn->last_status === 'success')
                            <span class="badge badge-connected" id="badge-{{ $conn->id }}">✓ CONNECTED</span>
                        @elseif($conn->last_status === 'error')
                            <span class="badge badge-error" id="badge-{{ $conn->id }}">✗ FAILED</span>
                        @else
                            <span class="badge badge-pending" id="badge-{{ $conn->id }}">NOT TESTED</span>
                        @endif
                    </div>
                    <p class="text-muted mb-1" style="font-family:var(--mono);font-size:.75rem">
                        <span class="badge badge-type me-1">{{ strtoupper($conn->driver) }}</span>
                        {{ $conn->username }}@{{ $conn->host }}:{{ $conn->port }}/{{ $conn->database }}
                    </p>
                    @if($conn->last_status === 'error' && $conn->last_error)
                    <div class="conn-status-inline error show mt-1" id="err-{{ $conn->id }}">
                        <i class="fas fa-times-circle"></i>
                        <span style="word-break:break-all">{{ $conn->last_error }}</span>
                    </div>
                    @elseif($conn->last_status === 'success')
                    <div class="conn-status-inline success show mt-1" id="err-{{ $conn->id }}">
                        <i class="fas fa-check-circle"></i>
                        Connection verified successfully
                    </div>
                    @else
                    <div class="conn-status-inline mt-1" id="err-{{ $conn->id }}"></div>
                    @endif
                </div>
                <div class="d-flex gap-2 ms-2">
                    <button class="btn btn-outline-secondary btn-sm" onclick="testConnection({{ $conn->id }})" id="testBtn-{{ $conn->id }}">
                        <i class="fas fa-plug me-1"></i>Test
                    </button>
                    <form method="POST" action="{{ route('connections.destroy', $conn) }}" onsubmit="return confirm('Delete this connection?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
            @if($conn->tested_at)
            <p class="text-muted mb-0" style="font-size:.72rem">Last tested: {{ $conn->tested_at->diffForHumans() }}</p>
            @endif
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="ff-card">
            <div class="ff-card-body text-center py-5" style="color:var(--muted)">
                <i class="fas fa-database fa-3x mb-3" style="opacity:.2"></i>
                <p class="mb-0">No custom connections yet.<br>The default .env connection is always available.</p>
            </div>
        </div>
    </div>
    @endforelse
</div>

{{-- Quick guide --}}
<div class="ff-card">
    <div class="ff-card-header"><i class="fas fa-info-circle text-accent"></i>How Connections Work</div>
    <div class="ff-card-body" style="font-size:.85rem;color:var(--muted2)">
        <div class="row g-3">
            <div class="col-md-4">
                <strong style="color:var(--text)">1. Add a Connection</strong><br>
                Enter your host, port, database name, username and password. The connection is saved encrypted.
            </div>
            <div class="col-md-4">
                <strong style="color:var(--text)">2. Test It</strong><br>
                Click "Test" — the result (connected ✓ or exact error message ✗) shows instantly below the card.
            </div>
            <div class="col-md-4">
                <strong style="color:var(--text)">3. Assign to Schema</strong><br>
                When building a schema, pick this connection from the dropdown. It will fetch tables live and seed that database.
            </div>
        </div>
    </div>
</div>


{{-- ─── ADD CONNECTION MODAL ─────────────────────────────── --}}
<div class="modal fade" id="addConnModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="background:var(--card);border:1px solid var(--border2);border-radius:12px">
            <div class="modal-header" style="border-bottom:1px solid var(--border)">
                <h5 class="modal-title" style="font-weight:700">Add Database Connection</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                {{-- Inline test result inside modal --}}
                <div id="modalTestStatus" class="conn-status-inline mb-3"></div>

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Connection Name</label>
                        <input type="text" id="m_name" class="form-control" placeholder="e.g. My Local MySQL">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Driver</label>
                        <select id="m_driver" class="form-select" onchange="onDriverChange()">
                            <option value="mysql">MySQL / MariaDB</option>
                            <option value="pgsql">PostgreSQL</option>
                            <option value="sqlite">SQLite (file path)</option>
                            <option value="sqlsrv">SQL Server</option>
                        </select>
                    </div>
                    <div class="col-md-7" id="hostField">
                        <label class="form-label">Host</label>
                        <input type="text" id="m_host" class="form-control mono" value="127.0.0.1">
                    </div>
                    <div class="col-md-5" id="portField">
                        <label class="form-label">Port</label>
                        <input type="number" id="m_port" class="form-control mono" value="3306">
                    </div>
                    <div class="col-12" id="dbField">
                        <label class="form-label">Database Name</label>
                        <input type="text" id="m_database" class="form-control mono" placeholder="my_database">
                    </div>
                    <div class="col-md-6" id="userField">
                        <label class="form-label">Username</label>
                        <input type="text" id="m_username" class="form-control mono" placeholder="root">
                    </div>
                    <div class="col-md-6" id="passField">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" id="m_password" class="form-control mono" placeholder="••••••••">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
                                <i class="fas fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid var(--border)">
                <button type="button" class="btn btn-outline-secondary" onclick="testModalConnection()" id="modalTestBtn">
                    <i class="fas fa-plug me-2"></i>Test Connection
                </button>
                <button type="button" class="btn btn-outline-secondary ms-1" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-accent" onclick="saveConnection()" id="modalSaveBtn">
                    <i class="fas fa-save me-2"></i>Save Connection
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Port map per driver
const PORTS = { mysql: 3306, pgsql: 5432, sqlsrv: 1433, sqlite: null };

function onDriverChange() {
    const drv = document.getElementById('m_driver').value;
    const isSqlite = drv === 'sqlite';
    document.getElementById('hostField').style.display = isSqlite ? 'none' : '';
    document.getElementById('portField').style.display = isSqlite ? 'none' : '';
    document.getElementById('userField').style.display = isSqlite ? 'none' : '';
    document.getElementById('passField').style.display = isSqlite ? 'none' : '';
    if (PORTS[drv]) document.getElementById('m_port').value = PORTS[drv];
    if (isSqlite) document.getElementById('m_database').placeholder = '/path/to/database.sqlite';
    else document.getElementById('m_database').placeholder = 'my_database';
}

function togglePass() {
    const inp = document.getElementById('m_password');
    const icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') { inp.type = 'text'; icon.className = 'fas fa-eye-slash'; }
    else { inp.type = 'password'; icon.className = 'fas fa-eye'; }
}

function getModalPayload() {
    return {
        name: document.getElementById('m_name').value,
        driver: document.getElementById('m_driver').value,
        host: document.getElementById('m_host').value,
        port: document.getElementById('m_port').value,
        database: document.getElementById('m_database').value,
        username: document.getElementById('m_username').value,
        password: document.getElementById('m_password').value,
    };
}

function setModalStatus(type, msg) {
    const el = document.getElementById('modalTestStatus');
    el.className = `conn-status-inline show ${type}`;
    const icons = { success: 'fa-check-circle', error: 'fa-times-circle', loading: 'fa-spinner fa-spin' };
    el.innerHTML = `<i class="fas ${icons[type]}"></i><span style="word-break:break-all">${msg}</span>`;
}

async function testModalConnection() {
    setModalStatus('loading', 'Testing connection…');
    document.getElementById('modalTestBtn').disabled = true;
    try {
        const res = await fetch('/api/connections/test-inline', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(getModalPayload())
        });
        const json = await res.json();
        if (json.success) {
            setModalStatus('success', '✓ Connection successful! ' + (json.info || ''));
        } else {
            setModalStatus('error', '✗ ' + json.message);
        }
    } catch(e) {
        setModalStatus('error', '✗ Network error: ' + e.message);
    }
    document.getElementById('modalTestBtn').disabled = false;
}

async function saveConnection() {
    const payload = getModalPayload();
    if (!payload.name || !payload.database) {
        setModalStatus('error', 'Name and Database fields are required.');
        return;
    }
    document.getElementById('modalSaveBtn').disabled = true;
    document.getElementById('modalSaveBtn').innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving…';
    try {
        const res = await fetch('/connections', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (json.success) {
            showToast('Connection saved!', 'success');
            setTimeout(() => location.reload(), 800);
        } else {
            setModalStatus('error', json.message || 'Save failed.');
        }
    } catch(e) {
        setModalStatus('error', 'Error: ' + e.message);
    }
    document.getElementById('modalSaveBtn').disabled = false;
    document.getElementById('modalSaveBtn').innerHTML = '<i class="fas fa-save me-2"></i>Save Connection';
}

async function testConnection(id) {
    const btn = document.getElementById(`testBtn-${id}`);
    const badge = document.getElementById(`badge-${id}`);
    const errEl = document.getElementById(`err-${id}`);

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Testing…';
    errEl.className = 'conn-status-inline loading show mt-1';
    errEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Connecting to database…</span>';

    try {
        const res = await fetch(`/api/connections/${id}/test`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF }
        });
        const json = await res.json();

        if (json.success) {
            badge.className = 'badge badge-connected';
            badge.textContent = '✓ CONNECTED';
            errEl.className = 'conn-status-inline success show mt-1';
            errEl.innerHTML = '<i class="fas fa-check-circle"></i><span>Connection verified successfully — ' + (json.info || json.db_version || '') + '</span>';
            showToast('✓ Connected to ' + json.database, 'success');
        } else {
            badge.className = 'badge badge-error';
            badge.textContent = '✗ FAILED';
            errEl.className = 'conn-status-inline error show mt-1';
            errEl.innerHTML = `<i class="fas fa-times-circle"></i><span>${json.message}</span>`;
            showToast('Connection failed: ' + json.message, 'error', 6000);
        }
    } catch(e) {
        errEl.className = 'conn-status-inline error show mt-1';
        errEl.innerHTML = `<i class="fas fa-times-circle"></i><span>Network error: ${e.message}</span>`;
    }

    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-plug me-1"></i>Test';
}

async function testDefaultConnection() {
    const statusEl = document.getElementById('defaultStatus');
    statusEl.className = 'conn-status-inline loading show';
    statusEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Testing default connection…</span>';

    try {
        const res = await fetch('/api/connections/default/test', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CSRF }
        });
        const json = await res.json();
        if (json.success) {
            statusEl.className = 'conn-status-inline success show';
            statusEl.innerHTML = `<i class="fas fa-check-circle"></i><span>✓ Default connection OK — ${json.info || ''}</span>`;
        } else {
            statusEl.className = 'conn-status-inline error show';
            statusEl.innerHTML = `<i class="fas fa-times-circle"></i><span>${json.message}</span>`;
        }
    } catch(e) {
        statusEl.className = 'conn-status-inline error show';
        statusEl.innerHTML = `<i class="fas fa-times-circle"></i><span>Error: ${e.message}</span>`;
    }
}
</script>
@endpush
