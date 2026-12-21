<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Logic;

use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;

/**
 * Decide qué preguntas se ven y cuáles son obligatorias con unas respuestas.
 *
 * Una pregunta se ve si se ve su sección y se cumple su propio `visibleIf`.
 * Es obligatoria si se ve y tiene `required: true` o se cumple su
 * `requiredIf`. Una pregunta oculta cuenta como vacía para las demás
 * condiciones, por eso se evalúan en el orden del grafo de dependencias.
 */
final class VisibilityEvaluator
{
    public function __construct(private readonly ExpressionEvaluator $expressions)
    {
    }

    /**
     * @param array<string, mixed> $answers
     */
    public function evaluate(FormDefinition $definition, array $answers): Evaluation
    {
        $questions = [];
        foreach ($definition->sections as $section) {
            foreach ($section['elements'] ?? [] as $element) {
                if (($element['type'] ?? null) !== 'info_text' && isset($element['key'])) {
                    $questions[$element['key']] = ['question' => $element, 'sectionVisibleIf' => $section['visibleIf'] ?? null];
                }
            }
        }

        $effective = $answers;
        $visible = [];
        $required = [];
        foreach ((new DependencyGraph($definition))->evaluationOrder() as $key) {
            ['question' => $question, 'sectionVisibleIf' => $sectionVisibleIf] = $questions[$key];
            $isVisible = $this->holds($sectionVisibleIf, $effective, true)
                && $this->holds($question['visibleIf'] ?? null, $effective, true);
            if (!$isVisible) {
                $effective[$key] = null;
                continue;
            }
            $visible[$key] = true;
            if (($question['required'] ?? false) === true || $this->holds($question['requiredIf'] ?? null, $effective, false)) {
                $required[$key] = true;
            }
        }

        $inOrder = static fn (array $set): array => array_values(array_filter(array_keys($questions), static fn ($k) => isset($set[$k])));

        return new Evaluation($inOrder($visible), $inOrder($required), $effective);
    }

    /**
     * @param array<string, mixed>|null $expression
     * @param array<string, mixed> $answers
     */
    private function holds(?array $expression, array $answers, bool $whenAbsent): bool
    {
        return $expression === null ? $whenAbsent : $this->expressions->evaluate($expression, $answers);
    }
}
