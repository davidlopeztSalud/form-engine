<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Exceptions;

/**
 * Se ha pedido una pieza (tipo, regla, adaptador o hook) que no está en el
 * registro de piezas, o no en esa versión.
 */
final class UnknownPieceException extends FormEngineException
{
    public static function for(string $kind, string $name, ?int $version = null): self
    {
        $label = $version === null ? $name : sprintf('%s@%d', $name, $version);

        return new self(sprintf('No hay ninguna pieza «%s» de tipo %s en el registro.', $label, $kind));
    }
}
