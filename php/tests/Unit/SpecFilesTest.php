<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Los ficheros compartidos de spec/ son JSON válido. La validación contra el
 * esquema con una librería de JSON Schema se añade en la fase 1.
 */
final class SpecFilesTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function files(): iterable
    {
        yield 'esquema del formato 1' => ['schema/formato-1.schema.json'];
        yield 'definición de referencia' => ['definitions/modificacion-planificacion-agendas.json'];
        yield 'casos de expresiones' => ['expressions/expresiones.casos.json'];
    }

    #[Test]
    #[DataProvider('files')]
    public function es_json_valido(string $path): void
    {
        $content = file_get_contents(__DIR__ . '/../../../spec/' . $path);
        self::assertIsString($content);
        json_decode($content, flags: JSON_THROW_ON_ERROR);
        $this->addToAssertionCount(1);
    }
}
