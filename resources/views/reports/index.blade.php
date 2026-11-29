@extends('layouts.panel')
@section('title', 'Relatórios')

@section('content')
@php($q = request()->query())
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Relatórios</h1>
    <div class="dropdown">
        <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download"></i> Exportar CSV</button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('reports.export', ['dataset' => 'sales'] + $q) }}">Vendas</a></li>
            <li><a class="dropdown-item" href="{{ route('reports.export', ['dataset' => 'top-products'] + $q) }}">Produtos vendidos</a></li>
            <li><a class="dropdown-item" href="{{ route('reports.export', ['dataset' => 'entries'] + $q) }}">Histórico de entradas</a></li>
            <li><a class="dropdown-item" href="{{ route('reports.export', ['dataset' => 'outputs'] + $q) }}">Histórico de saídas</a></li>
            <li><a class="dropdown-item" href="{{ route('reports.export', ['dataset' => 'low-stock'] + $q) }}">Estoque baixo</a></li>
        </ul>
    </div>
</div>

<form method="GET" class="card card-body mb-4">
    <div class="row g-2">
        <div class="col-md-2"><label class="form-label small mb-0">De</label><input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Até</label><input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control"></div>
        <div class="col-md-2"><label class="form-label small mb-0">Agrupar por</label>
            <select name="group" class="form-select">
                <option value="day" @selected($f['group'] === 'day')>Dia</option>
                <option value="week" @selected($f['group'] === 'week')>Semana</option>
                <option value="month" @selected($f['group'] === 'month')>Mês</option>
            </select></div>
        <div class="col-md-2"><label class="form-label small mb-0">Pagamento</label>
            <select name="payment_method" class="form-select"><option value="">Todos</option>
                @foreach(\App\Models\Sale::PAYMENT_METHODS as $k => $l)<option value="{{ $k }}" @selected($f['payment_method'] === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small mb-0">Categoria</label>
            <select name="category_id" class="form-select"><option value="">Todas</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected($f['category_id'] === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small mb-0">Produto</label>
            <select name="product_id" class="form-select"><option value="">Todos</option>
                @foreach($products as $p)<option value="{{ $p->id }}" @selected($f['product_id'] === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label small mb-0">Fornecedor (entradas / reposição)</label>
            <select name="supplier_id" class="form-select"><option value="">Todos</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected($f['supplier_id'] === $s->id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-md-2 d-grid align-items-end"><button class="btn btn-primary mt-auto"><i class="bi bi-funnel"></i> Aplicar</button></div>
    </div>
</form>

<div class="row g-3 mb-4">
    @foreach([
        ['Faturamento bruto', $summary['gross'], 'itens, antes dos descontos'],
        ['Descontos concedidos', $summary['discounts'], ''],
        ['Faturamento líquido', $summary['net'], $summary['count'] . ' venda(s) · ticket médio ' . \App\Support\Money::brl($summary['average_ticket'])],
        ['Custo das mercadorias (CMV)', $summary['cogs'], 'custo histórico dos itens'],
        ['Lucro bruto estimado', $summary['profit'], 'não é lucro líquido'],
        ['Vendas canceladas', $summary['cancelled_total'], $summary['cancelled_count'] . ' venda(s), fora dos totais'],
        ['Valor estimado do estoque', $stockValue, 'saldo × custo de referência (hoje)'],
    ] as [$label, $value, $hint])
        <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body">
            <div class="text-muted small">{{ $label }}</div>
            <div class="fs-5 fw-bold text-money">@brl($value)</div>
            @if($hint)<div class="small text-muted">{{ $hint }}</div>@endif
        </div></div></div>
    @endforeach
</div>

<div class="card mb-4">
    <div class="card-header">Vendas por {{ ['day' => 'dia', 'week' => 'semana', 'month' => 'mês'][$f['group']] }}</div>
    <div class="card-body">
        @if($series->sum('count') === 0)
            <div class="empty"><i class="bi bi-bar-chart"></i>Sem vendas no período selecionado.</div>
        @else
            <canvas id="seriesChart" height="90"></canvas>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach([['Produtos mais vendidos', $topQty], ['Produtos menos vendidos', $bottomQty], ['Maior faturamento (itens)', $topRevenue]] as [$title, $rows])
        <div class="col-lg-4"><div class="card h-100">
            <div class="card-header">{{ $title }}</div>
            <ul class="list-group list-group-flush">
                @forelse($rows as $r)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $r->name }}</span><span class="text-muted text-money">@qty($r->qty) {{ $r->unit }} · @brl($r->revenue)</span></li>
                @empty
                    <li class="list-group-item empty">Sem dados no período.</li>
                @endforelse
            </ul>
        </div></div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Histórico de entradas</div>
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Número</th><th>Data</th><th>Fornecedor</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            @forelse($purchases as $p)
                <tr><td><a href="{{ route('purchases.show', $p) }}">{{ $p->number }}</a></td><td>{{ $p->purchased_at->format('d/m/Y') }}</td><td>{{ $p->supplier?->name }}</td><td class="text-end text-money">@brl($p->total)</td></tr>
            @empty
                <tr><td colspan="4" class="empty">Nenhuma entrada confirmada no período.</td></tr>
            @endforelse
            </tbody></table></div>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Histórico de saídas <small class="text-muted">(últimas 50)</small></div>
        <div class="table-responsive"><table class="table mb-0">
            <thead><tr><th>Data</th><th>Produto</th><th>Tipo</th><th class="text-end">Qtd.</th></tr></thead>
            <tbody>
            @forelse($outputs as $m)
                <tr><td>{{ $m->created_at->format('d/m H:i') }}</td><td>{{ $m->product?->name }}</td><td>{{ $m->typeLabel() }}</td><td class="text-end text-danger">@qty($m->quantity)</td></tr>
            @empty
                <tr><td colspan="4" class="empty">Nenhuma saída no período.</td></tr>
            @endforelse
            </tbody></table></div>
    </div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Produtos com estoque baixo ou zerado</div>
        <ul class="list-group list-group-flush">
            @forelse($critical as $p)
                <li class="list-group-item d-flex justify-content-between"><span>{{ $p->name }}</span><span>@qty($p->stock_quantity) / @qty($p->min_stock) {{ $p->unit }}</span></li>
            @empty
                <li class="list-group-item empty">Nenhum produto crítico.</li>
            @endforelse
        </ul>
    </div></div>
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header">Vendas canceladas no período</div>
        <ul class="list-group list-group-flush">
            @forelse($cancelled as $s)
                <li class="list-group-item"><a href="{{ route('sales.show', $s) }}">{{ $s->number }}</a> · @brl($s->total)
                    <small class="text-muted d-block">{{ $s->cancelled_at?->format('d/m/Y H:i') }} por {{ $s->canceller?->name }} — {{ $s->cancel_reason }}</small></li>
            @empty
                <li class="list-group-item empty">Nenhuma venda cancelada.</li>
            @endforelse
        </ul>
    </div></div>
</div>

<p class="text-muted small mt-3">
    Regras: só vendas concluídas entram nos valores; canceladas são listadas à parte. Faturamento líquido = bruto − descontos. Lucro bruto estimado = faturamento líquido − CMV
    (quantidade × custo histórico gravado na venda). Não considera despesas, impostos nem taxas. Os filtros de produto/categoria valem para rankings e saídas.
</p>
@endsection

@push('scripts')
@if($series->sum('count') > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const brl = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
    new Chart(document.getElementById('seriesChart'), {
        type: 'line',
        data: { labels: @json($series->pluck('label')), datasets: [{ label: 'Faturamento líquido (R$)', data: @json($series->pluck('total')->map(fn ($v) => (float) $v)), borderColor: '#1d4ed8', backgroundColor: 'rgba(29,78,216,.12)', fill: true, tension: .25 }] },
        options: { plugins: { tooltip: { callbacks: { label: c => brl.format(c.parsed.y) } } }, scales: { y: { beginAtZero: true, ticks: { callback: v => brl.format(v) } } } }
    });
</script>
@endif
@endpush
