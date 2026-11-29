@extends('layouts.panel')
@section('title', 'Produtos')

@php
    $sortLink = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'dir' => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc']);
    $arrow = fn ($col) => $sort === $col ? ($dir === 'asc' ? '▲' : '▼') : '';
@endphp

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Produtos</h1>
    @can('manage-catalog')<a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo produto</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nome, SKU ou código de barras"></div>
        <div class="col-md-2">
            <select name="category_id" class="form-select">
                <option value="">Todas as categorias</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Qualquer status</option>
                <option value="active" @selected(request('status') === 'active')>Ativos</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inativos</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="level" class="form-select">
                <option value="">Qualquer estoque</option>
                <option value="critical" @selected(request('level') === 'critical')>Críticos (≤ mínimo)</option>
                <option value="low" @selected(request('level') === 'low')>Estoque baixo</option>
                <option value="out" @selected(request('level') === 'out')>Sem estoque</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary"><i class="bi bi-funnel"></i> Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th><a class="text-reset text-decoration-none" href="{{ $sortLink('sku') }}">SKU {{ $arrow('sku') }}</a></th>
                <th><a class="text-reset text-decoration-none" href="{{ $sortLink('name') }}">Produto {{ $arrow('name') }}</a></th>
                <th>Categoria</th>
                <th class="text-end"><a class="text-reset text-decoration-none" href="{{ $sortLink('sale_price') }}">Preço {{ $arrow('sale_price') }}</a></th>
                <th class="text-end"><a class="text-reset text-decoration-none" href="{{ $sortLink('stock_quantity') }}">Estoque {{ $arrow('stock_quantity') }}</a></th>
                <th>Situação</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($products as $p)
                <tr class="{{ $p->active ? '' : 'table-light text-muted' }}">
                    <td><code>{{ $p->sku }}</code></td>
                    <td><a href="{{ route('products.show', $p) }}" class="text-decoration-none fw-semibold">{{ $p->name }}</a>
                        @unless($p->active)<span class="badge text-bg-secondary ms-1">Inativo</span>@endunless</td>
                    <td>{{ $p->category?->name }}</td>
                    <td class="text-end text-money">@brl($p->sale_price)</td>
                    <td class="text-end text-money">@qty($p->stock_quantity) {{ $p->unit }}</td>
                    <td>@include('partials.stock-badge', ['product' => $p])</td>
                    <td class="text-end">
                        @can('manage-catalog')<a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-light" title="Editar"><i class="bi bi-pencil"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty"><i class="bi bi-box"></i>Nenhum produto encontrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($products->hasPages())<div class="card-footer bg-white">{{ $products->links() }}</div>@endif
</div>
@endsection
