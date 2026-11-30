<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\OpenApi\Model\Components;
use ApiPlatform\OpenApi\Model\Header;
use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use PHPUnit\Framework\TestCase;

/**
 * The filter alone, with hand-made grant sets: no token, no request.
 */
final class OpenApiDocumentFilterTest extends TestCase
{
    private const array ALL = [
        '/api/things' => ['GET', 'POST'],
        '/api/things/{id}' => ['GET', 'DELETE'],
        '/api/secrets' => ['GET'],
        '/api/secrets/{id}' => ['GET'],
        '/api/reports' => ['GET'],
        '/api/health' => ['GET'],
        '/api/admin/stats' => ['GET'],
    ];

    public function testDeniedOperationsAndEmptyPathsAreRemoved(): void
    {
        $filtered = $this->filter(OpenApiFilterFixture::document(), self::ALL, deny: ['/api/things' => ['POST'], '/api/secrets' => ['GET'], '/api/secrets/{id}' => ['GET']]);

        self::assertSame(
            ['DELETE /api/things/{id}', 'GET /api/admin/stats', 'GET /api/health', 'GET /api/reports', 'GET /api/things', 'GET /api/things/{id}'],
            OpenApiFilterFixture::operationList($filtered),
        );
    }

    public function testPathUnknownToTheGrantSetIsRemoved(): void
    {
        $allowed = self::ALL;
        unset($allowed['/api/health']);

        $filtered = $this->filter(OpenApiFilterFixture::document(), $allowed);

        self::assertNull($filtered->getPaths()->getPath('/api/health'));
    }

    public function testInputDocumentIsNotChanged(): void
    {
        $document = OpenApiFilterFixture::document();
        $before = OpenApiFilterFixture::json($document);

        $this->filter($document, ['/api/things' => ['GET']]);

        self::assertSame($before, OpenApiFilterFixture::json($document));
    }

    public function testSchemasOfHiddenOperationsArePrunedTransitively(): void
    {
        $filtered = $this->filter(OpenApiFilterFixture::document(), self::ALL, deny: ['/api/secrets' => ['GET'], '/api/secrets/{id}' => ['GET']]);
        $schemas = array_keys($filtered->getComponents()->getSchemas()->getArrayCopy());

        // allOf -> properties.items -> oneOf
        foreach (['Secret.jsonld', 'Secret', 'Secret.Owner', 'Secret.OwnerName'] as $hidden) {
            self::assertNotContains($hidden, $schemas);
        }
        // shared with a visible operation
        self::assertContains('Shared', $schemas);
        self::assertContains('Thing', $schemas);
        self::assertContains('Thing.jsonld', $schemas);
        // reachable from components.responses, transitively
        self::assertContains('Problem', $schemas);
        self::assertContains('ProblemDetail', $schemas);
    }

    public function testSchemasReachableFromOtherComponentTypesStay(): void
    {
        $document = OpenApiFilterFixture::document();
        $schemas = $document->getComponents()->getSchemas();
        foreach (['ViaParameter', 'ViaRequestBody', 'ViaHeader', 'ViaHeaderNested', 'Orphan'] as $name) {
            $schemas[$name] = new \ArrayObject(['type' => 'object']);
        }
        $schemas['ViaHeader'] = new \ArrayObject(['anyOf' => [['$ref' => '#/components/schemas/ViaHeaderNested']]]);
        // used by a hidden operation only, apart from the components
        $paths = $document->getPaths();
        $paths->addPath('/api/secrets', $paths->getPath('/api/secrets')->withGet(
            $paths->getPath('/api/secrets')->getGet()->withParameters([new Parameter('q', 'query', schema: ['$ref' => '#/components/schemas/ViaParameter'])])
        ));

        $ref = static fn (string $name): \ArrayObject => new \ArrayObject(['$ref' => '#/components/schemas/' . $name]);
        $document = $document->withComponents(new Components(
            $schemas,
            $document->getComponents()->getResponses(),
            new \ArrayObject(['q' => new Parameter('q', 'query', schema: ['$ref' => '#/components/schemas/ViaParameter'])]),
            null,
            new \ArrayObject(['upload' => new RequestBody('upload', new \ArrayObject(['application/json' => new MediaType($ref('ViaRequestBody'))]))]),
            new \ArrayObject(['X-Trace' => new Header(schema: ['$ref' => '#/components/schemas/ViaHeader'])]),
            $document->getComponents()->getSecuritySchemes(),
        ));

        $filtered = $this->filter($document, ['/api/health' => ['GET']]);
        $names = array_keys($filtered->getComponents()->getSchemas()->getArrayCopy());

        foreach (['ViaParameter', 'ViaRequestBody', 'ViaHeader', 'ViaHeaderNested', 'Problem', 'ProblemDetail', 'Orphan'] as $kept) {
            self::assertContains($kept, $names);
        }
        foreach (['Thing', 'Thing.jsonld', 'Shared', 'Secret', 'Report'] as $pruned) {
            self::assertNotContains($pruned, $names);
        }
    }

    public function testSecuritySchemesAndGlobalSecurityStayWhenNothingRemains(): void
    {
        $document = OpenApiFilterFixture::document();

        $filtered = $this->filter($document, []);

        self::assertSame([], $filtered->getPaths()->getPaths());
        self::assertSame($document->getSecurity(), $filtered->getSecurity());
        self::assertSame($document->getComponents()->getSecuritySchemes(), $filtered->getComponents()->getSecuritySchemes());
        self::assertSame($document->getComponents()->getResponses(), $filtered->getComponents()->getResponses());
    }

    public function testGlobalTagsAreCutToRemainingOperations(): void
    {
        $filtered = $this->filter(OpenApiFilterFixture::document(), ['/api/things' => ['GET'], '/api/health' => ['GET']]);

        self::assertSame(['Thing', 'Health'], array_map(static fn ($tag): string => $tag->getName(), $filtered->getTags()));
    }

    public function testRemovingAnOperationKeepsTheRestOfThePathItem(): void
    {
        $pathItem = (new PathItem(summary: 'things', get: OpenApiFilterFixture::operation('get', 'T', null)))
            ->withHead(OpenApiFilterFixture::operation('head', 'T', null))
            ->withOptions(OpenApiFilterFixture::operation('options', 'T', null))
            ->withExtensionProperty('x-owner', 'team');
        $paths = new Paths();
        $paths->addPath('/x', $pathItem);
        $document = new OpenApi(new Info('t', '1'), [], $paths);

        $filtered = (new OpenApiDocumentFilter())->filter($document, new GrantSet(
            ['security:a' => true, 'security:b' => false],
            ['/x' => ['GET' => ['security:a'], 'HEAD' => ['security:b'], 'OPTIONS' => ['security:b']]],
        ));
        $result = $filtered->getPaths()->getPath('/x');

        self::assertNotNull($result->getGet());
        self::assertNull($result->getHead());
        self::assertNull($result->getOptions());
        self::assertSame('things', $result->getSummary());
        self::assertSame(['x-owner' => 'team'], $result->getExtensionProperties());
        // the input path item is untouched
        self::assertNotNull($pathItem->getHead());
    }

    public function testWebhooksAreFilteredWhereTheGrantSetMapsThem(): void
    {
        $schemas = new \ArrayObject([
            'Hook' => new \ArrayObject(['type' => 'object']),
            'ForeignHook' => new \ArrayObject(['type' => 'object']),
        ]);
        $document = new OpenApi(
            new Info('t', '1'),
            [],
            new Paths(),
            new Components($schemas),
            [],
            [],
            webhooks: new \ArrayObject([
                'secured' => new PathItem(post: OpenApiFilterFixture::operation('secured', 'T', 'Hook')),
                'foreign' => new PathItem(post: OpenApiFilterFixture::operation('foreign', 'T', 'ForeignHook')),
            ]),
        );
        $document = $document->withExtensionProperty('x-api', 'fixture');

        $filtered = (new OpenApiDocumentFilter())->filter($document, new GrantSet(['security:a' => false], [], ['secured' => ['POST' => ['security:a']]]));

        self::assertSame(['foreign'], array_keys($filtered->getWebhooks()->getArrayCopy()));
        self::assertSame(['ForeignHook'], array_keys($filtered->getComponents()->getSchemas()->getArrayCopy()));
        self::assertSame(['x-api' => 'fixture'], $filtered->getExtensionProperties());
        self::assertSame($document->getOpenapi(), $filtered->getOpenapi());
    }

    /**
     * @param array<string, list<string>> $allowed path => methods the grant set knows
     * @param array<string, list<string>> $deny    path => methods denied among them
     */
    private function filter(OpenApi $document, array $allowed, array $deny = []): OpenApi
    {
        $pathKeys = [];
        foreach ($allowed as $path => $methods) {
            foreach ($methods as $method) {
                $pathKeys[$path][$method] = \in_array($method, $deny[$path] ?? [], true) ? ['deny'] : ['allow'];
            }
        }

        return (new OpenApiDocumentFilter())->filter($document, new GrantSet(['allow' => true, 'deny' => false], $pathKeys));
    }
}
