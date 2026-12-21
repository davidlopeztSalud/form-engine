<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

use Hugf\FormEngine\Events\Event;
use Hugf\FormEngine\Events\HookKind;
use Hugf\FormEngine\Events\HookScope;

/**
 * Hook: comportamiento añadido en un punto de extensión del motor. Puede
 * observar, filtrar (modificar el resultado) o vetar (detener la operación).
 */
interface Hook extends Piece
{
    public function kind(): HookKind;

    public function scope(): HookScope;

    /** Orden de ejecución entre hooks del mismo punto y clase; menor, antes. */
    public function priority(): int;

    /** Tiempo máximo que declara el propio hook, o null para usar el de la configuración. */
    public function timeoutMs(): ?int;

    /** Nombres de los eventos en los que actúa, p. ej. "validation.after". */
    public function events(): array;

    /** Devuelve el evento, modificado si es un filtro. Un veto lanza VetoException. */
    public function handle(Event $event): Event;
}
