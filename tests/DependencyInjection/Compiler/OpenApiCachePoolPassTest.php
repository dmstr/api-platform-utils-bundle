<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\DependencyInjection\Compiler;

use Dmstr\ApiPlatformUtils\DependencyInjection\Compiler\OpenApiCachePoolPass;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\RedisTagAwareAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\Cache\CacheInterface;

final class OpenApiCachePoolPassTest extends TestCase
{
    private const string POOL = 'app.openapi_pool';

    /**
     * @return iterable<string, array{callable(ContainerBuilder): void}>
     */
    public static function tagAwarePools(): iterable
    {
        yield 'tag-aware class' => [static function (ContainerBuilder $container): void {
            $container->register(self::POOL, TagAwareAdapter::class);
        }];
        yield 'alias' => [static function (ContainerBuilder $container): void {
            $container->register('app.real_pool', TagAwareAdapter::class);
            $container->setAlias(self::POOL, 'app.real_pool');
        }];
        yield 'child of a tag-aware adapter' => [static function (ContainerBuilder $container): void {
            $container->register('cache.adapter.redis_tag_aware', RedisTagAwareAdapter::class)->setAbstract(true);
            $container->setDefinition(self::POOL, new ChildDefinition('cache.adapter.redis_tag_aware'));
        }];
        yield 'class from a parameter' => [static function (ContainerBuilder $container): void {
            $container->setParameter('app.pool_class', TagAwareAdapter::class);
            $container->register(self::POOL, '%app.pool_class%');
        }];
        yield 'factory without a class: decided at runtime' => [static function (ContainerBuilder $container): void {
            $container->register(self::POOL)->setFactory(['App\\PoolFactory', 'create']);
        }];
        yield 'interface class: decided at runtime' => [static function (ContainerBuilder $container): void {
            $container->register(self::POOL, CacheInterface::class)->setFactory(['App\\PoolFactory', 'create']);
        }];
    }

    /**
     * @param callable(ContainerBuilder): void $register
     */
    #[DataProvider('tagAwarePools')]
    public function testAcceptedPools(callable $register): void
    {
        $container = $this->configured();
        $register($container);

        (new OpenApiCachePoolPass())->process($container);

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function plainClasses(): iterable
    {
        yield 'filesystem' => [FilesystemAdapter::class];
        yield 'array' => [ArrayAdapter::class];
    }

    /**
     * Only a concrete class that is not tag-aware fails the build.
     */
    #[DataProvider('plainClasses')]
    public function testPoolThatIsNotTagAwareFails(string $class): void
    {
        $container = $this->configured();
        $container->register('cache.adapter.plain', $class)->setAbstract(true);
        $container->setDefinition(self::POOL, new ChildDefinition('cache.adapter.plain'));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The service "%s" set as "dmstr_api_platform_utils.openapi.cache_pool" is not a tag-aware cache pool: its class "%s" does not implement', self::POOL, $class));

        (new OpenApiCachePoolPass())->process($container);
    }

    public function testMissingPoolFails(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The service "%s" set as "dmstr_api_platform_utils.openapi.cache_pool" does not exist.', self::POOL));

        (new OpenApiCachePoolPass())->process($this->configured());
    }

    public function testNothingIsCheckedWithoutTheKey(): void
    {
        $container = new ContainerBuilder();
        $container->register(OpenApiDocumentCache::POOL, FilesystemAdapter::class);

        (new OpenApiCachePoolPass())->process($container);

        self::assertTrue($container->hasDefinition(OpenApiDocumentCache::POOL));
    }

    public function testStorageStaysWhileTheBundlesPoolWrapsIt(): void
    {
        $container = new ContainerBuilder();
        $container->register(OpenApiDocumentCache::INNER_POOL, ArrayAdapter::class);
        $container->register(OpenApiDocumentCache::POOL, TagAwareAdapter::class)
            ->setArguments([new Reference(OpenApiDocumentCache::INNER_POOL), null]);

        (new OpenApiCachePoolPass())->process($container);

        self::assertTrue($container->hasDefinition(OpenApiDocumentCache::INNER_POOL));
    }

    /**
     * @return iterable<string, array{callable(ContainerBuilder): void}>
     */
    public static function replacedPools(): iterable
    {
        yield 'definition' => [static function (ContainerBuilder $container): void {
            $container->setDefinition(OpenApiDocumentCache::POOL, new Definition(FilesystemAdapter::class, ['ns', 0, '/tmp']));
        }];
        yield 'alias' => [static function (ContainerBuilder $container): void {
            $container->register('app.pool', FilesystemAdapter::class);
            $container->setAlias(OpenApiDocumentCache::POOL, 'app.pool');
        }];
    }

    /**
     * @param callable(ContainerBuilder): void $replace
     */
    #[DataProvider('replacedPools')]
    public function testStorageIsRemovedOnceThePoolIsReplaced(callable $replace): void
    {
        $container = new ContainerBuilder();
        $container->register(OpenApiDocumentCache::INNER_POOL, ArrayAdapter::class)
            ->addTag('cache.pool', ['name' => OpenApiDocumentCache::POOL]);
        $replace($container);

        (new OpenApiCachePoolPass())->process($container);

        self::assertFalse($container->hasDefinition(OpenApiDocumentCache::INNER_POOL));
    }

    private function configured(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter(OpenApiCachePoolPass::CONFIGURED_POOL, self::POOL);

        return $container;
    }
}
