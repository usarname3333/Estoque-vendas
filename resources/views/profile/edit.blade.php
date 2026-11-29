@extends('layouts.panel')
@section('title', 'Meu perfil')

@section('content')
<h1 class="page-title mb-3">Meu perfil</h1>

<div class="row g-3" style="max-width: 980px">
    <div class="col-md-6">
        <form method="POST" action="{{ route('profile.update') }}" class="card card-body h-100" data-once>
            @csrf @method('PATCH')
            <h6 class="mb-3">Dados pessoais</h6>
            <div class="mb-3"><label class="form-label">Nome</label>
                <input name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required></div>
            <div class="mb-3"><label class="form-label">E-mail</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required></div>
            <div class="mb-3 text-muted small">Perfil de acesso: <strong>{{ $user->roleLabel() }}</strong></div>
            <div><button class="btn btn-primary" type="submit">Salvar</button></div>
        </form>
    </div>
    <div class="col-md-6">
        <form method="POST" action="{{ route('password.update') }}" class="card card-body h-100" data-once>
            @csrf @method('PUT')
            <h6 class="mb-3">Alterar senha</h6>
            @if($errors->updatePassword->any())
                <div class="alert alert-danger py-2"><ul class="mb-0">@foreach($errors->updatePassword->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            @if(session('status') === 'password-updated')<div class="alert alert-success py-2">Senha alterada.</div>@endif
            <div class="mb-3"><label class="form-label">Senha atual</label>
                <input type="password" name="current_password" class="form-control" autocomplete="current-password" required></div>
            <div class="mb-3"><label class="form-label">Nova senha</label>
                <input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
            <div class="mb-3"><label class="form-label">Confirmar nova senha</label>
                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
            <div><button class="btn btn-primary" type="submit">Alterar senha</button></div>
        </form>
    </div>
</div>
@endsection
