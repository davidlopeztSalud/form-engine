<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\QuestionTypes\NumberType;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\Messages;
use Hugf\FormEngine\Validation\ValidationError;
use Hugf\FormEngine\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Conformidad de la validación con los casos de spec/validation, y del
 * catálogo de mensajes con spec/messages/es.json. La parte de TypeScript
 * pasa los mismos casos.
 */
final class ValidatorTest extends TestCase
{
    private const SPEC = __DIR__ . '/../../../spec/';

    /** @return iterable<string, array{FormDefinition, array<string, mixed>, bool, list<array<string, mixed>>}> */
    public static function cases(): iterable
    {
        foreach (glob(self::SPEC . 'validation/*.json5') ?: [] as $file) {
            $suite = json5_decode((string) file_get_contents($file), true);
            $definition = (new DefinitionReader())->read((string) file_get_contents(self::SPEC . 'definitions/' . $suite['definitionFile']));
            foreach ($suite['cases'] as $case) {
                $answers = ($case['withoutBase'] ?? false) ? $case['answers'] : array_merge($suite['base'] ?? [], $case['answers']);
                yield basename($file) . ': ' . $case['name'] => [$definition, $answers, $case['submitting'] ?? true, $case['errors']];
            }
        }
    }

    /**
     * @param array<string, mixed> $answers
     * @param list<array<string, mixed>> $expected
     */
    #[Test]
    #[DataProvider('cases')]
    public function valida_como_dicen_los_casos_comunes(FormDefinition $definition, array $answers, bool $submitting, array $expected): void
    {
        $config = EngineConfig::defaults();
        $validator = new Validator($config, PieceRegistry::withBuiltins(), new ExpressionEvaluator($config));

        $errors = array_map(static fn (ValidationError $e): array => $e->jsonSerialize(), $validator->validate($definition, $answers, $submitting));

        self::assertSame(json_encode($expected), json_encode($errors));
    }

    #[Test]
    public function hay_al_menos_tres_ficheros_de_casos(): void
    {
        self::assertGreaterThanOrEqual(3, count(glob(self::SPEC . 'validation/*.json5') ?: []));
    }

    #[Test]
    public function el_catalogo_de_mensajes_es_igual_que_el_comun(): void
    {
        $common = json_decode((string) file_get_contents(self::SPEC . 'messages/es.json'), true);

        self::assertSame($common, Messages::CATALOG);
    }

    #[Test]
    public function sustituye_los_marcadores_de_los_mensajes(): void
    {
        self::assertSame('El número máximo de caracteres es 20.', Messages::format('max_length', ['max' => 20]));
    }

    #[Test]
    public function cuenta_los_decimales_como_javascript(): void
    {
        self::assertSame(0, NumberType::decimalsOf(1.0));
        self::assertSame(1, NumberType::decimalsOf(0.1));
        self::assertSame(3, NumberType::decimalsOf(12.345));
        self::assertSame(7, NumberType::decimalsOf(1.0E-7));
        self::assertSame(0, NumberType::decimalsOf(1.0E+21));
    }
}
