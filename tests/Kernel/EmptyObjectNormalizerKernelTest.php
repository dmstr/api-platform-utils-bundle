<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:05:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Real responses of the fixture resource `Preference`: an empty map is `{}`
 * exactly where the schema says object, in JSON and JSON-LD, for items,
 * collection members and embedded resources. Asserted on the raw body,
 * since `{}` and `[]` decode to the same PHP value.
 */
final class EmptyObjectNormalizerKernelTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function formats(): iterable
    {
        yield 'json' => ['application/json'];
        yield 'jsonld' => ['application/ld+json'];
    }

    #[DataProvider('formats')]
    public function testEmptyMapsOfAnItemAreObjects(string $accept): void
    {
        $body = self::body('/api/preferences/empty', $accept);

        self::assertStringContainsString('"settings":{}', $body);
        self::assertStringContainsString('"profile":{"limits":{},"labels":[]}', $body);
        self::assertStringContainsString('"extra":{}', $body);
        self::assertStringContainsString('"tags":[]', $body);
    }

    #[DataProvider('formats')]
    public function testEmbeddedResourceIsCoveredToo(string $accept): void
    {
        $body = self::body('/api/preferences/empty', $accept);

        // once for the item, once for its embedded parent
        self::assertSame(2, substr_count($body, '"settings":{}'), $body);
        self::assertSame(2, substr_count($body, '"tags":[]'), $body);
    }

    #[DataProvider('formats')]
    public function testFilledValuesAndNullAreUntouched(string $accept): void
    {
        $body = self::body('/api/preferences/filled', $accept);

        self::assertStringContainsString('"settings":{"theme":"dark"}', $body);
        self::assertStringContainsString('"profile":{"limits":{"max":3},"labels":["a"]}', $body);
        self::assertStringContainsString('"tags":["x"]', $body);
        self::assertStringNotContainsString('{}', $body);
    }

    #[DataProvider('formats')]
    public function testCollectionMembersAreCoveredAndTheListStaysAList(string $accept): void
    {
        $body = self::body('/api/preferences', $accept);

        // the empty member and its embedded parent
        self::assertSame(2, substr_count($body, '"settings":{}'), $body);
        self::assertStringContainsString('"settings":{"theme":"dark"}', $body);
        self::assertStringNotContainsString('"settings":[]', $body);

        $decoded = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        self::assertTrue(array_is_list($decoded['hydra:member'] ?? $decoded));
    }

    #[DataProvider('formats')]
    public function testAResourceWithACollectionOperationOnlyIsCovered(string $accept): void
    {
        self::assertStringContainsString('"counts":{}', self::body('/api/summaries', $accept));
    }

    public function testSwitchedOffTheResponseKeepsTheArrays(): void
    {
        $body = self::body('/api/preferences/empty', 'application/json', TestKernel::ENV_EMPTY_OBJECTS_OFF);

        self::assertStringContainsString('"settings":[]', $body);
        self::assertStringNotContainsString('{}', $body);
    }

    private static function body(string $uri, string $accept, string $environment = TestKernel::ENV_EMPTY_OBJECTS): string
    {
        $kernel = static::bootKernel(['environment' => $environment]);
        $response = $kernel->handle(Request::create($uri, 'GET', server: ['HTTP_ACCEPT' => $accept]));
        $body = (string) $response->getContent();

        self::assertSame(200, $response->getStatusCode(), $body);

        return $body;
    }
}
