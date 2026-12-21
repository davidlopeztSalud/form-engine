<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Events;

/**
 * Clase de hook. Se ejecutan en este orden: vetos, filtros y observadores.
 */
enum HookKind: string
{
    /** Puede detener la operación con un error. */
    case Veto = 'veto';
    /** Puede modificar el resultado de la operación. */
    case Filter = 'filter';
    /** Solo ve lo que pasa. */
    case Observer = 'observer';

    public function order(): int
    {
        return match ($this) {
            self::Veto => 0,
            self::Filter => 1,
            self::Observer => 2,
        };
    }
}
