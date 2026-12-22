<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Fecha (`date`), siempre como texto `aaaa-mm-dd` y de calendario válida.
 */
final class DateType extends BaseQuestionType
{
    public function name(): string
    {
        return 'date';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (!is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) !== 1
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return [$context->error(ErrorCode::InvalidType, $path, 'date')];
        }

        return [];
    }
}
