<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

/**
 * Drops the names of classes that {@see HydraDocumentationFilter} removed
 * from the classes that stay. The name disappears, the property or the
 * operation that carried it stays documented:
 *
 * - `range` / `rdfs:range` of a `hydra:supportedProperty`'s
 *   `hydra:property` (API Platform writes `#ShortName`);
 * - `expects` / `hydra:expects` of every `hydra:supportedOperation` entry,
 *   on the class and on its properties (the Entrypoint properties; API
 *   Platform writes the bare short name);
 * - `subClassOf` / `rdfs:subClassOf` of a class (from the resource's
 *   `types`, or `Error` for an error resource).
 *
 * A string value that names a removed class drops the key; a list loses
 * those entries and drops the key only when nothing is left. Anything else
 * (objects, nested structures, other scalars) stays as it is.
 *
 * A name matches as `#<shortName>` (the class `@id`) or as the bare
 * `<shortName>`. It is dropped only when it belongs to a removed class and
 * no remaining class carries it: two resources may share a shortName, and
 * Hydra core terms (`hydra:Collection`, `Error`) are never touched unless
 * a removed class carries exactly that name.
 *
 * `returns` / `hydra:returns` are deliberately kept: clients built on
 * `@api-platform/api-doc-parser` silently discard an operation without a
 * `returns`, and a caller who may execute the operation sees that type in
 * the response anyway.
 *
 * Pure and stateless; never throws.
 */
final class RemovedClassReferences
{
    private const string OPERATIONS = 'hydra:supportedOperation';
    private const string PROPERTIES = 'hydra:supportedProperty';
    private const string PROPERTY = 'hydra:property';
    private const string TITLE = 'hydra:title';

    private const array CLASS_KEYS = ['subClassOf', 'rdfs:subClassOf'];
    private const array PROPERTY_KEYS = ['range', 'rdfs:range'];
    private const array OPERATION_KEYS = ['expects', 'hydra:expects'];

    /**
     * @param list<mixed>                                  $classes        the remaining classes
     * @param list<array{id: ?string, shortName: string}> $removedClasses
     *
     * @return list<mixed> `$classes` without references to removed classes
     */
    public static function drop(array $classes, array $removedClasses): array
    {
        $dead = array_diff_key(self::namesOfRemoved($removedClasses), self::namesOfRemaining($classes));
        if ([] === $dead) {
            return $classes;
        }

        foreach ($classes as $classKey => $class) {
            if (\is_array($class)) {
                $classes[$classKey] = self::cleanClass($class, $dead);
            }
        }

        return $classes;
    }

    /**
     * @param list<array{id: ?string, shortName: string}> $removedClasses
     *
     * @return array<string, true>
     */
    private static function namesOfRemoved(array $removedClasses): array
    {
        $names = [];
        foreach ($removedClasses as $removed) {
            $names += self::names($removed['id'] ?? null, $removed['shortName'] ?? null);
        }

        return $names;
    }

    /**
     * @param list<mixed> $classes
     *
     * @return array<string, true>
     */
    private static function namesOfRemaining(array $classes): array
    {
        $names = [];
        foreach ($classes as $class) {
            if (\is_array($class)) {
                $names += self::names($class['@id'] ?? null, $class[self::TITLE] ?? null);
            }
        }

        return $names;
    }

    /**
     * The spellings a reference to a class may use: its `@id`, the `@id`
     * without the leading `#`, `#<shortName>` and the bare `<shortName>`.
     *
     * @return array<string, true>
     */
    private static function names(mixed $id, mixed $shortName): array
    {
        $names = [];
        if (\is_string($id) && '' !== $id) {
            $names[$id] = true;
            if (str_starts_with($id, '#') && '#' !== $id) {
                $names[substr($id, 1)] = true;
            }
        }
        if (\is_string($shortName) && '' !== $shortName) {
            $names[$shortName] = true;
            $names['#' . $shortName] = true;
        }

        return $names;
    }

    /**
     * @param array<mixed>        $class
     * @param array<string, true> $dead
     *
     * @return array<mixed>
     */
    private static function cleanClass(array $class, array $dead): array
    {
        $class = self::dropNames($class, self::CLASS_KEYS, $dead);

        if (\array_key_exists(self::OPERATIONS, $class)) {
            $class[self::OPERATIONS] = self::cleanOperations($class[self::OPERATIONS], $dead);
        }

        if (\is_array($class[self::PROPERTIES] ?? null)) {
            foreach ($class[self::PROPERTIES] as $propertyKey => $property) {
                if (!\is_array($property) || !\is_array($property[self::PROPERTY] ?? null)) {
                    continue;
                }
                $definition = self::dropNames($property[self::PROPERTY], self::PROPERTY_KEYS, $dead);
                if (\array_key_exists(self::OPERATIONS, $definition)) {
                    $definition[self::OPERATIONS] = self::cleanOperations($definition[self::OPERATIONS], $dead);
                }
                $class[self::PROPERTIES][$propertyKey][self::PROPERTY] = $definition;
            }
        }

        return $class;
    }

    /**
     * A `hydra:supportedOperation` value: a list of operations, or a single
     * operation object (the Entrypoint class's own).
     *
     * @param array<string, true> $dead
     */
    private static function cleanOperations(mixed $operations, array $dead): mixed
    {
        if (!\is_array($operations)) {
            return $operations;
        }
        if (!array_is_list($operations)) {
            return self::dropNames($operations, self::OPERATION_KEYS, $dead);
        }

        foreach ($operations as $index => $operation) {
            if (\is_array($operation) && !array_is_list($operation)) {
                $operations[$index] = self::dropNames($operation, self::OPERATION_KEYS, $dead);
            }
        }

        return $operations;
    }

    /**
     * Removes dead names from the values under `$keys`: a string that is
     * dead drops the key, a list loses its dead strings and drops the key
     * when nothing is left. Other values stay.
     *
     * @param array<mixed>        $node
     * @param list<string>        $keys
     * @param array<string, true> $dead
     *
     * @return array<mixed>
     */
    private static function dropNames(array $node, array $keys, array $dead): array
    {
        foreach ($keys as $key) {
            if (!\array_key_exists($key, $node)) {
                continue;
            }
            $value = $node[$key];

            if (\is_string($value)) {
                if (isset($dead[$value])) {
                    unset($node[$key]);
                }
                continue;
            }

            if (!\is_array($value) || [] === $value || !array_is_list($value)) {
                continue;
            }
            $kept = array_values(array_filter($value, static fn (mixed $entry): bool => !\is_string($entry) || !isset($dead[$entry])));
            if (\count($kept) === \count($value)) {
                continue;
            }
            if ([] === $kept) {
                unset($node[$key]);
            } else {
                $node[$key] = $kept;
            }
        }

        return $node;
    }
}
