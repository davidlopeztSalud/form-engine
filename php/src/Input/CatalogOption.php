<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Input;

/**
 * Una opción de un catálogo, tal como la devuelve el adaptador `catalog`.
 */
final readonly class CatalogOption implements \JsonSerializable
{
    /**
     * @param string|int $value Identificador de la opción: lo que se guarda como respuesta
     * @param string $label Texto que ve el usuario
     */
    public function __construct(
        public string|int $value,
        public string $label,
    ) {
    }

    /** @return array{value: string|int, label: string} */
    public function jsonSerialize(): array
    {
        return ['value' => $this->value, 'label' => $this->label];
    }
}
