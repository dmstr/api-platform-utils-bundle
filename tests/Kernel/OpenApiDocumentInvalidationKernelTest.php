<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidator;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\CountingDocumentFilter;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\ForeignPathDecorator;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\InvalidatorConsumer;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\StateDescriptionDecorator;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource\Pamphlet;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheClearer\Psr6CacheClearer;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * {@see OpenApiDocumentInvalidatorInterface} end to end: a decorator below
 * the bundle's factory ({@see StateDescriptionDecorator}) writes
 * application state into the document; without an invalidation the cached
 * document keeps the old state, after it every stage is built anew.
 *
 * Builds are counted by the fixtures: {@see ForeignPathDecorator} for the
 * unfiltered document, {@see CountingDocumentFilter} for a filtered one.
 */
final class OpenApiDocumentInvalidationKernelTest extends OpenApiFilterKernelTestCase
{
    /** callers with three different grant sets */
    private const array CALLERS = ['member', self::ANONYMOUS, 'admin'];

    protected function setUp(): void
    {
        ForeignPathDecorator::$builds = 0;
        CountingDocumentFilter::$builds = 0;
        StateDescriptionDecorator::$state = 'v1';
        (new Filesystem())->remove(SecurityTestKernel::sharedPoolDir());
    }

    protected function tearDown(): void
    {
        StateDescriptionDecorator::$state = null;
        parent::tearDown();
    }

    public function testInvalidationRenewsTheDocumentOfEveryGrantSet(): void
    {
        $client = self::clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);

        $this->assertStateServed($client, 'v1');
        self::assertSame([1, 3], self::builds());

        StateDescriptionDecorator::$state = 'v2';
        // without invalidation the cached documents keep the old state
        $this->assertStateServed($client, 'v1');
        self::assertSame([1, 3], self::builds());

        self::invalidator($client)->invalidate();

        // the next kernel reads the invalidation from the storage
        $this->assertStateServed($client, 'v2');
        self::assertSame([2, 6], self::builds());
        $this->assertStateServed($client, 'v2');
        self::assertSame([2, 6], self::builds(), 'cached again after the rebuild');
    }

    /**
     * The path without a request, as `api:openapi:export` uses the factory:
     * it reads (and writes) the unfiltered entry only.
     */
    public function testConsoleExportSeesTheNewStateAfterInvalidation(): void
    {
        self::clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);
        self::ensureKernelShutdown();
        $kernel = self::bootKernel(['environment' => SecurityTestKernel::ENV_FILTER, 'debug' => true]);
        $application = new Application($kernel);
        $application->setAutoExit(false);
        $export = new CommandTester($application->find('api:openapi:export'));

        self::assertSame('v1', self::exportedDescription($export));
        self::assertSame([1, 0], self::builds());

        StateDescriptionDecorator::$state = 'v2';
        self::assertSame('v1', self::exportedDescription($export));
        self::assertSame([1, 0], self::builds());

        $invalidator = self::getContainer()->get(OpenApiDocumentInvalidatorInterface::class);
        self::assertInstanceOf(OpenApiDocumentInvalidatorInterface::class, $invalidator);
        $invalidator->invalidate();

        self::assertSame('v2', self::exportedDescription($export));
        self::assertSame([2, 0], self::builds());
    }

    /**
     * `filter_tags` bypasses the cache before and after an invalidation:
     * such a request always sees the current state.
     */
    public function testFilterTagsStillBypassTheCache(): void
    {
        $client = self::clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);
        $query = '?filter_tags[]=' . Pamphlet::TAG;

        self::assertSame('v1', self::documentFor($client, 'member', $query)['info']['description']);
        StateDescriptionDecorator::$state = 'v2';
        self::assertSame('v2', self::documentFor($client, 'member', $query)['info']['description']);
        self::assertSame([2, 2], self::builds());

        self::invalidator($client)->invalidate();
        StateDescriptionDecorator::$state = 'v3';
        self::assertSame('v3', self::documentFor($client, 'member', $query)['info']['description']);
        self::assertSame([3, 3], self::builds());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function uncachedEnvironments(): iterable
    {
        yield 'cache_lifetime: 0' => [SecurityTestKernel::ENV_NO_CACHE];
        yield 'filter off' => [SecurityTestKernel::ENV_FILTER_OFF];
    }

    /**
     * Nothing is cached, so the invalidator is there, autowirable, and
     * does nothing.
     */
    #[DataProvider('uncachedEnvironments')]
    public function testWithoutCacheTheInvalidatorDoesNothing(string $environment): void
    {
        $client = self::clientFor($environment);
        $container = $client->getContainer();
        self::assertFalse($container->has(OpenApiDocumentCache::POOL));
        self::assertFalse($container->has(OpenApiDocumentCache::INNER_POOL));
        $consumer = $container->get(InvalidatorConsumer::class);
        self::assertInstanceOf(InvalidatorConsumer::class, $consumer);
        self::assertInstanceOf(OpenApiDocumentInvalidator::class, $consumer->invalidator);

        self::assertSame('v1', self::documentFor($client, 'member')['info']['description']);
        StateDescriptionDecorator::$state = 'v2';
        self::assertSame('v2', self::documentFor($client, 'member')['info']['description']);

        $consumer->stateChanged();

        self::assertSame('v2', self::documentFor($client, 'member')['info']['description']);
        self::assertSame(3, ForeignPathDecorator::$builds, 'every read builds');
    }

    /**
     * An unconfigured consumer: the service ids of the cache are the ones
     * of before, and the interface is autowired to the bundle's invalidator.
     */
    public function testUnconfiguredConsumerKeepsTheServiceIdsAndAutowiresTheInvalidator(): void
    {
        $client = self::clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);
        $container = $client->getContainer();

        self::assertTrue($container->has(OpenApiDocumentCache::POOL));
        self::assertTrue($container->has(OpenApiDocumentCache::INNER_POOL));
        self::assertTrue($container->has(OpenApiDocumentCache::class));
        $consumer = $container->get(InvalidatorConsumer::class);
        self::assertInstanceOf(InvalidatorConsumer::class, $consumer);
        self::assertSame($container->get(OpenApiDocumentInvalidatorInterface::class), $consumer->invalidator);

        self::documentFor($client, 'member');
        StateDescriptionDecorator::$state = 'v2';
        $client->getContainer()->get(InvalidatorConsumer::class)->stateChanged();
        self::assertSame('v2', self::documentFor($client, 'member')['info']['description']);
    }

    /**
     * `openapi.cache_pool` with a FrameworkBundle pool (`tags: true`): the
     * pool id resolves to it, the bundle's own pool definitions are gone,
     * the clearers know only the consumer's pool, and invalidation works.
     */
    public function testConfiguredFrameworkPoolIsUsedAndInvalidated(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FRAMEWORK_POOL);
        $container = $client->getContainer();

        $pool = $container->get(SecurityTestKernel::FRAMEWORK_POOL);
        self::assertInstanceOf(TagAwareCacheInterface::class, $pool);
        self::assertSame($pool, $container->get(OpenApiDocumentCache::POOL));
        self::assertFalse($container->has(OpenApiDocumentCache::INNER_POOL));
        $clearer = $container->get('cache.global_clearer');
        self::assertInstanceOf(Psr6CacheClearer::class, $clearer);
        self::assertFalse($clearer->hasPool(OpenApiDocumentCache::POOL));
        self::assertTrue($clearer->hasPool(SecurityTestKernel::FRAMEWORK_POOL));
        $clearer->clearPool(SecurityTestKernel::FRAMEWORK_POOL);

        $this->assertStateServed($client, 'v1');
        StateDescriptionDecorator::$state = 'v2';
        $this->assertStateServed($client, 'v1');
        self::assertSame([1, 3], self::builds());

        self::invalidator($client)->invalidate();

        $this->assertStateServed($client, 'v2');
        self::assertSame([2, 6], self::builds());
    }

    public function testConfiguredPoolThatIsNotTagAwareFailsTheBuild(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('The service "%s" set as "dmstr_api_platform_utils.openapi.cache_pool" is not a tag-aware cache pool', SecurityTestKernel::UNTAGGED_POOL));

        self::clientFor(SecurityTestKernel::ENV_UNTAGGED_POOL);
    }

    /**
     * The existing extension point: the service is replaced by a pool that
     * is not tag-aware. Caching works as before, the unused storage of the
     * bundle is no longer registered with the clearers, and an
     * invalidation fails loudly instead of doing nothing.
     */
    public function testReplacedPoolThatIsNotTagAwareCachesButRefusesInvalidation(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_SHARED_A);
        $container = $client->getContainer();
        self::assertInstanceOf(FilesystemAdapter::class, $container->get(OpenApiDocumentCache::POOL));
        self::assertFalse($container->has(OpenApiDocumentCache::INNER_POOL));
        $clearer = $container->get('cache.system_clearer');
        self::assertInstanceOf(Psr6CacheClearer::class, $clearer);
        self::assertFalse($clearer->hasPool(OpenApiDocumentCache::POOL));

        self::documentFor($client, 'member');
        self::documentFor($client, 'member');
        self::assertSame([1, 1], self::builds());

        $this->expectException(CachePoolNotTagAwareException::class);
        $this->expectExceptionMessage('"dmstr_api_platform_utils.openapi.cache_pool"');

        self::invalidator($client)->invalidate();
    }

    /**
     * Web and worker: two container builds (other build id, so other
     * keys) on one tag-aware storage. The invalidation of either renews
     * the documents of the other.
     */
    public function testInvalidationFromAnotherBuildRenewsTheDocuments(): void
    {
        $web = self::clientFor(SecurityTestKernel::ENV_TAGGED_A);
        self::assertInstanceOf(TagAwareCacheInterface::class, $web->getContainer()->get(OpenApiDocumentCache::POOL));
        $this->assertStateServed($web, 'v1');
        self::assertSame([1, 3], self::builds());

        StateDescriptionDecorator::$state = 'v2';
        $worker = self::clientFor(SecurityTestKernel::ENV_TAGGED_B);
        self::assertSame(SecurityTestKernel::TITLE_B, self::documentFor($worker, 'member')['info']['title']);
        self::assertSame([2, 4], self::builds(), 'the other build has its own keys');
        self::invalidator($worker)->invalidate();

        $web = self::clientFor(SecurityTestKernel::ENV_TAGGED_A);
        $this->assertStateServed($web, 'v2');
        self::assertSame([3, 7], self::builds());

        // and the other way round
        StateDescriptionDecorator::$state = 'v3';
        self::invalidator($web)->invalidate();
        $worker = self::clientFor(SecurityTestKernel::ENV_TAGGED_B);
        self::assertSame('v3', self::documentFor($worker, 'member')['info']['description']);
        self::assertSame([4, 8], self::builds());
    }

    /**
     * Every caller of {@see self::CALLERS} gets a document with `$state`.
     */
    private function assertStateServed(KernelBrowser $client, string $state): void
    {
        foreach (self::CALLERS as $caller) {
            self::assertSame($state, self::documentFor($client, $caller)['info']['description'], $caller);
        }
    }

    private static function invalidator(KernelBrowser $client): OpenApiDocumentInvalidatorInterface
    {
        $invalidator = $client->getContainer()->get(OpenApiDocumentInvalidatorInterface::class);
        self::assertInstanceOf(OpenApiDocumentInvalidatorInterface::class, $invalidator);

        return $invalidator;
    }

    private static function exportedDescription(CommandTester $export): string
    {
        self::assertSame(0, $export->execute([]), $export->getDisplay());
        $document = json_decode($export->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document['info']['description'];
    }

    /**
     * @return array{int, int} unfiltered builds, filtered builds
     */
    private static function builds(): array
    {
        return [ForeignPathDecorator::$builds, CountingDocumentFilter::$builds];
    }
}
