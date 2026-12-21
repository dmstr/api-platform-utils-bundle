<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\CountingDocumentFilter;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\ForeignPathDecorator;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource\Pamphlet;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheClearer\Psr6CacheClearer;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * The OpenAPI document cache with its real pool (a TagAwareAdapter around
 * a pool derived from `cache.system`) across real requests. The KernelBrowser reboots the
 * kernel between requests, so a hit comes from the pool's storage, not
 * from an object in memory.
 *
 * Builds are counted by the fixtures: {@see ForeignPathDecorator} for the
 * unfiltered document, {@see CountingDocumentFilter} for a filtered one.
 */
final class OpenApiDocumentCacheKernelTest extends OpenApiFilterKernelTestCase
{
    protected function setUp(): void
    {
        ForeignPathDecorator::$builds = 0;
        CountingDocumentFilter::$builds = 0;
        (new Filesystem())->remove(SecurityTestKernel::sharedPoolDir());
    }

    public function testSameGrantSetIsServedFromTheCache(): void
    {
        $client = $this->clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);

        $first = self::documentFor($client, 'member');
        self::assertSame([1, 1], self::builds());

        // second request, same caller: no build at all
        self::assertSame($first, self::documentFor($client, 'member'));
        self::assertSame([1, 1], self::builds());

        // another person with the same grant set shares the entry
        self::assertSame($first, self::documentFor($client, 'member2'));
        self::assertSame([1, 1], self::builds());

        // another grant set: new filtered document, same unfiltered one
        $anonymous = self::documentFor($client, self::ANONYMOUS);
        self::assertNotSame($first, $anonymous);
        self::assertSame([1, 2], self::builds());
        self::assertSame($anonymous, self::documentFor($client, self::ANONYMOUS));
        self::assertSame([1, 2], self::builds());
    }

    public function testFilterTagsBypassTheCache(): void
    {
        $client = $this->clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);

        $document = self::documentFor($client, 'member', '?filter_tags[]=' . Pamphlet::TAG);
        // API Platform keeps the tagged operations; the foreign decorator adds its paths after
        self::assertSame(['GET /api/foreign/private', 'GET /api/foreign/status', 'GET /api/pamphlets', 'GET /api/pamphlets/{id}'], self::operationsOf($document));
        self::assertSame([1, 1], self::builds());

        self::documentFor($client, 'member', '?filter_tags[]=' . Pamphlet::TAG);
        self::assertSame([2, 2], self::builds());

        // nothing was written: the first plain request builds both stages
        self::documentFor($client, 'member');
        self::assertSame([3, 3], self::builds());
    }

    /**
     * Two kernel variants that differ in the API title (a changed build)
     * and in an `access_control` rule share one pool storage and
     * namespace; anonymous callers have the same grant set in both. Only
     * the build id in the key keeps their documents apart.
     */
    public function testAnotherBuildDoesNotServeTheOtherBuildsDocument(): void
    {
        $a = self::clientFor(SecurityTestKernel::ENV_SHARED_A);
        self::assertSame(SecurityTestKernel::TITLE, self::documentFor($a, self::ANONYMOUS)['info']['title']);
        self::assertSame([1, 1], self::builds());
        self::assertSame(SecurityTestKernel::TITLE, self::documentFor($a, self::ANONYMOUS)['info']['title']);
        self::assertSame([1, 1], self::builds(), 'the shared storage serves hits');

        $b = self::clientFor(SecurityTestKernel::ENV_SHARED_B);
        $document = self::documentFor($b, self::ANONYMOUS);
        self::assertSame(SecurityTestKernel::TITLE_B, $document['info']['title']);
        self::assertSame([2, 2], self::builds());
    }

    public function testDefaultPoolIsTagAwareAroundTheSystemCache(): void
    {
        $client = $this->clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);
        $container = $client->getContainer();

        $pool = $container->get(OpenApiDocumentCache::POOL);
        self::assertInstanceOf(TagAwareAdapter::class, $pool);
        $inner = $container->get(OpenApiDocumentCache::INNER_POOL);
        self::assertNotInstanceOf(TagAwareCacheInterface::class, $inner);
        self::assertSame($container->get('cache.system')::class, $inner::class);
    }

    public function testInvalidatingTheTagDropsBothStages(): void
    {
        $client = $this->clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);

        $member = self::documentFor($client, 'member');
        self::documentFor($client, self::ANONYMOUS);
        self::assertSame([1, 2], self::builds());

        $pool = $client->getContainer()->get(OpenApiDocumentCache::POOL);
        self::assertInstanceOf(TagAwareCacheInterface::class, $pool);
        self::assertTrue($pool->invalidateTags([OpenApiDocumentCache::TAG]));

        // the next kernel reads the invalidation from the storage
        self::assertSame($member, self::documentFor($client, 'member'));
        self::assertSame([2, 3], self::builds());
        self::documentFor($client, self::ANONYMOUS);
        self::assertSame([2, 4], self::builds());
        self::documentFor($client, 'member');
        self::assertSame([2, 4], self::builds());
    }

    /**
     * The pool clearers (`cache.system_clearer`, also used for the system
     * pools by `cache:pool:clear`, and `cache.global_clearer`) know the
     * pool by its service id and reach the storage behind the tag-aware
     * adapter.
     */
    public function testPoolClearersDropTheEntries(): void
    {
        $client = $this->clientWithEmptyPool(SecurityTestKernel::ENV_FILTER);

        self::documentFor($client, 'member');
        self::documentFor($client, 'member');
        self::assertSame([1, 1], self::builds());

        foreach (['cache.system_clearer', 'cache.global_clearer'] as $round => $clearerId) {
            $clearer = $client->getContainer()->get($clearerId);
            self::assertInstanceOf(Psr6CacheClearer::class, $clearer);
            self::assertTrue($clearer->clearPool(OpenApiDocumentCache::POOL), $clearerId);

            self::documentFor($client, 'member');
            self::assertSame([$round + 2, $round + 2], self::builds(), $clearerId);
        }
    }

    /**
     * A consumer may replace the pool with an adapter that is not
     * tag-aware: entries are written untagged and cached as before.
     */
    public function testReplacedPoolThatIsNotTagAwareStillCaches(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_SHARED_A);
        $pool = $client->getContainer()->get(OpenApiDocumentCache::POOL);
        self::assertInstanceOf(FilesystemAdapter::class, $pool);
        self::assertNotInstanceOf(TagAwareCacheInterface::class, $pool);

        $first = self::documentFor($client, 'member');
        self::assertSame($first, self::documentFor($client, 'member'));
        self::assertSame([1, 1], self::builds());
    }

    /**
     * @return array{int, int} unfiltered builds, filtered builds
     */
    private static function builds(): array
    {
        return [ForeignPathDecorator::$builds, CountingDocumentFilter::$builds];
    }

    private function clientWithEmptyPool(string $environment): KernelBrowser
    {
        $client = self::clientFor($environment);
        $clearer = $client->getContainer()->get('cache.system_clearer');
        self::assertInstanceOf(Psr6CacheClearer::class, $clearer);
        self::assertTrue($clearer->hasPool(OpenApiDocumentCache::POOL));
        $clearer->clearPool(OpenApiDocumentCache::POOL);

        return $client;
    }
}
