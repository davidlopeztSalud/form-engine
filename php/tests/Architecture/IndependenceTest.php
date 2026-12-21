<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * El motor es independiente: no puede usar ninguna clase de una aplicación
 * ni de un framework, ni acceder a la base de datos.
 */
final class IndependenceTest extends TestCase
{
    private const FORBIDDEN = [
        'Illuminate\\' => 'Laravel',
        'App\\' => 'clases de una aplicación',
        'PDO' => 'acceso directo a la base de datos',
        'DB::' => 'acceso a la base de datos',
        'mysqli' => 'acceso a la base de datos',
        'pg_' => 'acceso a la base de datos',
    ];

    #[Test]
    public function el_motor_no_depende_de_ninguna_aplicacion_ni_de_la_base_de_datos(): void
    {
        $violations = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../src'));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $code = (string) file_get_contents($file->getPathname());
            foreach (self::FORBIDDEN as $needle => $what) {
                if (str_contains($code, $needle)) {
                    $violations[] = sprintf('%s usa %s (%s)', $file->getFilename(), $needle, $what);
                }
            }
        }

        self::assertSame([], $violations);
    }
}
