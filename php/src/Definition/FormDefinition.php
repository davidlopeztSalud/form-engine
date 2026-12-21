<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Definition;

/**
 * Definición ya leída de una versión de formulario. Es inmutable: se crea a
 * partir del JSON5 con DefinitionReader y no se modifica.
 */
final readonly class FormDefinition
{
    /**
     * @param int $format Versión del formato
     * @param list<array<string, mixed>> $sections Secciones con sus elementos
     * @param list<array<string, mixed>> $rules Validaciones entre preguntas
     * @param array<string, mixed>|false|null $attachments Límites de adjuntos, false si no admite, null para los valores por defecto
     * @param list<array<string, mixed>> $outputs Salidas
     * @param list<array<string, mixed>> $hooks Hooks activados para el formulario
     * @param array<string, mixed> $data Definición completa tal como se leyó
     */
    public function __construct(
        public int $format,
        public array $sections,
        public array $rules,
        public array|false|null $attachments,
        public array $outputs,
        public array $hooks,
        public array $data,
    ) {
    }

    /**
     * Preguntas de primer nivel de todas las secciones, en orden, sin los
     * textos informativos. Las columnas de las tablas no se incluyen.
     *
     * @return list<array<string, mixed>>
     */
    public function questions(): array
    {
        $questions = [];
        foreach ($this->sections as $section) {
            foreach ($section['elements'] ?? [] as $element) {
                if (($element['type'] ?? null) !== 'info_text') {
                    $questions[] = $element;
                }
            }
        }

        return $questions;
    }

    /**
     * Pregunta de primer nivel con esa clave, o null si no existe.
     *
     * @return array<string, mixed>|null
     */
    public function question(string $key): ?array
    {
        foreach ($this->questions() as $question) {
            if (($question['key'] ?? null) === $key) {
                return $question;
            }
        }

        return null;
    }

    /**
     * Representación canónica: JSON con las claves de los objetos ordenadas,
     * sin espacios y en UTF-8. Es la base de la huella de la definición; no
     * depende de los comentarios ni del formato con que se escribió el JSON5.
     */
    public function canonicalJson(): string
    {
        return json_encode(
            self::sortKeys($this->data),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        );
    }

    /** Huella SHA-256 de la representación canónica, en hexadecimal. */
    public function fingerprint(): string
    {
        return hash('sha256', $this->canonicalJson());
    }

    private static function sortKeys(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(self::sortKeys(...), $value);
        }
        ksort($value, SORT_STRING);

        return array_map(self::sortKeys(...), $value);
    }
}
