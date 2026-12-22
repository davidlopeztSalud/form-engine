<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Exceptions\InvalidAdapterResultException;
use Hugf\FormEngine\Exceptions\UnknownPieceException;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\ArrayCatalogAdapter;
use Hugf\FormEngine\Support\MemoryActivityLog;
use Hugf\FormEngine\Support\SimpleContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Opciones de los desplegables de catálogo y su comprobación al enviar (M-34):
 * casos comunes de spec/options y comportamiento del gestor de entradas.
 */
final class OptionsTest extends TestCase
{
    private const SPEC = __DIR__ . '/../../../spec/';

    /** @return list<array{string, array<string, mixed>}> */
    private static function suites(): array
    {
        $suites = [];
        foreach (glob(self::SPEC . 'options/*.json5') ?: [] as $file) {
            $suites[] = [basename($file), json5_decode((string) file_get_contents($file), true)];
        }

        return $suites;
    }

    /** @param array<string, mixed> $suite */
    private static function engine(array $suite, ?MemoryActivityLog $log = null, ?InputAdapter $adapter = null): FormEngine
    {
        $registry = PieceRegistry::withBuiltins();
        $registry->register($adapter ?? new ArrayCatalogAdapter($suite['catalogs']));
        $engine = new FormEngine(EngineConfig::defaults(), $registry, $log ?? new MemoryActivityLog());
        $engine->load((string) file_get_contents(self::SPEC . 'definitions/' . $suite['definitionFile']), new SimpleContext(userId: 1));

        return $engine;
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>}> */
    public static function optionCases(): iterable
    {
        foreach (self::suites() as [$file, $suite]) {
            foreach ($suite['options'] as $case) {
                yield "$file: {$case['name']}" => [$suite, $case];
            }
        }
    }

    /**
     * @param array<string, mixed> $suite
     * @param array<string, mixed> $case
     */
    #[Test]
    #[DataProvider('optionCases')]
    public function da_las_opciones_filtradas_por_las_respuestas_de_las_que_depende(array $suite, array $case): void
    {
        $log = new MemoryActivityLog();
        $options = self::engine($suite, $log)->options($case['question'], $case['answers']);

        self::assertSame(json_encode($case['expected']), json_encode($options));
        if (isset($case['adapterCalls'])) {
            self::assertCount($case['adapterCalls'], array_filter($log->entries, static fn (array $e): bool => $e['event'] === 'input.fetch'));
        }
    }

    /** @return iterable<string, array{array<string, mixed>, array<string, mixed>, bool, list<array<string, mixed>>}> */
    public static function validationCases(): iterable
    {
        foreach (self::suites() as [$file, $suite]) {
            foreach ($suite['validation']['cases'] as $case) {
                yield "$file: {$case['name']}" => [$suite, array_merge($suite['validation']['base'], $case['answers']), $case['submitting'] ?? true, $case['errors']];
            }
        }
    }

    /**
     * @param array<string, mixed> $suite
     * @param array<string, mixed> $answers
     * @param list<array<string, mixed>> $expected
     */
    #[Test]
    #[DataProvider('validationCases')]
    public function al_enviar_comprueba_las_opciones_elegidas_con_el_adaptador(array $suite, array $answers, bool $submitting, array $expected): void
    {
        $errors = self::engine($suite)->validate($answers, $submitting);

        self::assertSame(json_encode($expected), json_encode($errors));
    }

    #[Test]
    public function pide_una_sola_vez_las_mismas_opciones_en_la_misma_peticion(): void
    {
        $log = new MemoryActivityLog();
        $engine = self::engine(self::suites()[0][1], $log);

        $engine->options('item', ['center' => 1, 'department' => 5]);
        $engine->options('item', ['center' => 1, 'department' => 5]);

        $fetches = array_values(array_filter($log->entries, static fn (array $e): bool => $e['event'] === 'input.fetch'));
        self::assertSame(['OK', 'CACHED'], array_column($fetches, 'result'));
        self::assertStringNotContainsString('Proyector', (string) json_encode($log->entries), 'El registro no guarda las opciones.');
    }

    #[Test]
    public function una_pregunta_oculta_no_tiene_opciones(): void
    {
        $definition = "{ format: 1, sections: [{ title: 'A', elements: [
            { key: 'show', type: 'yes_no', label: 'Mostrar' },
            { key: 'tag', type: 'catalog', catalog: 'TAGS', label: 'Etiqueta', visibleIf: { question: 'show', op: 'eq', value: true } },
        ] }] }";
        $registry = PieceRegistry::withBuiltins();
        $registry->register(new ArrayCatalogAdapter(['TAGS' => [['value' => 1, 'label' => 'Uno']]]));
        $engine = new FormEngine(EngineConfig::defaults(), $registry, new MemoryActivityLog());
        $engine->load($definition, new SimpleContext());

        self::assertSame([], $engine->options('tag', []));
        self::assertCount(1, $engine->options('tag', ['show' => true]));
    }

    #[Test]
    public function solo_da_opciones_de_preguntas_de_catalogo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::engine(self::suites()[0][1])->options('quantity', []);
    }

    #[Test]
    public function sin_el_adaptador_catalog_no_hay_opciones_pero_si_se_valida_el_resto(): void
    {
        $engine = new FormEngine(EngineConfig::defaults(), PieceRegistry::withBuiltins(), new MemoryActivityLog());
        $engine->load((string) file_get_contents(self::SPEC . 'definitions/material-request.json5'), new SimpleContext());

        self::assertSame([], $engine->validate(['center' => 9, 'department' => 4, 'item' => 'X', 'requestType' => 'PURCHASE', 'quantity' => 1, 'reason' => 'R']));
        $this->expectException(UnknownPieceException::class);
        $engine->options('center', []);
    }

    #[Test]
    public function avisa_si_el_adaptador_devuelve_algo_mal_formado(): void
    {
        $adapter = new class implements InputAdapter {
            public function name(): string { return 'catalog'; }
            public function version(): int { return 1; }
            public function schema(): array { return []; }
            public function fetch(array $parameters, EngineContext $context): mixed { return [['id' => 1, 'name' => 'Sin value ni label']]; }
        };

        $this->expectException(InvalidAdapterResultException::class);

        self::engine(self::suites()[0][1], adapter: $adapter)->options('center', []);
    }
}
