@extends('layouts.panel')
@section('title', 'Categorias')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Categorias</h1>
    @can('manage-catalog')<a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nova categoria</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nome"></div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="">Qualquer status</option>
                <option value="active" @selected(request('status') === 'active')>Ativas</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inativas</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nome</th><th>Descrição</th><th class="text-end">Produtos</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($categories as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td>{{ $c->description }}</td>
                    <td class="text-end"><a href="{{ route('products.index', ['category_id' => $c->id]) }}">{{ $c->products_count }}</a></td>
                    <td><span class="badge {{ $c->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $c->active ? 'Ativa' : 'Inativa' }}</span></td>
                    <td class="text-end">
                        @can('manage-catalog')
                            <a href="{{ route('categories.edit', $c) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                            @if($c->products_count === 0)
                                <form method="POST" action="{{ route('categories.destroy', $c) }}" class="d-inline" data-confirm="Excluir a categoria “{{ $c->name }}”?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><i class="bi bi-tags"></i>Nenhuma categoria encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())<div class="card-footer bg-white">{{ $categories->links() }}</div>@endif
</div>
@endsection
