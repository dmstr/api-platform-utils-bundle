<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:24:40 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

use ApiPlatform\Metadata\Error as ErrorOperation;
use ApiPlatform\Metadata\ErrorResource;
use ApiPlatform\Metadata\HttpOperation;

/**
 * Reduces a decoded Hydra documentation (`/api/docs.jsonld`, `hydra_prefix:
 * true`) to the operations one caller may execute. Pure: the grant decision
 * comes in as a closure, the entry-to-operation mapping as the
 * {@see DocumentedOperationMatches} that {@see DocumentedOperationMap}
 * resolved from the same, unmodified document.
 *
 * Rules:
 *
 * - every `hydra:supportedOperation` entry of a class and of an Entrypoint
 *   property is kept only when it is mapped to a metadata operation and the
 *   closure grants that operation. An unmapped entry (a consumer added or
 *   reordered entries, a `hydra:method` does not match, the entry is no
 *   object) is removed: fail closed. The Entrypoint class's own operation
 *   (a single object, not a list) is left untouched; on any other class a
 *   `hydra:supportedOperation` that is not a list is replaced by `[]`;
 * - operations of an error resource ({@see ErrorResource}, or an
 *   {@see ErrorOperation}) are kept for every caller without asking the
 *   closure. This concerns only what the document shows: API Platform
 *   documents them (`Error`, `ConstraintViolation`) so that clients can
 *   read error responses, it grants nothing;
 * - an Entrypoint property that had operations and has none left is
 *   removed; one with allowed operations keeps exactly those (an allowed
 *   POST stays when the GET collection is denied);
 * - a class that had at least one documented operation (on the class or
 *   on its Entrypoint property) and has none left is removed, together with
 *   its Entrypoint property. Classes that never had operations (e.g.
 *   `ConstraintViolationList`) and the Entrypoint class (title `Entrypoint`)
 *   stay. A class keeps its place when only its collection side is gone;
 * - the remaining classes lose their references to removed classes
 *   (`range`, `expects`, `subClassOf`), see {@see RemovedClassReferences};
 *   `returns` is kept;
 * - a document whose `hydra:supportedClass` is not a list (in particular a
 *   document without the `hydra:` prefix) is replaced by
 *   {@see emptyDocument()}, never passed through.
 *
 * An Entrypoint property belongs to the class whose metadata resource its
 * mapped entries come from. A class without mapped class-level entries is
 * found by its key: `#Entrypoint/<lcfirst title>`. Only when several such
 * classes share the key (resources with the same shortName) and the
 * mapping cannot tell them apart, the property counts for all of them:
 * each of these classes is then removed only when it lost its own
 * operations and the shared properties lost all of theirs.
 *
 * Stateless; the closure decides for exactly one caller.
 */
final class HydraDocumentationFilter
{
    public const string ENTRYPOINT_TITLE = 'Entrypoint';

    private const string CLASSES = 'hydra:supportedClass';
    private const string UNPREFIXED_CLASSES = 'supportedClass';
    private const string OPERATIONS = 'hydra:supportedOperation';
    private const string PROPERTIES = 'hydra:supportedProperty';
    private const string PROPERTY = 'hydra:property';
    private const string TITLE = 'hydra:title';

    /** Top-level keys an {@see emptyDocument()} keeps from the original. */
    private const array EMPTY_DOCUMENT_KEYS = ['@context', '@id', '@type', 'hydra:title', 'title'];

    /**
     * Whether the decoded value has the shape this filter understands: an
     * object whose `hydra:supportedClass` is a list.
     */
    public static function isFilterable(mixed $document): bool
    {
        return \is_array($document)
            && isset($document[self::CLASSES])
            && \is_array($document[self::CLASSES])
            && array_is_list($document[self::CLASSES]);
    }

    /**
     * The fail-closed replacement for a body this filter cannot judge:
     * `@context`, `@id`, `@type` and the title as far as present, and an
     * empty class list under the spelling the document uses
     * (`hydra:supportedClass` if present, otherwise `supportedClass`).
     *
     * @return array<string, mixed>
     */
    public static function emptyDocument(mixed $document): array
    {
        $out = [];
        if (\is_array($document)) {
            foreach (self::EMPTY_DOCUMENT_KEYS as $key) {
                if (\array_key_exists($key, $document)) {
                    $out[$key] = $document[$key];
                }
            }
        }

        $classKey = \is_array($document) && \array_key_exists(self::CLASSES, $document) ? self::CLASSES : self::UNPREFIXED_CLASSES;
        $out[$classKey] = [];

        return $out;
    }

    /**
     * @param array<mixed>                  $document  the decoded document, unmodified since `$matches` was resolved from it
     * @param \Closure(HttpOperation): bool $isGranted whether the caller may execute the operation
     */
    public function filter(array $document, DocumentedOperationMatches $matches, \Closure $isGranted): HydraDocumentationFilterResult
    {
        if (!self::isFilterable($document)) {
            return new HydraDocumentationFilterResult(self::emptyDocument($document));
        }

        /** @var list<mixed> $classes */
        $classes = $document[self::CLASSES];

        // Pass 1: decide every documented entry. Nothing is changed yet.
        $classDecisions = [];
        $propertyDecisions = [];
        foreach ($classes as $classKey => $class) {
            if (!\is_array($class)) {
                continue;
            }
            if (\array_key_exists(self::OPERATIONS, $class) && !self::isEntrypointOperation($class)) {
                $classDecisions[$classKey] = $this->decide($class[self::OPERATIONS], $matches->forClass($classKey), $isGranted);
            }

            foreach (self::properties($class) as $propertyKey => $property) {
                if (\is_array($property) && \is_array($property[self::PROPERTY] ?? null) && \array_key_exists(self::OPERATIONS, $property[self::PROPERTY])) {
                    $propertyDecisions[$classKey][$propertyKey] = $this->decide(
                        $property[self::PROPERTY][self::OPERATIONS],
                        $matches->forProperty($classKey, $propertyKey),
                        $isGranted,
                    );
                }
            }
        }

        // Pass 2: which classes lose everything.
        $owners = $this->entrypointPropertyOwners($classes, $matches, $propertyDecisions);
        $removed = [];
        foreach ($classes as $classKey => $class) {
            if (!\is_array($class) || self::isEntrypoint($class)) {
                continue;
            }
            $had = $classDecisions[$classKey]['total'] ?? 0;
            $kept = \count($classDecisions[$classKey]['keep'] ?? []);
            foreach ($owners as [$entrypointKey, $propertyKey, $ownerKeys]) {
                if (\in_array($classKey, $ownerKeys, true)) {
                    $had += $propertyDecisions[$entrypointKey][$propertyKey]['total'];
                    $kept += \count($propertyDecisions[$entrypointKey][$propertyKey]['keep']);
                }
            }
            if ($had > 0 && 0 === $kept) {
                $removed[$classKey] = true;
            }
        }

        // Pass 3: remove.
        $orphaned = [];
        foreach ($owners as [$entrypointKey, $propertyKey, $ownerKeys]) {
            foreach ($ownerKeys as $ownerKey) {
                if (isset($removed[$ownerKey])) {
                    $orphaned[$entrypointKey][$propertyKey] = true;
                }
            }
        }

        $filtered = [];
        $removedClasses = [];
        foreach ($classes as $classKey => $class) {
            if (!\is_array($class)) {
                continue;
            }
            if (isset($removed[$classKey])) {
                $removedClasses[] = [
                    'id' => \is_string($class['@id'] ?? null) ? $class['@id'] : null,
                    'shortName' => \is_string($class[self::TITLE] ?? null) ? $class[self::TITLE] : '',
                ];
                continue;
            }

            if (isset($classDecisions[$classKey])) {
                $class[self::OPERATIONS] = self::keep($class[self::OPERATIONS], $classDecisions[$classKey]);
            }

            $isEntrypoint = self::isEntrypoint($class);
            foreach ($propertyDecisions[$classKey] ?? [] as $propertyKey => $decision) {
                $lostAll = $decision['total'] > 0 && [] === $decision['keep'];
                if ($isEntrypoint && ($lostAll || isset($orphaned[$classKey][$propertyKey]))) {
                    unset($class[self::PROPERTIES][$propertyKey]);
                    continue;
                }
                $class[self::PROPERTIES][$propertyKey][self::PROPERTY][self::OPERATIONS] = self::keep(
                    $class[self::PROPERTIES][$propertyKey][self::PROPERTY][self::OPERATIONS],
                    $decision,
                );
            }
            if (isset($propertyDecisions[$classKey]) && array_is_list(self::properties($document[self::CLASSES][$classKey]))) {
                $class[self::PROPERTIES] = array_values($class[self::PROPERTIES]);
            }

            $filtered[] = $class;
        }

        // $removedClasses is complete here: the remaining classes lose their
        // references to removed ones (range, expects, subClassOf), unless a
        // remaining class carries the same name. `returns` is kept on
        // purpose: clients built on @api-platform/api-doc-parser silently
        // discard an operation without it, and a caller who may execute
        // the operation sees that type in the response anyway.
        $document[self::CLASSES] = RemovedClassReferences::drop($filtered, $removedClasses);

        return new HydraDocumentationFilterResult($document, $removedClasses);
    }

    /**
     * Decides one `hydra:supportedOperation` value. A list is decided entry
     * by entry; anything else (an object, a scalar) counts as one denied
     * entry.
     *
     * @param array<int|string, ?DocumentedOperation> $matches
     * @param \Closure(HttpOperation): bool           $isGranted
     *
     * @return array{total: int, keep: array<int|string, true>, resource: ?int}
     */
    private function decide(mixed $operations, array $matches, \Closure $isGranted): array
    {
        if (!\is_array($operations) || !array_is_list($operations)) {
            return ['total' => 1, 'keep' => [], 'resource' => null];
        }

        $keep = [];
        $resource = null;
        foreach ($operations as $key => $entry) {
            $documented = \is_array($entry) ? ($matches[$key] ?? null) : null;
            if (null === $documented) {
                continue;
            }
            $resource ??= spl_object_id($documented->resource);
            if (self::isShown($documented, $isGranted)) {
                $keep[$key] = true;
            }
        }

        return ['total' => \count($operations), 'keep' => $keep, 'resource' => $resource];
    }

    /**
     * @param \Closure(HttpOperation): bool $isGranted
     */
    private static function isShown(DocumentedOperation $documented, \Closure $isGranted): bool
    {
        if ($documented->resource instanceof ErrorResource || $documented->operation instanceof ErrorOperation) {
            return true;
        }

        try {
            return true === $isGranted($documented->operation);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array{total: int, keep: array<int|string, true>, resource: ?int} $decision
     *
     * @return list<mixed>
     */
    private static function keep(mixed $operations, array $decision): array
    {
        if (!\is_array($operations) || !array_is_list($operations)) {
            return [];
        }

        return array_values(array_intersect_key($operations, $decision['keep']));
    }

    /**
     * Which classes each Entrypoint property belongs to.
     *
     * The n-th property `#Entrypoint/<lcfirst shortName>` belongs to the
     * n-th resource with Entrypoint operations, the n-th class with that
     * shortName to the n-th resource, so position alone does not pair them
     * when a shortName is shared. The mapped resource does: a property
     * belongs to the class whose class-level entries map to the same
     * resource. A property without such a class goes to the one class of
     * its key that is not mapped otherwise; when several remain, they are
     * paired in order if their number equals the number of such
     * properties, otherwise every remaining class counts the property.
     *
     * @param list<mixed>                                                                                        $classes
     * @param array<int|string, array<int|string, array{total: int, keep: array<int|string, true>, resource: ?int}>> $propertyDecisions
     *
     * @return list<array{0: int|string, 1: int|string, 2: list<int|string>}> entrypoint class key, property key, owner class keys
     */
    private function entrypointPropertyOwners(array $classes, DocumentedOperationMatches $matches, array $propertyDecisions): array
    {
        // Classes by the Entrypoint property @id they would be listed under.
        $classesByKey = [];
        foreach ($classes as $classKey => $class) {
            if (!\is_array($class) || self::isEntrypoint($class) || !\is_string($class[self::TITLE] ?? null)) {
                continue;
            }
            $resource = null;
            foreach ($matches->forClass($classKey) as $documented) {
                if (null !== $documented) {
                    $resource = spl_object_id($documented->resource);
                    break;
                }
            }
            $classesByKey['#Entrypoint/' . lcfirst($class[self::TITLE])][] = ['key' => $classKey, 'resource' => $resource];
        }

        $propertiesByKey = [];
        foreach ($classes as $classKey => $class) {
            if (!\is_array($class) || !self::isEntrypoint($class)) {
                continue;
            }
            foreach ($propertyDecisions[$classKey] ?? [] as $propertyKey => $decision) {
                $id = $class[self::PROPERTIES][$propertyKey][self::PROPERTY]['@id'] ?? null;
                if (\is_string($id)) {
                    $propertiesByKey[$id][] = ['entrypoint' => $classKey, 'property' => $propertyKey, 'resource' => $decision['resource']];
                }
            }
        }

        $owners = [];
        foreach ($propertiesByKey as $id => $properties) {
            $candidates = $classesByKey[$id] ?? [];
            $claimed = [];
            $unclaimed = [];
            foreach ($properties as $property) {
                $owner = null;
                foreach ($candidates as $candidate) {
                    if (null !== $property['resource'] && $candidate['resource'] === $property['resource']) {
                        $owner = $candidate['key'];
                        break;
                    }
                }
                if (null === $owner) {
                    $unclaimed[] = $property;
                    continue;
                }
                $claimed[$owner] = true;
                $owners[] = [$property['entrypoint'], $property['property'], [$owner]];
            }
            if ([] === $unclaimed) {
                continue;
            }

            // A class mapped to another resource cannot own a property whose
            // entries map to a resource; an unmapped property may belong to
            // any class not claimed yet.
            $free = [];
            foreach ($unclaimed as $index => $property) {
                $free[$index] = [];
                foreach ($candidates as $candidate) {
                    if (!isset($claimed[$candidate['key']]) && (null === $property['resource'] || null === $candidate['resource'])) {
                        $free[$index][] = $candidate['key'];
                    }
                }
            }

            $inOrder = \count(array_unique(array_map('serialize', $free))) === 1 && \count($free[0]) === \count($unclaimed);
            foreach ($unclaimed as $index => $property) {
                $ownerKeys = match (true) {
                    \count($free[$index]) <= 1 => $free[$index],
                    $inOrder => [$free[$index][$index]],
                    default => $free[$index],
                };
                $owners[] = [$property['entrypoint'], $property['property'], $ownerKeys];
            }
        }

        return $owners;
    }

    /**
     * @param array<mixed> $class
     */
    private static function isEntrypoint(array $class): bool
    {
        return self::ENTRYPOINT_TITLE === ($class[self::TITLE] ?? null);
    }

    /**
     * The Entrypoint class's own operation: a single object, not a list.
     *
     * @param array<mixed> $class
     */
    private static function isEntrypointOperation(array $class): bool
    {
        return self::isEntrypoint($class)
            && \is_array($class[self::OPERATIONS])
            && !array_is_list($class[self::OPERATIONS]);
    }

    /**
     * @param array<mixed> $class
     *
     * @return array<int|string, mixed>
     */
    private static function properties(array $class): array
    {
        return \is_array($class[self::PROPERTIES] ?? null) ? $class[self::PROPERTIES] : [];
    }
}
// - revised 2026-12-01 (drop references to removed classes)
