<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * Lists the operations of a decoded OpenAPI document (`json_decode(...,
 * true)`): every path and every HTTP method key below it, in document
 * order. Pure, no HTTP.
 *
 * Path parameters are merged from the path item and the operation (the
 * operation wins on the same name and location); local `$ref`s to
 * `#/components/parameters/*` are resolved.
 */
final class OpenApiOperationCollector
{
    /** HTTP method keys of an OpenAPI path item */
    public const array METHODS = ['get', 'put', 'post', 'delete', 'options', 'head', 'patch', 'trace'];

    /**
     * @param array<mixed> $document
     *
     * @return list<DocumentedOperation>
     *
     * @throws \InvalidArgumentException when the document has no `paths` object
     */
    public function collect(array $document): array
    {
        if (!\array_key_exists('paths', $document) || !\is_array($document['paths'])) {
            throw new \InvalidArgumentException('Not an OpenAPI document: no "paths" object.');
        }

        $operations = [];
        foreach ($document['paths'] as $path => $pathItem) {
            if (!\is_array($pathItem)) {
                continue;
            }
            $sharedParameters = $this->parameters($pathItem['parameters'] ?? [], $document);
            foreach ($pathItem as $method => $operation) {
                if (!\in_array($method, self::METHODS, true) || !\is_array($operation)) {
                    continue;
                }
                $parameters = array_merge($sharedParameters, $this->parameters($operation['parameters'] ?? [], $document));
                $pathParameters = [];
                foreach ($parameters as $parameter) {
                    if ('path' === $parameter['in']) {
                        $pathParameters[] = $parameter['name'];
                    }
                }
                $content = $operation['requestBody']['content'] ?? [];

                $operations[] = new DocumentedOperation(
                    $method,
                    (string) $path,
                    isset($operation['operationId']) ? (string) $operation['operationId'] : null,
                    $pathParameters,
                    \is_array($content) ? array_map('strval', array_keys($content)) : [],
                );
            }
        }

        return $operations;
    }

    /**
     * @param mixed        $parameters
     * @param array<mixed> $document
     *
     * @return array<string, array{name: string, in: string}> keyed by "in:name", so the operation overrides the path item
     */
    private function parameters(mixed $parameters, array $document): array
    {
        if (!\is_array($parameters)) {
            return [];
        }

        $result = [];
        foreach ($parameters as $parameter) {
            if (\is_array($parameter) && isset($parameter['$ref']) && \is_string($parameter['$ref'])) {
                $parameter = $this->resolve($parameter['$ref'], $document);
            }
            if (!\is_array($parameter) || !isset($parameter['name'], $parameter['in'])) {
                continue;
            }
            $name = (string) $parameter['name'];
            $in = (string) $parameter['in'];
            $result[$in . ':' . $name] = ['name' => $name, 'in' => $in];
        }

        return $result;
    }

    /**
     * @param array<mixed> $document
     */
    private function resolve(string $ref, array $document): mixed
    {
        if (!str_starts_with($ref, '#/')) {
            return null;
        }

        $node = $document;
        foreach (explode('/', substr($ref, 2)) as $segment) {
            $segment = str_replace(['~1', '~0'], ['/', '~'], $segment);
            if (!\is_array($node) || !\array_key_exists($segment, $node)) {
                return null;
            }
            $node = $node[$segment];
        }

        return $node;
    }
}
