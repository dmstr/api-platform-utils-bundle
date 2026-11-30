<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\OpenApiFilterFixture;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\SecurityStack;
use PHPUnit\Framework\TestCase;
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
        // JwtSecurityDecorator in za7-core: -10
        self::assertLessThan(-10, SecurityFilteredOpenApiFactory::DECORATION_PRIORITY);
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
