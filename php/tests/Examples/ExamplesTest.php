<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Examples;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Ejecuta los ejemplos de examples/php como lo haría una persona, cada uno en
 * su propio proceso, y comprueba lo que escriben. Si un cambio del motor rompe
 * un ejemplo, falla esta prueba. Los ejemplos de TypeScript dan las mismas
 * líneas en lo que tienen en común.
 */
final class ExamplesTest extends TestCase
{
    /** @return iterable<string, array{string, list<string>}> */
    public static function examples(): iterable
    {
        yield 'validar un envío' => ['01-validate-submission.php', [
            'Preguntas visibles: center, department, item, requestType, quantity, urgent, urgencyReason, startDate, endDate, reason',
            'Obligatorias: center, department, item, requestType, quantity, startDate, endDate, reason',
            'Errores al guardar el borrador: 0',
            'Error al enviar: [RULE] endDate: La fecha de devolución no puede ser anterior a la de inicio.',
            'Errores al enviar corregido: 0',
            'Actividad: definition.read OK, submission.validate OK, submission.validate ERRORS, submission.validate OK',
        ]];
        yield 'tipo de pregunta propio' => ['02-custom-question-type.php', [
            'persona@example.invalid: correcto',
            'no-es-un-correo: [INVALID_EMAIL] Indique una dirección de correo válida.',
        ]];
        yield 'desplegables dependientes' => ['04-dependent-dropdowns.php', [
            'Artículos sin departamento: []',
            'Departamentos del centro norte: Compras, Almacén',
            'Artículos de Compras: Proyector',
            'Errores al enviar: 0',
            'Error al enviar: [INVALID_OPTION] item: La opción elegida no es válida.',
            'Consultas al adaptador: DEPARTMENTS vinculadas a 1; ITEMS vinculadas a 4; CENTERS',
        ]];
        yield 'comprobar antes de publicar' => ['05-check-before-publishing.php', [
            'No se puede publicar:',
            '  sections[0].elements[1].key: La clave «title» está repetida.',
            '  sections[0].elements[2].visibleIf.question: La pregunta «priority» no existe.',
            '  sections[0].elements[3].requiredIf.op: El operador «gt» no se puede usar con una pregunta de tipo «short_text».',
            'Se puede publicar. Piezas: {"input":{"catalog":1},"question_type":{"catalog":1,"choice":1,"date":1,"long_text":1,"number":1,"yes_no":1}}',
        ]];
        yield 'configuración' => ['03-configuration.php', [
            '[INVALID_ATTACHMENT] report: El número máximo de archivos es 1.',
            'Configuración rechazada: Parámetro de configuración «max_expression_depth» no válido: debe ser un número entero mayor que cero',
        ]];
    }

    /** @param list<string> $expectedLines */
    #[Test]
    #[DataProvider('examples')]
    public function el_ejemplo_se_ejecuta_y_escribe_lo_esperado(string $file, array $expectedLines): void
    {
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../../../examples/php/' . $file) . ' 2>&1';
        exec($command, $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
        foreach ($expectedLines as $line) {
            self::assertContains($line, $output);
        }
    }

    #[Test]
    public function todos_los_ejemplos_tienen_su_prueba(): void
    {
        $files = array_map('basename', glob(__DIR__ . '/../../../examples/php/*.php') ?: []);
        $tested = array_map(static fn (array $example): string => $example[0], iterator_to_array(self::examples(), false));
        sort($files);
        sort($tested);

        self::assertSame($files, $tested);
    }
}
