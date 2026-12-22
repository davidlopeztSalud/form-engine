<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Selección entre opciones fijas de la definición (`choice`). Con
 * `multiple: true` la respuesta es una lista de valores, sin repetir; si no,
 * un solo valor. Cada valor debe ser el `value` de una de sus `options`.
 */
final class ChoiceType extends BaseQuestionType
{
    public function name(): string
    {
        return 'choice';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        $allowed = array_map(static fn (array $option): string => (string) $option['value'], $question['options'] ?? []);
        $values = ($question['multiple'] ?? false) === true ? $value : [$value];
        if (!self::isList($values)) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        foreach ($values as $item) {
            if (!is_string($item)) {
                return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
            }
        }
        $errors = [];
        foreach ($values as $item) {
            if (!in_array($item, $allowed, true)) {
                $errors[] = $context->error(ErrorCode::InvalidOption, $path, 'invalid_option', ['option' => $item]);
            }
        }
        if ($errors === [] && count(array_unique($values)) !== count($values)) {
            $errors[] = $context->error(ErrorCode::InvalidOption, $path, 'duplicate_option');
        }

        return $errors;
    }

    public function hasStatistics(array $question): bool
    {
        return true;
    }
}
