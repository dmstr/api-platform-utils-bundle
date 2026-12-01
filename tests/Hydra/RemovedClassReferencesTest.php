<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Hydra;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperation;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperationMatches;
use Dmstr\ApiPlatformUtils\Hydra\HydraDocumentationFilter;
use Dmstr\ApiPlatformUtils\Hydra\HydraDocumentationFilterResult;
use PHPUnit\Framework\TestCase;

/**
 * Pins how {@see HydraDocumentationFilter} drops references to the classes
 * it removed (see {@see \Dmstr\ApiPlatformUtils\Hydra\RemovedClassReferences}):
 * `range`, `expects` and `subClassOf` lose the name, `returns` keeps it,
 * and a name a remaining class carries is never touched.
 *
 * Every class-level and Entrypoint property entry is mapped to an
 * operation named `<title><index>` (Entrypoint: `<property @id>:<index>`);
 * the closure denies the names given per test.
 */
final class RemovedClassReferencesTest extends TestCase
{
    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private static function operation(string $method, array $extra = []): array
    {
        return ['@type' => 'hydra:Operation', 'hydra:method' => $method] + $extra;
    }

    /**
     * @param list<array<string, mixed>> $operations
     * @param list<array<string, mixed>> $properties
     * @param array<string, mixed>       $extra
     *
     * @return array<string, mixed>
     */
    private static function hydraClass(string $shortName, array $operations, array $properties = [], array $extra = []): array
    {
        return ['@id' => '#' . $shortName, '@type' => 'hydra:Class', 'hydra:title' => $shortName]
            + $extra
            + ['hydra:supportedProperty' => $properties, 'hydra:supportedOperation' => $operations];
    }

    /**
     * @return array<string, mixed>
     */
    private static function property(string $domain, string $name, mixed $range): array
    {
        $definition = ['@id' => '#' . $domain . '/' . $name, '@type' => 'rdf:Property', 'domain' => '#' . $domain, 'label' => $name];
        if (null !== $range) {
            $definition['range'] = $range;
        }

        return ['@type' => 'hydra:SupportedProperty', 'hydra:property' => $definition, 'hydra:title' => $name];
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
            'hydra:supportedOperation' => ['@type' => 'hydra:Operation', 'hydra:method' => 'GET', 'hydra:title' => 'index', 'hydra:returns' => 'Entrypoint'],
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
     * Filters `$document` with every documented entry mapped (one resource
     * per class position; an Entrypoint property maps to the first class
     * of its key) and the operations named in `$denied` denied.
     *
     * @param array<string, mixed> $document
     * @param list<string>         $denied
     */
    private static function filter(array $document, array $denied): HydraDocumentationFilterResult
    {
        $resources = [];
        $classMatches = [];
        $propertyMatches = [];
        foreach ($document['hydra:supportedClass'] as $classKey => $class) {
            if ('Entrypoint' === $class['hydra:title']) {
                continue;
            }
            $resources[$classKey] = new ApiResource(shortName: $class['hydra:title']);
            $classMatches[$classKey] = [];
            foreach ($class['hydra:supportedOperation'] as $index => $entry) {
                $classMatches[$classKey][$index] = new DocumentedOperation($resources[$classKey], new Get(name: $class['hydra:title'] . $index));
            }
        }
        foreach ($document['hydra:supportedClass'] as $classKey => $class) {
            if ('Entrypoint' !== $class['hydra:title']) {
                continue;
            }
            foreach ($class['hydra:supportedProperty'] as $propertyKey => $property) {
                $id = $property['hydra:property']['@id'];
                $resource = null;
                foreach ($document['hydra:supportedClass'] as $ownerKey => $owner) {
                    if ($id === '#Entrypoint/' . lcfirst($owner['hydra:title'])) {
                        $resource = $resources[$ownerKey];
                        break;
                    }
                }
                foreach ($property['hydra:property']['hydra:supportedOperation'] as $index => $entry) {
                    $propertyMatches[$classKey][$propertyKey][$index] = new DocumentedOperation($resource ?? new ApiResource(), new GetCollection(name: $id . ':' . $index));
                }
            }
        }

        return (new HydraDocumentationFilter())->filter(
            $document,
            new DocumentedOperationMatches($classMatches, $propertyMatches),
            static fn (HttpOperation $operation): bool => !\in_array($operation->getName(), $denied, true),
        );
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed> the only class titled `$title`
     */
    private static function classOf(array $document, string $title): array
    {
        $classes = array_values(array_filter($document['hydra:supportedClass'], static fn (array $class): bool => $title === $class['hydra:title']));
        self::assertCount(1, $classes, $title);

        return $classes[0];
    }

    /**
     * @param array<string, mixed> $class
     *
     * @return array<string, mixed> the `hydra:property` of the property titled `$name`
     */
    private static function propertyOf(array $class, string $name): array
    {
        foreach ($class['hydra:supportedProperty'] as $property) {
            if ($name === $property['hydra:title']) {
                return $property['hydra:property'];
            }
        }
        self::fail('no property ' . $name);
    }

    /**
     * Widget is denied, so removed.
     *
     * @return array<string, mixed>
     */
    private static function widget(): array
    {
        return self::hydraClass('Widget', [self::operation('GET', ['returns' => '#Widget'])]);
    }

    public function testRangeOfARelationToARemovedClassIsDropped(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')], [
                self::property('Gadget', 'widget', '#Widget'),
                self::property('Gadget', 'name', 'xsd:string'),
            ]),
            self::widget(),
        ]);

        $result = self::filter($document, ['Widget0']);

        self::assertSame([['id' => '#Widget', 'shortName' => 'Widget']], $result->removedClasses);
        $gadget = self::classOf($result->document, 'Gadget');
        $widget = self::propertyOf($gadget, 'widget');
        self::assertArrayNotHasKey('range', $widget, 'the name goes');
        self::assertSame(['@id' => '#Gadget/widget', '@type' => 'rdf:Property', 'domain' => '#Gadget', 'label' => 'widget'], $widget, 'the property stays');
        self::assertSame('xsd:string', self::propertyOf($gadget, 'name')['range']);
    }

    public function testRangeInRdfsSpellingAndAsListIsCleanedToo(): void
    {
        $property = self::property('Gadget', 'mixed', ['xsd:string', '#Widget']);
        $rdfs = self::property('Gadget', 'rdfs', null);
        $rdfs['hydra:property']['rdfs:range'] = 'Widget';
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')], [$property, $rdfs]),
            self::widget(),
        ]);

        $gadget = self::classOf(self::filter($document, ['Widget0'])->document, 'Gadget');

        self::assertSame(['xsd:string'], self::propertyOf($gadget, 'mixed')['range'], 'a list keeps its other entries');
        self::assertArrayNotHasKey('rdfs:range', self::propertyOf($gadget, 'rdfs'));
    }

    public function testExpectsOfACustomActionIsDroppedAndReturnsIsKept(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [
                self::operation('GET', ['returns' => '#Gadget']),
                self::operation('PATCH', ['expects' => 'Widget', 'returns' => 'Widget', 'hydra:title' => 'attach']),
                self::operation('PUT', ['hydra:expects' => 'Widget', 'hydra:returns' => '#Widget', 'hydra:title' => 'replace']),
            ]),
            self::widget(),
        ]);

        $operations = self::classOf(self::filter($document, ['Widget0'])->document, 'Gadget')['hydra:supportedOperation'];

        self::assertCount(3, $operations, 'the operations stay');
        self::assertSame(['@type' => 'hydra:Operation', 'hydra:method' => 'PATCH', 'returns' => 'Widget', 'hydra:title' => 'attach'], $operations[1]);
        self::assertSame(['@type' => 'hydra:Operation', 'hydra:method' => 'PUT', 'hydra:returns' => '#Widget', 'hydra:title' => 'replace'], $operations[2]);
    }

    public function testExpectsOfAnEntrypointPropertyOperationIsDropped(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')]),
            self::widget(),
            self::entrypointClass([
                self::entrypointProperty('Gadget', [
                    self::operation('GET', ['returns' => 'hydra:Collection']),
                    self::operation('POST', ['expects' => 'Widget', 'returns' => 'Gadget']),
                ]),
                self::entrypointProperty('Widget', [self::operation('GET', ['returns' => 'hydra:Collection'])]),
            ]),
        ]);

        $result = self::filter($document, ['Widget0', '#Entrypoint/widget:0']);

        $entrypoint = self::classOf($result->document, 'Entrypoint');
        self::assertCount(1, $entrypoint['hydra:supportedProperty']);
        $property = $entrypoint['hydra:supportedProperty'][0]['hydra:property'];
        self::assertSame('hydra:Collection', $property['range']);
        self::assertSame(
            [self::operation('GET', ['returns' => 'hydra:Collection']), self::operation('POST', ['returns' => 'Gadget'])],
            $property['hydra:supportedOperation'],
        );
        self::assertSame('Entrypoint', $entrypoint['hydra:supportedOperation']['hydra:returns']);
    }

    public function testSubClassOfAsString(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')], extra: ['subClassOf' => '#Widget']),
            self::hydraClass('Gizmo', [self::operation('GET')], extra: ['rdfs:subClassOf' => 'Widget']),
            self::widget(),
        ]);

        $result = self::filter($document, ['Widget0']);

        self::assertArrayNotHasKey('subClassOf', self::classOf($result->document, 'Gadget'));
        self::assertArrayNotHasKey('rdfs:subClassOf', self::classOf($result->document, 'Gizmo'));
        self::assertSame([self::operation('GET')], self::classOf($result->document, 'Gizmo')['hydra:supportedOperation'], 'the class stays');
    }

    public function testSubClassOfAsList(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')], extra: ['subClassOf' => ['https://schema.org/Product', '#Widget', 'https://schema.org/Thing']]),
            self::hydraClass('Gizmo', [self::operation('GET')], extra: ['subClassOf' => ['#Widget', 'Widget']]),
            self::widget(),
        ]);

        $result = self::filter($document, ['Widget0']);

        self::assertSame(['https://schema.org/Product', 'https://schema.org/Thing'], self::classOf($result->document, 'Gadget')['subClassOf']);
        self::assertArrayNotHasKey('subClassOf', self::classOf($result->document, 'Gizmo'), 'nothing left: the key goes');
    }

    public function testBareAndHashFormMatchButNothingElse(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('GET')], [
                self::property('Gadget', 'hash', '#Widget'),
                self::property('Gadget', 'bare', 'Widget'),
                self::property('Gadget', 'plural', '#Widgets'),
                self::property('Gadget', 'lower', 'widget'),
                self::property('Gadget', 'path', '#Widget/name'),
                self::property('Gadget', 'iri', 'https://example.com/Widget'),
            ]),
            self::widget(),
        ]);

        $gadget = self::classOf(self::filter($document, ['Widget0'])->document, 'Gadget');

        self::assertArrayNotHasKey('range', self::propertyOf($gadget, 'hash'));
        self::assertArrayNotHasKey('range', self::propertyOf($gadget, 'bare'));
        self::assertSame('#Widgets', self::propertyOf($gadget, 'plural')['range']);
        self::assertSame('widget', self::propertyOf($gadget, 'lower')['range']);
        self::assertSame('#Widget/name', self::propertyOf($gadget, 'path')['range']);
        self::assertSame('https://example.com/Widget', self::propertyOf($gadget, 'iri')['range']);
    }

    public function testSameShortNameTwiceWithOneRemovedKeepsTheReferences(): void
    {
        $a = new ApiResource(shortName: 'Twin');
        $b = new ApiResource(shortName: 'Twin');
        $gadget = new ApiResource(shortName: 'Gadget');
        $document = self::document([
            self::hydraClass('Gadget', [self::operation('PATCH', ['expects' => 'Twin'])], [
                self::property('Gadget', 'twin', '#Twin'),
                self::property('Gadget', 'widget', '#Widget'),
            ], ['subClassOf' => ['#Twin', 'Twin', '#Widget']]),
            self::hydraClass('Twin', [self::operation('GET')]),
            self::hydraClass('Twin', [self::operation('GET')]),
            self::widget(),
        ]);
        $matches = new DocumentedOperationMatches([
            0 => [0 => new DocumentedOperation($gadget, new Get(name: 'gadget'))],
            1 => [0 => new DocumentedOperation($a, new Get(name: 'a'))],
            2 => [0 => new DocumentedOperation($b, new Get(name: 'b'))],
            3 => [0 => new DocumentedOperation(new ApiResource(shortName: 'Widget'), new Get(name: 'widget'))],
        ], []);

        $result = (new HydraDocumentationFilter())->filter($document, $matches, static fn (HttpOperation $operation): bool => \in_array($operation->getName(), ['gadget', 'a'], true));

        self::assertSame([['id' => '#Twin', 'shortName' => 'Twin'], ['id' => '#Widget', 'shortName' => 'Widget']], $result->removedClasses);
        $gadget = $result->document['hydra:supportedClass'][0];
        self::assertSame('Twin', $gadget['hydra:supportedOperation'][0]['expects'], 'the other Twin still carries the name');
        self::assertSame('#Twin', self::propertyOf($gadget, 'twin')['range']);
        self::assertSame(['#Twin', 'Twin'], $gadget['subClassOf']);
        self::assertArrayNotHasKey('range', self::propertyOf($gadget, 'widget'), 'Widget has no namesake left');
    }

    public function testErrorStaysAsSuperclassOfErrorResources(): void
    {
        // A resource titled `Error` is removed, the error class `Error`
        // (never removed) still carries the name.
        $document = self::document([
            self::hydraClass('Error', [self::operation('GET')], extra: ['subClassOf' => 'Error']),
            self::hydraClass('ConstraintViolation', [self::operation('GET')], extra: ['subClassOf' => ['Error', '#Widget']]),
            self::hydraClass('Error', [self::operation('GET')]),
            self::widget(),
        ]);
        $error = new ApiResource(shortName: 'Error');
        $matches = new DocumentedOperationMatches([
            0 => [0 => new DocumentedOperation($error, new Get(name: 'error'))],
            1 => [0 => new DocumentedOperation(new ApiResource(shortName: 'ConstraintViolation'), new Get(name: 'violation'))],
            2 => [0 => new DocumentedOperation(new ApiResource(shortName: 'Error'), new Get(name: 'fake_error'))],
            3 => [0 => new DocumentedOperation(new ApiResource(shortName: 'Widget'), new Get(name: 'widget'))],
        ], []);

        $result = (new HydraDocumentationFilter())->filter($document, $matches, static fn (HttpOperation $operation): bool => \in_array($operation->getName(), ['error', 'violation'], true));

        self::assertSame(['Error', 'Widget'], array_column($result->removedClasses, 'shortName'));
        self::assertSame($document['hydra:supportedClass'][0], $result->document['hydra:supportedClass'][0]);
        self::assertSame(['Error'], $result->document['hydra:supportedClass'][1]['subClassOf']);
    }

    public function testHydraCoreTermsAreNeverTouched(): void
    {
        $gadget = self::hydraClass('Gadget', [
            self::operation('GET', ['returns' => 'hydra:Collection']),
            self::operation('PATCH', ['expects' => 'hydra:Resource', 'returns' => 'Collection']),
            self::operation('PUT', ['expects' => 'Collection', 'returns' => 'hydra:Resource']),
        ], [
            self::property('Gadget', 'items', 'hydra:Collection'),
            self::property('Gadget', 'resource', 'hydra:Resource'),
        ], ['subClassOf' => ['Error', 'hydra:Resource', '#Widget']]);
        $document = self::document([$gadget, self::widget()]);

        $result = self::filter($document, ['Widget0']);

        self::assertSame([['id' => '#Widget', 'shortName' => 'Widget']], $result->removedClasses);
        $expected = $gadget;
        $expected['subClassOf'] = ['Error', 'hydra:Resource'];
        self::assertSame($expected, self::classOf($result->document, 'Gadget'));
    }

    public function testCoreTermLookalikeGoesOnlyWhenARemovedClassCarriesExactlyThatName(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [
                self::operation('PUT', ['expects' => 'Collection', 'returns' => 'Collection']),
                self::operation('PATCH', ['expects' => 'hydra:Collection']),
            ], [self::property('Gadget', 'items', 'hydra:Collection')]),
            self::hydraClass('Collection', [self::operation('GET')]),
        ]);

        $result = self::filter($document, ['Collection0']);

        $gadget = self::classOf($result->document, 'Gadget');
        self::assertSame([
            self::operation('PUT', ['returns' => 'Collection']),
            self::operation('PATCH', ['expects' => 'hydra:Collection']),
        ], $gadget['hydra:supportedOperation']);
        self::assertSame('hydra:Collection', self::propertyOf($gadget, 'items')['range']);
    }

    public function testValuesThatAreNoStringsStayAsTheyAre(): void
    {
        $odd = self::property('Gadget', 'odd', ['#Widget', ['@id' => '#Widget'], 7]);
        $object = self::property('Gadget', 'object', ['@id' => '#Widget']);
        $gadget = self::hydraClass('Gadget', [
            self::operation('PATCH', ['expects' => ['@id' => 'Widget']]),
            self::operation('PUT', ['expects' => 42]),
            self::operation('POST', ['expects' => null]),
        ], [$odd, $object, 'not-a-property', ['hydra:property' => 'not-an-object']], ['subClassOf' => ['@id' => '#Widget']]);
        $document = self::document([$gadget, self::widget()]);

        $result = self::filter($document, ['Widget0']);

        $expected = $gadget;
        $expected['hydra:supportedProperty'][0]['hydra:property']['range'] = [['@id' => '#Widget'], 7];
        self::assertSame($expected, self::classOf($result->document, 'Gadget'));
    }

    public function testNothingRemovedLeavesTheDocumentByteIdentical(): void
    {
        $document = self::document([
            self::hydraClass('Gadget', [
                self::operation('GET', ['returns' => '#Gadget']),
                self::operation('PATCH', ['expects' => 'Widget', 'returns' => 'Widget']),
            ], [self::property('Gadget', 'widget', '#Widget'), self::property('Gadget', 'list', ['xsd:string', '#Widget'])], ['subClassOf' => ['#Widget']]),
            self::widget(),
            self::entrypointClass([self::entrypointProperty('Widget', [self::operation('POST', ['expects' => 'Widget'])])]),
        ]);

        $result = self::filter($document, []);

        self::assertSame([], $result->removedClasses);
        self::assertSame(json_encode($document, \JSON_THROW_ON_ERROR), json_encode($result->document, \JSON_THROW_ON_ERROR));
    }
}
