@extends('layouts.panel')
@section('title', 'Entrada ' . $purchase->number)

@section('content')
@php($badge = ['draft' => 'text-bg-secondary', 'confirmed' => 'text-bg-success', 'cancelled' => 'text-bg-danger'][$purchase->status] ?? 'text-bg-light')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="page-title">Entrada {{ $purchase->number }} <span class="badge fs-6 {{ $badge }}">{{ $purchase->statusLabel() }}</span></h1>
    <div class="d-flex gap-2">
        @if($purchase->status === 'draft')
            @can('receive-stock')
                <form method="POST" action="{{ route('purchases.confirm', $purchase) }}" data-confirm="Confirmar a entrada? O estoque dos produtos será atualizado." data-once>
                    @csrf <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Confirmar entrada</button>
                </form>
            @endcan
        @endif
        @if($purchase->status !== 'cancelled')
            @can('cancel-purchase')
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-circle"></i> Cancelar</button>
            @endcan
        @endif
    </div>
</div>

<div class="card card-body mb-3">
    <div class="row">
        <div class="col-md-3"><div class="text-muted small">Fornecedor</div><a href="{{ route('suppliers.show', $purchase->supplier) }}">{{ $purchase->supplier->name }}</a></div>
        <div class="col-md-3"><div class="text-muted small">Data</div>{{ $purchase->purchased_at->format('d/m/Y H:i') }}</div>
        <div class="col-md-3"><div class="text-muted small">Responsável</div>{{ $purchase->user?->name }}</div>
        <div class="col-md-3"><div class="text-muted small">Confirmada em</div>{{ $purchase->confirmed_at?->format('d/m/Y H:i') ?? '—' }}</div>
    </div>
    @if($purchase->notes)<hr><div class="text-muted small">Observações</div>{{ $purchase->notes }}@endif
    @if($purchase->status === 'cancelled')
        <hr><div class="text-danger"><strong>Cancelada em {{ $purchase->cancelled_at?->format('d/m/Y H:i') }}:</strong> {{ $purchase->cancel_reason }}</div>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead><tr><th>Produto</th><th class="text-end">Quantidade</th><th class="text-end">Custo unit.</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
            @foreach($purchase->items as $it)
                <tr>
                    <td><a href="{{ route('products.show', $it->product) }}" class="text-decoration-none">{{ $it->product->name }}</a> <small class="text-muted">{{ $it->product->sku }}</small></td>
                    <td class="text-end">@qty($it->quantity) {{ $it->product->unit }}</td>
                    <td class="text-end text-money">@brl($it->unit_cost)</td>
                    <td class="text-end text-money">@brl($it->subtotal)</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end text-muted">Subtotal</td><td class="text-end text-money">@brl($purchase->subtotal)</td></tr>
                <tr><td colspan="3" class="text-end text-muted">Desconto</td><td class="text-end text-money">- @brl($purchase->discount)</td></tr>
                <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold text-money">@brl($purchase->total)</td></tr>
            </tfoot>
        </table>
    </div>
</div>

@can('cancel-purchase')
<div class="modal fade" id="cancelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('purchases.cancel', $purchase) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Cancelar entrada {{ $purchase->number }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                @if($purchase->status === 'confirmed')
                    <div class="alert alert-warning">O estoque recebido será revertido. Se isso deixar algum saldo negativo, o cancelamento será bloqueado.</div>
                @endif
                <label class="form-label">Justificativa *</label>
                <textarea name="reason" class="form-control" rows="2" required minlength="5" maxlength="255"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Voltar</button><button class="btn btn-danger">Cancelar entrada</button></div>
        </form>
    </div>
</div>
@endcan
@endsection
