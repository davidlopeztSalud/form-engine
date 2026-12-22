<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Contracts\QuestionType;

/**
 * Base de los tipos de pregunta incluidos en el motor: versión 1, sin
 * normalización, una columna en las exportaciones y sin estadísticas.
 * Cada tipo sobrescribe lo que necesita.
 */
abstract class BaseQuestionType implements QuestionType
{
    public function version(): int
    {
        return 1;
    }

    public function schema(): array
    {
        return [];
    }

    public function normalize(mixed $value, array $question): mixed
    {
        return $value;
    }

    public function exportColumns(array $question): array
    {
        return [['key' => (string) $question['key'], 'label' => (string) $question['label']]];
    }

    public function hasStatistics(array $question): bool
    {
        return false;
    }

    /** Si el valor es una lista (array con índices 0, 1, 2…). */
    protected static function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }
}
