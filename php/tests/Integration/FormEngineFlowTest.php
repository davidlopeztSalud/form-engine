<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Integration;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use Hugf\FormEngine\Exceptions\NotImplementedException;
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
 * Pruebas de integración: el motor entero a través de su fachada, como lo usa
 * una aplicación, con cada definición de ejemplo de spec/definitions. Cada
 * prueba indica qué parte del diseño (docs/diseno.md) comprueba; el mapa
 * completo está en docs/pruebas.md.
 */
final class FormEngineFlowTest extends TestCase
{
    private const SPEC = __DIR__ . '/../../../spec/';

    private MemoryActivityLog $activity;

    private FormEngine $engine;

    protected function setUp(): void
    {
        $this->activity = new MemoryActivityLog();
        $this->engine = new FormEngine(EngineConfig::defaults(), PieceRegistry::withBuiltins(), $this->activity);
    }

    /** @return iterable<string, array{string}> */
    public static function definitions(): iterable
    {
        foreach (glob(self::SPEC . 'definitions/*.json5') ?: [] as $file) {
            yield basename($file) => [$file];
        }
    }

    /** Formato de la definición, visibilidad y validación: el ciclo completo con cada ejemplo. */
    #[Test]
    #[DataProvider('definitions')]
    public function recorre_el_ciclo_completo_con_cada_definicion_de_ejemplo(string $file): void
    {
        $definition = $this->engine->load((string) file_get_contents($file), new SimpleContext(userId: 1));

        $evaluation = $this->engine->evaluate([]);
        $draft = $this->engine->validate([], submitting: false);
        $submit = $this->engine->validate([]);

        self::assertSame(1, $definition->format);
        self::assertSame(64, strlen($definition->fingerprint()));
        self::assertSame([], $draft, 'Un borrador vacío nunca tiene errores.');
        self::assertSame(
            $evaluation->required,
            array_map(static fn ($e) => $e->path, $submit),
            'Al enviar vacío, los errores son exactamente las obligatorias visibles.',
        );
    }

    /** Comprobación al publicar (M-12, M-18, M-35): cada ejemplo se puede publicar y dice qué piezas usa. */
    #[Test]
    #[DataProvider('definitions')]
    public function cada_definicion_de_ejemplo_pasa_la_comprobacion_al_publicar(string $file): void
    {
        $registry = PieceRegistry::withBuiltins();
        $registry->register(new ArrayCatalogAdapter([]));
        $engine = new FormEngine(EngineConfig::defaults(), $registry, $this->activity);

        $result = $engine->check((string) file_get_contents($file));

        self::assertTrue($result->isValid(), (string) json_encode($result->errors, JSON_UNESCAPED_UNICODE));
        self::assertSame(1, $result->pieces['question_type'][array_key_first($result->pieces['question_type'])]);
        self::assertSame('definition.check', $this->activity->entries[0]['event']);
    }

    /** Registro de actividad (M-07): anota lo que hace sin guardar nunca las respuestas. */
    #[Test]
    public function el_registro_de_actividad_no_guarda_los_valores_de_las_respuestas(): void
    {
        $this->engine->load((string) file_get_contents(self::SPEC . 'definitions/question-types.json5'), new SimpleContext());
        $secret = 'DATO-PERSONAL-12345';

        $this->engine->validate(['title' => $secret . ' demasiado largo para el máximo', 'description' => $secret]);

        $log = (string) json_encode($this->activity->entries, JSON_UNESCAPED_UNICODE);
        self::assertStringContainsString('submission.validate', $log);
        self::assertStringContainsString('LENGTH title', $log);
        self::assertStringNotContainsString($secret, $log);
    }

    /** Versión del formato (M-02): una definición de un formato desconocido no se carga. */
    #[Test]
    public function no_carga_una_definicion_de_un_formato_desconocido(): void
    {
        $this->expectException(InvalidDefinitionException::class);

        $this->engine->load('{ format: 99, sections: [] }', new SimpleContext());
    }

    /** Fachada: no se puede evaluar ni validar sin cargar antes una definición. */
    #[Test]
    public function exige_cargar_una_definicion_antes_de_validar(): void
    {
        $this->expectException(\LogicException::class);

        $this->engine->validate([]);
    }

    /** Registro de piezas (M-07): un tipo de pregunta que no está registrado no se puede usar. */
    #[Test]
    public function un_tipo_de_pregunta_no_registrado_no_se_puede_usar(): void
    {
        $engine = new FormEngine(EngineConfig::defaults(), new PieceRegistry(), new MemoryActivityLog());
        $engine->load("{ format: 1, sections: [{ title: 'A', elements: [{ key: 'a', type: 'short_text', label: 'A' }] }] }", new SimpleContext());

        $this->expectException(UnknownPieceException::class);

        $engine->validate(['a' => 'x']);
    }

    /** Adaptadores de entrada (M-04, M-11, M-34): desplegables dependientes y comprobación al enviar. */
    #[Test]
    public function los_desplegables_de_catalogo_se_alimentan_del_adaptador_de_la_aplicacion(): void
    {
        $suite = json5_decode((string) file_get_contents(self::SPEC . 'options/material-request-options.json5'), true);
        $registry = PieceRegistry::withBuiltins();
        $registry->register(new ArrayCatalogAdapter($suite['catalogs']));
        $engine = new FormEngine(EngineConfig::defaults(), $registry, new MemoryActivityLog());
        $engine->load((string) file_get_contents(self::SPEC . 'definitions/material-request.json5'), new SimpleContext(userId: 1));
        $answers = ['center' => 2, 'requestType' => 'PURCHASE', 'quantity' => 1, 'reason' => 'Reposición'];

        $departments = array_map(static fn ($o) => $o->value, $engine->options('department', $answers));
        $answers['department'] = $departments[1];
        $items = array_map(static fn ($o) => $o->value, $engine->options('item', $answers));
        $answers['item'] = $items[0];

        self::assertSame([5, 6], $departments);
        self::assertSame(['H-3'], $items);
        self::assertSame([], $engine->validate($answers));
        $answers['center'] = 1;
        self::assertSame(['department'], array_map(static fn ($e) => $e->path, $engine->validate($answers)), 'El artículo sigue siendo del departamento elegido; el departamento ya no es del centro.');
    }

    /** Configuración (M-21): los límites por defecto de los archivos salen de la configuración. */
    #[Test]
    public function los_limites_de_los_archivos_salen_de_la_configuracion(): void
    {
        $engine = new FormEngine(
            EngineConfig::fromArray(['attachments' => ['max_files' => 1, 'max_mb' => 1, 'types' => ['text/plain']]]),
            PieceRegistry::withBuiltins(),
            new MemoryActivityLog(),
        );
        $engine->load("{ format: 1, sections: [{ title: 'A', elements: [{ key: 'f', type: 'file', label: 'F' }] }] }", new SimpleContext());

        $errors = $engine->validate(['f' => [
            ['name' => 'a.txt', 'size' => 1, 'type' => 'text/plain'],
            ['name' => 'b.pdf', 'size' => 1, 'type' => 'application/pdf'],
        ]]);

        self::assertSame(['INVALID_ATTACHMENT f', 'INVALID_ATTACHMENT f[1]'], array_map(static fn ($e) => "$e->code $e->path", $errors));
    }

    /**
     * Partes del diseño que todavía no están construidas (los hooks): la
     * fachada las declara y avisa con NotImplementedException. Cuando se
     * construyan, esta prueba se sustituye por las suyas (ver docs/pruebas.md).
     */
    #[Test]
    public function las_partes_de_fases_siguientes_avisan_de_que_no_estan_construidas(): void
    {
        $this->engine->load((string) file_get_contents(self::SPEC . 'definitions/minimal.json5'), new SimpleContext());
        $pending = [
            'dispatch' => fn () => $this->engine->dispatch('submission.submit', new SimpleContext()),
        ];

        foreach ($pending as $name => $call) {
            try {
                $call();
                self::fail("$name ya está construido: sustituya esta comprobación por sus pruebas.");
            } catch (NotImplementedException) {
                self::addToAssertionCount(1);
            }
        }
    }
}
