@extends('layouts.panel')
@section('title', 'Ajuste manual de estoque')

@section('content')
<h1 class="page-title mb-3">Ajuste manual de estoque</h1>

<form method="POST" action="{{ route('stock.adjust') }}" class="card card-body" style="max-width: 720px" data-once>
    @csrf
    <div class="mb-3">
        <label class="form-label">Produto *</label>
        <select name="product_id" class="form-select" required>
            <option value="">Selecione</option>
            @foreach($products as $p)
                <option value="{{ $p->id }}" @selected(old('product_id', $selected) == $p->id)>{{ $p->sku }} — {{ $p->name }} (saldo: {{ \App\Support\Money::qty($p->stock_quantity) }} {{ $p->unit }})</option>
            @endforeach
        </select>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label">Tipo *</label>
            <select name="kind" class="form-select" required>
                <option value="in" @selected(old('kind') === 'in')>Ajuste positivo (+)</option>
                <option value="out" @selected(old('kind') === 'out')>Ajuste negativo (−)</option>
                <option value="return" @selected(old('kind') === 'return')>Devolução (+)</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Quantidade *</label>
            <input name="quantity" inputmode="decimal" value="{{ old('quantity') }}" class="form-control" required>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Justificativa * <small class="text-muted">(obrigatória e registrada na auditoria)</small></label>
        <input name="reason" value="{{ old('reason') }}" class="form-control" required minlength="5" maxlength="255" placeholder="Ex.: contagem de inventário, avaria, devolução do cliente">
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar ajuste</button>
        <a href="{{ route('stock.movements') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection
