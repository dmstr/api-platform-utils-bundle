<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:05:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Serializer;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use ApiPlatform\Metadata\Operation;
use Dmstr\ApiPlatformUtils\Serializer\EmptyObject;
use Dmstr\ApiPlatformUtils\Serializer\EmptyObjectNormalizer;
use Dmstr\ApiPlatformUtils\Service\EmptyObjectPathResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * The replacement itself, with a canned inner normalizer; the real
 * serializer chain is covered by EmptyObjectNormalizerKernelTest.
 */
final class EmptyObjectNormalizerTest extends TestCase
{
    public function testReplacesOnlyEmptyArraysOnObjectPaths(): void
    {
        $normalized = $this->normalize(new \stdClass(), [
            'settings' => [],
            'profile' => ['limits' => [], 'labels' => []],
            'tags' => [],
            'filled' => ['a' => 1],
        ]);

        self::assertEquals(new EmptyObject(), $normalized['settings']);
        self::assertEquals(new EmptyObject(), $normalized['profile']['limits']);
        self::assertSame([], $normalized['profile']['labels']);
        self::assertSame([], $normalized['tags']);
        self::assertSame(['a' => 1], $normalized['filled']);
    }

    public function testAnEmptyParentIsReplacedAndItsChildrenAreSkipped(): void
    {
        $normalized = $this->normalize(new \stdClass(), ['profile' => []]);

        self::assertEquals(new EmptyObject(), $normalized['profile']);
    }

    public function testMissingNullAndScalarValuesStayAsTheyAre(): void
    {
        $data = ['settings' => null, 'profile' => 'text'];

        self::assertSame($data, $this->normalize(new \stdClass(), $data));
    }

    #[DataProvider('otherFormats')]
    public function testOtherFormatsAndFormatlessCallsAreNotTouched(?string $format): void
    {
        $data = ['settings' => [], 'profile' => ['limits' => []]];

        self::assertSame($data, $this->normalize(new \stdClass(), $data, format: $format));
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function otherFormats(): iterable
    {
        yield 'no format' => [null];
        yield 'csv' => ['csv'];
        yield 'jsonhal' => ['jsonhal'];
    }

    public function testANonArrayResultIsPassedThrough(): void
    {
        self::assertSame('/api/things/1', $this->normalize(new \stdClass(), '/api/things/1'));
    }

    public function testADoctrineProxyIsResolvedByItsRealClass(): void
    {
        if (!class_exists('Proxies\\__CG__\\App\\Entity\\Thing', false)) {
            eval('namespace Proxies\\__CG__\\App\\Entity; final class Thing {}');
        }
        $proxy = new \Proxies\__CG__\App\Entity\Thing();

        $normalized = $this->normalize($proxy, ['settings' => []], $class);

        self::assertSame('App\\Entity\\Thing', $class);
        self::assertEquals(new EmptyObject(), $normalized['settings']);
    }

    private function normalize(object $data, mixed $innerResult, ?string &$class = null, ?string $format = 'json'): mixed
    {
        $inner = $this->createStub(NormalizerInterface::class);
        $inner->method('normalize')->willReturn($innerResult);

        $factory = new class($class) implements SchemaFactoryInterface {
            public function __construct(private ?string &$class)
            {
            }

            public function buildSchema(string $className, string $format = 'json', string $type = Schema::TYPE_OUTPUT, ?Operation $operation = null, ?Schema $schema = null, ?array $serializerContext = null, bool $forceCollection = false): Schema
            {
                $this->class = $className;

                $schema = new Schema();
                $schema['$ref'] = '#/definitions/Thing';
                $schema->getDefinitions()['Thing'] = new \ArrayObject(['properties' => [
                    'settings' => ['type' => 'object'],
                    'profile' => ['type' => 'object', 'properties' => ['limits' => ['type' => 'object']]],
                ]]);

                return $schema;
            }
        };

        return (new EmptyObjectNormalizer(
            $inner,
            new EmptyObjectPathResolver(static fn (): SchemaFactoryInterface => $factory, new ArrayAdapter()),
        ))->normalize($data, $format);
    }
}
