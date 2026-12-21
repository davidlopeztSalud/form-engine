<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Events;

/**
 * Alcance de un hook: para todos los formularios, para un formulario concreto
 * (lo activa su definición) o para un componente concreto (un tipo de
 * pregunta o un adaptador).
 */
enum HookScope: string
{
    case Global = 'global';
    case Form = 'form';
    case Component = 'component';
}
