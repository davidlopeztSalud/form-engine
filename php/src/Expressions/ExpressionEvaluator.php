<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Expressions;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Exceptions\ExpressionLimitException;

/**
 * Evaluador del lenguaje de expresiones (parte de servidor).
 *
 * Debe dar exactamente el mismo resultado que el evaluador de pantalla: los
 * dos pasan los casos de spec/expressions/expression-cases.json.
 *
 * Reglas:
 * - Una respuesta está vacía si no existe, es null, es un texto vacío o es una lista vacía.
 * - Cualquier comparación con una respuesta vacía es falsa, salvo `empty`. Lo mismo si el
 *   valor es una referencia a otra pregunta vacía.
 * - `eq` y `neq` comparan sin convertir tipos (1 no es igual a "1"); dos números se comparan
 *   por su valor (1 es igual a 1.0), igual que en JavaScript.
 * - `gt`, `gte`, `lt` y `lte` solo comparan dos números o dos fechas aaaa-mm-dd; con otros
 *   tipos, o con tipos distintos, la comparación es falsa.
 */
final class ExpressionEvaluator
{
    private const ISO_DATE = '/^\d{4}-\d{2}-\d{2}$/';

    public function __construct(private readonly EngineConfig $config)
    {
    }

    /**
     * Evalúa una expresión con unas respuestas.
     *
     * @param array<string, mixed> $expression Expresión tal como está en la definición
     * @param array<string, mixed> $answers Respuestas, indexadas por la clave de cada pregunta
     *
     * @throws ExpressionLimitException Si la expresión supera los límites
     */
    public function evaluate(array $expression, array $answers): bool
    {
        $this->checkLimits($expression);

        return $this->evaluateNode($expression, $answers);
    }

    /**
     * Comprueba que la expresión no supera los límites, sin evaluarla.
     *
     * @param array<string, mixed> $expression
     *
     * @throws ExpressionLimitException
     */
    public function checkLimits(array $expression): void
    {
        [$depth, $comparisons] = $this->measure($expression);
        if ($depth > $this->config->maxExpressionDepth) {
            throw ExpressionLimitException::depth($depth, $this->config->maxExpressionDepth);
        }
        if ($comparisons > $this->config->maxExpressionComparisons) {
            throw ExpressionLimitException::comparisons($comparisons, $this->config->maxExpressionComparisons);
        }
    }

    /**
     * Indica si una respuesta está vacía: no existe, es null, es un texto vacío o una lista vacía.
     */
    public static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    /**
     * @param array<string, mixed> $expression
     * @return array{int, int} Profundidad y número de comparaciones
     */
    private function measure(array $expression): array
    {
        $children = self::childrenOf($expression);
        if ($children === null) {
            return [1, 1];
        }
        $depth = 0;
        $comparisons = 0;
        foreach ($children as $child) {
            [$d, $c] = $this->measure($child);
            $depth = max($depth, $d);
            $comparisons += $c;
        }

        return [$depth + 1, $comparisons];
    }

    /**
     * @param array<string, mixed> $expression
     * @return list<array<string, mixed>>|null
     */
    private static function childrenOf(array $expression): ?array
    {
        return match (true) {
            array_key_exists('all', $expression) => $expression['all'],
            array_key_exists('any', $expression) => $expression['any'],
            array_key_exists('not', $expression) => [$expression['not']],
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $expression
     * @param array<string, mixed> $answers
     */
    private function evaluateNode(array $expression, array $answers): bool
    {
        if (array_key_exists('all', $expression)) {
            foreach ($expression['all'] as $child) {
                if (!$this->evaluateNode($child, $answers)) {
                    return false;
                }
            }

            return true;
        }
        if (array_key_exists('any', $expression)) {
            foreach ($expression['any'] as $child) {
                if ($this->evaluateNode($child, $answers)) {
                    return true;
                }
            }

            return false;
        }
        if (array_key_exists('not', $expression)) {
            return !$this->evaluateNode($expression['not'], $answers);
        }

        return $this->compare($expression, $answers);
    }

    private static function isReference(mixed $value): bool
    {
        return is_array($value) && count($value) === 1 && is_string($value['question'] ?? null);
    }

    /**
     * @param array<string, mixed> $comparison
     * @param array<string, mixed> $answers
     */
    private function compare(array $comparison, array $answers): bool
    {
        $answer = $answers[$comparison['question']] ?? null;
        $op = $comparison['op'];
        if ($op === 'empty') {
            return self::isEmpty($answer);
        }
        if (self::isEmpty($answer)) {
            return false;
        }

        $rawValue = $comparison['value'] ?? null;
        $isReference = self::isReference($rawValue);
        $value = $isReference ? ($answers[$rawValue['question']] ?? null) : $rawValue;
        if ($isReference && self::isEmpty($value)) {
            return false;
        }

        return match ($op) {
            'eq' => self::same($answer, $value),
            'neq' => !self::same($answer, $value),
            'in' => is_array($value) && array_is_list($value) && self::listContains($value, $answer),
            'contains' => is_array($answer) && array_is_list($answer) && self::listContains($answer, $value),
            'gt', 'gte', 'lt', 'lte' => self::order($op, $answer, $value),
            default => false,
        };
    }

    /** Igualdad sin conversión de tipos; dos números se comparan por su valor. */
    private static function same(mixed $a, mixed $b): bool
    {
        if (self::isNumber($a) && self::isNumber($b)) {
            return $a == $b;
        }

        return $a === $b;
    }

    /** @param list<mixed> $list */
    private static function listContains(array $list, mixed $needle): bool
    {
        foreach ($list as $item) {
            if (self::same($item, $needle)) {
                return true;
            }
        }

        return false;
    }

    private static function isNumber(mixed $value): bool
    {
        return is_int($value) || is_float($value);
    }

    private static function order(string $op, mixed $a, mixed $b): bool
    {
        $bothNumbers = self::isNumber($a) && self::isNumber($b);
        $bothDates = is_string($a) && is_string($b)
            && preg_match(self::ISO_DATE, $a) === 1 && preg_match(self::ISO_DATE, $b) === 1;
        if (!$bothNumbers && !$bothDates) {
            return false;
        }

        return match ($op) {
            'gt' => $a > $b,
            'gte' => $a >= $b,
            'lt' => $a < $b,
            'lte' => $a <= $b,
        };
    }
}
