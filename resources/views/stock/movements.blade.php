@extends('layouts.panel')
@section('title', 'Movimentações de estoque')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Movimentações de estoque</h1>
    @can('adjust-stock')<a href="{{ route('stock.adjust.form') }}" class="btn btn-outline-primary"><i class="bi bi-sliders"></i> Ajuste manual</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4">
            <select name="product_id" class="form-select">
                <option value="">Todos os produtos</option>
                @foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->sku }} — {{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="type" class="form-select">
                <option value="">Todos os tipos</option>
                @foreach(\App\Models\StockMovement::TYPES as $k => $label)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="De"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Até"></div>
        <div class="col-md-1 d-grid"><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i></button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Data</th><th>Produto</th><th>Tipo</th><th class="text-end">Qtd.</th><th class="text-end">Antes</th><th class="text-end">Depois</th><th>Usuário</th><th>Origem / motivo</th></tr></thead>
            <tbody>
            @forelse($movements as $m)
                <tr>
                    <td class="text-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                    <td><a href="{{ route('products.show', $m->product_id) }}" class="text-decoration-none">{{ $m->product?->name }}</a></td>
                    <td>{{ $m->typeLabel() }}</td>
                    <td class="text-end fw-semibold {{ (float) $m->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}@qty($m->quantity)</td>
                    <td class="text-end">@qty($m->balance_before)</td>
                    <td class="text-end">@qty($m->balance_after)</td>
                    <td>{{ $m->user?->name }}</td>
                    <td class="small">
                        @if($m->reference_type === 'App\Models\Sale' && $m->reference)<a href="{{ route('sales.show', $m->reference) }}">Venda {{ $m->reference->number }}</a>
                        @elseif($m->reference_type === 'App\Models\Purchase' && $m->reference)<a href="{{ route('purchases.show', $m->reference) }}">Entrada {{ $m->reference->number }}</a>@endif
                        {{ $m->reason }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty"><i class="bi bi-arrow-left-right"></i>Nenhuma movimentação encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($movements->hasPages())<div class="card-footer bg-white">{{ $movements->links() }}</div>@endif
</div>
@endsection
