@extends('layouts.panel')
@section('title', $supplier->name)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="page-title">{{ $supplier->name }}
            <span class="badge fs-6 {{ $supplier->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $supplier->active ? 'Ativo' : 'Inativo' }}</span></h1>
        @if($supplier->trade_name)<div class="text-muted">{{ $supplier->trade_name }}</div>@endif
    </div>
    @can('manage-catalog')
        <div class="d-flex gap-2">
            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
            <form method="POST" action="{{ route('suppliers.toggle', $supplier) }}" data-confirm="{{ $supplier->active ? 'Desativar este fornecedor? O histórico será mantido.' : 'Reativar este fornecedor?' }}">
                @csrf @method('PATCH')
                <button class="btn btn-outline-secondary">{{ $supplier->active ? 'Desativar' : 'Ativar' }}</button>
            </form>
        </div>
    @endcan
</div>

<div class="card card-body mb-3">
    <div class="row">
        <div class="col-md-4"><div class="text-muted small">CPF/CNPJ</div>{{ $supplier->documentFormatted() ?? '—' }}</div>
        <div class="col-md-4"><div class="text-muted small">Contato</div>{{ $supplier->phone ?? '—' }}<br>{{ $supplier->email }}</div>
        <div class="col-md-4"><div class="text-muted small">Endereço</div>{{ $supplier->address }} {{ $supplier->city }}{{ $supplier->state ? '/' . $supplier->state : '' }} {{ $supplier->zip_code }}</div>
    </div>
    @if($supplier->notes)<hr><div class="text-muted small">Observações</div>{{ $supplier->notes }}@endif
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Produtos associados ({{ $products->count() }})</div>
            <ul class="list-group list-group-flush">
                @forelse($products as $p)
                    <li class="list-group-item d-flex justify-content-between"><a href="{{ route('products.show', $p) }}" class="text-decoration-none">{{ $p->name }}</a><span class="text-muted">@qty($p->stock_quantity) {{ $p->unit }}</span></li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-box"></i>Nenhum produto vinculado.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Entradas recentes</div>
            <ul class="list-group list-group-flush">
                @forelse($purchases as $pu)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><a href="{{ route('purchases.show', $pu) }}" class="text-decoration-none">{{ $pu->number }}</a>
                            <small class="text-muted d-block">{{ $pu->purchased_at->format('d/m/Y') }} · {{ $pu->statusLabel() }}</small></span>
                        <span class="text-money">@brl($pu->total)</span>
                    </li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-truck"></i>Nenhuma entrada registrada.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
