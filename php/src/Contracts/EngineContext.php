<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

/**
 * Contexto que la aplicación entrega al motor: quién actúa y sobre qué. El
 * motor no interpreta su contenido; se lo pasa a adaptadores y hooks.
 */
interface EngineContext
{
    /** Identificador del usuario que actúa, o null si no aplica. */
    public function userId(): int|string|null;

    /** Identificador de la solicitud, o null si aún no existe. */
    public function submissionId(): int|string|null;

    /** @return array<string, mixed> Respuestas actuales */
    public function answers(): array;
}
