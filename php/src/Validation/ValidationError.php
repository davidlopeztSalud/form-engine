<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

use JsonSerializable;

/**
 * Error común del motor: lo usan la pantalla, la API y el registro de
 * actividad. El registro de actividad guarda solo el código y la ruta, nunca
 * el valor.
 */
final readonly class ValidationError implements JsonSerializable
{
    /**
     * @param string $code Código fijo en mayúsculas (ver ErrorCode)
     * @param string $path Pregunta a la que se refiere, p. ej. "services[2].patients"; vacío si es general
     * @param string $message Mensaje para el usuario, en español
     * @param array<string, scalar|null> $parameters Datos del error, p. ej. el mínimo permitido
     */
    public function __construct(
        public string $code,
        public string $path,
        public string $message,
        public array $parameters = [],
    ) {
    }

    public static function of(ErrorCode $code, string $path, string $message, array $parameters = []): self
    {
        return new self($code->value, $path, $message, $parameters);
    }

    /**
     * Forma del error en la API y en la pantalla.
     *
     * @return array{code: string, path: string, message: string, parameters: array<string, scalar|null>}
     */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'path' => $this->path,
            'message' => $this->message,
            'parameters' => $this->parameters,
        ];
    }
}
