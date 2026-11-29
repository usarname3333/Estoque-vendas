@extends('layouts.panel')
@php($editing = $category->exists)
@section('title', $editing ? 'Editar categoria' : 'Nova categoria')

@section('content')
<h1 class="page-title mb-3">{{ $editing ? 'Editar categoria' : 'Nova categoria' }}</h1>

<form method="POST" action="{{ $editing ? route('categories.update', $category) : route('categories.store') }}" class="card card-body" style="max-width: 640px" data-once>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="mb-3">
        <label class="form-label">Nome *</label>
        <input name="name" value="{{ old('name', $category->name) }}" class="form-control @error('name') is-invalid @enderror" required maxlength="100">
    </div>
    <div class="mb-3">
        <label class="form-label">Descrição</label>
        <input name="description" value="{{ old('description', $category->description) }}" class="form-control" maxlength="255">
    </div>
    <input type="hidden" name="active" value="0">
    <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" name="active" value="1" id="active" @checked(old('active', $category->active))>
        <label class="form-check-label" for="active">Categoria ativa</label>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar</button>
        <a href="{{ route('categories.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection
