<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Events;

/**
 * Puntos de extensión del motor. Cada operación emite «.before» y «.after».
 */
enum ExtensionPoint: string
{
    case DefinitionRead = 'definition.read';
    case PublicationCheck = 'publication.check';
    case Visibility = 'visibility';
    case ExpressionEvaluate = 'expression.evaluate';
    case QuestionValidate = 'question.validate';
    case RuleCheck = 'rule.check';
    case Validation = 'validation';
    case Normalize = 'normalize';
    case InputFetch = 'input.fetch';
    case Options = 'options';
    case Calculate = 'calculate';
    case OutputHandle = 'output.handle';
    case SubmissionOpen = 'submission.open';
    case SubmissionSave = 'submission.save';
    case SubmissionSubmit = 'submission.submit';
    case Transition = 'transition';

    public function before(): string
    {
        return $this->value . '.before';
    }

    public function after(): string
    {
        return $this->value . '.after';
    }
}
