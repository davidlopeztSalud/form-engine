<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

/**
 * Catálogo de los mensajes de validación, en español. Es el mismo que el de la
 * parte de TypeScript: los dos se comprueban contra `spec/messages/es.json`.
 *
 * Cada mensaje tiene una clave (p. ej. `max_length`) y puede llevar marcadores
 * `{parametro}` que se sustituyen por los parámetros del error.
 */
final class Messages
{
    /** @var array<string, string> */
    public const CATALOG = [
        'required' => 'Este campo es obligatorio.',
        'invalid_type' => 'El valor no tiene el formato esperado.',
        'date' => 'Indique una fecha válida (aaaa-mm-dd).',
        'decimals' => 'El número máximo de decimales es {decimals}.',
        'max_length' => 'El número máximo de caracteres es {max}.',
        'min' => 'Debe ser como mínimo {min}.',
        'max' => 'Debe ser como máximo {max}.',
        'invalid_option' => 'La opción elegida no es válida.',
        'duplicate_option' => 'No se puede elegir dos veces la misma opción.',
        'min_rows' => 'El número mínimo de filas es {minRows}.',
        'max_rows' => 'El número máximo de filas es {maxRows}.',
        'max_files' => 'El número máximo de archivos es {maxFiles}.',
        'file_size' => 'Cada archivo puede ocupar como máximo {maxMb} MB.',
        'file_type' => 'Este tipo de archivo no está admitido.',
    ];

    /**
     * Texto de un mensaje con sus marcadores sustituidos.
     *
     * @param array<string, scalar|null> $parameters
     *
     * @throws \InvalidArgumentException Si la clave no existe en el catálogo
     */
    public static function format(string $key, array $parameters = []): string
    {
        $template = self::CATALOG[$key] ?? throw new \InvalidArgumentException(sprintf('No hay ningún mensaje «%s».', $key));
        $replacements = [];
        foreach ($parameters as $name => $value) {
            $replacements['{' . $name . '}'] = is_bool($value) ? ($value ? 'sí' : 'no') : (string) $value;
        }

        return strtr($template, $replacements);
    }
}
