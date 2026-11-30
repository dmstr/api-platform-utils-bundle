<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:34 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

/**
 * Result of {@see DocumentedOperationMap::resolve()} for one decoded Hydra
 * documentation: which metadata operation every `hydra:supportedOperation`
 * entry documents.
 *
 * Class keys are the keys of `hydra:supportedClass`, property keys those of
 * the class's `hydra:supportedProperty`, entry keys those of the
 * `hydra:supportedOperation` list, all exactly as in the resolved array.
 * Every array entry of a mapped list has a key here; its value is null when
 * the entry has no counterpart (method mismatch, surplus entry, unknown
 * class title or property `@id`, property outside the Entrypoint class).
 *
 * The result describes the document as it was resolved: it holds positions,
 * so it must be taken before entries are removed or reordered.
 */
final class DocumentedOperationMatches
{
    /**
     * @param array<int|string, array<int|string, ?DocumentedOperation>>                             $classes
     * @param array<int|string, array<int|string, array<int|string, ?DocumentedOperation>>>          $properties
     */
    public function __construct(
        private readonly array $classes,
        private readonly array $properties,
    ) {
    }

    /**
     * Matches of the class's own `hydra:supportedOperation` list, keyed like
     * that list. Empty when the class has no such list, or when it is a
     * single object (the Entrypoint class's own operation is not mapped).
     *
     * @return array<int|string, ?DocumentedOperation>
     */
    public function forClass(int|string $classKey): array
    {
        return $this->classes[$classKey] ?? [];
    }

    /**
     * Matches of `hydra:supportedProperty[$propertyKey].hydra:property.hydra:supportedOperation`
     * of the class at `$classKey`, keyed like that list. Only properties of
     * the Entrypoint class (`#Entrypoint/<lcfirst shortName>`) can match;
     * entries elsewhere are null. Empty when the property has no list.
     *
     * @return array<int|string, ?DocumentedOperation>
     */
    public function forProperty(int|string $classKey, int|string $propertyKey): array
    {
        return $this->properties[$classKey][$propertyKey] ?? [];
    }

    /**
     * The matched operation of one class-level entry, null when unmatched.
     */
    public function classOperation(int|string $classKey, int|string $entryKey): ?DocumentedOperation
    {
        return $this->classes[$classKey][$entryKey] ?? null;
    }

    /**
     * The matched operation of one property-level entry, null when unmatched.
     */
    public function propertyOperation(int|string $classKey, int|string $propertyKey, int|string $entryKey): ?DocumentedOperation
    {
        return $this->properties[$classKey][$propertyKey][$entryKey] ?? null;
    }
}
