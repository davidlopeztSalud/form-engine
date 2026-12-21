<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Config;

use Hugf\FormEngine\Exceptions\InvalidConfigException;

/**
 * Configuración del motor. Ningún límite del motor está fijado en el código:
 * todos son parámetros con un valor por defecto, y la aplicación los puede
 * cambiar al crear el motor (por ejemplo, desde su fichero de configuración
 * y su .env). La configuración se valida al crearse: si un valor no es
 * válido, se lanza InvalidConfigException indicando qué parámetro falla.
 */
final readonly class EngineConfig
{
    public const DEFAULTS = [
        'hook_timeout_ms' => 2000,
        'hook_timeout_max_ms' => 30000,
        'hooks' => [],
        'max_event_depth' => 3,
        'max_expression_depth' => 10,
        'max_expression_comparisons' => 50,
        'attachments' => [
            'max_files' => 5,
            'max_mb' => 10,
            'types' => ['application/pdf', 'image/jpeg', 'image/png', 'image/bmp', 'image/gif', 'image/tiff', 'image/webp'],
        ],
    ];

    /**
     * @param array<string, array{timeout_ms?: int}> $hooks Ajustes por hook, indexados por su nombre
     * @param list<string> $attachmentTypes
     */
    public function __construct(
        public int $hookTimeoutMs,
        public int $hookTimeoutMaxMs,
        public array $hooks,
        public int $maxEventDepth,
        public int $maxExpressionDepth,
        public int $maxExpressionComparisons,
        public int $attachmentsMaxFiles,
        public int $attachmentsMaxMb,
        public array $attachmentTypes,
    ) {
        self::positive('hook_timeout_ms', $hookTimeoutMs);
        self::positive('hook_timeout_max_ms', $hookTimeoutMaxMs);
        if ($hookTimeoutMs > $hookTimeoutMaxMs) {
            throw InvalidConfigException::forParameter('hook_timeout_ms', 'no puede superar hook_timeout_max_ms');
        }
        foreach ($hooks as $name => $settings) {
            if (isset($settings['timeout_ms'])) {
                self::positive("hooks.$name.timeout_ms", $settings['timeout_ms']);
            }
        }
        self::positive('max_event_depth', $maxEventDepth);
        self::positive('max_expression_depth', $maxExpressionDepth);
        self::positive('max_expression_comparisons', $maxExpressionComparisons);
        self::positive('attachments.max_files', $attachmentsMaxFiles);
        self::positive('attachments.max_mb', $attachmentsMaxMb);
        if ($attachmentTypes === []) {
            throw InvalidConfigException::forParameter('attachments.types', 'debe admitir al menos un tipo');
        }
    }

    /**
     * Crea la configuración a partir de un array; lo que no venga toma su
     * valor por defecto.
     *
     * @param array<string, mixed> $values
     */
    public static function fromArray(array $values = []): self
    {
        $v = array_replace_recursive(self::DEFAULTS, $values);

        return new self(
            hookTimeoutMs: (int) $v['hook_timeout_ms'],
            hookTimeoutMaxMs: (int) $v['hook_timeout_max_ms'],
            hooks: (array) $v['hooks'],
            maxEventDepth: (int) $v['max_event_depth'],
            maxExpressionDepth: (int) $v['max_expression_depth'],
            maxExpressionComparisons: (int) $v['max_expression_comparisons'],
            attachmentsMaxFiles: (int) $v['attachments']['max_files'],
            attachmentsMaxMb: (int) $v['attachments']['max_mb'],
            attachmentTypes: array_values((array) $v['attachments']['types']),
        );
    }

    public static function defaults(): self
    {
        return self::fromArray();
    }

    /**
     * Tiempo máximo de un hook, por este orden de prioridad: el de la
     * definición del formulario, el de la configuración para ese hook, el que
     * declara el propio hook y el global. Nunca supera el tope absoluto.
     */
    public function hookTimeoutFor(string $hookName, ?int $declaredByHook = null, ?int $fromDefinition = null): int
    {
        $timeout = $fromDefinition
            ?? $this->hooks[$hookName]['timeout_ms']
            ?? $declaredByHook
            ?? $this->hookTimeoutMs;

        return min($timeout, $this->hookTimeoutMaxMs);
    }

    private static function positive(string $parameter, int $value): void
    {
        if ($value <= 0) {
            throw InvalidConfigException::forParameter($parameter, 'debe ser un número entero mayor que cero');
        }
    }
}
