<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:34 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;

/**
 * Tells for every `hydra:supportedOperation` entry of the Hydra
 * documentation (`/api/docs.jsonld`) which metadata operation API Platform
 * documented it from.
 *
 * The mapping is positional and follows API Platform's Hydra
 * DocumentationNormalizer: per resource class and ApiResource (without
 * those with `hideHydraOperation`), the operations of `getOperations()`
 * (without those with `hideHydraOperation`), POST and collection operations
 * under the Entrypoint property `#Entrypoint/<lcfirst shortName>`, all
 * others under the class titled with the shortName. The n-th class or
 * property with the same key belongs to the n-th ApiResource; inside a list
 * the n-th array entry belongs to the n-th operation and only matches when
 * its `hydra:method` equals the operation's method. Fewer entries than
 * operations are harmless; a surplus entry, a method mismatch or an unknown
 * key yields null, never another operation.
 *
 * Stateless: metadata is read on every {@see resolve()} call.
 */
final class DocumentedOperationMap
{
    private const ENTRYPOINT_TITLE = 'Entrypoint';

    public function __construct(
        private readonly ResourceNameCollectionFactoryInterface $resourceNameCollectionFactory,
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadataFactory,
    ) {
    }

    /**
     * Resolves a decoded (`json_decode(..., true)`) Hydra documentation.
     * Resolve before removing or reordering entries: the result refers to
     * positions in the array passed here.
     *
     * @param array<mixed> $documentation
     */
    public function resolve(array $documentation): DocumentedOperationMatches
    {
        $classes = $documentation['hydra:supportedClass'] ?? null;
        if (!\is_array($classes)) {
            return new DocumentedOperationMatches([], []);
        }

        $documented = $this->buildDocumentedOperations();
        // How often a class title / Entrypoint property @id has been seen:
        // the n-th occurrence belongs to the n-th documented ApiResource.
        $classSeen = [];
        $propertySeen = [];
        $classMatches = [];
        $propertyMatches = [];

        foreach ($classes as $classKey => $class) {
            if (!\is_array($class)) {
                continue;
            }
            $title = (string) ($class['hydra:title'] ?? '');

            if (isset($class['hydra:supportedOperation']) && \is_array($class['hydra:supportedOperation'])) {
                $classIndex = $classSeen[$title] = ($classSeen[$title] ?? -1) + 1;
                // A single object (the Entrypoint class's own operation) is
                // no list of documented operations.
                if (array_is_list($class['hydra:supportedOperation'])) {
                    $classMatches[$classKey] = $this->match(
                        $class['hydra:supportedOperation'],
                        $documented['class'][$title][$classIndex] ?? [],
                    );
                }
            }

            if (!isset($class['hydra:supportedProperty']) || !\is_array($class['hydra:supportedProperty'])) {
                continue;
            }
            foreach ($class['hydra:supportedProperty'] as $propertyKey => $property) {
                if (!\is_array($property)
                    || !isset($property['hydra:property']['hydra:supportedOperation'])
                    || !\is_array($property['hydra:property']['hydra:supportedOperation'])) {
                    continue;
                }

                // API Platform documents operations under Entrypoint
                // properties only; anywhere else nothing is paired.
                $candidates = [];
                if (self::ENTRYPOINT_TITLE === $title) {
                    $propertyId = (string) ($property['hydra:property']['@id'] ?? '');
                    $propertyIndex = $propertySeen[$propertyId] = ($propertySeen[$propertyId] ?? -1) + 1;
                    $candidates = $documented['entrypoint'][$propertyId][$propertyIndex] ?? [];
                }

                $propertyMatches[$classKey][$propertyKey] = $this->match(
                    $property['hydra:property']['hydra:supportedOperation'],
                    $candidates,
                );
            }
        }

        return new DocumentedOperationMatches($classMatches, $propertyMatches);
    }

    /**
     * Pairs the n-th array entry with the n-th candidate; non-array entries
     * take no position and get no key.
     *
     * @param array<mixed>              $entries
     * @param list<DocumentedOperation> $candidates
     *
     * @return array<int|string, ?DocumentedOperation>
     */
    private function match(array $entries, array $candidates): array
    {
        $out = [];
        $position = 0;
        foreach ($entries as $key => $entry) {
            if (!\is_array($entry)) {
                continue;
            }
            $candidate = $candidates[$position] ?? null;
            ++$position;

            // Guards against a document that does not have the shape the
            // normalizer gives it: never hand out another operation.
            $out[$key] = null !== $candidate && ($entry['hydra:method'] ?? null) === self::method($candidate->operation)
                ? $candidate
                : null;
        }

        return $out;
    }

    private static function method(HttpOperation $operation): string
    {
        return $operation->getMethod() ?: 'GET';
    }

    /**
     * The operations API Platform's Hydra DocumentationNormalizer documents,
     * in its order. One list per ApiResource, so the n-th class or property
     * with the same key belongs to the n-th list; an ApiResource without
     * Entrypoint operations gets no Entrypoint property and no list.
     *
     * @return array{
     *     class: array<string, list<list<DocumentedOperation>>>,
     *     entrypoint: array<string, list<list<DocumentedOperation>>>
     * }
     */
    private function buildDocumentedOperations(): array
    {
        $out = ['class' => [], 'entrypoint' => []];
        foreach ($this->resourceNameCollectionFactory->create() as $resourceClass) {
            try {
                $metadata = $this->resourceMetadataFactory->create($resourceClass);
            } catch (\Throwable) {
                continue;
            }

            /** @var ApiResource $resource */
            foreach ($metadata as $resource) {
                if (true === $resource->getHideHydraOperation()) {
                    continue;
                }
                $shortName = (string) $resource->getShortName();

                $classOperations = [];
                $entrypointOperations = [];
                foreach ($resource->getOperations() ?? [] as $operation) {
                    if (!$operation instanceof HttpOperation || true === $operation->getHideHydraOperation()) {
                        continue;
                    }
                    $documented = new DocumentedOperation($resource, $operation);
                    if ('POST' === self::method($operation) || $operation instanceof CollectionOperationInterface) {
                        $entrypointOperations[] = $documented;
                    } else {
                        $classOperations[] = $documented;
                    }
                }

                $out['class'][$shortName][] = $classOperations;
                if ([] !== $entrypointOperations) {
                    $out['entrypoint']['#Entrypoint/'.lcfirst($shortName)][] = $entrypointOperations;
                }
            }
        }

        return $out;
    }
}
