@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">Dashboard</h4>
        <p class="text-muted mb-0" style="font-size:.85rem">Overview of your fake data tools</p>
    </div>
    <a href="{{ route('schemas.create') }}" class="btn btn-accent">
        <i class="fas fa-plus me-2"></i>New Schema
    </a>
</div>

<div class="row g-3 mb-4">
    @php
    $statItems = [
        ['label'=>'Schemas', 'value'=>$stats['schemas'], 'icon'=>'fa-layer-group', 'color'=>'var(--accent)'],
        ['label'=>'Records Inserted', 'value'=>number_format($stats['total_inserted']), 'icon'=>'fa-database', 'color'=>'var(--accent3)'],
        ['label'=>'Run Logs', 'value'=>$stats['logs'], 'icon'=>'fa-terminal', 'color'=>'var(--warning)'],
        ['label'=>'DB Connections', 'value'=>$stats['connections'], 'icon'=>'fa-plug', 'color'=>'#a78bfa'],
    ];
    @endphp
    @foreach($statItems as $s)
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-label mb-2">{{ $s['label'] }}</div>
            <div class="d-flex align-items-center gap-3">
                <i class="fas {{ $s['icon'] }} fa-lg" style="color:{{ $s['color'] }};opacity:.8"></i>
                <div class="stat-value" style="color:{{ $s['color'] }}">{{ $s['value'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="ff-card">
            <div class="ff-card-header justify-content-between">
                <span><i class="fas fa-layer-group text-accent"></i> Your Schemas</span>
                <a href="{{ route('schemas.index') }}" style="font-size:.78rem;color:var(--muted2)">View all →</a>
            </div>
            @forelse($schemas as $schema)
            <div class="d-flex align-items-center px-4 py-3" style="border-bottom:1px solid var(--border)">
                <div class="flex-grow-1">
                    <div style="font-weight:700;font-size:.9rem">{{ $schema->name }}</div>
                    <div style="font-family:var(--mono);font-size:.75rem;color:var(--muted2)">
                        {{ $schema->connection->name ?? 'Default DB' }}
                        <span style="color:var(--muted)"> → </span>
                        <span style="color:var(--accent)">{{ $schema->table_name }}</span>
                        <span style="color:var(--muted)"> · {{ $schema->fields_count }} fields</span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('schemas.run', $schema) }}" class="btn btn-sm btn-success">
                        <i class="fas fa-play me-1"></i>Run
                    </a>
                    <a href="{{ route('schemas.edit', $schema) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-pen"></i>
                    </a>
                </div>
            </div>
            @empty
            <div class="ff-card-body text-center py-5" style="color:var(--muted)">
                <i class="fas fa-layer-group fa-2x mb-2" style="opacity:.2"></i><br>
                No schemas yet. <a href="{{ route('schemas.create') }}" style="color:var(--accent)">Create one.</a>
            </div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        <div class="ff-card">
            <div class="ff-card-header justify-content-between">
                <span><i class="fas fa-terminal" style="color:var(--warning)"></i> Recent Runs</span>
                <a href="{{ route('logs.index') }}" style="font-size:.78rem;color:var(--muted2)">All logs →</a>
            </div>
            @forelse($recentLogs as $log)
            <div class="px-3 py-2" style="border-bottom:1px solid var(--border);font-size:.82rem">
                <div class="d-flex justify-content-between align-items-center">
                    <span style="font-weight:600">{{ $log->schema->name ?? '—' }}</span>
                    <span class="badge {{ $log->status === 'success' ? 'badge-connected' : 'badge-error' }}">
                        {{ $log->status }}
                    </span>
                </div>
                <div class="d-flex justify-content-between" style="color:var(--muted);font-size:.75rem;font-family:var(--mono)">
                    <span>{{ $log->table_name }} · {{ number_format($log->records_inserted) }} rows</span>
                    <span>{{ $log->created_at->diffForHumans() }}</span>
                </div>
                @if($log->error_count > 0)
                <div style="font-size:.72rem;color:var(--danger)">⚠ {{ $log->error_count }} row errors</div>
                @endif
            </div>
            @empty
            <div class="ff-card-body text-center py-4" style="color:var(--muted);font-size:.85rem">No runs yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
