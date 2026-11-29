@extends('layouts.panel')
@section('title', 'PDV')

@section('content')
<h1 class="page-title mb-3">Nova venda (PDV)</h1>

<form method="POST" action="{{ route('sales.store') }}" id="saleForm" data-once>
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <div id="hiddenItems"></div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-body">
                    <label class="form-label">Buscar produto (nome, SKU ou código de barras)</label>
                    <input type="search" id="search" class="form-control form-control-lg" placeholder="Digite ou leia o código de barras e tecle Enter" autocomplete="off" autofocus>
                    <div class="list-group mt-2 pos-results" id="results"></div>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Produto</th><th style="width:130px">Qtd.</th><th class="text-end">Unit.</th><th class="text-end">Subtotal</th><th style="width:50px"></th></tr></thead>
                        <tbody id="cart"></tbody>
                    </table>
                    <div id="cartEmpty" class="empty"><i class="bi bi-cart"></i>Carrinho vazio. Busque um produto para começar.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><span id="subtotal" class="text-money">R$ 0,00</span></div>

                    <div class="my-3">
                        <label class="form-label mb-1">Desconto (R$) <small class="text-muted">— máx. {{ $maxDiscount }}% da venda</small></label>
                        <input name="discount" id="discount" inputmode="decimal" class="form-control" placeholder="0,00" value="{{ old('discount') }}">
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                        <span class="fw-semibold">TOTAL</span><span id="total" class="pos-total text-money">R$ 0,00</span>
                    </div>

                    <div class="my-3">
                        <label class="form-label mb-1">Forma de pagamento</label>
                        <select name="payment_method" id="payment" class="form-select">
                            @foreach(\App\Models\Sale::PAYMENT_METHODS as $k => $label)<option value="{{ $k }}" @selected(old('payment_method', 'cash') === $k)>{{ $label }}</option>@endforeach
                        </select>
                    </div>

                    <div id="cashBox" class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label mb-1">Valor recebido (R$)</label>
                            <input name="amount_received" id="received" inputmode="decimal" class="form-control" placeholder="0,00" value="{{ old('amount_received') }}"></div>
                        <div class="col-6"><label class="form-label mb-1">Troco</label>
                            <div class="form-control bg-light text-money" id="change">R$ 0,00</div></div>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100" id="finish" disabled><i class="bi bi-check2-circle"></i> Finalizar venda</button>
                    <div class="form-text mt-2">Preços, custos e totais são recalculados no servidor ao finalizar.</div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const cart = new Map(); // id -> {id, sku, name, unit, fraction, price_cents, stock_milli, qty_milli}
    const $ = id => document.getElementById(id);
    const brl = c => (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    const parseMoneyToCents = v => {
        v = String(v || '').trim().replace(/\s|R\$/g, '');
        if (v.includes(',') && v.includes('.')) { v = v.lastIndexOf(',') > v.lastIndexOf('.') ? v.replace(/\./g, '').replace(',', '.') : v.replace(/,/g, ''); }
        else { v = v.replace(',', '.'); }
        const n = parseFloat(v);
        return isNaN(n) ? 0 : Math.round(n * 100);
    };
    const parseQtyToMilli = v => { const n = parseFloat(String(v || '').replace(',', '.')); return isNaN(n) ? 0 : Math.round(n * 1000); };
    const fmtQty = m => (m / 1000).toLocaleString('pt-BR', { maximumFractionDigits: 3 });
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const line = it => Math.floor((it.qty_milli * it.price_cents + 500) / 1000);

    function render() {
        const body = $('cart'); body.innerHTML = '';
        let subtotal = 0;
        cart.forEach(it => {
            const sub = line(it); subtotal += sub;
            const over = it.qty_milli > it.stock_milli;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${esc(it.name)}<small class="text-muted d-block">${esc(it.sku)} · estoque ${fmtQty(it.stock_milli)} ${esc(it.unit)}</small></td>
                <td><input class="form-control form-control-sm ${over ? 'is-invalid' : ''}" data-id="${it.id}" value="${fmtQty(it.qty_milli)}" inputmode="decimal"></td>
                <td class="text-end text-money">${brl(it.price_cents)}</td>
                <td class="text-end text-money">${brl(sub)}</td>
                <td><button type="button" class="btn btn-sm btn-light text-danger" data-remove="${it.id}"><i class="bi bi-trash"></i></button></td>`;
            body.appendChild(tr);
        });
        $('cartEmpty').style.display = cart.size ? 'none' : '';
        totals(subtotal);
    }

    function totals(subtotal) {
        if (subtotal === undefined) { subtotal = 0; cart.forEach(it => subtotal += line(it)); }
        const discount = Math.min(parseMoneyToCents($('discount').value), subtotal);
        const total = subtotal - discount;
        $('subtotal').textContent = brl(subtotal);
        $('total').textContent = brl(total);

        const cash = $('payment').value === 'cash';
        $('cashBox').style.display = cash ? '' : 'none';
        const received = parseMoneyToCents($('received').value);
        $('change').textContent = brl(cash && received > total ? received - total : 0);

        let valid = cart.size > 0;
        cart.forEach(it => { if (it.qty_milli <= 0 || it.qty_milli > it.stock_milli) valid = false; });
        if (cash && $('received').value.trim() !== '' && received < total) valid = false;
        $('finish').disabled = !valid;
    }

    function add(p) {
        const cur = cart.get(p.id);
        if (cur) { cur.qty_milli += 1000; } else { cart.set(p.id, Object.assign({ qty_milli: 1000 }, p)); }
        $('search').value = ''; $('results').innerHTML = ''; $('search').focus();
        render();
    }

    let timer, last = [];
    async function search(term, enter) {
        if (!term.trim()) { $('results').innerHTML = ''; return; }
        const r = await fetch(@json(route('sales.search')) + '?q=' + encodeURIComponent(term), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
        if (!r.ok) { return; }
        last = await r.json();
        if (enter && last.length) {
            const exact = last.find(p => p.barcode === term.trim() || p.sku.toLowerCase() === term.trim().toLowerCase());
            if (exact || last.length === 1) { add(exact || last[0]); return; }
        }
        $('results').innerHTML = last.map((p, i) => `
            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" data-i="${i}" ${p.stock_milli <= 0 ? 'disabled' : ''}>
                <span>${esc(p.name)}<small class="text-muted d-block">${esc(p.sku)}</small></span>
                <span class="text-end"><strong>${brl(p.price_cents)}</strong><small class="d-block ${p.stock_milli <= 0 ? 'text-danger' : 'text-muted'}">${p.stock_milli <= 0 ? 'sem estoque' : 'estoque ' + fmtQty(p.stock_milli) + ' ' + esc(p.unit)}</small></span>
            </button>`).join('') || '<div class="list-group-item text-muted">Nenhum produto encontrado.</div>';
    }

    $('search').addEventListener('input', e => { clearTimeout(timer); timer = setTimeout(() => search(e.target.value, false), 250); });
    $('search').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); search(e.target.value, true); } });
    $('results').addEventListener('click', e => { const b = e.target.closest('[data-i]'); if (b) add(last[b.dataset.i]); });
    $('cart').addEventListener('change', e => {
        const id = Number(e.target.dataset.id), it = cart.get(id);
        if (!it) return;
        let m = parseQtyToMilli(e.target.value);
        if (!it.fraction) m = Math.round(m / 1000) * 1000;
        it.qty_milli = m; render();
    });
    $('cart').addEventListener('click', e => { const b = e.target.closest('[data-remove]'); if (b) { cart.delete(Number(b.dataset.remove)); render(); } });
    ['discount', 'received'].forEach(id => $(id).addEventListener('input', () => totals()));
    $('payment').addEventListener('change', () => totals());

    // Envia SOMENTE produto e quantidade; preços/totais do navegador não são usados pelo servidor.
    $('saleForm').addEventListener('submit', () => {
        const box = $('hiddenItems'); box.innerHTML = ''; let i = 0;
        cart.forEach(it => {
            box.insertAdjacentHTML('beforeend',
                `<input type="hidden" name="items[${i}][product_id]" value="${it.id}"><input type="hidden" name="items[${i}][quantity]" value="${(it.qty_milli / 1000).toFixed(3)}">`);
            i++;
        });
    });

    render();
})();
</script>
@endpush
