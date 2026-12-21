<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Exceptions\DependencyCycleException;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\Logic\DependencyGraph;
use Hugf\FormEngine\Logic\VisibilityEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Conformidad con los casos de spec/visibility y grafo de dependencias.
 */
final class VisibilityEvaluatorTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function spec(): array
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../spec/visibility/visibility-cases.json5');

        return json5_decode($source, true);
    }

    private static function definition(): FormDefinition
    {
        return (new DefinitionReader())->read((string) json_encode(self::spec()['definition']));
    }

    /** @return iterable<string, array{FormDefinition, array<string, mixed>, list<string>, list<string>}> */
    public static function cases(): iterable
    {
        $base = __DIR__ . '/../../../spec/';
        foreach (glob($base . 'visibility/*.json5') ?: [] as $file) {
            $spec = json5_decode((string) file_get_contents($file), true);
            $definition = isset($spec['definitionFile'])
                ? (new DefinitionReader())->read((string) file_get_contents($base . 'definitions/' . $spec['definitionFile']))
                : (new DefinitionReader())->read((string) json_encode($spec['definition']));
            foreach ($spec['cases'] as $case) {
                yield basename($file) . ': ' . $case['name'] => [$definition, $case['answers'], $case['visible'], $case['required']];
            }
        }
    }

    /**
     * @param array<string, mixed> $answers
     * @param list<string> $visible
     * @param list<string> $required
     */
    #[Test]
    #[DataProvider('cases')]
    public function calcula_lo_que_se_ve_y_lo_obligatorio(FormDefinition $definition, array $answers, array $visible, array $required): void
    {
        $evaluation = (new VisibilityEvaluator(new ExpressionEvaluator(EngineConfig::defaults())))
            ->evaluate($definition, $answers);

        self::assertSame($visible, $evaluation->visible);
        self::assertSame($required, $evaluation->required);
    }

    #[Test]
    public function evalua_cada_pregunta_despues_de_las_que_depende(): void
    {
        $order = (new DependencyGraph(self::definition()))->evaluationOrder();

        self::assertLessThan(array_search('endDate', $order, true), array_search('openEnded', $order, true));
        self::assertLessThan(array_search('loanNotes', $order, true), array_search('loanReference', $order, true));
    }

    #[Test]
    public function detecta_las_dependencias_en_circulo(): void
    {
        $definition = (new DefinitionReader())->read(<<<'JSON5'
            { format: 1, sections: [{ title: 'A', elements: [
              { key: 'a', type: 'date', label: 'A', visibleIf: { question: 'b', op: 'empty' } },
              { key: 'b', type: 'date', label: 'B', visibleIf: { question: 'a', op: 'empty' } },
            ] }] }
            JSON5);

        $this->expectException(DependencyCycleException::class);
        $this->expectExceptionMessage('a, b');

        (new DependencyGraph($definition))->evaluationOrder();
    }
}
