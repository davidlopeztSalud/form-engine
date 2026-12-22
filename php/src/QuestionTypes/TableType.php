<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Tabla (`table`): una lista de filas, cada una con una respuesta por
 * columna. Las columnas son preguntas de cualquier tipo registrado y se
 * validan con su propio tipo, con la ruta `clave[fila].columna` (filas desde 0).
 * Parámetros: `columns`, `minRows` y `maxRows`. Dentro de una fila, las
 * columnas no admiten `visibleIf` ni `requiredIf`: solo `required`.
 */
final class TableType extends BaseQuestionType
{
    public function name(): string
    {
        return 'table';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (!self::isList($value)) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        foreach ($value as $row) {
            if (!is_array($row) || ($row !== [] && array_is_list($row))) {
                return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
            }
        }
        $errors = [];
        $min = $question['minRows'] ?? null;
        $max = $question['maxRows'] ?? null;
        if (is_int($min) && count($value) < $min) {
            $errors[] = $context->error(ErrorCode::OutOfRange, $path, 'min_rows', ['minRows' => $min]);
        }
        if (is_int($max) && count($value) > $max) {
            $errors[] = $context->error(ErrorCode::OutOfRange, $path, 'max_rows', ['maxRows' => $max]);
        }
        foreach ($value as $index => $row) {
            foreach ($question['columns'] ?? [] as $column) {
                $cellPath = sprintf('%s[%d].%s', $path, $index, $column['key']);
                $required = ($column['required'] ?? false) === true;
                array_push($errors, ...$context->validateValue($row[$column['key']] ?? null, $column, $cellPath, $required));
            }
        }

        return $errors;
    }

    public function exportColumns(array $question): array
    {
        $columns = [];
        foreach ($question['columns'] ?? [] as $column) {
            $columns[] = ['key' => $question['key'] . '.' . $column['key'], 'label' => $question['label'] . ' · ' . $column['label']];
        }

        return $columns;
    }
}
