<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * Se ha intentado registrar dos veces la misma pieza con la misma versión.
 */
final class DuplicatePieceException extends FormEngineException
{
    public static function for(string $kind, string $name, int $version): self
    {
        return new self(sprintf('La pieza «%s@%d» de tipo %s ya está registrada.', $name, $version, $kind));
    }
}
