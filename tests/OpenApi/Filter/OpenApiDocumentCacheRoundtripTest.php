<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:11:49 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Server;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\AbstractAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\PhpFilesAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The OpenAPI model (immutable objects holding \ArrayObject) survives a
 * roundtrip through real pool adapters that write to disk: the document
 * read back by a fresh adapter instance serializes to the same JSON.
 * PhpFilesAdapter is what `cache.system` falls back to without APCu.
 */
final class OpenApiDocumentCacheRoundtripTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/dmstr-openapi-cache-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    /**
     * @return iterable<string, array{0: string, 1?: bool}>
     */
    public static function adapters(): iterable
    {
        yield 'filesystem' => [FilesystemAdapter::class];
        yield 'php files' => [PhpFilesAdapter::class];
        yield 'tag-aware filesystem' => [FilesystemAdapter::class, true];
        yield 'tag-aware php files' => [PhpFilesAdapter::class, true];
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function storageAdapters(): iterable
    {
        yield 'filesystem' => [FilesystemAdapter::class];
        yield 'php files' => [PhpFilesAdapter::class];
    }

    /**
     * Another process (another adapter instance on the same storage) that
     * does not know any key drops both stages through the tag; the tag
     * versions live in the same storage.
     */
    #[DataProvider('storageAdapters')]
    public function testTagInvalidationFromAnotherInstanceDropsBothStages(string $adapterClass): void
    {
        $grantSet = new GrantSet(['security:admin' => true]);
        $this->cache($adapterClass, true)->unfiltered([], static fn (): OpenApi => OpenApiFilterFixture::document());
        $this->cache($adapterClass, true)->filtered([], $grantSet, static fn (): OpenApi => OpenApiFilterFixture::document());
        $this->cache($adapterClass, true)->unfiltered([], static fn (): OpenApi => self::fail('expected a hit from disk'));

        self::assertTrue($this->pool($adapterClass, true)->invalidateTags([OpenApiDocumentCache::TAG]));

        $builds = 0;
        $build = static function () use (&$builds): OpenApi {
            ++$builds;

            return OpenApiFilterFixture::document();
        };
        $this->cache($adapterClass, true)->unfiltered([], $build);
        $this->cache($adapterClass, true)->filtered([], $grantSet, $build);
        self::assertSame(2, $builds);
    }

    #[DataProvider('adapters')]
    public function testUnfilteredDocumentSurvivesTheRoundtrip(string $adapterClass, bool $tagAware = false): void
    {
        $document = self::richDocument();
        $expected = OpenApiFilterFixture::json($document);

        $this->cache($adapterClass, $tagAware)->unfiltered([], static fn (): OpenApi => $document);

        $restored = $this->cache($adapterClass, $tagAware)->unfiltered([], static fn (): OpenApi => self::fail('expected a hit from disk'));

        self::assertNotSame($document, $restored);
        self::assertInstanceOf(\ArrayObject::class, $restored->getComponents()->getSchemas());
        self::assertSame($expected, OpenApiFilterFixture::json($restored));
    }

    #[DataProvider('adapters')]
    public function testFilteredDocumentSurvivesTheRoundtrip(string $adapterClass, bool $tagAware = false): void
    {
        $grantSet = new GrantSet(
            ['security:admin' => false],
            [
                '/api/things' => ['GET' => [], 'POST' => ['security:admin']],
                '/api/things/{id}' => ['GET' => [], 'DELETE' => ['security:admin']],
                '/api/health' => ['GET' => []],
            ],
        );
        $filtered = (new OpenApiDocumentFilter())->filter(self::richDocument(), $grantSet);
        $expected = OpenApiFilterFixture::json($filtered);

        $this->cache($adapterClass, $tagAware)->filtered([], $grantSet, static fn (): OpenApi => $filtered);
        $restored = $this->cache($adapterClass, $tagAware)->filtered([], $grantSet, static fn (): OpenApi => self::fail('expected a hit from disk'));

        self::assertSame($expected, OpenApiFilterFixture::json($restored));
        self::assertSame(['GET /api/health', 'GET /api/things', 'GET /api/things/{id}'], OpenApiFilterFixture::operationList($restored));
    }

    /**
     * The fixture document plus parts the fixture leaves out: servers,
     * parameters, request bodies, webhooks, extension properties.
     */
    private static function richDocument(): OpenApi
    {
        $document = OpenApiFilterFixture::document();
        $paths = $document->getPaths();

        $thing = $paths->getPath('/api/things/{id}');
        self::assertInstanceOf(PathItem::class, $thing);
        $get = $thing->getGet()
            ?->withParameters([new Parameter('id', 'path', 'Thing identifier', true, schema: ['type' => 'string', 'format' => 'uuid'])])
            ->withExtensionProperty('x-custom', ['nested' => new \ArrayObject(['a' => 1])]);
        $paths->addPath('/api/things/{id}', $thing->withGet($get));

        $things = $paths->getPath('/api/things');
        self::assertInstanceOf(PathItem::class, $things);
        $post = $things->getPost()?->withRequestBody(new RequestBody('Thing', new \ArrayObject([
            'application/ld+json' => new MediaType(new \ArrayObject(['$ref' => '#/components/schemas/Thing.jsonld'])),
        ]), true));
        $paths->addPath('/api/things', $things->withPost($post));

        return (new OpenApi(
            $document->getInfo(),
            [new Server('/'), new Server('https://api.example.test', 'production')],
            $paths,
            $document->getComponents(),
            $document->getSecurity(),
            $document->getTags(),
            null,
            null,
            new \ArrayObject(['thingCreated' => new PathItem(post: OpenApiFilterFixture::operation('thing_created', 'Thing', 'Thing.jsonld'))]),
        ))
            ->withExtensionProperty('x-build', 'fixture');
    }

    /**
     * A new adapter instance per call, so a hit comes from disk and not
     * from an in-memory copy of the previous instance.
     *
     * @param class-string<AbstractAdapter> $adapterClass
     */
    private function cache(string $adapterClass, bool $tagAware = false): OpenApiDocumentCache
    {
        return new OpenApiDocumentCache($this->pool($adapterClass, $tagAware), 'build-a', 3600);
    }

    /**
     * @param class-string<AbstractAdapter> $adapterClass
     */
    private function pool(string $adapterClass, bool $tagAware): AbstractAdapter|TagAwareAdapter
    {
        $adapter = PhpFilesAdapter::class === $adapterClass
            ? new PhpFilesAdapter('openapi', 0, $this->directory, true)
            : new FilesystemAdapter('openapi', 0, $this->directory);

        // like the bundle's default pool: tag versions in the same storage
        return $tagAware ? new TagAwareAdapter($adapter) : $adapter;
    }
}
