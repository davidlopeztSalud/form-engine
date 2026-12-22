<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * Un adaptador ha devuelto algo que no tiene la forma que espera el motor.
 * Es un fallo de programación de la aplicación, no del usuario.
 */
final class InvalidAdapterResultException extends FormEngineException
{
    public static function for(string $adapter, string $expected): self
    {
        return new self(sprintf('El adaptador «%s» no ha devuelto %s.', $adapter, $expected));
    }
}
