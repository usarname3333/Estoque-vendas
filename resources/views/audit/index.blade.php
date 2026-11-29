@extends('layouts.panel')
@section('title', 'Auditoria')

@section('content')
<h1 class="page-title mb-3">Auditoria</h1>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-6"><input type="search" name="action" value="{{ request('action') }}" class="form-control" placeholder="Filtrar por ação (ex.: sale., purchase., stock.)"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Data</th><th>Usuário</th><th>Ação</th><th>Registro</th><th>Detalhes</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? '—' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td class="small">{{ $log->subject_type ? class_basename($log->subject_type) . ' #' . $log->subject_id : '—' }}</td>
                    <td class="small">@if($log->payload){{ json_encode($log->payload, JSON_UNESCAPED_UNICODE) }}@endif</td>
                    <td class="small">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><i class="bi bi-shield-check"></i>Nenhum registro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer bg-white">{{ $logs->links() }}</div>@endif
</div>
@endsection
