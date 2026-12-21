<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

/**
 * Adaptador de entrada: trae datos al formulario (datos del usuario, opciones
 * de un catálogo, respuestas de otra solicitud, valores calculados). Lo
 * implementa la aplicación; el motor nunca accede a la base de datos.
 */
interface InputAdapter extends Piece
{
    /**
     * @param array<string, mixed> $parameters Parámetros de la definición
     */
    public function fetch(array $parameters, EngineContext $context): mixed;
}
