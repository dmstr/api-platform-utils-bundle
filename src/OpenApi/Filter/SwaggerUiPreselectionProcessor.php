<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use ApiPlatform\Metadata\Error;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\OpenApi\OpenApi;
use ApiPlatform\State\ProcessorInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Decorates API Platform's Swagger UI processor
 * (`api_platform.swagger_ui.processor`), so that Swagger UI on a resource
 * URL does not fail for an operation the filtered document hides.
 *
 * On an HTML request to a resource URL, API Platform renders Swagger UI and
 * pre-selects the requested operation (request attribute
 * `_api_requested_operation`). Its processor throws a RuntimeException
 * (500) when that operation is missing from the document. The filtered
 * document can hide an operation that the real request is still allowed
 * to reach: an expression that uses other variables than the object (such
 * as `request`), an object-dependent expression with
 * `openapi.show_object_dependent_operations: false`, or a voter that
 * decides the real request differently than the synthetic one. For such a
 * request this decorator hides the requested operation from the inner
 * processor, which then renders the caller's document without a
 * pre-selected operation (status 200), the same page as `/api/docs`.
 * The operation is not added back to the document.
 *
 * Operations the caller may not execute never get here: API Platform's
 * access checker and the firewall answer 401/403 before Swagger UI renders.
 * Error operations are passed on unchanged.
 */
final class SwaggerUiPreselectionProcessor implements ProcessorInterface
{
    private const string REQUESTED_OPERATION = '_api_requested_operation';

    /**
     * @param ProcessorInterface<mixed, mixed> $decorated
     */
    public function __construct(private readonly ProcessorInterface $decorated)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $request = $context['request'] ?? null;
        if (!$data instanceof OpenApi || !$request instanceof Request) {
            return $this->decorated->process($data, $operation, $uriVariables, $context);
        }

        $requested = $request->attributes->get(self::REQUESTED_OPERATION);
        if (!$requested instanceof Operation || $requested instanceof Error || null === $requested->getName()
            || self::documents($data, self::operationId($requested->getName()))
        ) {
            return $this->decorated->process($data, $operation, $uriVariables, $context);
        }

        $request->attributes->remove(self::REQUESTED_OPERATION);
        try {
            return $this->decorated->process($data, $operation, $uriVariables, $context);
        } finally {
            $request->attributes->set(self::REQUESTED_OPERATION, $requested);
        }
    }

    /**
     * The operation id Swagger UI looks for, as API Platform's
     * NormalizeOperationNameTrait derives it from the operation name.
     */
    private static function operationId(string $operationName): string
    {
        return (string) preg_replace('/^_/', '', str_replace(['/', '{._format}', '{', '}'], ['', '', '_', ''], $operationName));
    }

    private static function documents(OpenApi $openApi, string $operationId): bool
    {
        foreach ($openApi->getPaths()->getPaths() as $pathItem) {
            foreach (PathItemOperations::of($pathItem) as $documented) {
                if ($documented->getOperationId() === $operationId) {
                    return true;
                }
            }
        }

        return false;
    }
}
