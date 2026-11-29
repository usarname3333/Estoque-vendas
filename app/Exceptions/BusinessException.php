<?php

namespace App\Exceptions;

use RuntimeException;

/** Violação de regra de negócio; a mensagem é segura para exibir ao usuário. */
class BusinessException extends RuntimeException
{
}
