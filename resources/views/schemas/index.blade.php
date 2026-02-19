@extends('layouts.app')
@section('title', 'Schemas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">Schemas</h4>
        <p class="text-muted mb-0" style="font-size:.85rem">All your saved fake data schemas</p>
    </div>
    <a href="{{ route('schemas.create') }}" class="btn btn-accent">
        <i class="fas fa-plus me-2"></i>New Schema
    </a>
</div>

<div class="row g-3">
    @forelse($schemas as $schema)
    <div class="col-md-6 col-xl-4">
        <div class="ff-card h-100" style="display:flex;flex-direction:column">
            <div class="ff-card-body" style="flex:1">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div style="font-weight:700">{{ $schema->name }}</div>
                    <span class="badge badge-type">{{ $schema->fields_count }} fields</span>
                </div>
                <div style="font-family:var(--mono);font-size:.75rem;color:var(--muted2);margin-bottom:.75rem">
                    <span style="color:var(--muted)">DB:</span> {{ $schema->connection->name ?? 'Default' }}<br>
                    <span style="color:var(--muted)">Table:</span> <span style="color:var(--accent)">{{ $schema->table_name }}</span>
                </div>
                @if($schema->last_run)
                <div style="font-size:.72rem;color:var(--muted)">Last run: {{ $schema->last_run->diffForHumans() }}</div>
                @endif
            </div>
            <div class="ff-card-footer d-flex gap-2">
                <a href="{{ route('schemas.run', $schema) }}" class="btn btn-sm btn-success flex-grow-1">
                    <i class="fas fa-play me-1"></i>Run
                </a>
                <a href="{{ route('schemas.edit', $schema) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-pen"></i>
                </a>
                <form method="POST" action="{{ route('schemas.destroy', $schema) }}" onsubmit="return confirm('Delete this schema?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>
    </div>
    @empty
    <div class="col-12">
        <div class="ff-card">
            <div class="ff-card-body text-center py-5" style="color:var(--muted)">
                <i class="fas fa-layer-group fa-3x mb-3" style="opacity:.15"></i>
                <p class="mb-3">No schemas yet.</p>
                <a href="{{ route('schemas.create') }}" class="btn btn-accent">Create Your First Schema</a>
            </div>
        </div>
    </div>
    @endforelse
</div>
@endsection
