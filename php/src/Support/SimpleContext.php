<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Support;

use Hugf\FormEngine\Contracts\EngineContext;

/**
 * Contexto con valores fijos: el usuario, el envío y sus respuestas. Sirve
 * para pruebas, ejemplos y usos sencillos.
 */
final readonly class SimpleContext implements EngineContext
{
    /** @param array<string, mixed> $answers */
    public function __construct(
        private int|string|null $userId = null,
        private int|string|null $submissionId = null,
        private array $answers = [],
    ) {
    }

    public function userId(): int|string|null
    {
        return $this->userId;
    }

    public function submissionId(): int|string|null
    {
        return $this->submissionId;
    }

    public function answers(): array
    {
        return $this->answers;
    }
}
