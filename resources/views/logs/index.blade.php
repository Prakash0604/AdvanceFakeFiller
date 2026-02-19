@extends('layouts.app')
@section('title', 'Run Logs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1" style="font-weight:800;font-size:1.4rem">Run Logs</h4>
        <p class="text-muted mb-0" style="font-size:.85rem">History of all generation runs</p>
    </div>
    <form method="POST" action="{{ route('logs.clear') }}">
        @csrf
        <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Clear all logs?')">
            <i class="fas fa-trash me-1"></i>Clear All
        </button>
    </form>
</div>

<div class="ff-card">
    <div style="overflow-x:auto">
        <table class="ff-table">
            <thead>
                <tr>
                    <th>Schema</th>
                    <th>Table</th>
                    <th>Records</th>
                    <th>Errors</th>
                    <th>Status</th>
                    <th>Duration</th>
                    <th>Time</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td style="font-weight:600">{{ $log->schema->name ?? '—' }}</td>
                    <td><code>{{ $log->table_name }}</code></td>
                    <td style="font-family:var(--mono)">{{ number_format($log->records_inserted) }}</td>
                    <td>
                        @if($log->error_count > 0)
                            <span class="badge badge-error">{{ $log->error_count }}</span>
                        @else
                            <span style="color:var(--muted)">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $log->status === 'success' ? 'badge-connected' : 'badge-error' }}">
                            {{ strtoupper($log->status) }}
                        </span>
                    </td>
                    <td style="font-family:var(--mono);color:var(--muted2)">{{ $log->duration_ms }}ms</td>
                    <td style="font-size:.78rem;color:var(--muted2)">{{ $log->created_at->format('M d, H:i:s') }}</td>
                    <td>
                        @if($log->error_message)
                        <span title="{{ $log->error_message }}" style="cursor:help;color:var(--danger);font-size:.8rem">
                            <i class="fas fa-exclamation-circle"></i>
                            {{ Str::limit($log->error_message, 40) }}
                        </span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-5" style="color:var(--muted)">No run logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection
