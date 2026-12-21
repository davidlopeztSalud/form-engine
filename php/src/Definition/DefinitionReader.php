<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Definition;

use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use JsonException;

/**
 * Lee la definición de un formulario escrita en JSON5 (con comentarios) y la
 * convierte en un FormDefinition. Solo comprueba lo imprescindible para
 * leerla: que sea un objeto, que su formato esté admitido y que tenga
 * secciones. La comprobación completa (esquema, piezas, expresiones) es la
 * del comprobador al publicar.
 *
 * Hay una forma de leer por cada versión del formato: una definición
 * publicada nunca se reescribe para adaptarla a un formato nuevo.
 */
final class DefinitionReader
{
    /** Versiones del formato que este lector sabe leer. */
    public const SUPPORTED_FORMATS = [1];

    /**
     * @throws InvalidDefinitionException Si no se puede leer
     */
    public function read(string $source): FormDefinition
    {
        try {
            $data = json5_decode($source, true);
        } catch (JsonException $e) {
            throw InvalidDefinitionException::syntax($e->getMessage());
        }
        if (!is_array($data) || ($data !== [] && array_is_list($data))) {
            throw InvalidDefinitionException::notAnObject();
        }

        $format = $data['format'] ?? null;
        if (!is_int($format) || !in_array($format, self::SUPPORTED_FORMATS, true)) {
            throw InvalidDefinitionException::unsupportedFormat($format, self::SUPPORTED_FORMATS);
        }

        return match ($format) {
            1 => $this->readFormat1($data),
        };
    }

    /** @return list<int> */
    public function supportedFormats(): array
    {
        return self::SUPPORTED_FORMATS;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function readFormat1(array $data): FormDefinition
    {
        $sections = $data['sections'] ?? null;
        if (!is_array($sections) || $sections === [] || !array_is_list($sections)) {
            throw InvalidDefinitionException::missing('sections');
        }

        return new FormDefinition(
            format: 1,
            sections: $sections,
            rules: self::listOrEmpty($data, 'rules'),
            attachments: array_key_exists('attachments', $data) ? $data['attachments'] : null,
            outputs: self::listOrEmpty($data, 'outputs'),
            hooks: self::listOrEmpty($data, 'hooks'),
            data: $data,
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    private static function listOrEmpty(array $data, string $property): array
    {
        $value = $data[$property] ?? [];
        if (!is_array($value) || ($value !== [] && !array_is_list($value))) {
            throw InvalidDefinitionException::missing($property);
        }

        return $value;
    }
}
