<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

/**
 * Toda pieza del motor (tipo de pregunta, regla, adaptador o hook) tiene un
 * nombre y una versión mayor. Una versión publicada no cambia nunca su
 * comportamiento: si hay que cambiarlo, se crea la versión siguiente.
 */
interface Piece
{
    /** Nombre con el que la definición se refiere a la pieza, p. ej. "catalogo". */
    public function name(): string;

    /** Versión mayor de la pieza, p. ej. 1. */
    public function version(): int;

    /**
     * Fragmento de JSON Schema que describe los parámetros de la pieza en la
     * definición. Se compone con el esquema del formato.
     *
     * @return array<string, mixed>
     */
    public function schema(): array;
}
