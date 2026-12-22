<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\Logic\DependencyGraph;
use Hugf\FormEngine\Logic\VisibilityEvaluator;
use Hugf\FormEngine\Registry\PieceRegistry;

/**
 * Valida las respuestas de un envío con su definición.
 *
 * 1. Calcula qué preguntas se ven y cuáles son obligatorias; las ocultas no se
 *    validan y cuentan como vacías.
 * 2. Recorre las preguntas visibles en el orden de la definición: una vacía solo
 *    da error si es obligatoria y se está enviando; una con valor se comprueba
 *    con su tipo de pregunta.
 * 3. Al enviar, comprueba las reglas entre preguntas en su orden: si se cumple
 *    `when` (o no lo hay) y no se cumple `requires`, da un error `RULE` con el
 *    mensaje de la regla, en la primera pregunta que cita `requires`.
 *
 * Al guardar un borrador solo se aplica el punto 2 sin las obligatorias.
 */
final class Validator
{
    private readonly VisibilityEvaluator $visibility;

    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly ExpressionEvaluator $expressions,
    ) {
        $this->visibility = new VisibilityEvaluator($expressions);
    }

    /**
     * @param array<string, mixed> $answers
     * @param bool $submitting true al enviar; false al guardar un borrador
     * @return list<ValidationError> Errores en el orden de la definición y después los de las reglas
     */
    public function validate(FormDefinition $definition, array $answers, bool $submitting = true): array
    {
        $evaluation = $this->visibility->evaluate($definition, $answers);
        $context = new ValidationContext($this->config, $this->registry, $submitting);

        $errors = [];
        foreach ($definition->questions() as $question) {
            $key = (string) $question['key'];
            if (!$evaluation->isVisible($key)) {
                continue;
            }
            array_push($errors, ...$context->validateValue($answers[$key] ?? null, $question, $key, $evaluation->isRequired($key)));
        }

        if (!$submitting) {
            return $errors;
        }
        foreach ($definition->rules as $index => $rule) {
            $applies = !isset($rule['when']) || $this->expressions->evaluate($rule['when'], $evaluation->effectiveAnswers);
            if ($applies && !$this->expressions->evaluate($rule['requires'], $evaluation->effectiveAnswers)) {
                $path = DependencyGraph::references($rule['requires'])[0] ?? '';
                $errors[] = new ValidationError(ErrorCode::Rule->value, $path, (string) $rule['message'], ['rule' => $index]);
            }
        }

        return $errors;
    }
}
