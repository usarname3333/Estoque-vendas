@extends('layouts.panel')
@section('title', 'Nova entrada')

@section('content')
<h1 class="page-title mb-3">Nova entrada de mercadoria</h1>

<form method="POST" action="{{ route('purchases.store') }}" class="card card-body" id="purchaseForm" data-once>
    @csrf
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label">Fornecedor *</label>
            <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                <option value="">Selecione</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Observações</label>
            <input name="notes" value="{{ old('notes') }}" class="form-control" maxlength="2000">
        </div>
    </div>

    <h6>Itens recebidos</h6>
    <div class="table-responsive">
        <table class="table align-middle" id="itemsTable">
            <thead><tr><th style="min-width:260px">Produto</th><th style="width:140px">Quantidade</th><th style="width:160px">Custo unit. (R$)</th><th class="text-end" style="width:140px">Subtotal</th><th style="width:50px"></th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
    <div><button type="button" class="btn btn-outline-primary btn-sm" id="addRow"><i class="bi bi-plus"></i> Adicionar produto</button></div>

    <div class="row g-3 mt-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Desconto (R$)</label>
            <input name="discount" id="discount" inputmode="decimal" value="{{ old('discount') }}" class="form-control" placeholder="0,00">
        </div>
        <div class="col-md-9 text-md-end">
            <div class="text-muted">Subtotal: <span id="subtotal" class="text-money">R$ 0,00</span></div>
            <div class="fs-4 fw-bold">Total: <span id="total" class="text-money">R$ 0,00</span></div>
        </div>
    </div>

    <div class="form-check mt-3">
        <input class="form-check-input" type="checkbox" name="confirm" value="1" id="confirm" @checked(old('confirm'))>
        <label class="form-check-label" for="confirm">Confirmar agora (atualiza o estoque). Se desmarcado, salva como rascunho e o estoque <strong>não</strong> muda.</label>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Salvar entrada</button>
        <a href="{{ route('purchases.index') }}" class="btn btn-light">Cancelar</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const products = @json($products->map(fn ($p) => ['id' => $p->id, 'label' => $p->sku . ' — ' . $p->name . ' (' . $p->unit . ')', 'cost' => $p->cost_price]));
    const oldItems = @json(old('items', []));
    const tbody = document.querySelector('#itemsTable tbody');
    let idx = 0;

    const num = v => { v = String(v || '').trim().replace(/\s/g, ''); if (v.includes(',') && v.includes('.')) { v = v.lastIndexOf(',') > v.lastIndexOf('.') ? v.replace(/\./g, '').replace(',', '.') : v.replace(/,/g, ''); } else { v = v.replace(',', '.'); } const n = parseFloat(v); return isNaN(n) ? 0 : n; };
    const brl = n => n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    function addRow(item = {}) {
        const i = idx++;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="items[${i}][product_id]" class="form-select" required>
                <option value="">Selecione</option>
                ${products.map(p => `<option value="${p.id}" data-cost="${p.cost}" ${String(item.product_id) === String(p.id) ? 'selected' : ''}>${p.label.replace(/</g, '&lt;')}</option>`).join('')}
            </select></td>
            <td><input name="items[${i}][quantity]" inputmode="decimal" class="form-control qty" value="${item.quantity ?? ''}" required></td>
            <td><input name="items[${i}][unit_cost]" inputmode="decimal" class="form-control cost" value="${item.unit_cost ?? ''}" required></td>
            <td class="text-end text-money line">R$ 0,00</td>
            <td><button type="button" class="btn btn-sm btn-light text-danger remove"><i class="bi bi-trash"></i></button></td>`;
        tbody.appendChild(tr);
        recalc();
    }

    function recalc() {
        let sub = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const line = num(tr.querySelector('.qty').value) * num(tr.querySelector('.cost').value);
            tr.querySelector('.line').textContent = brl(line);
            sub += line;
        });
        const disc = num(document.getElementById('discount').value);
        document.getElementById('subtotal').textContent = brl(sub);
        document.getElementById('total').textContent = brl(Math.max(sub - disc, 0));
    }

    document.getElementById('addRow').addEventListener('click', () => addRow());
    tbody.addEventListener('input', recalc);
    document.getElementById('discount').addEventListener('input', recalc);
    tbody.addEventListener('click', e => { if (e.target.closest('.remove')) { e.target.closest('tr').remove(); recalc(); } });
    tbody.addEventListener('change', e => {
        if (e.target.matches('select')) {
            const tr = e.target.closest('tr');
            const cost = e.target.selectedOptions[0]?.dataset.cost;
            if (cost && !tr.querySelector('.cost').value) { tr.querySelector('.cost').value = String(cost).replace('.', ','); recalc(); }
        }
    });

    (Object.values(oldItems).length ? Object.values(oldItems) : [{}]).forEach(addRow);
</script>
@endpush
