<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * La definición de un formulario no se puede leer: no es JSON5 válido, no es
 * un objeto o su formato no está admitido.
 */
final class InvalidDefinitionException extends FormEngineException
{
    public static function syntax(string $detail): self
    {
        return new self(sprintf('La definición no es JSON5 válido: %s', $detail));
    }

    public static function notAnObject(): self
    {
        return new self('La definición debe ser un objeto.');
    }

    /** @param list<int> $supported */
    public static function unsupportedFormat(mixed $format, array $supported): self
    {
        return new self(sprintf(
            'Formato de definición no admitido: %s. Formatos admitidos: %s.',
            match (true) {
                is_string($format) => sprintf('"%s" (texto; debe ser un número)', $format),
                is_scalar($format) => (string) $format,
                default => 'ninguno',
            },
            implode(', ', $supported),
        ));
    }

    public static function missing(string $property): self
    {
        return new self(sprintf('A la definición le falta «%s» o no tiene la forma esperada.', $property));
    }
}
