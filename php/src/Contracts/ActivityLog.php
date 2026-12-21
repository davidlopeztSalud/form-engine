<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

/**
 * Dónde guarda el motor su registro de actividad. Lo implementa la
 * aplicación. Nunca recibe datos personales ni valores de respuestas.
 */
interface ActivityLog
{
    /**
     * @param array<string, scalar|null> $details
     */
    public function record(string $event, string $piece, string $result, array $details = []): void;
}
