<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Events;

use Hugf\FormEngine\Contracts\EngineContext;

/**
 * Evento que emite un componente del motor antes o después de una
 * operación. Es inmutable: un hook de filtro devuelve uno nuevo con
 * withPayload().
 */
final readonly class Event
{
    /**
     * @param string $name Nombre del punto de extensión, p. ej. "validation.after"
     * @param array<string, mixed> $payload Datos de la operación
     */
    public function __construct(
        public string $name,
        public EngineContext $context,
        public array $payload = [],
        public int $depth = 0,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public function withPayload(array $payload): self
    {
        return new self($this->name, $this->context, $payload, $this->depth);
    }
}
