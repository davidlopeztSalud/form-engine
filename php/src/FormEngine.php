<?php

declare(strict_types=1);

namespace Hugf\FormEngine;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Exceptions\NotImplementedException;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ValidationError;

/**
 * Fachada del motor: única puerta de entrada. La aplicación no usa ningún
 * otro componente interno directamente.
 *
 * Esqueleto: los métodos están declarados y documentados; su lógica se
 * construye en la fase 1 (núcleo).
 */
final class FormEngine
{
    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly ActivityLog $activityLog,
    ) {
    }

    public function config(): EngineConfig
    {
        return $this->config;
    }

    public function registry(): PieceRegistry
    {
        return $this->registry;
    }

    /**
     * Carga una definición (el JSON que la aplicación lee de su base de datos).
     */
    public function load(string $definitionJson, EngineContext $context): void
    {
        throw NotImplementedException::feature('FormEngine::load');
    }

    /**
     * Qué preguntas se ven y cuáles son obligatorias con las respuestas dadas.
     *
     * @param array<string, mixed> $answers
     * @return array{visible: list<string>, required: list<string>}
     */
    public function evaluate(array $answers): array
    {
        throw NotImplementedException::feature('FormEngine::evaluate');
    }

    /**
     * Valida las respuestas: tipos, obligatorias y reglas entre preguntas.
     *
     * @param array<string, mixed> $answers
     * @return list<ValidationError>
     */
    public function validate(array $answers, bool $submitting = true): array
    {
        throw NotImplementedException::feature('FormEngine::validate');
    }

    /**
     * Opciones de una pregunta de catálogo, filtradas por las respuestas de
     * las que depende.
     *
     * @param array<string, mixed> $answers
     * @return list<array{valor: int|string, texto: string}>
     */
    public function options(string $questionKey, array $answers): array
    {
        throw NotImplementedException::feature('FormEngine::options');
    }

    /**
     * Comprueba una definición antes de publicarla: esquema, piezas,
     * expresiones y circuito.
     *
     * @return list<ValidationError>
     */
    public function check(string $definitionJson): array
    {
        throw NotImplementedException::feature('FormEngine::check');
    }

    /**
     * Lanza un evento del ciclo de la solicitud (guardar, enviar, un paso):
     * ejecuta sus hooks y sus salidas.
     */
    public function dispatch(string $event, EngineContext $context): void
    {
        throw NotImplementedException::feature('FormEngine::dispatch');
    }
}
