<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DefinitionReaderTest extends TestCase
{
    private static function reference(): string
    {
        return (string) file_get_contents(__DIR__ . '/../../../spec/definitions/material-request.json5');
    }

    #[Test]
    public function lee_la_definicion_de_referencia_en_json5(): void
    {
        $definition = (new DefinitionReader())->read(self::reference());

        self::assertSame(1, $definition->format);
        self::assertCount(4, $definition->sections);
        self::assertCount(10, $definition->questions());
        self::assertSame('ITEMS', $definition->question('item')['catalog']);
        self::assertNull($definition->question('noExiste'));
        self::assertCount(1, $definition->rules);
        self::assertNull($definition->attachments, 'Sin adjuntos en la definición: valores por defecto');
    }

    #[Test]
    public function la_huella_no_depende_de_comentarios_ni_del_formato_del_texto(): void
    {
        $reader = new DefinitionReader();
        $original = $reader->read(self::reference());
        $sinComentarios = $reader->read(json_encode($original->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        self::assertSame($original->fingerprint(), $sinComentarios->fingerprint());
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $original->fingerprint());
    }

    #[Test]
    public function la_huella_no_depende_del_orden_de_las_claves(): void
    {
        $reader = new DefinitionReader();
        $a = $reader->read("{ format: 1, sections: [{ title: 'A', elements: [{ key: 'x', type: 'date', label: 'X' }] }] }");
        $b = $reader->read("{ sections: [{ elements: [{ label: 'X', type: 'date', key: 'x' }], title: 'A' }], format: 1 }");

        self::assertSame($a->fingerprint(), $b->fingerprint());
    }

    /** @return iterable<string, array{string, int, int, int}> */
    public static function exampleDefinitions(): iterable
    {
        yield 'definición mínima' => ['minimal.json5', 1, 1, 0];
        yield 'solicitud de material' => ['material-request.json5', 4, 10, 1];
        yield 'inscripción a un curso' => ['course-registration.json5', 2, 7, 1];
        yield 'todos los tipos de pregunta' => ['question-types.json5', 3, 10, 0];
    }

    #[Test]
    #[DataProvider('exampleDefinitions')]
    public function lee_todas_las_definiciones_de_ejemplo(string $file, int $sections, int $questions, int $rules): void
    {
        $source = (string) file_get_contents(__DIR__ . '/../../../spec/definitions/' . $file);
        $definition = (new DefinitionReader())->read($source);

        self::assertCount($sections, $definition->sections);
        self::assertCount($questions, $definition->questions());
        self::assertCount($rules, $definition->rules ?? []);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidDefinitions(): iterable
    {
        yield 'JSON5 mal escrito' => ['{ format: 1, sections: [ }', 'no es JSON5 válido'];
        yield 'una lista en lugar de un objeto' => ['[1, 2]', 'debe ser un objeto'];
        yield 'formato no admitido' => ["{ format: 2, sections: [{ title: 'A', elements: [] }] }", 'no admitido: 2'];
        yield 'formato escrito como texto' => ["{ format: '1', sections: [{ title: 'A', elements: [] }] }", 'texto; debe ser un número'];
        yield 'sin formato' => ["{ sections: [{ title: 'A', elements: [] }] }", 'no admitido: ninguno'];
        yield 'sin secciones' => ['{ format: 1 }', '«sections»'];
        yield 'secciones vacías' => ['{ format: 1, sections: [] }', '«sections»'];
        yield 'reglas que no son una lista' => ["{ format: 1, sections: [{ title: 'A', elements: [] }], rules: { a: 1 } }", '«rules»'];
    }

    #[Test]
    #[DataProvider('invalidDefinitions')]
    public function rechaza_lo_que_no_puede_leer(string $source, string $message): void
    {
        $this->expectException(InvalidDefinitionException::class);
        $this->expectExceptionMessage($message);

        (new DefinitionReader())->read($source);
    }
}
