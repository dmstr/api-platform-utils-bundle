<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\DependencyInjection;

use Dmstr\ApiPlatformUtils\DependencyInjection\ApiPlatformUtilsExtension;
use Dmstr\ApiPlatformUtils\DependencyInjection\Compiler\OpenApiCachePoolPass;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidator;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Dmstr\ApiPlatformUtils\EventListener\OpenApiDocsCacheHeadersListener;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Parameter;
use Symfony\Component\DependencyInjection\Reference;

final class OpenApiFilterExtensionTest extends TestCase
{
    private const array BASE = ['credential_encryption' => ['key' => 'a2V5']];

    private const array SERVICES = [
        OperationSecurityEvaluator::class,
        OperationAccessDecider::class,
        GrantSetResolver::class,
        OpenApiDocumentFilter::class,
        SecurityFilteredOpenApiFactory::class,
    ];

    private const array CACHE_SERVICES = [
        OpenApiDocumentCache::POOL,
        OpenApiDocumentCache::INNER_POOL,
        OpenApiDocumentCache::class,
        OpenApiDocsCacheHeadersListener::class,
    ];

    public function testFilterIsOnByDefault(): void
    {
        $container = $this->load([self::BASE]);

        self::assertTrue($container->getParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security'));
        self::assertTrue($container->getParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations'));
        foreach (self::SERVICES as $id) {
            self::assertTrue($container->hasDefinition($id), $id);
        }
    }

    public function testFilterOffRegistersNoneOfItsServices(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['filter_operations_by_security' => false]]]);

        self::assertFalse($container->getParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security'));
        foreach (self::SERVICES as $id) {
            self::assertFalse($container->hasDefinition($id), $id);
        }
    }

    public function testShowObjectDependentOperationsSwitch(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['show_object_dependent_operations' => false]]]);

        self::assertFalse($container->getParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations'));
        self::assertFalse($container->getParameter('dmstr_api_platform_utils.discovery.show_object_dependent_operations'));
        self::assertSame(
            '%dmstr_api_platform_utils.discovery.show_object_dependent_operations%',
            $container->getDefinition(OperationAccessDecider::class)->getArgument('$showObjectDependentOperations'),
        );
    }

    public function testFactoryDecoratesTheOpenApiFactoryOutermost(): void
    {
        $definition = $this->load([self::BASE])->getDefinition(SecurityFilteredOpenApiFactory::class);

        self::assertSame(
            ['api_platform.openapi.factory', null, SecurityFilteredOpenApiFactory::DECORATION_PRIORITY, ContainerInterface::IGNORE_ON_INVALID_REFERENCE],
            $definition->getDecoratedService(),
        );
        self::assertSame('request_stack', (string) $definition->getArgument('$requestStack'));
    }

    public function testSecurityServicesAreOptional(): void
    {
        $container = $this->load([self::BASE]);

        $this->assertOptionalReference(
            'api_platform.security.resource_access_checker',
            $container->getDefinition(OperationSecurityEvaluator::class)->getArgument('$resourceAccessChecker'),
        );

        $decider = $container->getDefinition(OperationAccessDecider::class);
        $this->assertOptionalReference('security.access_map', $decider->getArgument('$accessMap'));
        $this->assertOptionalReference('security.access.decision_manager', $decider->getArgument('$accessDecisionManager'));
        $this->assertOptionalReference('security.token_storage', $decider->getArgument('$tokenStorage'));
        $this->assertOptionalReference('api_platform.router', $decider->getArgument('$router'));
    }

    public function testCacheAndHeaderServicesAreRegisteredWithTheFilter(): void
    {
        $container = $this->load([self::BASE]);

        self::assertSame(3600, $container->getParameter('dmstr_api_platform_utils.openapi.cache_lifetime'));
        foreach (self::CACHE_SERVICES as $id) {
            self::assertTrue($container->hasDefinition($id), $id);
        }

        // the storage: a system cache pool, known to the clearers by the pool's id
        $inner = $container->getDefinition(OpenApiDocumentCache::INNER_POOL);
        self::assertInstanceOf(ChildDefinition::class, $inner);
        self::assertSame('cache.system', $inner->getParent());
        self::assertTrue($inner->hasTag('cache.pool'));
        self::assertSame([['name' => OpenApiDocumentCache::POOL]], $inner->getTag('cache.pool'));

        // the pool: tag-aware around the storage, tag versions in the same storage
        $pool = $container->getDefinition(OpenApiDocumentCache::POOL);
        self::assertNotInstanceOf(ChildDefinition::class, $pool);
        self::assertSame(TagAwareAdapter::class, $pool->getClass());
        self::assertFalse($pool->hasTag('cache.pool'));
        $storage = $pool->getArgument(0);
        self::assertInstanceOf(Reference::class, $storage);
        self::assertSame(OpenApiDocumentCache::INNER_POOL, (string) $storage);
        self::assertNull($pool->getArgument(1));
        self::assertSame([['pool' => OpenApiDocumentCache::POOL]], $pool->getTag('cache.taggable'));

        $cache = $container->getDefinition(OpenApiDocumentCache::class);
        self::assertSame(OpenApiDocumentCache::POOL, (string) $cache->getArgument('$pool'));
        self::assertSame('%dmstr_api_platform_utils.openapi.cache_lifetime%', $cache->getArgument('$lifetime'));
        $buildId = $cache->getArgument('$buildId');
        self::assertInstanceOf(Parameter::class, $buildId);
        self::assertSame('container.build_id', (string) $buildId);

        $this->assertOptionalReference(
            OpenApiDocumentCache::class,
            $container->getDefinition(SecurityFilteredOpenApiFactory::class)->getArgument('$documentCache'),
        );

        $listener = $container->getDefinition(OpenApiDocsCacheHeadersListener::class);
        self::assertSame(
            [['event' => 'kernel.response', 'method' => 'onKernelResponse', 'priority' => OpenApiDocsCacheHeadersListener::PRIORITY]],
            $listener->getTag('kernel.event_listener'),
        );
    }

    public function testCacheLifetimeIsConfigurable(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['cache_lifetime' => 60]]]);

        self::assertSame(60, $container->getParameter('dmstr_api_platform_utils.openapi.cache_lifetime'));
        self::assertTrue($container->hasDefinition(OpenApiDocumentCache::class));
    }

    public function testCacheLifetimeZeroRegistersNoCacheButKeepsTheHeaders(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['cache_lifetime' => 0]]]);

        self::assertSame(0, $container->getParameter('dmstr_api_platform_utils.openapi.cache_lifetime'));
        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::class));
        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::POOL));
        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::INNER_POOL));
        self::assertTrue($container->hasDefinition(SecurityFilteredOpenApiFactory::class));
        self::assertTrue($container->hasDefinition(OpenApiDocsCacheHeadersListener::class));
    }

    public function testNegativeCacheLifetimeIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load([self::BASE + ['openapi' => ['cache_lifetime' => -1]]]);
    }

    public function testFilterOffRegistersNeitherCacheNorHeaderServices(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['filter_operations_by_security' => false]]]);

        foreach (self::CACHE_SERVICES as $id) {
            self::assertFalse($container->hasDefinition($id), $id);
        }
    }

    public function testInvalidatorActsOnThePoolWhileTheCacheIsOn(): void
    {
        $container = $this->load([self::BASE]);

        $this->assertInvalidatorAlias($container);
        $pool = $container->getDefinition(OpenApiDocumentInvalidator::class)->getArgument('$pool');
        self::assertInstanceOf(Reference::class, $pool);
        self::assertSame(OpenApiDocumentCache::POOL, (string) $pool);
        self::assertFalse($container->hasParameter(OpenApiCachePoolPass::CONFIGURED_POOL));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function configurationsWithoutCache(): iterable
    {
        yield 'cache_lifetime: 0' => [['openapi' => ['cache_lifetime' => 0, 'cache_pool' => 'app.pool']]];
        yield 'filter off' => [['discovery' => ['filter_operations_by_security' => false], 'openapi' => ['cache_pool' => 'app.pool']]];
    }

    /**
     * Without a cache the invalidator is registered all the same and gets
     * no pool; a configured cache_pool is ignored.
     *
     * @param array<string, mixed> $config
     */
    #[DataProvider('configurationsWithoutCache')]
    public function testInvalidatorWithoutCacheHasNoPool(array $config): void
    {
        $container = $this->load([self::BASE + $config]);

        $this->assertInvalidatorAlias($container);
        self::assertNull($container->getDefinition(OpenApiDocumentInvalidator::class)->getArgument('$pool'));
        self::assertFalse($container->has(OpenApiDocumentCache::POOL));
        self::assertFalse($container->hasParameter(OpenApiCachePoolPass::CONFIGURED_POOL));
    }

    public function testConfiguredCachePoolReplacesTheBundlesPool(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['cache_pool' => 'app.openapi_pool']]]);

        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::POOL));
        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::INNER_POOL));
        self::assertTrue($container->hasAlias(OpenApiDocumentCache::POOL));
        $alias = $container->getAlias(OpenApiDocumentCache::POOL);
        self::assertSame('app.openapi_pool', (string) $alias);
        self::assertFalse($alias->isPublic());
        self::assertSame('app.openapi_pool', $container->getParameter(OpenApiCachePoolPass::CONFIGURED_POOL));

        // cache and invalidator keep addressing the pool by its stable id
        self::assertSame(OpenApiDocumentCache::POOL, (string) $container->getDefinition(OpenApiDocumentCache::class)->getArgument('$pool'));
        self::assertSame(OpenApiDocumentCache::POOL, (string) $container->getDefinition(OpenApiDocumentInvalidator::class)->getArgument('$pool'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidCachePools(): iterable
    {
        yield 'empty' => [''];
        yield 'with @' => ['@app.openapi_pool'];
        yield 'not a string' => [true];
    }

    #[DataProvider('invalidCachePools')]
    public function testInvalidCachePoolIsRejected(mixed $value): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('dmstr_api_platform_utils.openapi.cache_pool');

        $this->load([self::BASE + ['openapi' => ['cache_pool' => $value]]]);
    }

    private function assertInvalidatorAlias(ContainerBuilder $container): void
    {
        self::assertTrue($container->hasDefinition(OpenApiDocumentInvalidator::class));
        self::assertTrue($container->hasAlias(OpenApiDocumentInvalidatorInterface::class));
        $alias = $container->getAlias(OpenApiDocumentInvalidatorInterface::class);
        self::assertSame(OpenApiDocumentInvalidator::class, (string) $alias);
        self::assertFalse($alias->isPublic());
    }

    private function assertOptionalReference(string $id, mixed $argument): void
    {
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame($id, (string) $argument);
        self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $argument->getInvalidBehavior());
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new ApiPlatformUtilsExtension())->load($configs, $container);

        return $container;
    }
}

// - revised 2026-11-30 (cache per grant set, docs cache headers)
// - revised 2026-11-30 (security arguments moved to OperationAccessDecider)
// - revised 2026-11-30 (decider reads the discovery parameter)
