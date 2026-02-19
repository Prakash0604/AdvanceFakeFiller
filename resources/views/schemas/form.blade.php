@extends('layouts.app')
@section('title', isset($schema) ? 'Edit Schema' : 'New Schema')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">
            {{ isset($schema) ? 'Edit: '.$schema->name : 'New Schema' }}
        </h4>
        <p class="text-muted mb-0" style="font-size:.85rem">Define which columns to generate and what fake data to fill in.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('schemas.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i>Back
        </a>
        @if(isset($schema))
        <a href="{{ route('schemas.run', $schema) }}" class="btn btn-success btn-sm">
            <i class="fas fa-play me-1"></i>Run
        </a>
        @endif
    </div>
</div>

<form id="schemaForm" method="POST" action="{{ isset($schema) ? route('schemas.update', $schema) : route('schemas.store') }}">
    @csrf
    @if(isset($schema)) @method('PUT') @endif
    <input type="hidden" name="fields_json" id="fieldsJson">

<div class="row g-4">

    <div class="col-lg-4">

        <div class="ff-card mb-3">
            <div class="ff-card-header">
                <i class="fas fa-cog text-accent"></i> Schema Config
            </div>
            <div class="ff-card-body">
                <div class="mb-3">
                    <label class="form-label">Schema Name <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Users Seed"
                        value="{{ old('name', $schema->name ?? '') }}" required>
                </div>

                {{-- Database Connection picker --}}
                <div class="mb-3">
                    <label class="form-label">Target Database <span style="color:var(--danger)">*</span></label>
                    <div class="d-flex gap-2">
                        <select name="connection_id" id="connectionSelect" class="form-select" onchange="onConnectionChange()">
                            <option value="">Default (.env)</option>
                            @foreach($connections as $conn)
                                <option value="{{ $conn->id }}"
                                    data-driver="{{ $conn->driver }}"
                                    {{ old('connection_id', $schema->connection_id ?? '') == $conn->id ? 'selected' : '' }}>
                                    {{ $conn->name }} ({{ strtoupper($conn->driver) }})
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-outline-secondary btn-sm px-2" id="quickTestConnBtn" title="Test this connection" onclick="quickTestSelectedConn()">
                            <i class="fas fa-plug"></i>
                        </button>
                    </div>
                    {{-- Inline connection status --}}
                    <div id="connQuickStatus" class="conn-status-inline mt-2"></div>
                    <a href="{{ route('connections.index') }}" class="d-block mt-1" style="font-size:.75rem;color:var(--muted)">
                        + Manage connections
                    </a>
                </div>

                {{-- Table picker --}}
                <div class="mb-3">
                    <label class="form-label">Target Table <span style="color:var(--danger)">*</span></label>
                    <div class="input-group mb-1">
                        <input type="text" name="table_name" id="tableNameInput" class="form-control mono"
                            placeholder="table_name"
                            value="{{ old('table_name', $schema->table_name ?? '') }}" required>
                        <button type="button" class="btn btn-outline-secondary" id="loadTablesBtn" onclick="loadTables()" title="Load tables from DB">
                            <i class="fas fa-sync-alt" id="loadTablesIcon"></i>
                        </button>
                    </div>
                    {{-- Dynamic table dropdown --}}
                    <div id="tablePickerWrap" style="display:none">
                        <select id="tableSelect" class="form-select form-select-sm mono" onchange="onTableSelect()">
                            <option value="">— pick a table —</option>
                        </select>
                    </div>
                    <p id="tableLoadMsg" class="mb-0 mt-1" style="font-size:.75rem;color:var(--muted)"></p>
                </div>

                <div class="mb-3">
                    <label class="form-label">Default Row Count</label>
                    <input type="number" name="default_count" class="form-control mono" min="1" max="100000"
                        value="{{ old('default_count', $schema->default_count ?? 50) }}">
                </div>

                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="ignore_errors" id="ignoreErrors" value="1"
                        {{ old('ignore_errors', $schema->ignore_errors ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" style="font-size:.8rem" for="ignoreErrors">Skip rows that cause DB errors</label>
                </div>
            </div>
        </div>

        <div class="ff-card">
            <div class="ff-card-header"><i class="fas fa-magic" style="color:var(--warning)"></i> Quick Add Field</div>
            <div class="ff-card-body">
                <div class="d-flex flex-wrap gap-1">
                    @php
                    $quick = [
                        ['Name','name'],['First Name','firstName'],['Last Name','lastName'],
                        ['Email','email'],['Phone','phoneNumber'],['Username','userName'],
                        ['Password','bcrypt'],['Address','address'],['City','city'],
                        ['Country','country'],['ZIP','postcode'],['Company','company'],
                        ['Job Title','jobTitle'],['URL','url'],['UUID','uuid'],
                        ['Date','date'],['DateTime','dateTime'],['Price','randomFloat'],
                        ['Integer','numberBetween'],['Boolean','boolean'],['Text','sentence'],
                        ['Paragraph','paragraph'],['IP','ipv4'],['Color','hexColor'],
                    ];
                    @endphp
                    @foreach($quick as [$lbl, $faker])
                    <button type="button" class="btn btn-sm"
                        style="background:var(--card2);border:1px solid var(--border2);color:var(--muted2);font-size:.72rem;padding:.25rem .6rem"
                        onclick="addQuickField('{{ Str::snake($lbl) }}','{{ $faker }}')">
                        {{ $lbl }}
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

    </div>

    <div class="col-lg-8">
        <div class="ff-card">
            <div class="ff-card-header justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-table-columns text-accent"></i>
                    Field Definitions
                    <span id="fieldCount" class="badge" style="background:rgba(0,229,255,.15);color:var(--accent);border:1px solid rgba(0,229,255,.3)">0</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="loadColumnsFromTable()" id="importColsBtn" style="display:none">
                        <i class="fas fa-sync-alt me-1"></i>Reload columns
                    </button>
                    <button type="button" class="btn btn-sm btn-accent" onclick="addField()">
                        <i class="fas fa-plus me-1"></i>Add Field
                    </button>
                </div>
            </div>

            {{-- Column import status --}}
            <div id="importStatus" class="px-3 pt-2" style="display:none">
                <div class="ff-alert ff-alert-info">
                    <i class="fas fa-info-circle"></i>
                    <span id="importStatusMsg"></span>
                </div>
            </div>

            <div class="ff-card-body">
                {{-- Header row --}}
                <div class="row g-2 mb-2 px-1" style="font-size:.7rem;color:var(--muted);font-weight:700;text-transform:uppercase;letter-spacing:.08em">
                    <div class="col-auto" style="width:24px"></div>
                    <div class="col">Column Name</div>
                    <div class="col">Data Type</div>
                    <div class="col">Options / Value</div>
                    <div class="col-auto" style="width:36px"></div>
                </div>
                <div id="fieldList"></div>
                <div id="emptyMsg" class="text-center py-5" style="color:var(--muted);display:none">
                    <i class="fas fa-table fa-2x mb-2" style="opacity:.2"></i><br>
                    No fields defined. Add one above or use Quick Add.
                </div>
            </div>

            <div class="ff-card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Schema
                </button>
                @if(isset($schema))
                <a href="{{ route('schemas.run', $schema) }}" class="btn btn-success">
                    <i class="fas fa-play me-2"></i>Run Now
                </a>
                @endif
            </div>
        </div>
    </div>

</div>
</form>


<template id="fieldTpl">
<div class="field-row" data-idx="__IDX__">
    <div class="row g-2 align-items-center">
        <div class="col-auto" style="width:24px">
            <span class="drag-handle"><i class="fas fa-grip-vertical"></i></span>
        </div>

        <div class="col">
            <input type="text" class="form-control form-control-sm mono field-col"
                placeholder="column_name" required>
        </div>

        <div class="col">
            <select class="form-select form-select-sm field-faker" onchange="onFakerChange(this)">
                <optgroup label="👤 Person">
                    <option value="name">Full Name</option>
                    <option value="firstName">First Name</option>
                    <option value="lastName">Last Name</option>
                    <option value="email">Email</option>
                    <option value="phoneNumber">Phone</option>
                    <option value="userName">Username</option>
                    <option value="password">Password (plain)</option>
                    <option value="bcrypt">Password (bcrypt)</option>
                    <option value="gender">Gender</option>
                    <option value="title">Title (Mr/Ms)</option>
                </optgroup>
                <optgroup label="📍 Address">
                    <option value="address">Full Address</option>
                    <option value="streetAddress">Street</option>
                    <option value="city">City</option>
                    <option value="state">State / Province</option>
                    <option value="country">Country</option>
                    <option value="countryCode">Country Code</option>
                    <option value="postcode">Postcode / ZIP</option>
                    <option value="latitude">Latitude</option>
                    <option value="longitude">Longitude</option>
                </optgroup>
                <optgroup label="🌐 Internet">
                    <option value="url">URL</option>
                    <option value="domainName">Domain</option>
                    <option value="ipv4">IPv4</option>
                    <option value="ipv6">IPv6</option>
                    <option value="userAgent">User Agent</option>
                    <option value="slug">Slug</option>
                    <option value="safeEmail">Safe Email</option>
                </optgroup>
                <optgroup label="✍️ Text">
                    <option value="word">Single Word</option>
                    <option value="words">Words (n)</option>
                    <option value="sentence">Sentence</option>
                    <option value="paragraph">Paragraph</option>
                    <option value="text">Long Text</option>
                    <option value="catchPhrase">Catch Phrase</option>
                    <option value="bs">Business Jargon</option>
                </optgroup>
                <optgroup label="🔢 Number & Date">
                    <option value="numberBetween">Integer Range</option>
                    <option value="randomFloat">Decimal / Price</option>
                    <option value="boolean">Boolean (0/1)</option>
                    <option value="date">Date</option>
                    <option value="dateTime">DateTime</option>
                    <option value="time">Time</option>
                    <option value="year">Year</option>
                    <option value="unixTime">Unix Timestamp</option>
                </optgroup>
                <optgroup label="🏢 Business">
                    <option value="company">Company Name</option>
                    <option value="jobTitle">Job Title</option>
                    <option value="iban">IBAN</option>
                    <option value="swiftBicNumber">BIC / SWIFT</option>
                    <option value="currencyCode">Currency Code</option>
                    <option value="ean13">EAN-13 Barcode</option>
                </optgroup>
                <optgroup label="🆔 IDs & Misc">
                    <option value="uuid">UUID</option>
                    <option value="md5">MD5 Hash</option>
                    <option value="sha256">SHA-256</option>
                    <option value="hexColor">Hex Color</option>
                    <option value="safeColorName">Color Name</option>
                    <option value="mimeType">MIME Type</option>
                    <option value="fileExtension">File Extension</option>
                    <option value="countryCode">Country Code</option>
                </optgroup>
                <optgroup label="⚙️ Custom">
                    <option value="static_value">Static Value</option>
                    <option value="static_dropdown">Dropdown (static list)</option>
                    <option value="db_dropdown">Dropdown (from DB table)</option>
                    <option value="formula">Formula / Template</option>
                    <option value="increment">Auto Increment</option>
                    <option value="null_value">Always NULL</option>
                </optgroup>
            </select>
        </div>

        <div class="col field-opts-col">
        </div>

        <div class="col-auto" style="width:36px">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeField(this)">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>

    <div class="d-flex align-items-center gap-3 mt-2 ps-4" style="font-size:.78rem">
        <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer">
            <input type="checkbox" class="form-check-input field-nullable" style="margin-top:0">
            Nullable
            <span class="nullable-pct-wrap" style="display:none">
                <input type="range" class="nullable-range" min="1" max="100" value="20" style="width:60px;height:4px;vertical-align:middle">
                <span class="nullable-pct-val">20</span>%
            </span>
        </label>
        <label class="d-flex align-items-center gap-1 mb-0" style="cursor:pointer">
            <input type="checkbox" class="form-check-input field-unique" style="margin-top:0">
            Unique
        </label>
    </div>
</div>
</template>

@endsection

@push('styles')
<style>
    .field-opts-col input, .field-opts-col select, .field-opts-col textarea {
        font-family: var(--mono);
        font-size: .78rem;
    }
    .nullable-range { accent-color: var(--accent); }
</style>
@endpush

@push('scripts')
<script>
let fieldIdx = 0;
let currentConnId = '{{ old("connection_id", $schema->connection_id ?? "") }}';
let currentTable = '';
let loadedTables = [];

const existingFields = @json($schema->fields ?? []);

const OPTS = {
    numberBetween: () => `<div class="d-flex gap-1"><input type="number" class="form-control form-control-sm field-opt" data-key="min" placeholder="Min" value="1"><input type="number" class="form-control form-control-sm field-opt" data-key="max" placeholder="Max" value="100"></div>`,
    randomFloat: () => `<div class="d-flex gap-1"><input type="number" class="form-control form-control-sm field-opt" data-key="min" placeholder="Min" value="0.01"><input type="number" class="form-control form-control-sm field-opt" data-key="max" placeholder="Max" value="999.99"><input type="number" class="form-control form-control-sm field-opt" data-key="decimals" placeholder="Dec" value="2" style="max-width:55px"></div>`,
    date: () => `<div class="d-flex gap-1"><input type="date" class="form-control form-control-sm field-opt" data-key="start_date" value="2000-01-01"><input type="date" class="form-control form-control-sm field-opt" data-key="end_date" value="2025-12-31"></div>`,
    dateTime: () => `<div class="d-flex gap-1"><input type="date" class="form-control form-control-sm field-opt" data-key="start_date" value="2000-01-01"><input type="date" class="form-control form-control-sm field-opt" data-key="end_date" value="2025-12-31"></div>`,
    sentence: () => `<input type="number" class="form-control form-control-sm field-opt" data-key="nb_words" placeholder="Word count (6)" min="1" max="50">`,
    words: () => `<input type="number" class="form-control form-control-sm field-opt" data-key="nb_words" placeholder="Words (3)" min="1" max="20">`,
    paragraph: () => `<input type="number" class="form-control form-control-sm field-opt" data-key="nb_sentences" placeholder="Sentences (3)" min="1" max="20">`,
    static_value: () => `<input type="text" class="form-control form-control-sm field-opt" data-key="value" placeholder="Fixed value to insert">`,
    static_dropdown: () => `<textarea class="form-control form-control-sm field-opt" data-key="options" rows="2" placeholder="One option per line:&#10;admin&#10;user&#10;moderator"></textarea>`,
    db_dropdown: () => `<div class="d-flex gap-1"><input type="text" class="form-control form-control-sm field-opt" data-key="db_table" placeholder="table" style="min-width:80px"><input type="text" class="form-control form-control-sm field-opt" data-key="db_column" placeholder="column" style="min-width:80px"></div>`,
    formula: () => `<input type="text" class="form-control form-control-sm field-opt" data-key="formula" placeholder="{firstName}_{numberBetween:1:999}">`,
    increment: () => `<input type="number" class="form-control form-control-sm field-opt" data-key="start" placeholder="Start at (default: 1)" value="1">`,
};

function addField(data = {}) {
    const tpl = document.getElementById('fieldTpl').innerHTML.replaceAll('__IDX__', fieldIdx++);
    const div = document.createElement('div');
    div.innerHTML = tpl;
    const row = div.firstElementChild;

    if (data.column_name) row.querySelector('.field-col').value = data.column_name;
    if (data.faker_type)  row.querySelector('.field-faker').value = data.faker_type;

    if (data.nullable) {
        row.querySelector('.field-nullable').checked = true;
        row.querySelector('.nullable-pct-wrap').style.display = 'inline';
    }
    if (data.nullable_pct) {
        row.querySelector('.nullable-range').value = data.nullable_pct;
        row.querySelector('.nullable-pct-val').textContent = data.nullable_pct;
    }
    if (data.unique) row.querySelector('.field-unique').checked = true;

    if (data._fk) {
        const colInput = row.querySelector('.field-col');
        const badge = document.createElement('span');
        badge.title = `FK → ${data._fk.table}.${data._fk.column}`;
        badge.style.cssText = 'font-size:.62rem;background:rgba(124,58,237,.2);color:#a78bfa;border:1px solid rgba(124,58,237,.35);border-radius:3px;padding:.1rem .35rem;margin-left:.35rem;cursor:help;white-space:nowrap;font-family:var(--mono)';
        badge.textContent = `FK → ${data._fk.table}`;
        colInput.insertAdjacentElement('afterend', badge);
    }

    if (data._db_type) {
        const fakerSel = row.querySelector('.field-faker');
        const hint = document.createElement('div');
        hint.style.cssText = 'font-size:.65rem;color:var(--muted);margin-top:.15rem;font-family:var(--mono)';
        hint.textContent = data._db_type;
        fakerSel.insertAdjacentElement('afterend', hint);
    }

    row.querySelector('.field-nullable').addEventListener('change', function() {
        row.querySelector('.nullable-pct-wrap').style.display = this.checked ? 'inline' : 'none';
    });
    row.querySelector('.nullable-range').addEventListener('input', function() {
        row.querySelector('.nullable-pct-val').textContent = this.value;
    });

    document.getElementById('fieldList').appendChild(row);
    renderOpts(row.querySelector('.field-faker'), data.options_data || {});
    updateUI();
}

function addQuickField(col, faker) { addField({ column_name: col, faker_type: faker }); }

function removeField(btn) {
    btn.closest('.field-row').remove();
    updateUI();
}

function onFakerChange(sel) { renderOpts(sel, {}); }

function renderOpts(sel, data) {
    const type = sel.value;
    const col = sel.closest('.field-row').querySelector('.field-opts-col');
    col.innerHTML = '';
    if (OPTS[type]) {
        col.innerHTML = OPTS[type]();
        col.querySelectorAll('[data-key]').forEach(el => {
            if (data[el.dataset.key] !== undefined) el.value = data[el.dataset.key];
        });
    }
}

function updateUI() {
    const count = document.querySelectorAll('.field-row').length;
    document.getElementById('fieldCount').textContent = count;
    document.getElementById('emptyMsg').style.display = count ? 'none' : 'block';
}

// Serialize on submit
document.getElementById('schemaForm').addEventListener('submit', function() {
    const rows = document.querySelectorAll('.field-row');
    const out = [];
    rows.forEach(row => {
        const field = {
            column_name: row.querySelector('.field-col').value,
            faker_type: row.querySelector('.field-faker').value,
            nullable: row.querySelector('.field-nullable').checked,
            nullable_pct: parseInt(row.querySelector('.nullable-range').value) || 20,
            unique: row.querySelector('.field-unique').checked,
            options_data: {}
        };
        row.querySelectorAll('[data-key]').forEach(el => {
            field.options_data[el.dataset.key] = el.value;
        });
        out.push(field);
    });
    document.getElementById('fieldsJson').value = JSON.stringify(out);
});

function onConnectionChange() {
    currentConnId = document.getElementById('connectionSelect').value;
    document.getElementById('tablePickerWrap').style.display = 'none';
    document.getElementById('tableLoadMsg').textContent = '';
    document.getElementById('importColsBtn').style.display = 'none';
    document.getElementById('connQuickStatus').className = 'conn-status-inline';
    loadedTables = [];
}

async function quickTestSelectedConn() {
    const connId = document.getElementById('connectionSelect').value;
    const statusEl = document.getElementById('connQuickStatus');
    statusEl.className = 'conn-status-inline loading show';
    statusEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Testing…</span>';

    try {
        const url = connId ? `/api/connections/${connId}/test` : '/api/connections/default/test';
        const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF } });
        const json = await res.json();
        if (json.success) {
            statusEl.className = 'conn-status-inline success show';
            statusEl.innerHTML = `<i class="fas fa-check-circle"></i><span>✓ Connected — ${json.info || ''}</span>`;
        } else {
            statusEl.className = 'conn-status-inline error show';
            statusEl.innerHTML = `<i class="fas fa-times-circle"></i><span>${json.message}</span>`;
        }
    } catch(e) {
        statusEl.className = 'conn-status-inline error show';
        statusEl.innerHTML = `<i class="fas fa-times-circle"></i>Network error`;
    }
}

async function loadTables() {
    const connId = document.getElementById('connectionSelect').value;
    const icon   = document.getElementById('loadTablesIcon');
    const msgEl  = document.getElementById('tableLoadMsg');
    icon.className = 'fas fa-spinner fa-spin';
    msgEl.textContent = 'Fetching tables…';
    msgEl.style.color = 'var(--accent)';

    try {
        const url = connId ? `/api/connections/${connId}/tables` : '/api/connections/default/tables';
        const res  = await fetch(url);
        const json = await res.json();
        if (json.tables && json.tables.length) {
            loadedTables = json.tables;
            const sel = document.getElementById('tableSelect');
            sel.innerHTML = '<option value="">— pick a table —</option>' +
                json.tables.map(t => `<option value="${t}">${t}</option>`).join('');
            document.getElementById('tablePickerWrap').style.display = '';
            msgEl.textContent = `${json.tables.length} tables found — select one to auto-import its columns`;
            msgEl.style.color = 'var(--accent3)';
        } else {
            msgEl.textContent = json.error || 'No tables found or connection failed.';
            msgEl.style.color = 'var(--danger)';
        }
    } catch(e) {
        msgEl.textContent = 'Error: ' + e.message;
        msgEl.style.color = 'var(--danger)';
    }
    icon.className = 'fas fa-sync-alt';
}

async function onTableSelect() {
    const val = document.getElementById('tableSelect').value;
    if (!val) return;

    document.getElementById('tableNameInput').value = val;
    currentTable = val;

    await loadColumnsFromTable(val);
}

async function loadColumnsFromTable(tableOverride) {
    const table  = tableOverride || document.getElementById('tableNameInput').value;
    const connId = document.getElementById('connectionSelect').value;
    if (!table) { showToast('Select or enter a table name first.', 'error'); return; }

    const statusEl = document.getElementById('importStatus');
    const msgEl    = document.getElementById('importStatusMsg');
    statusEl.style.display = '';
    msgEl.innerHTML = `<i class="fas fa-spinner fa-spin me-1"></i> Reading columns of <strong>${table}</strong>…`;

    // Show loading state in field list
    document.getElementById('fieldList').innerHTML =
        `<div class="text-center py-4" style="color:var(--muted)">
            <i class="fas fa-spinner fa-spin fa-lg mb-2"></i><br>
            Loading columns from <code style="color:var(--accent)">${table}</code>…
        </div>`;
    updateUI();

    try {
        const url = connId
            ? `/api/connections/${connId}/columns/${table}`
            : `/api/connections/default/columns/${table}`;
        const res  = await fetch(url);
        const json = await res.json();

        if (json.columns && json.columns.length) {
            document.getElementById('fieldList').innerHTML = '';

            const cols = json.columns.filter(col => !col.is_auto_increment);

            cols.forEach(col => {
                addField({
                    column_name:  col.name,
                    faker_type:   guessFakerType(col),
                    nullable:     col.nullable,
                    nullable_pct: 20,
                    options_data: guessOptions(col),
                    _fk: col.foreign_key ? { table: col.fk_table, column: col.fk_column } : null,
                    _pk: col.is_pk,
                    _db_type: col.type,
                });
            });

            const skipped = json.columns.length - cols.length;
            const fkCount = cols.filter(c => c.foreign_key).length;
            let summary = `✓ ${cols.length} columns imported from <strong>${table}</strong>`;
            if (skipped) summary += ` &bull; ${skipped} auto-increment column(s) skipped`;
            if (fkCount)  summary += ` &bull; <span style="color:#a78bfa">${fkCount} foreign key(s) auto-wired to db_dropdown</span>`;
            msgEl.innerHTML = summary;
            document.getElementById('importColsBtn').style.display = '';
            showToast(`${cols.length} columns loaded!`, 'success');
        } else {
            document.getElementById('fieldList').innerHTML = '';
            msgEl.innerHTML = `<span style="color:var(--danger)">${json.error || 'No columns found.'}</span>`;
        }
    } catch(e) {
        document.getElementById('fieldList').innerHTML = '';
        msgEl.innerHTML = `<span style="color:var(--danger)">Error: ${e.message}</span>`;
    }
    updateUI();
}

function guessFakerType(col) {
    if (col.foreign_key) return 'db_dropdown';

    const n = col.name.toLowerCase();
    const t = (col.type || '').toLowerCase();

    // UUID pk
    if (col.is_pk && (t.includes('uuid') || t.includes('char'))) return 'uuid';
    if (col.is_pk) return 'uuid';

    if (n.includes('uuid') || n.includes('guid')) return 'uuid';
    if (n.includes('email')) return 'email';
    if (n.includes('phone') || n.includes('mobile') || n.includes('tel')) return 'phoneNumber';
    if (n.includes('password') || n.includes('pwd')) return 'bcrypt';
    if (n === 'name' || n === 'full_name' || n === 'fullname') return 'name';
    if (n.includes('first_name') || n === 'firstname') return 'firstName';
    if (n.includes('last_name') || n === 'lastname') return 'lastName';
    if (n.includes('username') || n === 'user_name') return 'userName';
    if (n.includes('address') && !n.includes('email')) return 'address';
    if (n.includes('city')) return 'city';
    if (n.includes('state') || n.includes('province')) return 'state';
    if (n.includes('country') && !n.endsWith('_id')) return 'country';
    if (n.includes('zip') || n.includes('postal') || n.includes('postcode')) return 'postcode';
    if (n.includes('url') || n.includes('website') || n.includes('link')) return 'url';
    if (n.includes('company') || n.includes('organisation') || n.includes('organization')) return 'company';
    if (n.includes('job') || n.includes('position')) return 'jobTitle';
    if (n.includes('lat')) return 'latitude';
    if (n.includes('lng') || n.includes('lon') || (n.includes('long') && !n.includes('description'))) return 'longitude';
    if (n === 'ip' || n === 'ip_address') return 'ipv4';
    if (n.includes('color') || n.includes('colour')) return 'hexColor';
    if (n === 'status') return 'static_dropdown';
    if (n === 'type')   return 'static_dropdown';
    if (n === 'role')   return 'static_dropdown';
    if (n.includes('price') || n.includes('amount') || n.includes('cost') || n.includes('fee') || n.includes('salary')) return 'randomFloat';
    if (n.includes('age')) return 'numberBetween';
    if (n.startsWith('is_') || n.startsWith('has_') || n.includes('active') || n.includes('enabled') || n.includes('verified')) return 'boolean';
    if (n.includes('created_at') || n.includes('updated_at') || n.includes('deleted_at')) return 'dateTime';
    if (n.includes('_at') || n.includes('datetime')) return 'dateTime';
    if (n.includes('date') && !n.includes('update') && !n.includes('create')) return 'date';
    if (n.includes('time') && !n.includes('_at')) return 'time';
    if (n.includes('year')) return 'year';
    if (n.includes('slug') || n.includes('handle')) return 'slug';
    if (n.includes('token') || n.includes('hash')) return 'sha256';
    if (n.includes('description') || n.includes('content') || n.includes('body') || n === 'text') return 'paragraph';
    if (n.includes('summary') || n.includes('bio') || n.includes('about') || n.includes('note')) return 'sentence';
    if (n.includes('title') || n.includes('subject') || n.includes('heading')) return 'sentence';
    if (n.includes('sort') || n.includes('order') || n.includes('position') || n.includes('rank')) return 'numberBetween';

    // DB type fallback
    if (t === 'tinyint(1)' || t === 'boolean' || t === 'bool') return 'boolean';
    if (t.includes('int') || t.includes('serial') || t.includes('bigserial')) return 'numberBetween';
    if (t.includes('decimal') || t.includes('float') || t.includes('double') || t.includes('numeric') || t.includes('real')) return 'randomFloat';
    if (t.includes('date') && !t.includes('time')) return 'date';
    if (t.includes('datetime') || t.includes('timestamp')) return 'dateTime';
    if (t.includes('time') && !t.includes('stamp')) return 'time';
    if (t.includes('text') || t.includes('clob')) return 'paragraph';
    if (t.includes('json') || t.includes('jsonb')) return 'static_value';
    if (t.includes('uuid')) return 'uuid';

    return 'sentence';
}

function guessOptions(col) {
    const n = col.name.toLowerCase();

    if (col.foreign_key) {
        return { db_table: col.fk_table, db_column: col.fk_column };
    }

    if (n === 'status')  return { options: 'active\ninactive\npending\narchived' };
    if (n === 'role')    return { options: 'admin\nuser\nmod\nguest' };
    if (n === 'type')    return { options: 'type_a\ntype_b\ntype_c' };
    if (n.includes('gender')) return { options: 'male\nfemale\nother' };
    if (n.includes('priority')) return { options: 'low\nmedium\nhigh\ncritical' };
    if (n.includes('currency')) return { options: 'USD\nEUR\nGBP\nINR\nJPY' };
    if (n.includes('price') || n.includes('amount') || n.includes('cost')) return { min: '0.01', max: '9999.99', decimals: '2' };
    if (n.includes('age'))   return { min: '18', max: '80' };
    if (n.includes('score') || n.includes('rating')) return { min: '1', max: '5' };
    if (n.includes('quantity') || n.includes('qty') || n.includes('stock')) return { min: '0', max: '999' };
    if (n.includes('sort') || n.includes('order') || n.includes('position')) return { min: '1', max: '100' };
    if (n === 'id') return { start: '1' };

    return {};
}

Sortable.create(document.getElementById('fieldList'), { handle: '.drag-handle', animation: 150 });
existingFields.forEach(f => addField(f));
updateUI();
if (!existingFields.length) document.getElementById('emptyMsg').style.display = 'block';
</script>
@endpush