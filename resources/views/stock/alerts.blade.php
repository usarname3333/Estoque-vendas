@extends('layouts.panel')
@section('title', 'Alertas de estoque')

@section('content')
<h1 class="page-title mb-3">Alertas de estoque</h1>

<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link {{ $view === 'critical' ? 'active' : '' }}" href="{{ route('stock.alerts') }}">Todos os críticos <span class="badge text-bg-light">{{ $lowCount + $outCount }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $view === 'low' ? 'active' : '' }}" href="{{ route('stock.alerts', ['view' => 'low']) }}">Estoque baixo <span class="badge text-bg-light">{{ $lowCount }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ $view === 'out' ? 'active' : '' }}" href="{{ route('stock.alerts', ['view' => 'out']) }}">Sem estoque <span class="badge text-bg-light">{{ $outCount }}</span></a></li>
</ul>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Produto</th><th>Categoria</th><th>Fornecedor</th><th class="text-end">Saldo</th><th class="text-end">Mínimo</th><th class="text-end">Reposição sugerida</th><th>Situação</th></tr></thead>
            <tbody>
            @forelse($products as $p)
                <tr>
                    <td><a href="{{ route('products.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->name }}</a><small class="text-muted d-block">{{ $p->sku }}</small></td>
                    <td>{{ $p->category?->name }}</td>
                    <td>{{ $p->supplier?->name ?? '—' }}</td>
                    <td class="text-end">@qty($p->stock_quantity) {{ $p->unit }}</td>
                    <td class="text-end">@qty($p->min_stock)</td>
                    <td class="text-end fw-semibold">@qty($p->suggestedRestock()) {{ $p->unit }}</td>
                    <td>@include('partials.stock-badge', ['product' => $p])</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><i class="bi bi-check2-circle"></i>Nenhum produto nesta situação.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())<div class="card-footer bg-white">{{ $products->links() }}</div>@endif
</div>
<p class="text-muted small mt-2">Estoque baixo: saldo maior que zero e menor ou igual ao mínimo. Reposição sugerida: quantidade para chegar a 2× o estoque mínimo.</p>
@endsection
