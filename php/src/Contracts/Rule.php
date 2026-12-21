<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

use Hugf\FormEngine\Validation\ValidationError;

/**
 * Regla de validación entre preguntas.
 */
interface Rule extends Piece
{
    /**
     * @param array<string, mixed> $parameters Parámetros de la regla en la definición
     * @param array<string, mixed> $answers
     */
    public function check(array $parameters, array $answers): ?ValidationError;
}
