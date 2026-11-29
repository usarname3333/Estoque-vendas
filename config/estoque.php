<?php

return [
    // Desconto máximo (em % do subtotal) que um operador pode conceder. Administradores não têm limite.
    // Pode ser alterado em Configurações (tabela settings), que tem prioridade sobre este valor.
    'max_discount_operator_percent' => (int) env('ESTOQUE_MAX_DISCOUNT_OPERATOR', 10),

    // Ao confirmar uma entrada, o custo de referência do produto passa a ser o último custo unitário recebido.
    'update_cost_on_purchase' => (bool) env('ESTOQUE_UPDATE_COST_ON_PURCHASE', true),

    'company_name' => env('COMPANY_NAME', 'Minha Loja'),
];
