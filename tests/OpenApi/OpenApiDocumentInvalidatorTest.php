<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi;

use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class OpenApiDocumentInvalidatorTest extends TestCase
{
    private ArrayAdapter $storage;
    private string $state = 'v1';
    private int $builds = 0;

    protected function setUp(): void
    {
        $this->storage = new ArrayAdapter();
        $this->state = 'v1';
        $this->builds = 0;
    }

    public function testWithoutPoolNothingHappens(): void
    {
        (new OpenApiDocumentInvalidator())->invalidate();

        $this->addToAssertionCount(1);
    }

    /**
     * Both stages, every base_url/spec_version and grant set, and the
     * entries of another build id on the same storage (another process
     * with its own adapter instance).
     */
    public function testInvalidationRenewsEveryEntryOfEveryBuild(): void
    {
        $web = new OpenApiDocumentCache($this->pool(), 'build-web');
        $worker = new OpenApiDocumentCache($this->pool(), 'build-worker');
        $contexts = [['base_url' => '/'], ['base_url' => '/index.php'], ['base_url' => '/', 'spec_version' => '3.0.0']];
        $grantSets = [new GrantSet(['a' => true]), new GrantSet(['a' => false])];

        $read = function (OpenApiDocumentCache $cache) use ($contexts, $grantSets): array {
            $states = [];
            foreach ($contexts as $context) {
                $states[] = $cache->unfiltered($context, $this->build(...))->getInfo()->getDescription();
                foreach ($grantSets as $grantSet) {
                    $states[] = $cache->filtered($context, $grantSet, $this->build(...))->getInfo()->getDescription();
                }
            }

            return array_values(array_unique($states));
        };

        self::assertSame(['v1'], $read($web));
        self::assertSame(['v1'], $read($worker));
        self::assertSame(18, $this->builds);

        $this->state = 'v2';
        self::assertSame(['v1'], $read($web));
        self::assertSame(18, $this->builds);

        // the worker's own invalidator, not the web process's
        (new OpenApiDocumentInvalidator($this->pool()))->invalidate();

        self::assertSame(['v2'], $read($web));
        self::assertSame(['v2'], $read($worker));
        self::assertSame(36, $this->builds);
    }

    public function testBypassingContextsStayUncached(): void
    {
        $cache = new OpenApiDocumentCache($this->pool(), 'build');
        $invalidator = new OpenApiDocumentInvalidator($this->pool());

        foreach ([['filter_tags' => ['Thing']], ['base_url' => ['/']]] as $context) {
            $this->builds = 0;
            $cache->unfiltered($context, $this->build(...));
            $invalidator->invalidate();
            $cache->unfiltered($context, $this->build(...));
            $cache->filtered($context, new GrantSet([]), $this->build(...));

            self::assertSame(3, $this->builds);
        }
        self::assertSame([], preg_grep('/^openapi_/', array_keys($this->storage->getValues())), 'no document entry was written');
    }

    public function testPoolThatIsNotTagAwareIsRefused(): void
    {
        try {
            (new OpenApiDocumentInvalidator(new ArrayAdapter()))->invalidate();
            self::fail('No CachePoolNotTagAwareException was thrown.');
        } catch (CachePoolNotTagAwareException $e) {
            $message = $e->getMessage();
        }

        self::assertStringContainsString(\sprintf('the cache pool "%s" (%s) is not tag-aware', OpenApiDocumentCache::POOL, ArrayAdapter::class), $message);
        // right for a replaced service and for a configured pool alike
        self::assertStringContainsString('Use a tag-aware pool (e.g. a FrameworkBundle cache pool with "tags: true") and set its service id as "dmstr_api_platform_utils.openapi.cache_pool".', $message);
        self::assertStringNotContainsString('instead of replacing', $message);
    }

    public function testFailedInvalidationIsReported(): void
    {
        $pool = $this->createMock(TagAwareCacheInterface::class);
        $pool->expects(self::once())->method('invalidateTags')->with([OpenApiDocumentCache::TAG])->willReturn(false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('could not be invalidated');

        (new OpenApiDocumentInvalidator($pool))->invalidate();
    }

    /**
     * A new adapter on the shared storage, like the pool of another process.
     */
    private function pool(): TagAwareAdapter
    {
        return new TagAwareAdapter($this->storage, null, 0.0);
    }

    private function build(): OpenApi
    {
        ++$this->builds;

        return new OpenApi(new Info('Test', '1.0.0', $this->state), [], new Paths());
    }
}
