<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Exceptions\ExpressionLimitException;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Conformidad con los casos comunes de spec/ y límites de las expresiones.
 */
final class ExpressionEvaluatorTest extends TestCase
{
    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>, bool}> */
    public static function cases(): iterable
    {
        $file = __DIR__ . '/../../../spec/expressions/expression-cases.json';
        $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        foreach ($data['cases'] as $case) {
            yield $case['name'] => [$case['expression'], $case['answers'], $case['expected']];
        }
    }

    /**
     * @param array<string, mixed> $expression
     * @param array<string, mixed> $answers
     */
    #[Test]
    #[DataProvider('cases')]
    public function da_el_resultado_esperado(array $expression, array $answers, bool $expected): void
    {
        $evaluator = new ExpressionEvaluator(EngineConfig::defaults());

        self::assertSame($expected, $evaluator->evaluate($expression, $answers));
    }

    #[Test]
    public function admite_hasta_el_maximo_de_niveles(): void
    {
        (new ExpressionEvaluator(EngineConfig::defaults()))->checkLimits(self::nested(10));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function rechaza_mas_niveles_que_el_maximo(): void
    {
        $this->expectException(ExpressionLimitException::class);

        (new ExpressionEvaluator(EngineConfig::defaults()))->checkLimits(self::nested(11));
    }

    #[Test]
    public function rechaza_mas_comparaciones_que_el_maximo(): void
    {
        $this->expectException(ExpressionLimitException::class);
        $many = ['all' => array_fill(0, 51, ['question' => 'a', 'op' => 'empty'])];

        (new ExpressionEvaluator(EngineConfig::defaults()))->checkLimits($many);
    }

    #[Test]
    public function usa_los_limites_de_la_configuracion(): void
    {
        $this->expectException(ExpressionLimitException::class);
        $config = EngineConfig::fromArray(['max_expression_depth' => 2]);

        (new ExpressionEvaluator($config))->checkLimits(self::nested(3));
    }

    /** @return array<string, mixed> */
    private static function nested(int $depth): array
    {
        $expression = ['question' => 'a', 'op' => 'empty'];
        for ($i = 1; $i < $depth; $i++) {
            $expression = ['not' => $expression];
        }

        return $expression;
    }
}
