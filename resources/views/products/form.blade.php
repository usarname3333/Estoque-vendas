@extends('layouts.panel')
@php($editing = $product->exists)
@section('title', $editing ? 'Editar produto' : 'Novo produto')

@section('content')
<h1 class="page-title mb-3">{{ $editing ? 'Editar produto' : 'Novo produto' }}</h1>

<form method="POST" action="{{ $editing ? route('products.update', $product) : route('products.store') }}" class="card card-body" data-once>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">SKU *</label>
            <input name="sku" value="{{ old('sku', $product->sku) }}" class="form-control @error('sku') is-invalid @enderror" required maxlength="50">
        </div>
        <div class="col-md-3">
            <label class="form-label">Código de barras</label>
            <input name="barcode" value="{{ old('barcode', $product->barcode) }}" class="form-control @error('barcode') is-invalid @enderror" maxlength="50">
        </div>
        <div class="col-md-6">
            <label class="form-label">Nome *</label>
            <input name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="150">
        </div>
        <div class="col-12">
            <label class="form-label">Descrição</label>
            <textarea name="description" rows="2" class="form-control">{{ old('description', $product->description) }}</textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label">Categoria *</label>
            <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                <option value="">Selecione</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Fornecedor principal</label>
            <input name="supplier_name" value="{{ old('supplier_name', $product->supplier_name) }}" class="form-control @error('supplier_name') is-invalid @enderror" placeholder="Digite o nome do fornecedor" maxlength="150">
        </div>
        <div class="col-md-4">
            <label class="form-label">Unidade *</label>
            <select name="unit" class="form-select" required>
                @foreach($units as $code => $u)<option value="{{ $code }}" @selected(old('unit', $product->unit) === $code)>{{ $u['label'] }} ({{ $code }})</option>@endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Preço de custo (R$) *</label>
            <input name="cost_price" inputmode="decimal" value="{{ old('cost_price', $editing ? str_replace('.', ',', $product->cost_price) : '') }}" class="form-control @error('cost_price') is-invalid @enderror" placeholder="0,00" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Preço de venda (R$) *</label>
            <input name="sale_price" inputmode="decimal" value="{{ old('sale_price', $editing ? str_replace('.', ',', $product->sale_price) : '') }}" class="form-control @error('sale_price') is-invalid @enderror" placeholder="0,00" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Estoque mínimo *</label>
            <input name="min_stock" inputmode="decimal" value="{{ old('min_stock', $editing ? \App\Support\Money::qty($product->min_stock) : '0') }}" class="form-control @error('min_stock') is-invalid @enderror" required>
        </div>
        @unless($editing)
            <div class="col-md-3">
                <label class="form-label">Estoque inicial</label>
                <input name="initial_stock" inputmode="decimal" value="{{ old('initial_stock', '0') }}" class="form-control @error('initial_stock') is-invalid @enderror">
                <div class="form-text">Entra como movimentação de estoque.</div>
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label">Saldo atual</label>
                <input class="form-control" value="@qty($product->stock_quantity) {{ $product->unit }}" disabled>
                <div class="form-text">Altere por entradas, vendas ou ajuste manual.</div>
            </div>
        @endunless
        <div class="col-12">
            <input type="hidden" name="active" value="0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="active" value="1" id="active" @checked(old('active', $product->active))>
                <label class="form-check-label" for="active">Produto ativo</label>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar</button>
        <a href="{{ $editing ? route('products.show', $product) : route('products.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection
