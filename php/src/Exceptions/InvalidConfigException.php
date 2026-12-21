<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * La configuración del motor no es válida: el motor no arranca y el mensaje
 * indica qué parámetro falla.
 */
final class InvalidConfigException extends FormEngineException
{
    public static function forParameter(string $parameter, string $reason): self
    {
        return new self(sprintf('Parámetro de configuración «%s» no válido: %s', $parameter, $reason));
    }
}
