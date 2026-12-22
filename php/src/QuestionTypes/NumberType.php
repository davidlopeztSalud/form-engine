<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Número (`number`). Parámetros: `min`, `max` y `decimals` (cuántos decimales
 * admite; sin él, cualquiera). Un número escrito como texto no es un número.
 */
final class NumberType extends BaseQuestionType
{
    public function name(): string
    {
        return 'number';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (!(is_int($value) || (is_float($value) && is_finite($value)))) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        $decimals = $question['decimals'] ?? null;
        if (is_int($decimals) && self::decimalsOf($value) > $decimals) {
            return [$context->error(ErrorCode::InvalidType, $path, 'decimals', ['decimals' => $decimals])];
        }
        $min = $question['min'] ?? null;
        if ((is_int($min) || is_float($min)) && $value < $min) {
            return [$context->error(ErrorCode::OutOfRange, $path, 'min', ['min' => $min])];
        }
        $max = $question['max'] ?? null;
        if ((is_int($max) || is_float($max)) && $value > $max) {
            return [$context->error(ErrorCode::OutOfRange, $path, 'max', ['max' => $max])];
        }

        return [];
    }

    public function hasStatistics(array $question): bool
    {
        return true;
    }

    /**
     * Número de decimales con la representación más corta del número, la misma
     * que usa JavaScript (por eso 0.1 tiene uno y 1.0 ninguno).
     */
    public static function decimalsOf(int|float $value): int
    {
        if (is_int($value)) {
            return 0;
        }
        $text = strtolower((string) json_encode($value));
        $exponent = 0;
        if (str_contains($text, 'e')) {
            [$text, $exp] = explode('e', $text, 2);
            $exponent = (int) $exp;
        }
        $dot = strpos($text, '.');
        $fraction = $dot === false ? '' : rtrim(substr($text, $dot + 1), '0');

        return max(0, strlen($fraction) - $exponent);
    }
}
