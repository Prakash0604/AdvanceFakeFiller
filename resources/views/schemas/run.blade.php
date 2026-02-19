@extends('layouts.app')
@section('title', 'Run: '.$schema->name)

@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">
            Run: <span style="color:var(--accent)">{{ $schema->name }}</span>
        </h4>
        <p class="text-muted mb-0" style="font-size:.85rem">
            <span style="font-family:var(--mono)">{{ $schema->connection ? $schema->connection->name : 'Default DB' }}</span>
            <span class="text-muted mx-1">→</span>
            <code style="color:var(--accent)">{{ $schema->table_name }}</code>
            <span class="text-muted ms-2">{{ count($schema->fields) }} fields defined</span>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('schemas.edit', $schema) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-edit me-1"></i>Edit Schema
        </a>
    </div>
</div>

<div class="row g-4">

    {{-- ─── LEFT: Config ─── --}}
    <div class="col-lg-4">
        <div class="ff-card mb-3">
            <div class="ff-card-header"><i class="fas fa-sliders text-accent"></i> Run Config</div>
            <div class="ff-card-body">

                <div class="mb-3">
                    <label class="form-label">Number of Records</label>
                    <input type="number" id="runCount" class="form-control mono text-center"
                        style="font-size:1.5rem;font-weight:700" value="{{ $schema->default_count }}" min="1" max="100000">
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        @foreach([10, 50, 100, 500, 1000, 5000, 10000] as $n)
                        <button type="button" class="btn btn-sm"
                            style="background:var(--card2);border:1px solid var(--border2);color:var(--muted2);font-size:.72rem"
                            onclick="document.getElementById('runCount').value={{ $n }}">
                            {{ number_format($n) }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Batch Size</label>
                    <select id="batchSize" class="form-select">
                        <option value="100">100 rows / batch</option>
                        <option value="500" selected>500 rows / batch</option>
                        <option value="1000">1000 rows / batch</option>
                        <option value="5000">5000 rows / batch</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Locale</label>
                    <select id="runLocale" class="form-select">
                        <option value="en_US">🇺🇸 English (US)</option>
                        <option value="en_GB">🇬🇧 English (UK)</option>
                        <option value="de_DE">🇩🇪 German</option>
                        <option value="fr_FR">🇫🇷 French</option>
                        <option value="es_ES">🇪🇸 Spanish</option>
                        <option value="it_IT">🇮🇹 Italian</option>
                        <option value="ja_JP">🇯🇵 Japanese</option>
                        <option value="zh_CN">🇨🇳 Chinese</option>
                        <option value="ar_SA">🇸🇦 Arabic</option>
                        <option value="pt_BR">🇧🇷 Portuguese (BR)</option>
                    </select>
                </div>

                <hr class="ff-sep">

                <div class="d-flex flex-column gap-2 mb-3">
                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:.85rem">
                        <input type="checkbox" class="form-check-input" id="truncateFirst">
                        Truncate table before inserting
                    </label>
                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:.85rem">
                        <input type="checkbox" class="form-check-input" id="previewOnly">
                        Preview only (don't insert to DB)
                    </label>
                    <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:.85rem">
                        <input type="checkbox" class="form-check-input" id="showErrors" checked>
                        Show per-row errors in log
                    </label>
                </div>

                <button type="button" id="runBtn" class="btn btn-success w-100 py-2" style="font-weight:700;letter-spacing:.03em" onclick="startRun()">
                    <i class="fas fa-play me-2"></i>Generate & Insert
                </button>
                <button type="button" id="stopBtn" class="btn btn-danger w-100 py-2 mt-2" style="display:none;font-weight:700" onclick="stopRun()">
                    <i class="fas fa-stop me-2"></i>Stop
                </button>
            </div>
        </div>

        {{-- Fields list --}}
        <div class="ff-card">
            <div class="ff-card-header"><i class="fas fa-list text-accent2"></i> Fields ({{ count($schema->fields) }})</div>
            <div style="max-height:340px;overflow-y:auto">
                @foreach($schema->fields as $field)
                <div class="d-flex align-items-center px-3 py-2" style="border-bottom:1px solid var(--border);font-size:.82rem">
                    <div class="flex-grow-1">
                        <span style="font-family:var(--mono);color:var(--accent)">{{ $field['column_name'] }}</span>
                        @if($field['nullable'] ?? false)
                            <span class="badge badge-pending ms-1">null {{ $field['nullable_pct'] ?? 20 }}%</span>
                        @endif
                        @if($field['unique'] ?? false)
                            <span class="badge" style="background:rgba(245,158,11,.15);color:var(--warning);border:1px solid rgba(245,158,11,.3)" >unique</span>
                        @endif
                    </div>
                    <span class="badge badge-type">{{ $field['faker_type'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-8">

        {{-- Progress card --}}
        <div class="ff-card mb-3" id="progressCard" style="display:none">
            <div class="ff-card-header"><i class="fas fa-circle-notch fa-spin text-accent"></i> Running…</div>
            <div class="ff-card-body">
                <div class="d-flex justify-content-between mb-2" style="font-size:.82rem">
                    <span id="progressDetail" style="font-family:var(--mono);color:var(--muted2)">Starting…</span>
                    <span id="progressPct" style="font-family:var(--mono);font-weight:700;color:var(--accent)">0%</span>
                </div>
                <div class="progress mb-2" style="height:8px">
                    <div id="progressBar" class="progress-bar" style="width:0%;background:var(--accent);transition:width .3s"></div>
                </div>
                <div class="d-flex justify-content-between" style="font-size:.75rem;color:var(--muted)">
                    <span id="progressInserted">Inserted: 0</span>
                    <span id="progressErrors" style="color:var(--danger)"></span>
                    <span id="progressETA">ETA: calculating…</span>
                </div>
            </div>
        </div>

        {{-- Result / Preview --}}
        <div class="ff-card mb-3" id="resultCard">
            <div class="ff-card-header justify-content-between" id="resultHeader">
                <span><i class="fas fa-table text-accent2"></i> Preview</span>
                <div class="d-flex gap-2" id="resultActions" style="display:none!important">
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportSQL()"><i class="fas fa-code me-1"></i>Copy SQL</button>
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportCSV()"><i class="fas fa-download me-1"></i>CSV</button>
                </div>
            </div>
            <div id="resultArea" class="ff-card-body text-center py-5" style="color:var(--muted)">
                <i class="fas fa-terminal fa-3x mb-3" style="opacity:.15"></i><br>
                Configure and run to see results here.
            </div>
        </div>

        {{-- Error log --}}
        <div class="ff-card" id="errorCard" style="display:none">
            <div class="ff-card-header" style="justify-content:space-between">
                <span><i class="fas fa-bug" style="color:var(--danger)"></i> Error Log <span id="errCountBadge" class="badge badge-error">0</span></span>
                <button class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('errorCard').style.display='none'">Dismiss</button>
            </div>
            <div class="error-log" id="errorLog"></div>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script>
const SCHEMA_ID = {{ $schema->id }};
const TABLE = '{{ $schema->table_name }}';
let running = false;
let shouldStop = false;
let previewRows = [];
let startTs;
let totalErrors = 0;

async function startRun() {
    const count = parseInt(document.getElementById('runCount').value) || 50;
    const batchSize = parseInt(document.getElementById('batchSize').value) || 500;
    const locale = document.getElementById('runLocale').value;
    const truncate = document.getElementById('truncateFirst').checked;
    const preview = document.getElementById('previewOnly').checked;
    const showErr = document.getElementById('showErrors').checked;

    if (count < 1 || count > 100000) { showToast('Count must be 1–100,000', 'error'); return; }

    running = true;
    shouldStop = false;
    previewRows = [];
    totalErrors = 0;
    startTs = Date.now();

    document.getElementById('runBtn').style.display = 'none';
    document.getElementById('stopBtn').style.display = '';
    document.getElementById('progressCard').style.display = '';
    document.getElementById('errorCard').style.display = 'none';
    document.getElementById('errorLog').innerHTML = '';
    document.getElementById('errCountBadge').textContent = '0';
    setResult('<div class="text-center py-4" style="color:var(--muted)"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><br>Generating data…</div>');

    let inserted = 0;
    let batchNum = 0;
    const totalBatches = Math.ceil(count / batchSize);

    try {
        for (let b = 0; b < totalBatches; b++) {
            if (shouldStop) break;
            const bCount = Math.min(batchSize, count - inserted);

            const res = await fetch(`/api/schemas/${SCHEMA_ID}/run`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ count: bCount, locale, truncate: b === 0 && truncate, preview, batch: b })
            });

            const json = await res.json();

            if (!json.success) {
                // Full-run error (connection issue, table not found, etc.)
                showRunError(json.message, json.details || null);
                break;
            }

            inserted += json.inserted || 0;
            totalErrors += json.errors ? json.errors.length : 0;

            if (json.rows) previewRows.push(...json.rows);

            // Show row-level errors
            if (showErr && json.errors && json.errors.length) {
                appendErrors(json.errors, inserted);
            }

            // Update progress
            updateProgress(inserted, count, totalErrors);

            batchNum++;
        }

        if (!shouldStop) {
            finishRun(inserted, preview);
        } else {
            document.getElementById('progressCard').style.display = 'none';
            showToast('Run stopped by user.', 'info');
            renderPreview(previewRows, inserted);
        }
    } catch(e) {
        showRunError(e.message);
    }

    running = false;
    document.getElementById('runBtn').style.display = '';
    document.getElementById('stopBtn').style.display = 'none';
}

function stopRun() { shouldStop = true; }

function updateProgress(inserted, total, errors) {
    const pct = total > 0 ? Math.round(inserted / total * 100) : 0;
    document.getElementById('progressBar').style.width = pct + '%';
    document.getElementById('progressPct').textContent = pct + '%';
    document.getElementById('progressInserted').textContent = `Inserted: ${inserted.toLocaleString()} / ${total.toLocaleString()}`;
    if (errors > 0) document.getElementById('progressErrors').textContent = `Errors: ${errors}`;

    const elapsed = (Date.now() - startTs) / 1000;
    const rate = elapsed > 0 ? inserted / elapsed : 0;
    const remaining = rate > 0 ? (total - inserted) / rate : 0;
    document.getElementById('progressETA').textContent = remaining > 1
        ? `ETA: ~${Math.ceil(remaining)}s`
        : 'Almost done…';

    document.getElementById('progressDetail').textContent =
        `Batch ${Math.ceil(inserted / parseInt(document.getElementById('batchSize').value))} · ${Math.round(rate)} rows/sec`;
}

function finishRun(inserted, preview) {
    document.getElementById('progressCard').style.display = 'none';

    const mode = preview ? 'previewed (not inserted)' : 'inserted';
    const errMsg = totalErrors > 0 ? ` · ${totalErrors} row errors` : '';

    if (totalErrors > 0) {
        setResult(`
            <div class="ff-alert ff-alert-warning m-3">
                <i class="fas fa-triangle-exclamation"></i>
                <div>
                    <strong>${inserted.toLocaleString()} records ${mode}</strong>${errMsg}<br>
                    <span style="font-size:.82rem">Some rows had errors. Check the error log below.</span>
                </div>
            </div>
        `);
    } else {
        setResult(`
            <div class="ff-alert ff-alert-success m-3">
                <i class="fas fa-check-circle"></i>
                <strong>${inserted.toLocaleString()} records ${mode} successfully.</strong>
            </div>
        `);
        showToast(`✓ ${inserted.toLocaleString()} records ${mode}`, 'success');
    }

    if (previewRows.length) {
        renderPreview(previewRows, inserted);
    }
}

function showRunError(message, details) {
    document.getElementById('progressCard').style.display = 'none';
    const detailHtml = details
        ? `<pre style="font-family:var(--mono);font-size:.75rem;margin-top:.5rem;color:#fda4af;white-space:pre-wrap">${details}</pre>`
        : '';
    setResult(`
        <div class="ff-alert ff-alert-danger m-3">
            <i class="fas fa-times-circle fa-lg"></i>
            <div style="flex:1">
                <strong>Run Failed</strong><br>
                <span style="font-family:var(--mono);font-size:.82rem">${message}</span>
                ${detailHtml}
            </div>
        </div>
    `);
    showToast('Run failed: ' + message, 'error', 8000);
}

function appendErrors(errors, offset) {
    const log = document.getElementById('errorLog');
    document.getElementById('errorCard').style.display = '';
    errors.forEach(err => {
        const row = document.createElement('div');
        row.className = 'error-log-row';
        row.innerHTML = `<span class="err-row">Row ${err.row || '?'}</span><span class="err-msg">${err.message}</span>`;
        log.appendChild(row);
    });
    document.getElementById('errCountBadge').textContent = totalErrors;
}

function renderPreview(rows, totalInserted) {
    if (!rows.length) return;
    const preview = rows.slice(0, 30);
    const keys = Object.keys(preview[0]);

    let html = `
        <div class="d-flex justify-content-between align-items-center px-3 pt-3 pb-2">
            <span style="font-size:.8rem;color:var(--muted2)">Showing first ${preview.length} of ${totalInserted.toLocaleString()} rows</span>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-secondary" onclick="exportSQL()"><i class="fas fa-code me-1"></i>SQL</button>
                <button class="btn btn-sm btn-outline-secondary" onclick="exportCSV()"><i class="fas fa-download me-1"></i>CSV</button>
            </div>
        </div>
        <div style="overflow-x:auto">
        <table class="ff-table" style="white-space:nowrap">
        <thead><tr>${keys.map(k => `<th>${k}</th>`).join('')}</tr></thead>
        <tbody>
    `;
    preview.forEach(row => {
        html += '<tr>' + keys.map(k => {
            const val = row[k];
            const display = val === null ? '<span style="color:var(--muted);font-style:italic">NULL</span>'
                : String(val).length > 50 ? String(val).substring(0, 50) + '…'
                : String(val);
            return `<td>${display}</td>`;
        }).join('') + '</tr>';
    });
    if (rows.length > 30) {
        html += `<tr><td colspan="${keys.length}" style="text-align:center;color:var(--muted);font-style:italic;padding:1rem">…${(rows.length - 30).toLocaleString()} more rows</td></tr>`;
    }
    html += '</tbody></table></div>';
    setResult(html);
}

function setResult(html) {
    document.getElementById('resultArea').innerHTML = html;
    document.getElementById('resultArea').className = 'ff-card-body';
}

function exportSQL() {
    if (!previewRows.length) return;
    const keys = Object.keys(previewRows[0]);
    const lines = previewRows.map(row => {
        const vals = keys.map(k => row[k] === null ? 'NULL' : `'${String(row[k]).replace(/'/g, "''")}'`).join(', ');
        return `INSERT INTO \`${TABLE}\` (\`${keys.join('`, `')}\`) VALUES (${vals});`;
    }).join('\n');
    navigator.clipboard.writeText(lines);
    showToast('SQL copied to clipboard!', 'success');
}

function exportCSV() {
    if (!previewRows.length) return;
    const keys = Object.keys(previewRows[0]);
    let csv = keys.map(k => `"${k}"`).join(',') + '\n';
    previewRows.forEach(row => {
        csv += keys.map(k => `"${String(row[k] ?? '').replace(/"/g, '""')}"`).join(',') + '\n';
    });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = `${TABLE}_seed.csv`;
    a.click();
}
</script>
@endpush
