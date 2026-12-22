<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Sí o no (`yes_no`): la respuesta es `true` o `false`.
 */
final class YesNoType extends BaseQuestionType
{
    public function name(): string
    {
        return 'yes_no';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        return is_bool($value) ? [] : [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
    }

    public function hasStatistics(array $question): bool
    {
        return true;
    }
}
