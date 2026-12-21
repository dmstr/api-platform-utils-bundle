<?php
// file generated with AI assistance: Claude Code - 2026-12-21 23:58:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactory;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * Knows, per class, where its output schema promises a JSON object.
 *
 * PHP has one `array` for lists and maps, so an empty map is serialised as
 * `[]` although the schema says `type: object`. Only the schema can tell the
 * two apart; this resolver reads it once per class and returns the paths of
 * all object-typed properties, e.g. `[['settings'], ['profile'],
 * ['profile', 'limits']]`.
 *
 * The source is the schema `api_platform.json_schema.schema_factory` builds
 * with all its decorators, i.e. the contract a client validates against,
 * built without serialization groups so that every property is covered,
 * whatever the operation exposes.
 *
 * Rules:
 * - a property counts when its `type` is `object`, or `object` together
 *   with `null`; `array`, `anyOf`/`oneOf`-only schemas and `$ref` do not;
 * - nested paths follow inline `properties` only. A `$ref` is another class,
 *   which is normalised, and resolved here, on its own;
 * - objects inside list items (`items`) and under `additionalProperties`
 *   are not followed.
 *
 * Cost: one schema build per class and container build. The result is kept
 * in memory for the process and in the cache pool across requests; the
 * schema factory is created only on a cache miss. The container build id is
 * part of the cache key, so a rebuilt container (a deploy, a corrected
 * schema) never reads the paths of the previous build, also where the pool
 * itself is not versioned.
 */
final class EmptyObjectPathResolver
{
    private const CACHE_KEY_PREFIX = 'empty_object_paths.';

    /** @var array<string, list<list<string>>> */
    private array $paths = [];

    /**
     * @param \Closure(): SchemaFactoryInterface $schemaFactory
     */
    public function __construct(
        private readonly \Closure $schemaFactory,
        private readonly CacheItemPoolInterface $cache,
        private readonly string $buildId = '',
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @return list<list<string>> property paths, a parent before its children
     */
    public function resolve(string $class): array
    {
        return $this->paths[$class] ??= $this->load($class);
    }

    /**
     * @return list<list<string>>
     */
    private function load(string $class): array
    {
        $item = $this->cache->getItem(self::CACHE_KEY_PREFIX . hash('xxh128', $this->buildId . '|' . $class));
        if ($item->isHit() && \is_array($paths = $item->get())) {
            return $paths;
        }

        try {
            $paths = $this->build($class);
        } catch (\Throwable $e) {
            // Never fail a response over this: the value stays as it was
            // serialised. Not written to the pool, so the next process retries.
            $this->logger?->warning('Could not read the output schema of {class}; empty objects of this class stay "[]".', [
                'class' => $class,
                'exception' => $e,
            ]);

            return [];
        }

        $this->cache->save($item->set($paths));

        return $paths;
    }

    /**
     * @return list<list<string>>
     */
    private function build(string $class): array
    {
        // No operation and no groups: every property of the class itself.
        // FORCE_SUBSCHEMA makes the factory describe the class instead of
        // picking one of its operations, which yields no item definition
        // for a resource that has collection operations only.
        $schema = ($this->schemaFactory)()->buildSchema($class, 'json', Schema::TYPE_OUTPUT, null, null, [SchemaFactory::FORCE_SUBSCHEMA => true]);
        $root = $schema->getRootDefinitionKey();
        if (null === $root) {
            return [];
        }

        $paths = [];
        $this->collect(self::toArray(self::toArray($schema->getDefinitions()[$root] ?? null)['properties'] ?? null), [], $paths);

        return $paths;
    }

    /**
     * @param array<mixed>       $properties
     * @param list<string>       $prefix
     * @param list<list<string>> $paths
     */
    private function collect(array $properties, array $prefix, array &$paths): void
    {
        foreach ($properties as $name => $propertySchema) {
            $propertySchema = self::toArray($propertySchema);
            if (!self::isObjectSchema($propertySchema)) {
                continue;
            }

            $path = [...$prefix, (string) $name];
            $paths[] = $path;
            $this->collect(self::toArray($propertySchema['properties'] ?? null), $path, $paths);
        }
    }

    /**
     * @param array<mixed> $schema
     */
    private static function isObjectSchema(array $schema): bool
    {
        if (isset($schema['$ref'])) {
            return false;
        }

        $type = $schema['type'] ?? null;
        if (\is_array($type)) {
            return \in_array('object', $type, true) && [] === array_diff($type, ['object', 'null']);
        }

        return 'object' === $type;
    }

    /**
     * Schemas come as arrays or \ArrayObject, depending on who built them.
     *
     * @return array<mixed>
     */
    private static function toArray(mixed $value): array
    {
        if ($value instanceof \ArrayObject) {
            return $value->getArrayCopy();
        }

        return \is_array($value) ? $value : [];
    }
}
