<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FormEngineTest extends TestCase
{
    #[Test]
    public function carga_la_definicion_y_lo_anota_en_el_registro_de_actividad_sin_datos_personales(): void
    {
        $log = new class implements ActivityLog {
            /** @var list<array{string, string, string, array<string, scalar|null>}> */
            public array $entries = [];

            public function record(string $event, string $piece, string $result, array $details = []): void
            {
                $this->entries[] = [$event, $piece, $result, $details];
            }
        };
        $context = new class implements EngineContext {
            public function userId(): int|string|null { return 1; }
            public function ticketId(): int|string|null { return null; }
            public function answers(): array { return []; }
        };
        $engine = new FormEngine(EngineConfig::defaults(), new PieceRegistry(), $log);

        $definition = $engine->load(
            (string) file_get_contents(__DIR__ . '/../../../spec/definitions/schedule-change-request.json5'),
            $context,
        );

        self::assertSame($definition, $engine->definition());
        self::assertCount(1, $log->entries);
        [$event, $piece, $result, $details] = $log->entries[0];
        self::assertSame(['definition.read', 'definition_reader', 'OK'], [$event, $piece, $result]);
        self::assertSame(['format', 'fingerprint'], array_keys($details));
    }
}
