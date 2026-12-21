<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Exceptions\InvalidConfigException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EngineConfigTest extends TestCase
{
    #[Test]
    public function usa_los_valores_por_defecto(): void
    {
        $config = EngineConfig::defaults();

        self::assertSame(2000, $config->hookTimeoutMs);
        self::assertSame(30000, $config->hookTimeoutMaxMs);
        self::assertSame(3, $config->maxEventDepth);
        self::assertSame(10, $config->maxExpressionDepth);
        self::assertSame(50, $config->maxExpressionComparisons);
        self::assertSame(5, $config->attachmentsMaxFiles);
        self::assertSame(10, $config->attachmentsMaxMb);
    }

    #[Test]
    public function permite_cambiar_cualquier_valor(): void
    {
        $config = EngineConfig::fromArray(['hook_timeout_ms' => 3000, 'attachments' => ['max_files' => 8]]);

        self::assertSame(3000, $config->hookTimeoutMs);
        self::assertSame(8, $config->attachmentsMaxFiles);
        self::assertSame(10, $config->attachmentsMaxMb, 'Lo que no se cambia mantiene su valor por defecto');
    }

    #[Test]
    public function rechaza_valores_no_validos_indicando_el_parametro(): void
    {
        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage('max_event_depth');

        EngineConfig::fromArray(['max_event_depth' => 0]);
    }

    #[Test]
    public function rechaza_un_tiempo_global_mayor_que_el_tope(): void
    {
        $this->expectException(InvalidConfigException::class);

        EngineConfig::fromArray(['hook_timeout_ms' => 40000]);
    }

    #[Test]
    public function el_tiempo_de_un_hook_sigue_el_orden_de_prioridad(): void
    {
        $config = EngineConfig::fromArray(['hooks' => ['consulta_lenta' => ['timeout_ms' => 8000]]]);

        self::assertSame(2000, $config->hookTimeoutFor('otro'), 'Sin nada propio: el global');
        self::assertSame(5000, $config->hookTimeoutFor('otro', declaredByHook: 5000), 'El que declara el hook');
        self::assertSame(8000, $config->hookTimeoutFor('consulta_lenta', declaredByHook: 5000), 'La configuración por nombre gana al hook');
        self::assertSame(1000, $config->hookTimeoutFor('consulta_lenta', 5000, fromDefinition: 1000), 'La definición gana a todo');
        self::assertSame(30000, $config->hookTimeoutFor('otro', fromDefinition: 90000), 'Nunca se supera el tope');
    }
}
