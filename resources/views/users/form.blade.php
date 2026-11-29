@extends('layouts.panel')
@php($editing = $user->exists)
@section('title', $editing ? 'Editar usuário' : 'Novo usuário')

@section('content')
<h1 class="page-title mb-3">{{ $editing ? 'Editar usuário' : 'Novo usuário' }}</h1>

<form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="card card-body" style="max-width: 720px" data-once>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nome *</label>
            <input name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
        <div class="col-md-6"><label class="form-label">E-mail *</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required></div>
        <div class="col-md-6"><label class="form-label">Perfil *</label>
            <select name="role" class="form-select" required>
                @foreach(\App\Models\User::ROLES as $k => $label)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $label }}</option>@endforeach
            </select></div>
        <div class="col-md-6 d-flex align-items-end">
            <input type="hidden" name="active" value="0">
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="active" value="1" id="active" @checked(old('active', $user->active))>
                <label class="form-check-label" for="active">Usuário ativo</label></div>
        </div>
        <div class="col-md-6"><label class="form-label">Senha {{ $editing ? '(deixe em branco para manter)' : '*' }}</label>
            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
            <div class="form-text">Mínimo de 10 caracteres, com letras e números.</div></div>
        <div class="col-md-6"><label class="form-label">Confirmar senha</label>
            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar</button>
        <a href="{{ route('users.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection
