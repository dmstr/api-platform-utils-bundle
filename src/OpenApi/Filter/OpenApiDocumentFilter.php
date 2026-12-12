<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use ApiPlatform\OpenApi\Model\Components;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;

/**
 * Removes the operations a {@see GrantSet} denies from an OpenAPI document.
 *
 * A pure function of its two inputs: it reads neither token nor request,
 * so its result can be cached per {@see GrantSet::hash()}.
 *
 * - paths: denied operations are removed, a path without any remaining
 *   operation is dropped;
 * - webhooks: operations the grant set maps are filtered the same way,
 *   a webhook without any remaining operation is dropped; webhooks the
 *   grant set does not know are kept (see {@see GrantSetResolver});
 * - `components.schemas`: schemas that were reachable in the input document
 *   but are no longer reachable are removed. Reachability is transitive via
 *   `$ref` (any string pointing into `#/components/schemas/`, so
 *   discriminator mappings count too), starting from the remaining paths,
 *   the remaining webhooks and all other component types (responses,
 *   parameters, examples, requestBodies, headers, links, callbacks,
 *   pathItems, …). A schema shared by a visible and a hidden operation
 *   stays. Schemas the input document never referenced are left alone:
 *   they are the same for every caller;
 * - the global `tags` list is cut to the tags used by the remaining
 *   operations, configured tags included;
 * - `components.securitySchemes`, the other component types and the global
 *   `security` are never touched; they stay for every caller, also when no
 *   operation remains.
 */
class OpenApiDocumentFilter
{
    private const string SCHEMA_REF_PREFIX = '#/components/schemas/';

    public function filter(OpenApi $document, GrantSet $grantSet): OpenApi
    {
        $paths = new Paths();
        foreach ($document->getPaths()->getPaths() as $path => $pathItem) {
            $filtered = $this->filterPathItem($pathItem, static fn (string $method): bool => $grantSet->isGranted((string) $path, $method));
            if (null !== $filtered) {
                $paths->addPath((string) $path, $filtered);
            }
        }

        $webhooks = $document->getWebhooks();
        $filteredWebhooks = null;
        if (null !== $webhooks) {
            $filteredWebhooks = new \ArrayObject();
            foreach ($webhooks as $name => $pathItem) {
                if (!$pathItem instanceof PathItem) {
                    $filteredWebhooks[$name] = $pathItem;
                    continue;
                }
                $filtered = $this->filterPathItem($pathItem, static fn (string $method): bool => $grantSet->isWebhookGranted((string) $name, $method));
                if (null !== $filtered) {
                    $filteredWebhooks[$name] = $filtered;
                }
            }
        }

        $result = $this->withWebhooks($document->withPaths($paths), $filteredWebhooks);

        $result = $result->withComponents($this->pruneSchemas($document, $result));

        return $result->withTags($this->remainingTags($result));
    }

    /**
     * @param \Closure(string): bool $isGranted
     */
    private function filterPathItem(PathItem $pathItem, \Closure $isGranted): ?PathItem
    {
        $operations = PathItemOperations::of($pathItem);
        if ([] === $operations) {
            // Nothing to decide (e.g. a pure $ref path item): kept as is.
            return $pathItem;
        }

        $remaining = \count($operations);
        foreach (array_keys($operations) as $method) {
            if (!$isGranted($method)) {
                $pathItem = PathItemOperations::without($pathItem, $method);
                --$remaining;
            }
        }

        return 0 === $remaining ? null : $pathItem;
    }

    /**
     * The `webhooks` property is readonly and has no wither; the document
     * is rebuilt with all other properties carried over through withers.
     */
    private function withWebhooks(OpenApi $document, ?\ArrayObject $webhooks): OpenApi
    {
        if ($webhooks === $document->getWebhooks()) {
            return $document;
        }

        $rebuilt = new OpenApi(
            $document->getInfo(),
            $document->getServers(),
            $document->getPaths(),
            $document->getComponents(),
            $document->getSecurity(),
            $document->getTags(),
            $document->getExternalDocs(),
            $document->getJsonSchemaDialect(),
            $webhooks,
            method_exists($document, 'getSelf') ? $document->getSelf() : null,
        );
        $rebuilt = $rebuilt->withOpenapi($document->getOpenapi());
        foreach ($document->getExtensionProperties() as $key => $value) {
            $rebuilt = $rebuilt->withExtensionProperty($key, $value);
        }

        return $rebuilt;
    }

    private function pruneSchemas(OpenApi $input, OpenApi $output): Components
    {
        $components = $output->getComponents();
        $schemas = $components->getSchemas();
        if (null === $schemas || 0 === \count($schemas)) {
            return $components;
        }

        $removable = array_diff_key($this->reachableSchemas($input), $this->reachableSchemas($output));
        if ([] === $removable) {
            return $components;
        }

        $kept = new \ArrayObject();
        foreach ($schemas as $name => $schema) {
            if (!isset($removable[(string) $name])) {
                $kept[$name] = $schema;
            }
        }

        return $components->withSchemas($kept);
    }

    /**
     * @return array<string, true> names of the schemas reachable from the document's paths, webhooks and non-schema components
     */
    private function reachableSchemas(OpenApi $document): array
    {
        $components = $document->getComponents();
        $roots = [$document->getPaths()->getPaths(), $document->getWebhooks()];
        foreach (['getResponses', 'getParameters', 'getExamples', 'getRequestBodies', 'getHeaders', 'getSecuritySchemes', 'getLinks', 'getCallbacks', 'getPathItems', 'getMediaTypes'] as $getter) {
            if (method_exists($components, $getter)) {
                $roots[] = $components->{$getter}();
            }
        }

        $reachable = [];
        $pending = $this->collectSchemaRefs($roots);
        $schemas = $components->getSchemas() ?? new \ArrayObject();

        while ([] !== $pending) {
            $name = array_key_first($pending);
            unset($pending[$name]);
            if (isset($reachable[$name])) {
                continue;
            }
            $reachable[$name] = true;
            if (isset($schemas[$name])) {
                $pending += array_diff_key($this->collectSchemaRefs($schemas[$name]), $reachable);
            }
        }

        return $reachable;
    }

    /**
     * Collects the schema names referenced anywhere in `$value`: every string
     * that points into `#/components/schemas/`, inside arrays, ArrayObjects
     * (API Platform's Schema and JsonSchema included) and the OpenAPI model
     * objects (all properties, private ones included).
     *
     * @return array<string, true>
     */
    private function collectSchemaRefs(mixed $value): array
    {
        $refs = [];
        $visited = new \SplObjectStorage();
        $this->walk($value, $refs, $visited);

        return $refs;
    }

    /**
     * @param array<string, true> $refs
     * @param \SplObjectStorage<object, null> $visited
     */
    private function walk(mixed $value, array &$refs, \SplObjectStorage $visited): void
    {
        if (\is_string($value)) {
            if (str_starts_with($value, self::SCHEMA_REF_PREFIX)) {
                $name = explode('/', substr($value, \strlen(self::SCHEMA_REF_PREFIX)), 2)[0];
                $refs[str_replace(['~1', '~0'], ['/', '~'], $name)] = true;
            }

            return;
        }

        if (\is_array($value)) {
            foreach ($value as $item) {
                $this->walk($item, $refs, $visited);
            }

            return;
        }

        if (!\is_object($value) || $value instanceof \Closure || $value instanceof \UnitEnum) {
            return;
        }
        if ($visited->offsetExists($value)) {
            return;
        }
        $visited->offsetSet($value);

        if ($value instanceof \ArrayObject) {
            foreach ($value->getArrayCopy() as $item) {
                $this->walk($item, $refs, $visited);
            }
        }

        // Declared properties of the class and all parents, private included.
        for ($class = new \ReflectionClass($value); false !== $class; $class = $class->getParentClass()) {
            if ($class->isInternal()) {
                break;
            }
            foreach ($class->getProperties() as $property) {
                if ($property->isStatic() || $property->getDeclaringClass()->getName() !== $class->getName() || !$property->isInitialized($value)) {
                    continue;
                }
                $this->walk($property->getValue($value), $refs, $visited);
            }
        }
    }

    /**
     * @return list<mixed> the global tags whose name is used by a remaining operation
     */
    private function remainingTags(OpenApi $document): array
    {
        $used = [];
        $pathItems = $document->getPaths()->getPaths();
        foreach ($document->getWebhooks() ?? [] as $pathItem) {
            if ($pathItem instanceof PathItem) {
                $pathItems[] = $pathItem;
            }
        }
        foreach ($pathItems as $pathItem) {
            foreach (PathItemOperations::of($pathItem) as $operation) {
                foreach ($this->tagsOf($operation) as $tag) {
                    $used[$tag] = true;
                }
            }
        }

        $tags = [];
        foreach ($document->getTags() as $tag) {
            $name = \is_object($tag) && method_exists($tag, 'getName') ? $tag->getName() : (\is_array($tag) ? ($tag['name'] ?? null) : $tag);
            if (\is_string($name) && isset($used[$name])) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    /**
     * @return list<string>
     */
    private function tagsOf(Operation $operation): array
    {
        return array_values(array_filter($operation->getTags() ?? [], 'is_string'));
    }
}
