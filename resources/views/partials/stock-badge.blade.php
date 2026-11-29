@php($level = $product->stockLevel())
@if($level === 'out')
    <span class="badge text-bg-danger">Sem estoque</span>
@elseif($level === 'low')
    <span class="badge text-bg-warning">Estoque baixo</span>
@else
    <span class="badge text-bg-success">Normal</span>
@endif
