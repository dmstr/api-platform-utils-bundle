<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\DocumentedOperation;
use Dmstr\ApiPlatformUtils\Test\OpenApiOperationCollector;
use PHPUnit\Framework\TestCase;

final class OpenApiOperationCollectorTest extends TestCase
{
    public function testCollectsEveryPathAndMethodInDocumentOrder(): void
    {
        $document = [
            'openapi' => '3.1.0',
            'paths' => [
                '/api/things' => [
                    'get' => ['operationId' => 'thing_list'],
                    'post' => ['operationId' => 'thing_create'],
                ],
                '/api/things/{id}' => [
                    'get' => ['operationId' => 'thing_get'],
                    'delete' => [],
                ],
            ],
        ];

        $keys = array_map(
            static fn (DocumentedOperation $operation): string => $operation->key(),
            (new OpenApiOperationCollector())->collect($document),
        );

        self::assertSame([
            'GET /api/things',
            'POST /api/things',
            'GET /api/things/{id}',
            'DELETE /api/things/{id}',
        ], $keys);
    }

    public function testIgnoresPathItemKeysThatAreNoMethods(): void
    {
        $document = ['paths' => ['/api/things/{id}' => [
            'summary' => 'Things',
            'description' => 'Thing item',
            'servers' => [],
            'parameters' => [['name' => 'id', 'in' => 'path']],
            '$ref' => '#/whatever',
            'x-extension' => ['get' => []],
            'head' => [],
        ]]];

        $operations = (new OpenApiOperationCollector())->collect($document);

        self::assertCount(1, $operations);
        self::assertSame('HEAD', $operations[0]->method);
        self::assertSame('/api/things/{id}', $operations[0]->path);
    }

    public function testReadsOperationIdPathParametersAndRequestContentTypes(): void
    {
        $document = [
            'paths' => ['/api/owners/{ownerId}/things/{id}' => [
                'parameters' => [
                    ['name' => 'ownerId', 'in' => 'path', 'required' => true],
                    ['name' => 'page', 'in' => 'query'],
                ],
                'patch' => [
                    'operationId' => 'thing_patch',
                    'parameters' => [
                        ['$ref' => '#/components/parameters/ThingId'],
                        ['name' => 'X-Trace', 'in' => 'header'],
                    ],
                    'requestBody' => ['content' => [
                        'application/merge-patch+json' => ['schema' => []],
                        'application/json' => ['schema' => []],
                    ]],
                ],
            ]],
            'components' => ['parameters' => [
                'ThingId' => ['name' => 'id', 'in' => 'path', 'required' => true],
            ]],
        ];

        $operation = (new OpenApiOperationCollector())->collect($document)[0];

        self::assertSame('PATCH', $operation->method);
        self::assertSame('thing_patch', $operation->operationId);
        self::assertSame(['ownerId', 'id'], $operation->pathParameters);
        self::assertSame(['application/merge-patch+json', 'application/json'], $operation->requestContentTypes);
        self::assertSame('PATCH /api/owners/{ownerId}/things/{id}', $operation->key());
    }

    public function testOperationParameterOverridesPathItemParameterOfTheSameName(): void
    {
        $document = ['paths' => ['/api/things/{id}' => [
            'parameters' => [['name' => 'id', 'in' => 'path']],
            'get' => ['parameters' => [['name' => 'id', 'in' => 'path', 'description' => 'override']]],
        ]]];

        $operation = (new OpenApiOperationCollector())->collect($document)[0];

        self::assertSame(['id'], $operation->pathParameters);
        self::assertNull($operation->operationId);
        self::assertSame([], $operation->requestContentTypes);
    }

    public function testDocumentWithoutPathsIsEmpty(): void
    {
        self::assertSame([], (new OpenApiOperationCollector())->collect(['openapi' => '3.1.0', 'paths' => []]));
    }

    public function testDocumentWithoutPathsKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new OpenApiOperationCollector())->collect(['@context' => '/api/contexts/Entrypoint']);
    }
}
