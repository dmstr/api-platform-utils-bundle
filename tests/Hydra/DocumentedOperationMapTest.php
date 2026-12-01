<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:34 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Hydra;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Operations;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use ApiPlatform\Metadata\Resource\ResourceNameCollection;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperation;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperationMap;
use PHPUnit\Framework\TestCase;

/**
 * Pins the positional mapping from `hydra:supportedOperation` entries to
 * the metadata operations API Platform documented them from.
 */
final class DocumentedOperationMapTest extends TestCase
{
    private const RESOURCE_CLASS = 'App\\Entity\\Gadget';

    /**
     * @param list<ApiResource> $resources
     */
    private function map(array $resources): DocumentedOperationMap
    {
        $byClass = [];
        foreach ($resources as $resource) {
            $byClass[(string) $resource->getClass()][] = $resource;
        }

        $names = $this->createStub(ResourceNameCollectionFactoryInterface::class);
        $names->method('create')->willReturn(new ResourceNameCollection(array_keys($byClass)));

        $metadata = $this->createStub(ResourceMetadataCollectionFactoryInterface::class);
        $metadata->method('create')->willReturnCallback(
            static fn (string $class): ResourceMetadataCollection => new ResourceMetadataCollection($class, $byClass[$class] ?? [])
        );

        return new DocumentedOperationMap($names, $metadata);
    }

    /**
     * @param array<string, HttpOperation> $operations
     */
    private static function resource(string $shortName, array $operations, string $class = self::RESOURCE_CLASS, ?bool $hideHydraOperation = null): ApiResource
    {
        return (new ApiResource(shortName: $shortName, class: $class, hideHydraOperation: $hideHydraOperation))
            ->withOperations(new Operations($operations));
    }

    /**
     * @param list<string> $methods
     *
     * @return list<array<string, string>>
     */
    private static function entries(array $methods): array
    {
        return array_map(static fn (string $method): array => ['hydra:method' => $method], $methods);
    }

    /**
     * @param array<int|string, ?DocumentedOperation> $matches
     *
     * @return array<int|string, ?string> URI template per entry key, null when unmatched
     */
    private static function templates(array $matches): array
    {
        return array_map(static fn (?DocumentedOperation $m): ?string => $m?->operation->getUriTemplate(), $matches);
    }

    /**
     * @return list<ApiResource>
     */
    private static function gadget(): array
    {
        return [self::resource('Gadget', [
            'get' => new Get(uriTemplate: '/gadgets/{id}', class: self::RESOURCE_CLASS),
            'list' => new GetCollection(uriTemplate: '/gadgets', class: self::RESOURCE_CLASS),
            'patch' => new Patch(uriTemplate: '/gadgets/{id}', class: self::RESOURCE_CLASS),
            'post' => new Post(uriTemplate: '/gadgets', class: self::RESOURCE_CLASS),
            'delete' => new Delete(uriTemplate: '/gadgets/{id}', class: self::RESOURCE_CLASS),
        ])];
    }

    /**
     * @param list<array<string, mixed>> $entryPointProperties
     * @param array<string, mixed>|null  $entrypointOperation
     *
     * @return array<string, mixed>
     */
    private static function entrypoint(array $entryPointProperties, ?array $entrypointOperation = ['@type' => 'hydra:Operation', 'hydra:method' => 'GET']): array
    {
        $class = ['hydra:title' => 'Entrypoint', 'hydra:supportedProperty' => $entryPointProperties];
        if (null !== $entrypointOperation) {
            $class['hydra:supportedOperation'] = $entrypointOperation;
        }

        return $class;
    }

    /**
     * @param list<string> $methods
     *
     * @return array<string, mixed>
     */
    private static function entrypointProperty(string $name, array $methods): array
    {
        return ['hydra:property' => ['@id' => '#Entrypoint/'.$name, 'hydra:supportedOperation' => self::entries($methods)]];
    }

    public function testClassAndEntrypointEntriesResolveInOrder(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET', 'PATCH', 'DELETE'])],
            self::entrypoint([self::entrypointProperty('gadget', ['GET', 'POST'])]),
        ]]);

        $class = $matches->forClass(0);
        self::assertSame([0 => '/gadgets/{id}', 1 => '/gadgets/{id}', 2 => '/gadgets/{id}'], self::templates($class));
        self::assertSame(['GET', 'PATCH', 'DELETE'], array_map(static fn (DocumentedOperation $m): string => (string) $m->operation->getMethod(), $class));
        self::assertSame('Gadget', $class[0]?->resource->getShortName());

        $property = $matches->forProperty(1, 0);
        self::assertInstanceOf(GetCollection::class, $property[0]?->operation);
        self::assertInstanceOf(Post::class, $property[1]?->operation);
        self::assertSame($property[1], $matches->propertyOperation(1, 0, 1));
        self::assertSame($class[2], $matches->classOperation(0, 2));
    }

    public function testEntrypointOwnOperationObjectIsNotMapped(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            self::entrypoint([self::entrypointProperty('gadget', ['GET'])]),
        ]]);

        self::assertSame([], $matches->forClass(0));
        self::assertNull($matches->classOperation(0, 'hydra:method'));
        self::assertInstanceOf(GetCollection::class, $matches->propertyOperation(0, 0, 0)?->operation);
    }

    public function testTwoClassesWithTheSameShortNameBelongToTheirOwnApiResource(): void
    {
        $resources = [
            self::resource('Sprocket', [
                'get' => new Get(uriTemplate: '/v1/sprockets/{id}', class: self::RESOURCE_CLASS),
                'list' => new GetCollection(uriTemplate: '/v1/sprockets', class: self::RESOURCE_CLASS),
            ]),
            self::resource('Sprocket', [
                'get' => new Get(uriTemplate: '/v2/sprockets/{id}', class: 'App\\Entity\\Other'),
                'list' => new GetCollection(uriTemplate: '/v2/sprockets', class: 'App\\Entity\\Other'),
            ], class: 'App\\Entity\\Other'),
        ];

        $matches = $this->map($resources)->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Sprocket', 'hydra:supportedOperation' => self::entries(['GET'])],
            ['hydra:title' => 'Sprocket', 'hydra:supportedOperation' => self::entries(['GET'])],
            self::entrypoint([
                self::entrypointProperty('sprocket', ['GET']),
                self::entrypointProperty('sprocket', ['GET']),
            ]),
        ]]);

        self::assertSame([0 => '/v1/sprockets/{id}'], self::templates($matches->forClass(0)));
        self::assertSame([0 => '/v2/sprockets/{id}'], self::templates($matches->forClass(1)));
        self::assertSame([0 => '/v1/sprockets'], self::templates($matches->forProperty(2, 0)));
        self::assertSame([0 => '/v2/sprockets'], self::templates($matches->forProperty(2, 1)));
    }

    public function testMethodMismatchAtOnePositionIsUnmatchedAndDoesNotShiftTheRest(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET', 'PUT', 'DELETE'])],
        ]]);

        $class = $matches->forClass(0);
        self::assertSame(3, \count($class));
        self::assertInstanceOf(Get::class, $class[0]?->operation);
        self::assertNull($class[1]);
        self::assertInstanceOf(Delete::class, $class[2]?->operation);
    }

    public function testEntryWithoutMethodIsUnmatched(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => [['@type' => 'hydra:Operation']]],
        ]]);

        self::assertSame([0 => null], $matches->forClass(0));
    }

    public function testSurplusEntriesAreUnmatchedAndFewerEntriesAreHarmless(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET', 'PATCH', 'DELETE', 'DELETE'])],
            self::entrypoint([self::entrypointProperty('gadget', ['GET'])]),
        ]]);

        $class = $matches->forClass(0);
        self::assertNotNull($class[2]);
        self::assertNull($class[3]);
        // One of two Entrypoint operations documented: the first still matches.
        self::assertSame([0 => '/gadgets'], self::templates($matches->forProperty(1, 0)));
    }

    public function testEntriesReorderedByAConsumerAreNotMatchedToAnotherOperation(): void
    {
        // A consumer that removed or reordered entries before resolving
        // breaks the positions: the map refuses rather than guesses.
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['DELETE', 'GET', 'PATCH'])],
            self::entrypoint([self::entrypointProperty('gadget', ['POST', 'GET'])]),
        ]]);

        self::assertSame([0 => null, 1 => null, 2 => null], $matches->forClass(0));
        self::assertSame([0 => null, 1 => null], $matches->forProperty(1, 0));
    }

    public function testEntryKeysOfTheDocumentAreKeptAndNonArrayEntriesTakeNoPosition(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            3 => ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => ['noise', ['hydra:method' => 'GET'], ['hydra:method' => 'PATCH']]],
        ]]);

        $class = $matches->forClass(3);
        self::assertSame([1, 2], array_keys($class));
        self::assertInstanceOf(Get::class, $class[1]?->operation);
        self::assertInstanceOf(Patch::class, $class[2]?->operation);
    }

    public function testHiddenOperationsAndHiddenResourcesTakeNoPosition(): void
    {
        $resources = [
            self::resource('Gadget', [
                'get' => new Get(uriTemplate: '/internal/gadgets/{id}', class: self::RESOURCE_CLASS),
            ], hideHydraOperation: true),
            self::resource('Gadget', [
                'get' => new Get(uriTemplate: '/gadgets/{id}', class: self::RESOURCE_CLASS),
                'hidden' => new Get(uriTemplate: '/hidden-gadgets/{id}', class: self::RESOURCE_CLASS, hideHydraOperation: true),
                'preview' => new Get(uriTemplate: '/gadget-previews/{id}', class: self::RESOURCE_CLASS),
                'hiddenList' => new GetCollection(uriTemplate: '/hidden-gadgets', class: self::RESOURCE_CLASS, hideHydraOperation: true),
                'list' => new GetCollection(uriTemplate: '/gadgets', class: self::RESOURCE_CLASS),
            ]),
        ];

        $matches = $this->map($resources)->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET', 'GET'])],
            self::entrypoint([self::entrypointProperty('gadget', ['GET'])]),
        ]]);

        self::assertSame([0 => '/gadgets/{id}', 1 => '/gadget-previews/{id}'], self::templates($matches->forClass(0)));
        self::assertSame([0 => '/gadgets'], self::templates($matches->forProperty(1, 0)));
    }

    public function testUnknownKeysAndPropertiesOutsideTheEntrypointAreUnmatched(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            [
                'hydra:title' => 'Unknown',
                'hydra:supportedOperation' => self::entries(['GET']),
                'hydra:supportedProperty' => [
                    ['hydra:property' => ['@id' => '#Entrypoint/gadget', 'hydra:supportedOperation' => self::entries(['GET'])]],
                ],
            ],
            self::entrypoint([self::entrypointProperty('unknown', ['GET']), self::entrypointProperty('gadget', ['GET'])]),
        ]]);

        self::assertSame([0 => null], $matches->forClass(0));
        // Same @id as the real Entrypoint property, but on another class:
        // neither matched nor counted as an occurrence.
        self::assertSame([0 => null], $matches->forProperty(0, 0));
        self::assertSame([0 => null], $matches->forProperty(1, 0));
        self::assertSame([0 => '/gadgets'], self::templates($matches->forProperty(1, 1)));
        self::assertSame([], $matches->forProperty(1, 5));
        self::assertNull($matches->propertyOperation(9, 9, 9));
    }

    public function testDocumentWithoutEntrypointClass(): void
    {
        $matches = $this->map(self::gadget())->resolve(['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET'])],
        ]]);

        self::assertSame([0 => '/gadgets/{id}'], self::templates($matches->forClass(0)));
        self::assertSame([], $matches->forProperty(0, 0));
    }

    public function testDocumentWithoutSupportedClass(): void
    {
        $matches = $this->map(self::gadget())->resolve(['@context' => 'x']);

        self::assertSame([], $matches->forClass(0));
    }

    public function testResolveKeepsNoStateBetweenCalls(): void
    {
        $map = $this->map(self::gadget());
        $document = ['hydra:supportedClass' => [
            ['hydra:title' => 'Gadget', 'hydra:supportedOperation' => self::entries(['GET'])],
        ]];

        $first = $map->resolve($document);
        $second = $map->resolve($document);

        self::assertSame(self::templates($first->forClass(0)), self::templates($second->forClass(0)));
        self::assertSame([0 => '/gadgets/{id}'], self::templates($second->forClass(0)));
    }
}
