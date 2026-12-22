<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Texto corto (`short_text`) o largo (`long_text`). Parámetro: `maxLength`,
 * contado en caracteres (puntos de código), igual en PHP y en TypeScript.
 * Al normalizar se quitan los espacios del principio y del final.
 */
final class TextType extends BaseQuestionType
{
    private function __construct(private readonly string $name)
    {
    }

    public static function short(): self
    {
        return new self('short_text');
    }

    public static function long(): self
    {
        return new self('long_text');
    }

    public function name(): string
    {
        return $this->name;
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (!is_string($value)) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        $max = $question['maxLength'] ?? null;
        if (is_int($max) && mb_strlen($value, 'UTF-8') > $max) {
            return [$context->error(ErrorCode::Length, $path, 'max_length', ['max' => $max])];
        }

        return [];
    }

    public function normalize(mixed $value, array $question): mixed
    {
        return is_string($value) ? trim($value) : $value;
    }
}
