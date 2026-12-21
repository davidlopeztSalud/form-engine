<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Los ficheros compartidos de spec/ se pueden leer: los .json como JSON y las
 * definiciones .json5 como JSON5. La validación contra el esquema con una
 * librería de JSON Schema se añade en la fase 1.
 */
final class SpecFilesTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function files(): iterable
    {
        yield 'esquema del formato 1' => ['schema/format-1.schema.json'];
        foreach (glob(__DIR__ . '/../../../spec/definitions/*.json5') ?: [] as $file) {
            yield 'definición ' . basename($file) => ['definitions/' . basename($file)];
        }
        yield 'casos de expresiones' => ['expressions/expression-cases.json'];
        yield 'casos de visibilidad' => ['visibility/visibility-cases.json5'];
    }

    #[Test]
    #[DataProvider('files')]
    public function se_puede_leer(string $path): void
    {
        $content = file_get_contents(__DIR__ . '/../../../spec/' . $path);
        self::assertIsString($content);

        $data = str_ends_with($path, '.json5')
            ? json5_decode($content, true)
            : json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($data);
    }

    #[Test]
    public function hay_definiciones_de_ejemplo_y_todas_indican_su_formato(): void
    {
        $files = glob(__DIR__ . '/../../../spec/definitions/*.json5') ?: [];
        self::assertGreaterThanOrEqual(3, count($files));

        foreach ($files as $file) {
            $definition = json5_decode((string) file_get_contents($file), true);
            self::assertSame(1, $definition['format'], basename($file));
            self::assertNotEmpty($definition['sections'], basename($file));
        }
    }
}
