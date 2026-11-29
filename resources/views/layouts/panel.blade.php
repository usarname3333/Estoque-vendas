<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Painel') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/panel.css') }}" rel="stylesheet">
    @stack('head')
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <div class="brand"><i class="bi bi-box-seam-fill"></i> {{ \App\Models\Setting::companyName() }}</div>

        <nav class="nav flex-column pb-4">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> Dashboard</a>

            <div class="nav-section">Operação</div>
            @can('sell')
                <a class="nav-link {{ request()->routeIs('sales.create') ? 'active' : '' }}" href="{{ route('sales.create') }}"><i class="bi bi-cart-check"></i> Nova venda (PDV)</a>
            @endcan
            <a class="nav-link {{ request()->routeIs('sales.index', 'sales.show') ? 'active' : '' }}" href="{{ route('sales.index') }}"><i class="bi bi-receipt"></i> Vendas</a>
            <a class="nav-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}" href="{{ route('purchases.index') }}"><i class="bi bi-truck"></i> Entradas</a>

            <div class="nav-section">Estoque</div>
            <a class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><i class="bi bi-box"></i> Produtos</a>
            <a class="nav-link {{ request()->routeIs('stock.movements') ? 'active' : '' }}" href="{{ route('stock.movements') }}"><i class="bi bi-arrow-left-right"></i> Movimentações</a>
            <a class="nav-link {{ request()->routeIs('stock.alerts') ? 'active' : '' }}" href="{{ route('stock.alerts') }}"><i class="bi bi-exclamation-triangle"></i> Alertas</a>
            @can('adjust-stock')
                <a class="nav-link {{ request()->routeIs('stock.adjust.*') ? 'active' : '' }}" href="{{ route('stock.adjust.form') }}"><i class="bi bi-sliders"></i> Ajuste manual</a>
            @endcan

            <div class="nav-section">Cadastros</div>
            <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><i class="bi bi-tags"></i> Categorias</a>
            <a class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}" href="{{ route('suppliers.index') }}"><i class="bi bi-building"></i> Fornecedores</a>

            @canany(['view-reports', 'manage-users', 'manage-settings', 'view-audit'])
                <div class="nav-section">Administração</div>
                @can('view-reports')
                    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-bar-chart-line"></i> Relatórios</a>
                @endcan
                @can('manage-users')
                    <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><i class="bi bi-people"></i> Usuários</a>
                @endcan
                @can('manage-settings')
                    <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><i class="bi bi-gear"></i> Configurações</a>
                @endcan
                @can('view-audit')
                    <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}"><i class="bi bi-shield-check"></i> Auditoria</a>
                @endcan
            @endcanany
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button" aria-label="Abrir menu"><i class="bi bi-list"></i></button>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a href="{{ route('stock.alerts') }}" class="btn btn-light position-relative" title="Alertas de estoque">
                    <i class="bi bi-bell"></i>
                    @if(($alertCount ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $alertCount }}</span>
                    @endif
                </a>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" type="button">
                        <i class="bi bi-person-circle"></i> {{ auth()->user()->name }}
                        <span class="badge text-bg-secondary ms-1">{{ auth()->user()->roleLabel() }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i> Meu perfil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right"></i> Sair</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="content">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-x-octagon"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <strong>Corrija os campos abaixo:</strong>
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Confirmar ação</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="confirmMessage"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Voltar</button>
                <button type="button" class="btn btn-primary" id="confirmOk">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/panel.js') }}"></script>
@stack('scripts')
</body>
</html>
