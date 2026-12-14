<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\OpenApiFilterFixture;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\SecurityStack;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class SecurityFilteredOpenApiFactoryTest extends TestCase
{
    public function testWithoutMainRequestTheDocumentIsReturnedUnfiltered(): void
    {
        $document = OpenApiFilterFixture::document();

        $result = $this->factory($document, new RequestStack(), (new SecurityStack())->anonymous())();

        self::assertSame($document, $result);
    }

    public function testWithMainRequestTheDocumentIsFiltered(): void
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('https://api.example.test/api/docs.jsonopenapi'));

        // no request in the context, as with Swagger UI's provider
        $result = $this->factory(OpenApiFilterFixture::document(), $requestStack, (new SecurityStack())->anonymous())([]);

        self::assertSame(['GET /api/health', 'GET /api/things'], OpenApiFilterFixture::operationList($result));
    }

    public function testContextIsPassedToTheInnerFactory(): void
    {
        $inner = $this->createMock(OpenApiFactoryInterface::class);
        $inner->expects(self::once())->method('__invoke')->with(['base_url' => '/x'])->willReturn(OpenApiFilterFixture::document());

        $factory = new SecurityFilteredOpenApiFactory(
            $inner,
            OpenApiFilterFixture::resolver((new SecurityStack())->anonymous()),
            new OpenApiDocumentFilter(),
            new RequestStack(),
        );

        $factory(['base_url' => '/x']);
    }

    public function testDecorationPriorityIsBelowTheOtherDecorators(): void
    {
        self::assertSame(-1000, SecurityFilteredOpenApiFactory::DECORATION_PRIORITY);
        // JwtSecurityDecorator as an application usually registers it: -10
        self::assertLessThan(-10, SecurityFilteredOpenApiFactory::DECORATION_PRIORITY);
    }

    public function testWithCacheOneBuildPerGrantSet(): void
    {
        $stack = new SecurityStack();
        $pool = new ArrayAdapter();
        [$factory, $inner, $filter] = $this->cachedFactory($pool, $stack, $this->mainRequestStack());

        $stack->login('alice', ['ROLE_USER']);
        $alice = OpenApiFilterFixture::operationList($factory([]));
        self::assertSame(1, $inner->builds);
        self::assertSame(1, $filter->builds);

        // the same call again: no build at all
        $factory([]);
        self::assertSame(1, $inner->builds);
        self::assertSame(1, $filter->builds);

        // another person with the same decisions shares the entry
        $stack->login('bob', ['ROLE_USER']);
        $bob = OpenApiFilterFixture::operationList($factory([]));
        self::assertSame($alice, $bob);
        self::assertSame(1, $inner->builds);
        self::assertSame(1, $filter->builds);
        self::assertCount(2, $pool->getValues(), 'one unfiltered and one filtered entry');

        // a different grant set builds once more, from the cached unfiltered document
        $stack->login('carol', ['ROLE_ADMIN']);
        $admin = OpenApiFilterFixture::operationList($factory([]));
        $factory([]);
        self::assertNotSame($alice, $admin);
        self::assertContains('POST /api/things', $admin);
        self::assertSame(1, $inner->builds);
        self::assertSame(2, $filter->builds);
        self::assertCount(3, $pool->getValues());
    }

    public function testWithCacheTheKeyDoesNotNameThePerson(): void
    {
        $stack = new SecurityStack();
        $pool = new ArrayAdapter();
        [$factory] = $this->cachedFactory($pool, $stack, $this->mainRequestStack());

        $stack->login('alice-unique-name', ['ROLE_USER']);
        $factory([]);

        foreach (array_keys($pool->getValues()) as $key) {
            self::assertStringNotContainsString('alice', (string) $key);
        }
    }

    public function testWithCacheFilterTagsCreateNoEntry(): void
    {
        $stack = (new SecurityStack())->anonymous();
        $pool = new ArrayAdapter();
        [$factory, $inner, $filter] = $this->cachedFactory($pool, $stack, $this->mainRequestStack());

        $factory(['filter_tags' => ['Thing']]);
        $factory(['filter_tags' => ['Thing']]);

        self::assertSame(2, $inner->builds);
        self::assertSame(2, $filter->builds);
        self::assertSame([], $pool->getValues());
    }

    public function testWithCacheTheConsolePathSharesOnlyTheUnfilteredEntry(): void
    {
        $stack = (new SecurityStack())->anonymous();
        $pool = new ArrayAdapter();
        $requestStack = new RequestStack();
        [$factory, $inner, $filter] = $this->cachedFactory($pool, $stack, $requestStack);

        // console: unfiltered, cached as the user-independent document
        $console = $factory([]);
        self::assertSame(OpenApiFilterFixture::json(OpenApiFilterFixture::document()), OpenApiFilterFixture::json($console));
        self::assertSame(0, $filter->builds);
        self::assertCount(1, $pool->getValues());

        // a request reuses the unfiltered entry and filters it
        $requestStack->push(Request::create('https://api.example.test/api/docs.jsonopenapi'));
        self::assertSame(['GET /api/health', 'GET /api/things'], OpenApiFilterFixture::operationList($factory([])));
        self::assertSame(1, $inner->builds);
        self::assertSame(1, $filter->builds);
        self::assertCount(2, $pool->getValues());

        // the console still gets the full document, not the filtered one
        $requestStack->pop();
        self::assertSame(OpenApiFilterFixture::json(OpenApiFilterFixture::document()), OpenApiFilterFixture::json($factory([])));
        self::assertSame(1, $inner->builds);
    }

    public function testWithCacheLifetimeZeroBuildsEveryTime(): void
    {
        $stack = (new SecurityStack())->anonymous();
        $pool = new ArrayAdapter();
        [$factory, $inner, $filter] = $this->cachedFactory($pool, $stack, $this->mainRequestStack(), 0);

        $factory([]);
        $factory([]);

        self::assertSame(2, $inner->builds);
        self::assertSame(2, $filter->builds);
        self::assertSame([], $pool->getValues());
    }

    private function mainRequestStack(): RequestStack
    {
        $requestStack = new RequestStack();
        $requestStack->push(Request::create('https://api.example.test/api/docs.jsonopenapi'));

        return $requestStack;
    }

    /**
     * @return array{0: SecurityFilteredOpenApiFactory, 1: object{builds: int}, 2: object{builds: int}}
     */
    private function cachedFactory(ArrayAdapter $pool, SecurityStack $stack, RequestStack $requestStack, int $lifetime = 3600): array
    {
        $inner = new class implements OpenApiFactoryInterface {
            public int $builds = 0;

            public function __invoke(array $context = []): OpenApi
            {
                ++$this->builds;

                return OpenApiFilterFixture::document();
            }
        };
        $filter = new class extends OpenApiDocumentFilter {
            public int $builds = 0;

            public function filter(OpenApi $document, GrantSet $grantSet): OpenApi
            {
                ++$this->builds;

                return parent::filter($document, $grantSet);
            }
        };

        $factory = new SecurityFilteredOpenApiFactory(
            $inner,
            OpenApiFilterFixture::resolver($stack),
            $filter,
            $requestStack,
            new OpenApiDocumentCache($pool, 'build-a', $lifetime),
        );

        return [$factory, $inner, $filter];
    }

    private function factory(OpenApi $document, RequestStack $requestStack, SecurityStack $stack): SecurityFilteredOpenApiFactory
    {
        $inner = $this->createStub(OpenApiFactoryInterface::class);
        $inner->method('__invoke')->willReturn($document);

        return new SecurityFilteredOpenApiFactory(
            $inner,
            OpenApiFilterFixture::resolver($stack),
            new OpenApiDocumentFilter(),
            $requestStack,
        );
    }
}

// - revised 2026-11-30 (cache per grant set)
