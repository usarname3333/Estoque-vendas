<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background: #f4f6fa; } .box { max-width: 400px; margin: 10vh auto; }</style>
</head>
<body>
<div class="box px-3">
    <div class="text-center mb-4"><h1 class="h4 fw-bold text-primary">{{ \App\Models\Setting::companyName() }}</h1><div class="text-muted">Gestão de estoque e vendas</div></div>
    <form method="POST" action="{{ route('login') }}" class="card card-body shadow-sm">
        @csrf
        @if($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif
        @if(session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
        <div class="mb-3"><label class="form-label">E-mail</label>
            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus autocomplete="username"></div>
        <div class="mb-3"><label class="form-label">Senha</label>
            <input type="password" name="password" class="form-control" required autocomplete="current-password"></div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Manter conectado</label></div>
        <button class="btn btn-primary w-100" type="submit">Entrar</button>
        <a href="{{ route('password.request') }}" class="small text-center mt-3">Esqueci minha senha</a>
    </form>
</div>
</body>
</html>
