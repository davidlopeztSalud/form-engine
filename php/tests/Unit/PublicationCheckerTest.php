<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Definition\PublicationChecker;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\ArrayCatalogAdapter;
use Hugf\FormEngine\Validation\ValidationError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Comprobación al publicar (M-12, M-18, M-35): casos comunes de spec/check,
 * definiciones de ejemplo y copia del esquema.
 */
final class PublicationCheckerTest extends TestCase
{
    private const SPEC = __DIR__ . '/../../../spec/';

    private static function checker(bool $withCatalogAdapter = true): PublicationChecker
    {
        $registry = PieceRegistry::withBuiltins();
        if ($withCatalogAdapter) {
            $registry->register(new ArrayCatalogAdapter([]));
        }

        return new PublicationChecker(EngineConfig::defaults(), $registry);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function cases(): iterable
    {
        foreach (glob(self::SPEC . 'check/*.json5') ?: [] as $file) {
            foreach (json5_decode((string) file_get_contents($file), true)['cases'] as $case) {
                yield basename($file) . ': ' . $case['name'] => [$case];
            }
        }
    }

    /** @param array<string, mixed> $case */
    #[Test]
    #[DataProvider('cases')]
    public function comprueba_como_dicen_los_casos_comunes(array $case): void
    {
        $source = $case['source'] ?? (string) json_encode($case['definition']);

        $result = self::checker(!($case['withoutCatalogAdapter'] ?? false))->check($source);

        self::assertCount(count($case['errors']), $result->errors, (string) json_encode($result, JSON_UNESCAPED_UNICODE));
        foreach ($case['errors'] as $i => $expected) {
            $actual = array_intersect_key($result->errors[$i]->jsonSerialize(), $expected);
            self::assertSame(json_encode($expected), json_encode($actual));
        }
        if (isset($case['pieces'])) {
            self::assertSame($case['pieces'], $result->pieces);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function exampleDefinitions(): iterable
    {
        foreach (glob(self::SPEC . 'definitions/*.json5') ?: [] as $file) {
            yield basename($file) => [$file];
        }
    }

    #[Test]
    #[DataProvider('exampleDefinitions')]
    public function las_definiciones_de_ejemplo_se_pueden_publicar(string $file): void
    {
        $result = self::checker()->check((string) file_get_contents($file));

        self::assertSame([], array_map(static fn (ValidationError $e): string => "$e->path: $e->message", $result->errors));
        self::assertArrayHasKey('question_type', $result->pieces);
    }

    #[Test]
    public function la_copia_del_esquema_del_paquete_es_igual_que_la_comun(): void
    {
        self::assertSame(
            json_decode((string) file_get_contents(self::SPEC . 'schema/format-1.schema.json'), true),
            json_decode((string) file_get_contents(__DIR__ . '/../../resources/format-1.schema.json'), true),
        );
    }

    #[Test]
    public function hay_al_menos_veinte_casos_de_comprobacion(): void
    {
        self::assertGreaterThanOrEqual(20, iterator_count(self::cases()));
    }
}
