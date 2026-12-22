<?php

declare(strict_types=1);

namespace Hugf\FormEngine;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Definition\CheckResult;
use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Definition\PublicationChecker;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\Input\CatalogOption;
use Hugf\FormEngine\Input\InputManager;
use Hugf\FormEngine\Logic\Evaluation;
use Hugf\FormEngine\Logic\VisibilityEvaluator;
use Hugf\FormEngine\Exceptions\NotImplementedException;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ValidationError;
use Hugf\FormEngine\Validation\Validator;

/**
 * Fachada del motor: única puerta de entrada. La aplicación no usa ningún
 * otro componente interno directamente.
 *
 * Fase 1: load() lee la definición, evaluate() calcula qué se ve y qué es
 * obligatorio, options() da las opciones de un desplegable de catálogo,
 * validate() valida las respuestas y check() comprueba una definición antes de
 * publicarla. dispatch() está declarado y documentado, y se completa con los
 * hooks (lanza NotImplementedException).
 */
final class FormEngine
{
    private readonly DefinitionReader $reader;

    private readonly ExpressionEvaluator $expressions;

    private readonly VisibilityEvaluator $visibility;

    private readonly Validator $validator;

    private readonly InputManager $inputs;

    private ?FormDefinition $definition = null;

    private ?EngineContext $context = null;

    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly ActivityLog $activityLog,
    ) {
        $this->reader = new DefinitionReader();
        $this->expressions = new ExpressionEvaluator($config);
        $this->visibility = new VisibilityEvaluator($this->expressions);
        $this->inputs = new InputManager($registry, $activityLog);
        $this->validator = new Validator($config, $registry, $this->expressions, $this->inputs);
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
     * Carga una definición: el JSON5 que la aplicación lee de su base de
     * datos, o el JSON ya leído (JSON es JSON5 válido).
     *
     * @throws InvalidDefinitionException Si la definición no se puede leer
     */
    public function load(string $definitionSource, EngineContext $context): FormDefinition
    {
        $this->definition = $this->reader->read($definitionSource);
        $this->context = $context;
        $this->activityLog->record('definition.read', 'definition_reader', 'OK', [
            'format' => $this->definition->format,
            'fingerprint' => $this->definition->fingerprint(),
        ]);

        return $this->definition;
    }

    /** Definición cargada, o null si todavía no se ha cargado ninguna. */
    public function definition(): ?FormDefinition
    {
        return $this->definition;
    }

    /**
     * Qué preguntas se ven y cuáles son obligatorias con las respuestas dadas.
     * Una pregunta oculta cuenta como vacía para las demás condiciones.
     *
     * @param array<string, mixed> $answers
     *
     * @throws \LogicException Si todavía no se ha cargado ninguna definición
     */
    public function evaluate(array $answers): Evaluation
    {
        return $this->visibility->evaluate($this->requireDefinition(), $answers);
    }

    private function requireContext(): EngineContext
    {
        return $this->context ?? throw new \LogicException('Primero hay que cargar una definición con load().');
    }

    private function requireDefinition(): FormDefinition
    {
        return $this->definition ?? throw new \LogicException('Primero hay que cargar una definición con load().');
    }

    /**
     * Valida las respuestas. Al enviar ($submitting = true): tipos, obligatorias
     * y reglas entre preguntas. Al guardar un borrador: solo los tipos de las
     * respuestas que hay. Las preguntas ocultas no se validan.
     *
     * Anota en el registro de actividad cuántos errores hay y sus códigos y
     * rutas, nunca los valores.
     *
     * @param array<string, mixed> $answers
     * @return list<ValidationError>
     *
     * @throws \LogicException Si todavía no se ha cargado ninguna definición
     */
    public function validate(array $answers, bool $submitting = true): array
    {
        $errors = $this->validator->validate($this->requireDefinition(), $answers, $submitting, $this->catalogContext());
        $this->activityLog->record('submission.validate', 'validator', $errors === [] ? 'OK' : 'ERRORS', [
            'submitting' => $submitting,
            'errors' => array_map(static fn (ValidationError $e): string => $e->code . ' ' . $e->path, $errors),
        ]);

        return $errors;
    }

    /**
     * Opciones de una pregunta de catálogo, filtradas por las respuestas de las
     * que depende (`dependsOn`), según el adaptador de entrada `catalog`.
     * Devuelve una lista vacía si la pregunta está oculta o si falta la
     * respuesta de alguna pregunta de la que depende (sin llamar al adaptador).
     *
     * @param array<string, mixed> $answers Respuestas actuales
     * @return list<CatalogOption>
     *
     * @throws \InvalidArgumentException Si la pregunta no existe o no es de catálogo
     * @throws \LogicException Si todavía no se ha cargado ninguna definición
     * @throws Exceptions\UnknownPieceException Si no está registrado el adaptador `catalog`
     */
    public function options(string $questionKey, array $answers): array
    {
        $definition = $this->requireDefinition();
        $question = $definition->question($questionKey);
        if ($question === null || ($question['type'] ?? null) !== 'catalog') {
            throw new \InvalidArgumentException(sprintf('La pregunta «%s» no existe o no es de catálogo.', $questionKey));
        }
        $evaluation = $this->visibility->evaluate($definition, $answers);
        if (!$evaluation->isVisible($questionKey)) {
            return [];
        }

        return $this->inputs->catalogOptions($definition, $question, $evaluation->effectiveAnswers, $this->requireContext());
    }

    /**
     * Contexto para el adaptador `catalog`, o null si no está registrado (entonces
     * no se comprueban las opciones elegidas al validar).
     */
    private function catalogContext(): ?EngineContext
    {
        if (!$this->registry->has(InputAdapter::class, InputManager::CATALOG_ADAPTER)) {
            return null;
        }

        return $this->context;
    }

    /**
     * Comprueba una definición antes de publicarla (no hace falta cargarla):
     * que se pueda leer, que cumpla el esquema del formato y lo que el esquema
     * no sabe (claves repetidas, piezas registradas, preguntas citadas que
     * existen, operadores compatibles, límites, dependencias en círculo…).
     * Publicar debe hacer siempre esta misma comprobación.
     *
     * Si no hay errores, el resultado trae las versiones de las piezas que usa
     * la definición, para que la aplicación las guarde con la versión (M-14).
     */
    public function check(string $definitionSource): CheckResult
    {
        $result = (new PublicationChecker($this->config, $this->registry, $this->reader))->check($definitionSource);
        $this->activityLog->record('definition.check', 'publication_checker', $result->isValid() ? 'OK' : 'ERRORS', [
            'errors' => array_map(static fn (ValidationError $e): string => $e->path, $result->errors),
        ]);

        return $result;
    }

    /**
     * Lanza un evento del ciclo del envío (guardar, enviar, un paso):
     * ejecuta sus hooks y sus salidas.
     */
    public function dispatch(string $event, EngineContext $context): void
    {
        throw NotImplementedException::feature('FormEngine::dispatch');
    }
}
