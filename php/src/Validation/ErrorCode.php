<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

/**
 * Códigos de error iniciales. Cada pieza nueva puede usar códigos propios
 * (como texto) además de estos.
 */
enum ErrorCode: string
{
    case Required = 'OBLIGATORIA';
    case InvalidType = 'TIPO_NO_VALIDO';
    case OutOfRange = 'FUERA_DE_RANGO';
    case Length = 'LONGITUD';
    case InvalidOption = 'OPCION_NO_VALIDA';
    case Rule = 'REGLA';
    case Veto = 'VETO';
    case InvalidAttachment = 'ADJUNTO_NO_VALIDO';
    case InvalidDefinition = 'DEFINICION_NO_VALIDA';
    case Conflict = 'CONFLICTO';
}
