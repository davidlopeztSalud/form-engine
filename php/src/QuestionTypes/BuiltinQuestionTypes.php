<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Contracts\QuestionType;

/**
 * Tipos de pregunta que trae el motor, todos en su versión 1.
 */
final class BuiltinQuestionTypes
{
    /** @return list<QuestionType> */
    public static function all(): array
    {
        return [
            TextType::short(),
            TextType::long(),
            new NumberType(),
            new DateType(),
            new YesNoType(),
            new ChoiceType(),
            new CatalogType(),
            new TableType(),
            new FileType(),
        ];
    }
}
