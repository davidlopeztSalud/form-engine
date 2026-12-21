<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Logic;

/**
 * Resultado de evaluar una definición con unas respuestas.
 */
final readonly class Evaluation
{
    /**
     * @param list<string> $visible Preguntas que se ven, en el orden de la definición
     * @param list<string> $required Preguntas visibles que son obligatorias, en el orden de la definición
     * @param array<string, mixed> $effectiveAnswers Respuestas con las de las preguntas ocultas vaciadas
     */
    public function __construct(
        public array $visible,
        public array $required,
        public array $effectiveAnswers,
    ) {
    }

    public function isVisible(string $key): bool
    {
        return in_array($key, $this->visible, true);
    }

    public function isRequired(string $key): bool
    {
        return in_array($key, $this->required, true);
    }
}
