<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;

/**
 * Reads and removes the operations of an OpenAPI {@see PathItem} by HTTP
 * method, shared by {@see GrantSetResolver} and {@see OpenApiDocumentFilter}
 * so both see the same set of operations.
 *
 * Covers the fixed methods of {@see PathItem::$methods} and, where the
 * installed API Platform version has them, the OpenAPI 3.2
 * `additionalOperations` (keyed by method name).
 *
 * @internal
 */
final class PathItemOperations
{
    /**
     * @return array<string, Operation> upper-case HTTP method => operation, only the methods that carry one
     */
    public static function of(PathItem $pathItem): array
    {
        $operations = [];
        foreach (PathItem::$methods as $method) {
            $getter = 'get' . ucfirst(strtolower($method));
            if (!method_exists($pathItem, $getter)) {
                continue;
            }
            $operation = $pathItem->{$getter}();
            if ($operation instanceof Operation) {
                $operations[$method] = $operation;
            }
        }

        foreach (self::additionalOperations($pathItem) as $method => $operation) {
            $method = strtoupper((string) $method);
            if ($operation instanceof Operation && !isset($operations[$method])) {
                $operations[$method] = $operation;
            }
        }

        return $operations;
    }

    /**
     * Returns a copy of `$pathItem` without the operation for `$method`;
     * everything else (summary, parameters, servers, extension properties)
     * is kept.
     */
    public static function without(PathItem $pathItem, string $method): PathItem
    {
        $method = strtoupper($method);

        if (\in_array($method, PathItem::$methods, true) && property_exists($pathItem, strtolower($method))) {
            $property = strtolower($method);

            // Some withers (withOptions, withHead, withTrace) do not accept
            // null, so the property is cleared on a clone directly.
            return (static function (PathItem $item) use ($property): PathItem {
                $clone = clone $item;
                $clone->{$property} = null;

                return $clone;
            })->bindTo(null, PathItem::class)($pathItem);
        }

        $additional = self::additionalOperations($pathItem);
        if ([] === $additional) {
            return $pathItem;
        }

        foreach (array_keys($additional) as $key) {
            if (strtoupper((string) $key) === $method) {
                unset($additional[$key]);
            }
        }

        return $pathItem->withAdditionalOperations([] === $additional ? null : $additional);
    }

    /**
     * @return array<string, mixed>
     */
    private static function additionalOperations(PathItem $pathItem): array
    {
        if (!method_exists($pathItem, 'getAdditionalOperations')) {
            return [];
        }

        return $pathItem->getAdditionalOperations() ?? [];
    }
}
