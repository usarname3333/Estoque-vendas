@extends('layouts.panel')
@section('title', 'Fornecedores')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Fornecedores</h1>
    @can('manage-catalog')<a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo fornecedor</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nome, CPF/CNPJ, e-mail ou telefone"></div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Qualquer status</option>
                <option value="active" @selected(request('status') === 'active')>Ativos</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inativos</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nome</th><th>CPF/CNPJ</th><th>Contato</th><th>Cidade</th><th class="text-end">Produtos</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($suppliers as $s)
                <tr>
                    <td><a href="{{ route('suppliers.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->name }}</a>
                        @if($s->trade_name)<small class="text-muted d-block">{{ $s->trade_name }}</small>@endif</td>
                    <td>{{ $s->documentFormatted() ?? '—' }}</td>
                    <td>{{ $s->phone }}<small class="text-muted d-block">{{ $s->email }}</small></td>
                    <td>{{ $s->city }}{{ $s->state ? '/' . $s->state : '' }}</td>
                    <td class="text-end">{{ $s->products_count }}</td>
                    <td><span class="badge {{ $s->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $s->active ? 'Ativo' : 'Inativo' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><i class="bi bi-building"></i>Nenhum fornecedor encontrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($suppliers->hasPages())<div class="card-footer bg-white">{{ $suppliers->links() }}</div>@endif
</div>
@endsection
