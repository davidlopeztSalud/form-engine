<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * La expresión supera el máximo de niveles de anidamiento o de comparaciones
 * de la configuración.
 */
final class ExpressionLimitException extends FormEngineException
{
    public static function depth(int $depth, int $max): self
    {
        return new self(sprintf('La expresión tiene %d niveles y el máximo es %d.', $depth, $max));
    }

    public static function comparisons(int $comparisons, int $max): self
    {
        return new self(sprintf('La expresión tiene %d comparaciones y el máximo es %d.', $comparisons, $max));
    }
}
