@extends('layouts.panel')
@section('title', 'Configurações')

@section('content')
<h1 class="page-title mb-3">Configurações da empresa</h1>

<form method="POST" action="{{ route('settings.update') }}" class="card card-body" style="max-width: 720px" data-once>
    @csrf @method('PUT')
    <div class="mb-3"><label class="form-label">Nome da empresa *</label>
        <input name="company_name" value="{{ old('company_name', $company_name) }}" class="form-control @error('company_name') is-invalid @enderror" required></div>
    <div class="row g-3 mb-3">
        <div class="col-md-5"><label class="form-label">CNPJ</label><input name="company_document" value="{{ old('company_document', $company_document) }}" class="form-control"></div>
        <div class="col-md-7"><label class="form-label">Endereço</label><input name="company_address" value="{{ old('company_address', $company_address) }}" class="form-control"></div>
    </div>
    <div class="mb-3" style="max-width: 280px"><label class="form-label">Desconto máximo do operador (%)</label>
        <input type="number" min="0" max="100" name="max_discount" value="{{ old('max_discount', $max_discount) }}" class="form-control @error('max_discount') is-invalid @enderror" required>
        <div class="form-text">Administradores não têm limite.</div></div>
    <div><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar</button></div>
</form>
@endsection
