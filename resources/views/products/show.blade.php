@extends('layouts.panel')
@section('title', $product->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="page-title">{{ $product->name }}
            @unless($product->active)<span class="badge text-bg-secondary fs-6">Inativo</span>@endunless</h1>
        <div class="text-muted">SKU <code>{{ $product->sku }}</code>@if($product->barcode) · Código de barras <code>{{ $product->barcode }}</code>@endif</div>
    </div>
    <div class="d-flex gap-2">
        @can('manage-catalog')
            <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
            <form method="POST" action="{{ route('products.toggle', $product) }}" data-confirm="{{ $product->active ? 'Desativar este produto? O histórico será mantido.' : 'Reativar este produto?' }}">
                @csrf @method('PATCH')
                <button class="btn btn-outline-secondary">{{ $product->active ? 'Desativar' : 'Ativar' }}</button>
            </form>
        @endcan
        @can('adjust-stock')<a href="{{ route('stock.adjust.form', ['product_id' => $product->id]) }}" class="btn btn-outline-primary"><i class="bi bi-sliders"></i> Ajustar estoque</a>@endcan
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Estoque atual</div>
        <div class="fs-3 fw-bold">@qty($product->stock_quantity) <small class="fs-6">{{ $product->unit }}</small></div>
        <div class="small">Mínimo: @qty($product->min_stock) · @include('partials.stock-badge', ['product' => $product])</div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Preços</div>
        <div>Custo: <strong class="text-money">@brl($product->cost_price)</strong></div>
        <div>Venda: <strong class="text-money">@brl($product->sale_price)</strong></div>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="text-muted small">Classificação</div>
        <div>Categoria: <strong>{{ $product->category?->name }}</strong></div>
        <div>Fornecedor: <strong>{{ $product->supplier_name ?: '—' }}</strong></div>
    </div></div></div>
</div>

@if($product->description)<div class="card card-body mb-3">{{ $product->description }}</div>@endif

<div class="card">
    <div class="card-header d-flex justify-content-between"><span>Últimas movimentações</span><a href="{{ route('stock.movements', ['product_id' => $product->id]) }}" class="small">histórico completo</a></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Data</th><th>Tipo</th><th class="text-end">Qtd.</th><th class="text-end">Saldo</th><th>Usuário</th></tr></thead>
            <tbody>
            @forelse($movements as $m)
                <tr>
                    <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $m->typeLabel() }}</td>
                    <td class="text-end {{ (float) $m->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}@qty($m->quantity)</td>
                    <td class="text-end">@qty($m->balance_after)</td>
                    <td>{{ $m->user?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><i class="bi bi-arrow-left-right"></i>Sem movimentações.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
