@extends('layouts.panel')
@section('title', 'Venda ' . $sale->number)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Venda {{ $sale->number }}
        <span class="badge fs-6 {{ $sale->isCancelled() ? 'text-bg-danger' : 'text-bg-success' }}">{{ $sale->isCancelled() ? 'Cancelada' : 'Concluída' }}</span></h1>
    <div class="d-flex gap-2">
        <a href="{{ route('sales.receipt', $sale) }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer"></i> Comprovante</a>
        @if(! $sale->isCancelled())
            @can('cancel-sale')
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-circle"></i> Cancelar venda</button>
            @endcan
        @endif
    </div>
</div>

<div class="card card-body mb-3">
    <div class="row">
        <div class="col-md-3"><div class="text-muted small">Data</div>{{ $sale->sold_at->format('d/m/Y H:i') }}</div>
        <div class="col-md-3"><div class="text-muted small">Operador</div>{{ $sale->user?->name }}</div>
        <div class="col-md-3"><div class="text-muted small">Pagamento</div>{{ $sale->paymentLabel() }}</div>
        <div class="col-md-3"><div class="text-muted small">Total</div><strong class="text-money">@brl($sale->total)</strong></div>
    </div>
    @if($sale->isCancelled())
        <hr><div class="text-danger"><strong>Cancelada em {{ $sale->cancelled_at?->format('d/m/Y H:i') }} por {{ $sale->canceller?->name }}:</strong> {{ $sale->cancel_reason }}</div>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Produto</th><th class="text-end">Qtd.</th><th class="text-end">Preço unit.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            @foreach($sale->items as $it)
                <tr>
                    <td>{{ $it->product->name }} <small class="text-muted">{{ $it->product->sku }}</small></td>
                    <td class="text-end">@qty($it->quantity) {{ $it->product->unit }}</td>
                    <td class="text-end text-money">@brl($it->unit_price)</td>
                    <td class="text-end text-money">@brl($it->subtotal)</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end text-muted">Subtotal</td><td class="text-end text-money">@brl($sale->subtotal)</td></tr>
                <tr><td colspan="3" class="text-end text-muted">Desconto</td><td class="text-end text-money">- @brl($sale->discount)</td></tr>
                <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold text-money">@brl($sale->total)</td></tr>
                @if($sale->amount_received !== null)
                    <tr><td colspan="3" class="text-end text-muted">Recebido</td><td class="text-end text-money">@brl($sale->amount_received)</td></tr>
                    <tr><td colspan="3" class="text-end text-muted">Troco</td><td class="text-end text-money">@brl($sale->change_amount)</td></tr>
                @endif
            </tfoot>
        </table>
    </div>
</div>

@can('cancel-sale')
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('sales.cancel', $sale) }}" class="modal-content" data-once>
            @csrf
            <div class="modal-header"><h5 class="modal-title">Cancelar venda {{ $sale->number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-warning">Os itens voltarão ao estoque e o cancelamento ficará registrado na auditoria. Não é possível desfazer.</div>
                <label class="form-label">Justificativa *</label>
                <textarea name="reason" class="form-control" rows="2" required minlength="5" maxlength="255"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Voltar</button><button class="btn btn-danger" type="submit">Cancelar venda</button></div>
        </form>
    </div>
</div>
@endcan
@endsection
