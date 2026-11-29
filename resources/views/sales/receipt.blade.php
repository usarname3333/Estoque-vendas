<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprovante {{ $sale->number }}</title>
    <style>
        body { font-family: "Courier New", monospace; font-size: 13px; max-width: 320px; margin: 16px auto; color: #000; }
        h1 { font-size: 15px; text-align: center; margin: 0; }
        .c { text-align: center; } .r { text-align: right; }
        hr { border: 0; border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; } td { padding: 1px 0; vertical-align: top; }
        .no-print { text-align: center; margin-top: 14px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <h1>{{ $company }}</h1>
    @if($companyDocument)<div class="c">CNPJ: {{ $companyDocument }}</div>@endif
    @if($companyAddress)<div class="c">{{ $companyAddress }}</div>@endif
    <hr>
    <div class="c"><strong>COMPROVANTE DE VENDA</strong><br>Sem valor fiscal</div>
    <div>Nº {{ $sale->number }}<br>{{ $sale->sold_at->format('d/m/Y H:i') }}<br>Operador: {{ $sale->user?->name }}</div>
    @if($sale->isCancelled())<div class="c"><strong>*** VENDA CANCELADA ***</strong></div>@endif
    <hr>
    <table>
        @foreach($sale->items as $it)
            <tr><td colspan="2">{{ $it->product->name }}</td></tr>
            <tr><td>@qty($it->quantity) {{ $it->product->unit }} x @brl($it->unit_price)</td><td class="r">@brl($it->subtotal)</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="r">@brl($sale->subtotal)</td></tr>
        <tr><td>Desconto</td><td class="r">-@brl($sale->discount)</td></tr>
        <tr><td><strong>TOTAL</strong></td><td class="r"><strong>@brl($sale->total)</strong></td></tr>
        <tr><td>Pagamento</td><td class="r">{{ $sale->paymentLabel() }}</td></tr>
        @if($sale->amount_received !== null)
            <tr><td>Recebido</td><td class="r">@brl($sale->amount_received)</td></tr>
            <tr><td>Troco</td><td class="r">@brl($sale->change_amount)</td></tr>
        @endif
    </table>
    <hr>
    <div class="c">Obrigado pela preferência!</div>
    <div class="no-print"><button onclick="window.print()">Imprimir</button></div>
    <script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
