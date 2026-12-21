<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * Las preguntas de una definición dependen unas de otras en círculo (por
 * ejemplo, A solo se ve si B tiene respuesta y B solo se ve si A la tiene).
 * Una definición así no se puede publicar.
 */
final class DependencyCycleException extends FormEngineException
{
    /** @param list<string> $keys */
    public static function between(array $keys): self
    {
        return new self(sprintf('Dependencias en círculo entre las preguntas: %s.', implode(', ', $keys)));
    }
}
