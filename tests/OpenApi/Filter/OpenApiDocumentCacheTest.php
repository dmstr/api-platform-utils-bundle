<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:11:49 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class OpenApiDocumentCacheTest extends TestCase
{
    private ArrayAdapter $pool;
    private int $builds = 0;

    protected function setUp(): void
    {
        $this->pool = new ArrayAdapter();
        $this->builds = 0;
    }

    public function testUnfilteredDocumentIsBuiltOncePerContext(): void
    {
        $cache = $this->cache();

        $first = $cache->unfiltered(['base_url' => '/'], $this->build(...));
        $second = $cache->unfiltered(['base_url' => '/'], $this->build(...));

        self::assertSame(1, $this->builds);
        self::assertSame(OpenApiFilterFixture::json($first), OpenApiFilterFixture::json($second));
        self::assertCount(1, $this->pool->getValues());
    }

    public function testFilteredDocumentIsBuiltOncePerGrantSet(): void
    {
        $cache = $this->cache();
        $grantSet = new GrantSet(['security:a' => true]);

        $cache->filtered([], $grantSet, $this->build(...));
        // same decisions, another instance (another caller)
        $cache->filtered([], new GrantSet(['security:a' => true]), $this->build(...));

        self::assertSame(1, $this->builds);
        self::assertCount(1, $this->pool->getValues());

        $cache->filtered([], new GrantSet(['security:a' => false]), $this->build(...));

        self::assertSame(2, $this->builds);
        self::assertCount(2, $this->pool->getValues());
    }

    public function testFilteredAndUnfilteredEntriesAreSeparate(): void
    {
        $cache = $this->cache();

        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(2, $this->builds);
        self::assertCount(2, $this->pool->getValues());
    }

    public function testFilterTagsBypassTheCache(): void
    {
        $cache = $this->cache();
        $context = ['base_url' => '/', 'filter_tags' => ['Thing']];

        $cache->unfiltered($context, $this->build(...));
        $cache->unfiltered($context, $this->build(...));
        $cache->filtered($context, new GrantSet(), $this->build(...));

        self::assertSame(3, $this->builds);
        self::assertSame([], $this->pool->getValues());
    }

    public function testEmptyFilterTagsAreCached(): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['filter_tags' => []], $this->build(...));
        $cache->unfiltered(['filter_tags' => []], $this->build(...));

        self::assertSame(1, $this->builds);
    }

    /**
     * @return iterable<string, array{0: mixed}>
     */
    public static function arbitrarySpecVersions(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'unknown' => ['9.9.9'];
        yield 'current' => ['3.1.0'];
        yield 'garbage' => ['<script>'];
        yield 'array' => [['3.0.0']];
        yield 'int' => [3];
    }

    #[DataProvider('arbitrarySpecVersions')]
    public function testArbitrarySpecVersionsShareTheDefaultKey(mixed $specVersion): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['spec_version' => '3.1.0'], $this->build(...));
        $cache->unfiltered(null === $specVersion ? [] : ['spec_version' => $specVersion], $this->build(...));

        self::assertSame(1, $this->builds);
        self::assertCount(1, $this->pool->getValues());
    }

    public function testSpecVersion300HasItsOwnKey(): void
    {
        $cache = $this->cache();

        $cache->unfiltered([], $this->build(...));
        $cache->unfiltered(['spec_version' => '3.0.0'], $this->build(...));
        $cache->unfiltered(['spec_version' => '3.0.0'], $this->build(...));

        self::assertSame(2, $this->builds);
        self::assertCount(2, $this->pool->getValues());
    }

    public function testEmptyAndSlashBaseUrlShareOneKey(): void
    {
        $cache = $this->cache();

        // DocumentationAction passes getBaseUrl(), SwaggerUiProvider getBaseUrl() ?: '/'
        $cache->unfiltered(['base_url' => ''], $this->build(...));
        $cache->unfiltered(['base_url' => '/'], $this->build(...));
        $cache->unfiltered([], $this->build(...));

        self::assertSame(1, $this->builds);
    }

    public function testDifferentBaseUrlHasItsOwnKey(): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['base_url' => '/'], $this->build(...));
        $cache->unfiltered(['base_url' => '/index.php'], $this->build(...));

        self::assertSame(2, $this->builds);
    }

    public function testOtherContextKeysDoNotEnterTheKey(): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['api_gateway' => true], $this->build(...));
        $cache->unfiltered(['anything' => 'else'], $this->build(...));

        self::assertSame(1, $this->builds);
    }

    public function testLifetimeZeroDisablesTheCache(): void
    {
        $cache = $this->cache(lifetime: 0);

        self::assertFalse($cache->isEnabled());
        $cache->unfiltered([], $this->build(...));
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(4, $this->builds);
        self::assertSame([], $this->pool->getValues());
    }

    public function testLifetimeIsPassedToTheEntries(): void
    {
        $item = $this->createMock(ItemInterface::class);
        $item->expects(self::once())->method('expiresAfter')->with(120)->willReturnSelf();
        $pool = $this->createMock(CacheInterface::class);
        $pool->expects(self::once())->method('get')->willReturnCallback(
            static fn (string $key, callable $callback): mixed => $callback($item),
        );

        (new OpenApiDocumentCache($pool, 'build-a', 120))->unfiltered([], $this->build(...));

        self::assertSame(1, $this->builds);
    }

    public function testEntriesOfBothStagesAreTaggedOnATagAwarePool(): void
    {
        $pool = new TagAwareAdapter(new ArrayAdapter());
        $cache = new OpenApiDocumentCache($pool, 'build-a', 3600);

        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => true]), $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => false]), $this->build(...));
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => true]), $this->build(...));
        self::assertSame(3, $this->builds);

        // the tag is the only handle: it drops every entry of both stages
        self::assertTrue($pool->invalidateTags([OpenApiDocumentCache::TAG]));

        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => true]), $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => false]), $this->build(...));
        self::assertSame(6, $this->builds);

        // rebuilt entries are cached (and tagged) again
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(['security:a' => true]), $this->build(...));
        self::assertSame(6, $this->builds);
        $pool->invalidateTags([OpenApiDocumentCache::TAG]);
        $cache->unfiltered([], $this->build(...));
        self::assertSame(7, $this->builds);
    }

    public function testOtherTagsLeaveTheEntriesAlone(): void
    {
        $pool = new TagAwareAdapter(new ArrayAdapter());
        $cache = new OpenApiDocumentCache($pool, 'build-a', 3600);

        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));
        $pool->invalidateTags(['something_else']);
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(2, $this->builds);
    }

    public function testEntriesAreTaggedOnATagAwarePool(): void
    {
        $item = $this->createMock(ItemInterface::class);
        $item->method('expiresAfter')->willReturnSelf();
        $item->expects(self::exactly(2))->method('tag')->with(OpenApiDocumentCache::TAG)->willReturnSelf();
        $pool = $this->createMock(TagAwareCacheInterface::class);
        $pool->expects(self::exactly(2))->method('get')->willReturnCallback(
            static fn (string $key, callable $callback): mixed => $callback($item),
        );

        $cache = new OpenApiDocumentCache($pool, 'build-a', 120);
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(2, $this->builds);
    }

    public function testEntriesStayUntaggedOnAPoolThatIsNotTagAware(): void
    {
        $item = $this->createMock(ItemInterface::class);
        $item->method('expiresAfter')->willReturnSelf();
        $item->expects(self::never())->method('tag');
        $pool = $this->createMock(CacheInterface::class);
        $pool->expects(self::exactly(2))->method('get')->willReturnCallback(
            static fn (string $key, callable $callback): mixed => $callback($item),
        );

        $cache = new OpenApiDocumentCache($pool, 'build-a', 120);
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(2, $this->builds);
    }

    public function testPlainAdapterWithoutTagSupportStillCaches(): void
    {
        // ArrayAdapter items refuse tags (LogicException): nothing is tagged
        $cache = $this->cache();

        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));
        $cache->unfiltered([], $this->build(...));
        $cache->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(2, $this->builds);
        self::assertCount(2, $this->pool->getValues());
    }

    public function testDifferentBuildIdMissesOldEntries(): void
    {
        $this->cache(buildId: 'build-a')->unfiltered([], $this->build(...));
        $this->cache(buildId: 'build-a')->filtered([], new GrantSet(), $this->build(...));
        self::assertSame(2, $this->builds);

        $this->cache(buildId: 'build-b')->unfiltered([], $this->build(...));
        $this->cache(buildId: 'build-b')->filtered([], new GrantSet(), $this->build(...));

        self::assertSame(4, $this->builds);
        self::assertCount(4, $this->pool->getValues());

        // the old build still hits its own entries
        $this->cache(buildId: 'build-a')->unfiltered([], $this->build(...));
        self::assertSame(4, $this->builds);
    }

    public function testNonStringBaseUrlBypassesTheCache(): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['base_url' => ['/']], $this->build(...));

        self::assertSame(1, $this->builds);
        self::assertSame([], $this->pool->getValues());
    }

    public function testKeysAreValidCacheKeys(): void
    {
        $cache = $this->cache();

        $cache->unfiltered(['base_url' => '/{weird}(key)@:\\'], $this->build(...));
        $cache->filtered(['base_url' => '/{weird}(key)@:\\'], new GrantSet(['k' => true]), $this->build(...));

        foreach (array_keys($this->pool->getValues()) as $key) {
            self::assertMatchesRegularExpression('/^openapi_(un)?filtered\.[0-9a-f]{64}$/', (string) $key);
        }
    }

    private function cache(string $buildId = 'build-a', int $lifetime = 3600): OpenApiDocumentCache
    {
        return new OpenApiDocumentCache($this->pool, $buildId, $lifetime);
    }

    private function build(): OpenApi
    {
        ++$this->builds;

        return OpenApiFilterFixture::document();
    }
}
