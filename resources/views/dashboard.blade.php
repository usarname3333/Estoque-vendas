@extends('layouts.panel')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="page-title">Dashboard</h1>
    <div class="d-flex flex-wrap gap-2">
        @can('sell')<a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Registrar venda</a>@endcan
        @can('manage-catalog')<a href="{{ route('products.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Cadastrar produto</a>@endcan
        @can('receive-stock')<a href="{{ route('purchases.create') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down"></i> Registrar entrada</a>@endcan
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon"><i class="bi bi-box"></i></div><div><div class="label">Produtos ativos</div><div class="value">{{ $activeProducts }}</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon warn"><i class="bi bi-exclamation-triangle"></i></div><div><div class="label">Estoque baixo</div><div class="value">{{ $lowCount }}</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon danger"><i class="bi bi-x-circle"></i></div><div><div class="label">Sem estoque</div><div class="value">{{ $outCount }}</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon"><i class="bi bi-safe"></i></div><div><div class="label">Valor do estoque (custo)</div><div class="value text-money">@brl($stockValue)</div></div></div></div></div>

    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon ok"><i class="bi bi-cash-coin"></i></div><div><div class="label">Vendas hoje</div><div class="value text-money">@brl($today['net'])</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon ok"><i class="bi bi-calendar-month"></i></div><div><div class="label">Vendas no mês</div><div class="value text-money">@brl($month['net'])</div></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body kpi"><div class="icon"><i class="bi bi-receipt"></i></div><div><div class="label">Nº de vendas (mês)</div><div class="value">{{ $month['count'] }}</div></div></div></div></div>
    <div class="col-6 col-xl-3">
        <div class="card h-100"><div class="card-body kpi"><div class="icon ok"><i class="bi bi-graph-up-arrow"></i></div>
            <div><div class="label">Lucro bruto estimado (mês)</div>
                @can('view-reports')
                    <div class="value text-money">@brl($month['profit'])</div>
                @else
                    <div class="value text-muted">—</div>
                @endcan
            </div></div></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Vendas por dia</span>
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-primary" data-range="7">7 dias</button>
                    <button type="button" class="btn btn-outline-primary" data-range="30">30 dias</button>
                </div>
            </div>
            <div class="card-body"><canvas id="salesChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Mais vendidos no mês</div>
            <ul class="list-group list-group-flush">
                @forelse($topProducts as $i => $row)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $i + 1 }}. {{ $row->name }}</span>
                        <span class="badge text-bg-primary rounded-pill">@qty($row->qty) {{ $row->unit }}</span>
                    </li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-bar-chart"></i>Nenhuma venda registrada neste mês.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Estoque crítico</span><a href="{{ route('stock.alerts') }}" class="small">ver todos</a></div>
            <ul class="list-group list-group-flush">
                @forelse($critical as $p)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('products.show', $p) }}" class="text-decoration-none">{{ $p->name }}</a>
                        <span class="badge {{ $p->stockLevel() === 'out' ? 'text-bg-danger' : 'text-bg-warning' }}">@qty($p->stock_quantity) / @qty($p->min_stock)</span>
                    </li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-check2-circle"></i>Nenhum produto em nível crítico.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Últimas vendas</span><a href="{{ route('sales.index') }}" class="small">ver todas</a></div>
            <ul class="list-group list-group-flush">
                @forelse($latestSales as $s)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><a href="{{ route('sales.show', $s) }}" class="text-decoration-none">{{ $s->number }}</a>
                            <small class="text-muted d-block">{{ $s->sold_at->format('d/m/Y H:i') }}</small></span>
                        <span class="text-money {{ $s->isCancelled() ? 'text-decoration-line-through text-muted' : '' }}">@brl($s->total)</span>
                    </li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-receipt"></i>Nenhuma venda registrada.</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between"><span>Últimas movimentações</span><a href="{{ route('stock.movements') }}" class="small">ver todas</a></div>
            <ul class="list-group list-group-flush">
                @forelse($latestMovements as $m)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span>{{ $m->product?->name }}<small class="text-muted d-block">{{ $m->typeLabel() }} · {{ $m->created_at->format('d/m H:i') }}</small></span>
                        <span class="fw-semibold {{ (float) $m->quantity < 0 ? 'text-danger' : 'text-success' }}">{{ (float) $m->quantity > 0 ? '+' : '' }}@qty($m->quantity)</span>
                    </li>
                @empty
                    <li class="list-group-item empty"><i class="bi bi-arrow-left-right"></i>Nenhuma movimentação ainda.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const series = { 7: @json($chart7), 30: @json($chart30) };
    const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    const ctx = document.getElementById('salesChart');
    let chart = new Chart(ctx, {
        type: 'bar',
        data: { labels: series[7].labels, datasets: [{ label: 'Vendas (R$)', data: series[7].values, backgroundColor: '#3b82f6', borderRadius: 4 }] },
        options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => brl.format(c.parsed.y) } } },
                   scales: { y: { beginAtZero: true, ticks: { callback: v => brl.format(v) } } } }
    });
    document.querySelectorAll('[data-range]').forEach(btn => btn.addEventListener('click', () => {
        const s = series[btn.dataset.range];
        chart.data.labels = s.labels; chart.data.datasets[0].data = s.values; chart.update();
        document.querySelectorAll('[data-range]').forEach(b => { b.classList.toggle('btn-primary', b === btn); b.classList.toggle('btn-outline-primary', b !== btn); });
    }));
</script>
@endpush
