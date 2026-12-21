<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

/**
 * Adaptador de salida: lleva datos fuera del formulario (a otra solicitud, a
 * los avisos, al Excel, altas en catálogos). Lo implementa la aplicación y
 * escribe dentro de su transacción. Debe poder repetirse sin duplicar nada.
 */
interface OutputAdapter extends Piece
{
    /**
     * @param array<string, mixed> $parameters Parámetros de la definición
     * @param string $idempotencyKey Clave única de esta ejecución
     */
    public function handle(array $parameters, EngineContext $context, string $idempotencyKey): void;
}
