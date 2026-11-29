@extends('layouts.panel')
@section('title', 'Entradas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Entradas de mercadoria</h1>
    @can('receive-stock')<a href="{{ route('purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nova entrada</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-3">
            <select name="supplier_id" class="form-select">
                <option value="">Todos os fornecedores</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Qualquer status</option>
                @foreach(\App\Models\Purchase::STATUSES as $k => $label)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="De"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Até"></div>
        <div class="col-md-3 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Número</th><th>Data</th><th>Fornecedor</th><th>Responsável</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($purchases as $p)
                <tr>
                    <td><a href="{{ route('purchases.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->number }}</a></td>
                    <td>{{ $p->purchased_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $p->supplier?->name }}</td>
                    <td>{{ $p->user?->name }}</td>
                    <td class="text-end text-money">@brl($p->total)</td>
                    <td><span class="badge {{ ['draft' => 'text-bg-secondary', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-danger'][$p->status] ?? 'text-bg-light' }}">{{ $p->statusLabel() }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><i class="bi bi-truck"></i>Nenhuma entrada encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($purchases->hasPages())<div class="card-footer bg-white">{{ $purchases->links() }}</div>@endif
</div>
@endsection
