<?php

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\EmptyPathsNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class EmptyPathsNormalizerTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function jsonFormats(): iterable
    {
        yield 'json' => ['json'];
        yield 'jsonopenapi' => ['jsonopenapi'];
    }

    #[DataProvider('jsonFormats')]
    public function testEmptyPathsAreEncodedAsAnObject(string $format): void
    {
        $normalized = $this->normalizer(['openapi' => '3.2.0', 'paths' => [], 'tags' => []])->normalize(self::document(), $format);

        self::assertIsArray($normalized);
        self::assertSame('{"openapi":"3.2.0","paths":{},"tags":[]}', json_encode($normalized, \JSON_THROW_ON_ERROR));
    }

    #[DataProvider('jsonFormats')]
    public function testNonEmptyPathsAreUntouched(string $format): void
    {
        $inner = ['openapi' => '3.2.0', 'paths' => ['/a' => ['get' => ['operationId' => 'a']]]];

        self::assertSame($inner, $this->normalizer($inner)->normalize(self::document(), $format));
    }

    public function testYamlIsUntouched(): void
    {
        $inner = ['openapi' => '3.2.0', 'paths' => []];

        self::assertSame($inner, $this->normalizer($inner)->normalize(self::document(), 'yamlopenapi'));
    }

    public function testDocumentWithoutPathsKeyIsUntouched(): void
    {
        $inner = ['openapi' => '3.2.0'];

        self::assertSame($inner, $this->normalizer($inner)->normalize(self::document(), 'jsonopenapi'));
    }

    public function testSupportIsDelegated(): void
    {
        $inner = $this->createStub(NormalizerInterface::class);
        $inner->method('supportsNormalization')->willReturnCallback(static fn (mixed $data, ?string $format): bool => 'jsonopenapi' === $format);
        $inner->method('getSupportedTypes')->willReturn([OpenApi::class => true]);
        $normalizer = new EmptyPathsNormalizer($inner);

        self::assertTrue($normalizer->supportsNormalization(self::document(), 'jsonopenapi'));
        self::assertFalse($normalizer->supportsNormalization(self::document(), 'jsonld'));
        self::assertSame([OpenApi::class => true], $normalizer->getSupportedTypes('jsonopenapi'));
    }

    /**
     * @param array<string, mixed> $result what the decorated normalizer returns
     */
    private function normalizer(array $result): EmptyPathsNormalizer
    {
        $inner = $this->createStub(NormalizerInterface::class);
        $inner->method('normalize')->willReturn($result);

        return new EmptyPathsNormalizer($inner);
    }

    private static function document(): OpenApi
    {
        return new OpenApi(new Info('Test', '1.0.0'), [], new Paths());
    }
}
