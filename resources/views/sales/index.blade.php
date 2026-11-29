@extends('layouts.panel')
@section('title', 'Vendas')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title">Vendas</h1>
    @can('sell')<a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Nova venda</a>@endcan
</div>

<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Qualquer status</option>
                <option value="completed" @selected(request('status') === 'completed')>Concluídas</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Canceladas</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="payment_method" class="form-select">
                <option value="">Qualquer pagamento</option>
                @foreach(\App\Models\Sale::PAYMENT_METHODS as $k => $label)<option value="{{ $k }}" @selected(request('payment_method') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="De"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Até"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </div>
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Número</th><th>Data</th><th>Operador</th><th>Pagamento</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($sales as $s)
                <tr>
                    <td><a href="{{ route('sales.show', $s) }}" class="fw-semibold text-decoration-none">{{ $s->number }}</a></td>
                    <td>{{ $s->sold_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $s->user?->name }}</td>
                    <td>{{ $s->paymentLabel() }}</td>
                    <td class="text-end text-money {{ $s->isCancelled() ? 'text-decoration-line-through text-muted' : '' }}">@brl($s->total)</td>
                    <td><span class="badge {{ $s->isCancelled() ? 'text-bg-danger' : 'text-bg-success' }}">{{ $s->isCancelled() ? 'Cancelada' : 'Concluída' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><i class="bi bi-receipt"></i>Nenhuma venda encontrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($sales->hasPages())<div class="card-footer bg-white">{{ $sales->links() }}</div>@endif
</div>
@endsection
