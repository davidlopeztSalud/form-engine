<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

/**
 * Códigos de error iniciales. Cada pieza nueva puede usar códigos propios
 * (como texto) además de estos.
 */
enum ErrorCode: string
{
    case Required = 'REQUIRED';
    case InvalidType = 'INVALID_TYPE';
    case OutOfRange = 'OUT_OF_RANGE';
    case Length = 'LENGTH';
    case InvalidOption = 'INVALID_OPTION';
    case Rule = 'RULE';
    case Veto = 'VETO';
    case InvalidAttachment = 'INVALID_ATTACHMENT';
    case InvalidDefinition = 'INVALID_DEFINITION';
    case Conflict = 'CONFLICT';
}
