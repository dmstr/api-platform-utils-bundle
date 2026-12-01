<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:24:40 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Hydra;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Error as ErrorOperation;
use ApiPlatform\Metadata\ErrorResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Post;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperation;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperationMatches;
use Dmstr\ApiPlatformUtils\Hydra\HydraDocumentationFilter;
use PHPUnit\Framework\TestCase;

/**
 * Pins the rules of the pure Hydra documentation filter on hand-built
 * documents and matches; the grant decision is a closure over operation
 * names.
 */
final class HydraDocumentationFilterTest extends TestCase
{
    /**
     * @param list<string> $granted names of the granted operations
     *
     * @return \Closure(HttpOperation): bool
     */
    private static function granting(array $granted): \Closure
    {
        return static fn (HttpOperation $operation): bool => \in_array($operation->getName(), $granted, true);
    }

    private static function documented(ApiResource $resource, HttpOperation $operation): DocumentedOperation
    {
        return new DocumentedOperation($resource, $operation);
    }

    /**
     * @param list<string> $methods
     *
     * @return list<array<string, string>>
     */
    private static function entries(array $methods, string $prefix = ''): array
    {
        $out = [];
        foreach ($methods as $index => $method) {
            $out[] = ['@type' => 'hydra:Operation', 'hydra:method' => $method, 'hydra:title' => $prefix . $index];
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>>|null $operations
     *
     * @return array<string, mixed>
     */
    private static function hydraClass(string $shortName, ?array $operations): array
    {
        $class = ['@id' => '#' . $shortName, '@type' => 'hydra:Class', 'hydra:title' => $shortName, 'hydra:supportedProperty' => []];
        if (null !== $operations) {
            $class['hydra:supportedOperation'] = $operations;
        }

        return $class;
    }

    /**
     * @param list<array<string, mixed>> $operations
     *
     * @return array<string, mixed>
     */
    private static function entrypointProperty(string $shortName, array $operations): array
    {
        return [
            '@type' => 'hydra:SupportedProperty',
            'hydra:property' => [
                '@id' => '#Entrypoint/' . lcfirst($shortName),
                '@type' => 'hydra:Link',
                'range' => 'hydra:Collection',
                'hydra:supportedOperation' => $operations,
            ],
            'hydra:title' => 'get' . $shortName . 'Collection',
        ];
    }

    /**
     * @param list<array<string, mixed>> $properties
     *
     * @return array<string, mixed>
     */
    private static function entrypointClass(array $properties): array
    {
        return [
            '@id' => '#Entrypoint',
            '@type' => 'hydra:Class',
            'hydra:title' => 'Entrypoint',
            'hydra:supportedProperty' => $properties,
            'hydra:supportedOperation' => ['@type' => 'hydra:Operation', 'hydra:method' => 'GET', 'hydra:title' => 'index'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $classes
     *
     * @return array<string, mixed>
     */
    private static function document(array $classes): array
    {
        return [
            '@context' => ['@vocab' => '/api/docs.jsonld#'],
            '@id' => '/api/docs.jsonld',
            '@type' => 'hydra:ApiDocumentation',
            'hydra:title' => 'Test',
            'hydra:entrypoint' => '/api',
            'hydra:supportedClass' => $classes,
        ];
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, array<string, mixed>> classes by `hydra:title`; a duplicate title gets `#2`, `#3`, ...
     */
    private static function byTitle(array $document): array
    {
        $out = [];
        foreach ($document['hydra:supportedClass'] as $class) {
            $title = $class['hydra:title'];
            $key = $title;
            for ($n = 2; isset($out[$key]); ++$n) {
                $key = $title . '#' . $n;
            }
            $out[$key] = $class;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $class
     *
     * @return list<string> `hydra:title` of the class-level operations
     */
    private static function titles(array $class): array
    {
        return array_column($class['hydra:supportedOperation'] ?? [], 'hydra:title');
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, list<string>> Entrypoint property @id => `hydra:title`s of its operations
     */
    private static function entrypointOperations(array $document): array
    {
        $out = [];
        foreach (self::byTitle($document)['Entrypoint']['hydra:supportedProperty'] ?? [] as $property) {
            $out[$property['hydra:property']['@id']] = array_column($property['hydra:property']['hydra:supportedOperation'], 'hydra:title');
        }

        return $out;
    }

    public function testDeniedOperationsDisappearAndAllowedOnesStay(): void
    {
        $resource = new ApiResource(shortName: 'Book');
        $get = new Get(name: 'get');
        $collection = new GetCollection(name: 'list');
        $post = new Post(name: 'post');

        $document = self::document([
            self::hydraClass('Book', self::entries(['GET'], 'class')),
            self::entrypointClass([self::entrypointProperty('Book', self::entries(['GET', 'POST'], 'ep'))]),
        ]);
        $matches = new DocumentedOperationMatches(
            [0 => [0 => self::documented($resource, $get)]],
            [1 => [0 => [0 => self::documented($resource, $collection), 1 => self::documented($resource, $post)]]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['get', 'post']));

        self::assertSame(['class0'], self::titles(self::byTitle($result->document)['Book']));
        self::assertSame(['#Entrypoint/book' => ['ep1']], self::entrypointOperations($result->document));
        self::assertSame([], $result->removedClasses);
    }

    public function testClassThatLostAllOperationsIsRemovedWithItsEntrypointProperty(): void
    {
        $vault = new ApiResource(shortName: 'Vault');
        $book = new ApiResource(shortName: 'Book');

        $document = self::document([
            self::hydraClass('Vault', self::entries(['GET'])),
            self::hydraClass('Book', self::entries(['GET'])),
            self::entrypointClass([
                self::entrypointProperty('Vault', self::entries(['GET'])),
                self::entrypointProperty('Book', self::entries(['GET'])),
            ]),
            self::hydraClass('ConstraintViolationList', null),
        ]);
        $matches = new DocumentedOperationMatches(
            [
                0 => [0 => self::documented($vault, new Get(name: 'vault_get'))],
                1 => [0 => self::documented($book, new Get(name: 'book_get'))],
            ],
            [2 => [
                0 => [0 => self::documented($vault, new GetCollection(name: 'vault_list'))],
                1 => [0 => self::documented($book, new GetCollection(name: 'book_list'))],
            ]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['book_get', 'book_list']));

        self::assertSame(['Book', 'Entrypoint', 'ConstraintViolationList'], array_keys(self::byTitle($result->document)));
        self::assertSame(['#Entrypoint/book'], array_keys(self::entrypointOperations($result->document)));
        self::assertSame([['id' => '#Vault', 'shortName' => 'Vault']], $result->removedClasses);
        // `hydra:Collection` is no removed class's name: left alone.
        self::assertSame('hydra:Collection', self::byTitle($result->document)['Entrypoint']['hydra:supportedProperty'][0]['hydra:property']['range']);
    }

    public function testEntrypointClassStaysWithItsOwnOperationWhenNoPropertyIsLeft(): void
    {
        $resource = new ApiResource(shortName: 'Vault');
        $document = self::document([
            self::hydraClass('Vault', []),
            self::entrypointClass([self::entrypointProperty('Vault', self::entries(['GET']))]),
        ]);
        $matches = new DocumentedOperationMatches([0 => []], [1 => [0 => [0 => self::documented($resource, new GetCollection(name: 'list'))]]]);

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting([]));

        $classes = self::byTitle($result->document);
        self::assertSame(['Entrypoint'], array_keys($classes));
        self::assertSame([], $classes['Entrypoint']['hydra:supportedProperty']);
        self::assertSame($document['hydra:supportedClass'][1]['hydra:supportedOperation'], $classes['Entrypoint']['hydra:supportedOperation']);
        self::assertSame([['id' => '#Vault', 'shortName' => 'Vault']], $result->removedClasses);
    }

    public function testClassWithHiddenCollectionSideKeepsItsItemOperations(): void
    {
        $resource = new ApiResource(shortName: 'Notice');
        $document = self::document([
            self::hydraClass('Notice', self::entries(['GET'], 'item')),
            self::entrypointClass([self::entrypointProperty('Notice', self::entries(['GET']))]),
        ]);
        $matches = new DocumentedOperationMatches(
            [0 => [0 => self::documented($resource, new Get(name: 'get'))]],
            [1 => [0 => [0 => self::documented($resource, new GetCollection(name: 'list'))]]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['get']));

        self::assertSame(['item0'], self::titles(self::byTitle($result->document)['Notice']));
        self::assertSame([], self::entrypointOperations($result->document));
        self::assertSame([], $result->removedClasses);
    }

    public function testUnmappedEntriesAreDeniedEvenWhenEverythingIsGranted(): void
    {
        $resource = new ApiResource(shortName: 'Book');
        $document = self::document([
            // entry 1 is surplus, entry 2 is no object
            self::hydraClass('Book', [...self::entries(['GET', 'DELETE'], 'class'), 'not-an-operation']),
            // a class nobody documented
            self::hydraClass('Intruder', self::entries(['GET'])),
            // an object where a list belongs
            ['@id' => '#Odd', 'hydra:title' => 'Odd', 'hydra:supportedOperation' => ['hydra:method' => 'GET']],
            'not-a-class',
            self::entrypointClass([
                self::entrypointProperty('Book', self::entries(['GET'], 'ep')),
                self::entrypointProperty('Intruder', self::entries(['GET'])),
            ]),
        ]);
        $matches = new DocumentedOperationMatches(
            [0 => [0 => self::documented($resource, new Get(name: 'get')), 1 => null], 1 => [0 => null]],
            [4 => [0 => [0 => self::documented($resource, new GetCollection(name: 'list'))], 1 => [0 => null]]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, static fn (): bool => true);

        $classes = self::byTitle($result->document);
        self::assertSame(['Book', 'Entrypoint'], array_keys($classes));
        self::assertSame(['class0'], self::titles($classes['Book']));
        self::assertSame(['#Entrypoint/book' => ['ep0']], self::entrypointOperations($result->document));
        self::assertSame(['Intruder', 'Odd'], array_column($result->removedClasses, 'shortName'));
    }

    public function testEntrypointOperationListIsDecidedLikeAnyOther(): void
    {
        $entrypoint = self::entrypointClass([]);
        $entrypoint['hydra:supportedOperation'] = self::entries(['GET']);

        $result = (new HydraDocumentationFilter())->filter(self::document([$entrypoint]), new DocumentedOperationMatches([], []), static fn (): bool => true);

        $classes = self::byTitle($result->document);
        self::assertSame([], $classes['Entrypoint']['hydra:supportedOperation']);
        self::assertSame([], $result->removedClasses);
    }

    public function testErrorOperationsStayForEveryCaller(): void
    {
        $error = new ErrorResource(shortName: 'Error');
        $violation = new ErrorResource(shortName: 'ConstraintViolation');
        $document = self::document([
            self::hydraClass('Error', self::entries(['GET'])),
            self::hydraClass('ConstraintViolation', self::entries(['GET', 'GET'])),
            self::hydraClass('Failure', self::entries(['GET'])),
            self::entrypointClass([]),
        ]);
        $matches = new DocumentedOperationMatches([
            0 => [0 => self::documented($error, new ErrorOperation(name: 'error'))],
            1 => [0 => self::documented($violation, new Get(name: 'violation_1')), 1 => self::documented($violation, new Get(name: 'violation_2'))],
            // an error operation on an ordinary resource
            2 => [0 => self::documented(new ApiResource(shortName: 'Failure'), new ErrorOperation(name: 'failure'))],
        ], []);

        $asked = [];
        $result = (new HydraDocumentationFilter())->filter($document, $matches, static function (HttpOperation $operation) use (&$asked): bool {
            $asked[] = $operation->getName();

            return false;
        });

        $classes = self::byTitle($result->document);
        self::assertSame(['Error', 'ConstraintViolation', 'Failure', 'Entrypoint'], array_keys($classes));
        self::assertSame(['0'], self::titles($classes['Error']));
        self::assertCount(2, $classes['ConstraintViolation']['hydra:supportedOperation']);
        self::assertSame([], $asked, 'error operations are shown without a grant decision');
    }

    public function testGrantClosureThatThrowsDenies(): void
    {
        $resource = new ApiResource(shortName: 'Book');
        $document = self::document([self::hydraClass('Book', self::entries(['GET'])), self::entrypointClass([])]);
        $matches = new DocumentedOperationMatches([0 => [0 => self::documented($resource, new Get(name: 'get'))]], []);

        $result = (new HydraDocumentationFilter())->filter($document, $matches, static fn (): bool => throw new \RuntimeException('boom'));

        self::assertSame(['Entrypoint'], array_keys(self::byTitle($result->document)));
    }

    public function testDocumentWithoutEntrypointClass(): void
    {
        $book = new ApiResource(shortName: 'Book');
        $vault = new ApiResource(shortName: 'Vault');
        $document = self::document([
            self::hydraClass('Book', self::entries(['GET'])),
            self::hydraClass('Vault', self::entries(['GET'])),
            self::hydraClass('ConstraintViolationList', null),
        ]);
        unset($document['hydra:entrypoint']);
        $matches = new DocumentedOperationMatches([
            0 => [0 => self::documented($book, new Get(name: 'book'))],
            1 => [0 => self::documented($vault, new Get(name: 'vault'))],
        ], []);

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['book']));

        self::assertSame(['Book', 'ConstraintViolationList'], array_keys(self::byTitle($result->document)));
    }

    public function testSameShortNameOneRemovedOneKept(): void
    {
        // Resource A has an item and a collection operation, resource B
        // (same shortName) a collection operation only: its class has an
        // empty class-level list and is found through its property.
        $a = new ApiResource(shortName: 'Twin');
        $b = new ApiResource(shortName: 'Twin');
        $document = self::document([
            self::hydraClass('Twin', self::entries(['GET'], 'a')),
            self::hydraClass('Twin', []),
            self::entrypointClass([
                self::entrypointProperty('Twin', self::entries(['GET'], 'a-list')),
                self::entrypointProperty('Twin', self::entries(['GET'], 'b-list')),
            ]),
        ]);
        $matches = new DocumentedOperationMatches(
            [0 => [0 => self::documented($a, new Get(name: 'a_get'))], 1 => []],
            [2 => [
                0 => [0 => self::documented($a, new GetCollection(name: 'a_list'))],
                1 => [0 => self::documented($b, new GetCollection(name: 'b_list'))],
            ]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['a_get', 'a_list']));
        $classes = $result->document['hydra:supportedClass'];
        self::assertCount(2, $classes);
        self::assertSame(['a0'], self::titles($classes[0]));
        self::assertSame(['#Entrypoint/twin' => ['a-list0']], self::entrypointOperations($result->document));
        self::assertSame([['id' => '#Twin', 'shortName' => 'Twin']], $result->removedClasses);

        // The other way round: A loses everything, B keeps its collection.
        $result = (new HydraDocumentationFilter())->filter($document, $matches, self::granting(['b_list']));
        $classes = $result->document['hydra:supportedClass'];
        self::assertCount(2, $classes);
        self::assertSame([], $classes[0]['hydra:supportedOperation'], 'B with its empty class-level list stays');
        self::assertSame(['#Entrypoint/twin' => ['b-list0']], self::entrypointOperations($result->document));
    }

    public function testSameShortNameWithUnmappedPropertiesIsDecidedForAllCandidates(): void
    {
        // Three classes share the key, two of them without class-level
        // entries, and the single property cannot be mapped: it counts for
        // both unmapped classes.
        $a = new ApiResource(shortName: 'Twin');
        $document = self::document([
            self::hydraClass('Twin', self::entries(['GET'], 'a')),
            self::hydraClass('Twin', []),
            self::hydraClass('Twin', []),
            self::entrypointClass([self::entrypointProperty('Twin', self::entries(['GET']))]),
        ]);
        $matches = new DocumentedOperationMatches(
            [0 => [0 => self::documented($a, new Get(name: 'a_get'))], 1 => [], 2 => []],
            [3 => [0 => [0 => null]]],
        );

        $result = (new HydraDocumentationFilter())->filter($document, $matches, static fn (): bool => true);

        $classes = $result->document['hydra:supportedClass'];
        self::assertSame(['Twin', 'Entrypoint'], array_column($classes, 'hydra:title'));
        self::assertSame(['a0'], self::titles($classes[0]), 'A keeps its own operation');
        self::assertSame([], self::entrypointOperations($result->document));
        self::assertCount(2, $result->removedClasses);
    }

    /**
     * @return iterable<string, array{mixed, array<string, mixed>}>
     */
    public static function unfilterableDocuments(): iterable
    {
        yield 'no hydra prefix' => [
            ['@context' => 'ctx', '@id' => '/api/docs.jsonld', '@type' => 'ApiDocumentation', 'title' => 'T', 'entrypoint' => '/api', 'supportedClass' => [['@id' => '#Vault', 'supportedOperation' => []]]],
            ['@context' => 'ctx', '@id' => '/api/docs.jsonld', '@type' => 'ApiDocumentation', 'title' => 'T', 'supportedClass' => []],
        ];
        yield 'class map instead of list' => [
            ['@context' => 'ctx', '@id' => '/d', '@type' => 'hydra:ApiDocumentation', 'hydra:title' => 'T', 'hydra:description' => 'D', 'hydra:supportedClass' => ['a' => ['@id' => '#Vault']]],
            ['@context' => 'ctx', '@id' => '/d', '@type' => 'hydra:ApiDocumentation', 'hydra:title' => 'T', 'hydra:supportedClass' => []],
        ];
        yield 'not an array' => ['text', ['supportedClass' => []]];
        yield 'null' => [null, ['supportedClass' => []]];
        yield 'list' => [[1, 2], ['supportedClass' => []]];
    }

    /**
     * @param array<string, mixed> $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unfilterableDocuments')]
    public function testUnknownShapeBecomesAnEmptyDocument(mixed $document, array $expected): void
    {
        self::assertFalse(HydraDocumentationFilter::isFilterable($document));
        self::assertSame($expected, HydraDocumentationFilter::emptyDocument($document));

        if (\is_array($document)) {
            $result = (new HydraDocumentationFilter())->filter($document, new DocumentedOperationMatches([], []), static fn (): bool => true);
            self::assertSame($expected, $result->document);
        }
    }
}
// - revised 2026-12-01 (comment: references to removed classes are cleaned up now)
