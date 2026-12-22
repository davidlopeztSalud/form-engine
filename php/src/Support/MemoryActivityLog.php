<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Support;

use Hugf\FormEngine\Contracts\ActivityLog;

/**
 * Registro de actividad que guarda las entradas en memoria. Sirve para
 * pruebas, ejemplos y aplicaciones que no necesitan conservar la actividad;
 * una aplicación real implementa ActivityLog con su propio almacenamiento.
 */
final class MemoryActivityLog implements ActivityLog
{
    /** @var list<array{event: string, piece: string, result: string, details: array<string, mixed>}> */
    public array $entries = [];

    public function record(string $event, string $piece, string $result, array $details = []): void
    {
        $this->entries[] = ['event' => $event, 'piece' => $piece, 'result' => $result, 'details' => $details];
    }
}
