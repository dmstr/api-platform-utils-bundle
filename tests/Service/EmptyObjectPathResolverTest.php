<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:05:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Service;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use ApiPlatform\Metadata\Operation;
use Dmstr\ApiPlatformUtils\Service\EmptyObjectPathResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class EmptyObjectPathResolverTest extends TestCase
{
    public function testCollectsObjectPropertiesAndTheirInlineChildren(): void
    {
        $resolver = new EmptyObjectPathResolver(self::factory([
            'name' => ['type' => 'string'],
            'settings' => ['type' => 'object'],
            'nullable' => ['type' => ['object', 'null']],
            'mixed' => ['type' => ['object', 'array']],
            'tags' => ['type' => 'array', 'items' => ['type' => 'object']],
            'choice' => ['anyOf' => [['type' => 'object'], ['type' => 'array']]],
            'relation' => ['$ref' => '#/definitions/Other', 'type' => 'object'],
            // nested schemas as \ArrayObject, as API Platform builds them
            'profile' => new \ArrayObject([
                'type' => 'object',
                'properties' => [
                    'limits' => new \ArrayObject(['type' => 'object', 'properties' => ['deep' => ['type' => 'object']]]),
                    'labels' => ['type' => 'array'],
                ],
            ]),
            // `properties` decoded from `{}` as an empty list: no children
            'bare' => ['type' => 'object', 'properties' => []],
        ]), new ArrayAdapter());

        self::assertSame([
            ['settings'],
            ['nullable'],
            ['profile'],
            ['profile', 'limits'],
            ['profile', 'limits', 'deep'],
            ['bare'],
        ], $resolver->resolve('App\\Thing'));
    }

    public function testBuildsTheSchemaOncePerClassAndPool(): void
    {
        $builds = 0;
        $pool = new ArrayAdapter();
        $factory = self::factory(['settings' => ['type' => 'object']], $builds);

        $first = new EmptyObjectPathResolver($factory, $pool);
        $first->resolve('App\\Thing');
        $first->resolve('App\\Thing');
        // a second process with the same pool does not build again
        (new EmptyObjectPathResolver($factory, $pool))->resolve('App\\Thing');

        self::assertSame(1, $builds);
    }

    public function testAnotherContainerBuildReadsTheSchemaAgain(): void
    {
        $builds = 0;
        $pool = new ArrayAdapter();
        $factory = self::factory(['settings' => ['type' => 'object']], $builds);

        (new EmptyObjectPathResolver($factory, $pool, 'build-1'))->resolve('App\\Thing');
        (new EmptyObjectPathResolver($factory, $pool, 'build-1'))->resolve('App\\Thing');
        (new EmptyObjectPathResolver($factory, $pool, 'build-2'))->resolve('App\\Thing');

        self::assertSame(2, $builds);
    }

    public function testAClassWithoutObjectPropertiesIsCachedAsEmpty(): void
    {
        $builds = 0;
        $pool = new ArrayAdapter();
        $factory = self::factory(['name' => ['type' => 'string']], $builds);

        self::assertSame([], (new EmptyObjectPathResolver($factory, $pool))->resolve('App\\Thing'));
        self::assertSame([], (new EmptyObjectPathResolver($factory, $pool))->resolve('App\\Thing'));
        self::assertSame(1, $builds);
    }

    public function testAFailingSchemaBuildYieldsNoPathsAndIsNotStored(): void
    {
        $pool = new ArrayAdapter();
        $failing = static fn (): SchemaFactoryInterface => throw new \RuntimeException('no schema');

        self::assertSame([], (new EmptyObjectPathResolver($failing, $pool))->resolve('App\\Thing'));
        self::assertSame(
            [['settings']],
            (new EmptyObjectPathResolver(self::factory(['settings' => ['type' => 'object']]), $pool))->resolve('App\\Thing'),
        );
    }

    /**
     * @param array<string, mixed> $properties
     *
     * @return \Closure(): SchemaFactoryInterface
     */
    private static function factory(array $properties, int &$builds = 0): \Closure
    {
        $factory = new class($properties, $builds) implements SchemaFactoryInterface {
            /**
             * @param array<string, mixed> $properties
             */
            public function __construct(private readonly array $properties, private int &$builds)
            {
            }

            public function buildSchema(string $className, string $format = 'json', string $type = Schema::TYPE_OUTPUT, ?Operation $operation = null, ?Schema $schema = null, ?array $serializerContext = null, bool $forceCollection = false): Schema
            {
                ++$this->builds;

                $schema = new Schema();
                $schema['$ref'] = '#/definitions/Thing';
                $schema->getDefinitions()['Thing'] = new \ArrayObject(['type' => 'object', 'properties' => $this->properties]);

                return $schema;
            }
        };

        return static fn (): SchemaFactoryInterface => $factory;
    }
}
