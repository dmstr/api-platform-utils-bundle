<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\DependencyInjection\Compiler;

use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Checks the pool of the OpenAPI document cache once all service
 * definitions of the application are known:
 *
 * - the pool set through `openapi.cache_pool` (passed by the extension in
 *   the build parameter {@see self::CONFIGURED_POOL}) must exist and be
 *   tag-aware; otherwise the container build fails, naming the key and the
 *   service id. A pool whose class cannot be determined at build time (a
 *   factory without a class or with an interface as class) passes; the
 *   invalidator still refuses it at runtime;
 * - the storage {@see OpenApiDocumentCache::INNER_POOL} is removed when the
 *   service {@see OpenApiDocumentCache::POOL} no longer wraps it (the
 *   application replaced the service, or `openapi.cache_pool` is set), so
 *   it does not stay registered with the cache clearers under the name of
 *   the pool.
 *
 * Runs before FrameworkBundle's CachePoolPass (priority 32), which
 * registers the `cache.pool` tagged services with the clearers.
 */
final class OpenApiCachePoolPass implements CompilerPassInterface
{
    public const int PRIORITY = 64;

    /**
     * Build parameter holding the service id of `openapi.cache_pool`; set
     * only while the cache is active and the key is set.
     */
    public const string CONFIGURED_POOL = '.dmstr_api_platform_utils.openapi.cache_pool';

    private const string KEY = 'dmstr_api_platform_utils.openapi.cache_pool';

    public function process(ContainerBuilder $container): void
    {
        $this->removeUnusedStorage($container);

        if ($container->hasParameter(self::CONFIGURED_POOL)) {
            $this->checkConfiguredPool($container, (string) $container->getParameter(self::CONFIGURED_POOL));
        }
    }

    private function removeUnusedStorage(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(OpenApiDocumentCache::INNER_POOL)) {
            return;
        }

        if ($container->hasDefinition(OpenApiDocumentCache::POOL)) {
            $storage = $container->getDefinition(OpenApiDocumentCache::POOL)->getArguments()[0] ?? null;
            if ($storage instanceof Reference && OpenApiDocumentCache::INNER_POOL === (string) $storage) {
                return;
            }
        }

        $container->removeDefinition(OpenApiDocumentCache::INNER_POOL);
    }

    private function checkConfiguredPool(ContainerBuilder $container, string $id): void
    {
        if (!$container->has($id)) {
            throw new InvalidConfigurationException(\sprintf('The service "%s" set as "%s" does not exist. Set the service id of a tag-aware cache pool.', $id, self::KEY));
        }

        $class = self::classOf($container, $id);
        // no class, an interface (a factory's return type) or an unknown
        // class: undecidable here, the invalidator decides at runtime
        if (null === $class || !class_exists($class)) {
            return;
        }

        if (!is_a($class, TagAwareCacheInterface::class, true)) {
            throw new InvalidConfigurationException(\sprintf('The service "%s" set as "%s" is not a tag-aware cache pool: its class "%s" does not implement "%s". Set the service id of a tag-aware pool, e.g. a FrameworkBundle cache pool with "tags: true", or remove the key to use the bundle\'s default pool.', $id, self::KEY, $class, TagAwareCacheInterface::class));
        }
    }

    /**
     * Class of the service `$id`, following aliases and the parents of
     * child definitions (CachePoolPass and ResolveChildDefinitionsPass have
     * not run yet); null when no class is set.
     */
    private static function classOf(ContainerBuilder $container, string $id): ?string
    {
        $definition = $container->findDefinition($id);
        $class = $definition->getClass();
        while (null === $class && $definition instanceof ChildDefinition && $container->has($definition->getParent())) {
            $definition = $container->findDefinition($definition->getParent());
            $class = $definition->getClass();
        }

        if (null === $class) {
            return null;
        }

        $class = $container->getParameterBag()->resolveValue($class);

        return \is_string($class) ? $class : null;
    }
}
