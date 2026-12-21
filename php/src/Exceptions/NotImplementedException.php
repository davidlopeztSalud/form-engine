<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * Funcionalidad prevista que todavía no se ha construido (el paquete está en
 * fase de esqueleto).
 */
final class NotImplementedException extends FormEngineException
{
    public static function feature(string $feature): self
    {
        return new self(sprintf('Pendiente de construir: %s.', $feature));
    }
}
