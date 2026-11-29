@extends('layouts.panel')
@php($editing = $supplier->exists)
@section('title', $editing ? 'Editar fornecedor' : 'Novo fornecedor')

@section('content')
<h1 class="page-title mb-3">{{ $editing ? 'Editar fornecedor' : 'Novo fornecedor' }}</h1>

<form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" class="card card-body" data-once>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nome / razão social *</label>
            <input name="name" value="{{ old('name', $supplier->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="150"></div>
        <div class="col-md-6"><label class="form-label">Nome fantasia</label>
            <input name="trade_name" value="{{ old('trade_name', $supplier->trade_name) }}" class="form-control" maxlength="150"></div>
        <div class="col-md-4"><label class="form-label">CPF / CNPJ</label>
            <input name="document" value="{{ old('document', $supplier->documentFormatted()) }}" class="form-control @error('document') is-invalid @enderror" maxlength="18"></div>
        <div class="col-md-4"><label class="form-label">E-mail</label>
            <input type="email" name="email" value="{{ old('email', $supplier->email) }}" class="form-control @error('email') is-invalid @enderror"></div>
        <div class="col-md-4"><label class="form-label">Telefone</label>
            <input name="phone" value="{{ old('phone', $supplier->phone) }}" class="form-control" maxlength="20"></div>
        <div class="col-md-6"><label class="form-label">Endereço</label>
            <input name="address" value="{{ old('address', $supplier->address) }}" class="form-control" maxlength="255"></div>
        <div class="col-md-3"><label class="form-label">Cidade</label>
            <input name="city" value="{{ old('city', $supplier->city) }}" class="form-control" maxlength="100"></div>
        <div class="col-md-1"><label class="form-label">UF</label>
            <input name="state" value="{{ old('state', $supplier->state) }}" class="form-control text-uppercase" maxlength="2"></div>
        <div class="col-md-2"><label class="form-label">CEP</label>
            <input name="zip_code" value="{{ old('zip_code', $supplier->zip_code) }}" class="form-control" maxlength="9"></div>
        <div class="col-12"><label class="form-label">Observações</label>
            <textarea name="notes" rows="2" class="form-control">{{ old('notes', $supplier->notes) }}</textarea></div>
        <div class="col-12">
            <input type="hidden" name="active" value="0">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="active" value="1" id="active" @checked(old('active', $supplier->active))>
                <label class="form-check-label" for="active">Fornecedor ativo</label>
            </div>
        </div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar</button>
        <a href="{{ $editing ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection
