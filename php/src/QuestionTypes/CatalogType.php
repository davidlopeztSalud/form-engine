<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Opción de un catálogo de la aplicación (`catalog`). La respuesta es el
 * identificador de la opción (texto o número entero), o una lista sin
 * repetir con `multiple: true`.
 *
 * Al enviar, si el motor tiene el adaptador `catalog`, comprueba además que
 * cada valor está entre las opciones que devuelve el adaptador para las
 * respuestas de las que depende (`dependsOn`): que existe, está activa y es
 * compatible. En las columnas de una tabla esta comprobación no se hace.
 */
final class CatalogType extends BaseQuestionType
{
    public function name(): string
    {
        return 'catalog';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        $values = ($question['multiple'] ?? false) === true ? $value : [$value];
        if (!self::isList($values)) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        foreach ($values as $item) {
            if (!is_string($item) && !is_int($item)) {
                return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
            }
        }
        $keys = array_map(static fn (string|int $item): string => get_debug_type($item) . ':' . $item, $values);
        if (count(array_unique($keys)) !== count($keys)) {
            return [$context->error(ErrorCode::InvalidOption, $path, 'duplicate_option')];
        }

        $valid = $context->catalogValues($question, $path, $values);
        if ($valid === null) {
            return [];
        }
        $errors = [];
        foreach ($values as $item) {
            if (!in_array($item, $valid, true)) {
                $errors[] = $context->error(ErrorCode::InvalidOption, $path, 'invalid_option', ['option' => $item]);
            }
        }

        return $errors;
    }

    public function hasStatistics(array $question): bool
    {
        return true;
    }
}
