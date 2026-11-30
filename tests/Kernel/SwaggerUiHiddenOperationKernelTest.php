<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Swagger UI on a resource URL (`Accept: text/html`) for operations the
 * filtered document hides from the caller. API Platform's
 * SwaggerUiProcessor pre-selects the requested operation and throws when
 * it is missing from the document, which would answer 500.
 *
 * - hidden by the operation's own expression that also denies the real
 *   request: API Platform's access checker answers 401/403 before Swagger
 *   UI renders;
 * - hidden by `access_control`: the firewall answers 401/403;
 * - hidden although the real request is allowed (an expression using
 *   `request`, an object-dependent expression with
 *   `show_object_dependent_operations: false`): Swagger UI renders the
 *   caller's document without a pre-selected operation.
 */
final class SwaggerUiHiddenOperationKernelTest extends OpenApiFilterKernelTestCase
{
    private const array HTML = ['HTTP_ACCEPT' => 'text/html'];

    /**
     * @return iterable<string, array{string, string, string, int}>
     */
    public static function deniedRequests(): iterable
    {
        yield 'own expression, anonymous' => [SecurityTestKernel::ENV_FILTER, '/api/strongboxes', self::ANONYMOUS, 401];
        yield 'own expression, member' => [SecurityTestKernel::ENV_FILTER, '/api/strongboxes', 'member', 403];
        yield 'own expression on item, member' => [SecurityTestKernel::ENV_FILTER, '/api/strongboxes/s1', 'member', 403];
        yield 'access_control only, anonymous' => [SecurityTestKernel::ENV_FILTER, '/api/admin/consoles', self::ANONYMOUS, 401];
        yield 'access_control only, member' => [SecurityTestKernel::ENV_FILTER, '/api/admin/consoles', 'member', 403];
        yield 'access_control only on item, member' => [SecurityTestKernel::ENV_FILTER, '/api/admin/consoles/c1', 'member', 403];
    }

    #[DataProvider('deniedRequests')]
    public function testHiddenAndDeniedOperationAnswersWithTheAccessError(string $environment, string $uri, string $caller, int $status): void
    {
        $client = self::clientFor($environment);

        $response = self::get($client, $uri, $caller, self::HTML);

        self::assertSame($status, $response->getStatusCode(), (string) $response->getContent());
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function hiddenButAllowedRequests(): iterable
    {
        yield 'request variable, anonymous' => [SecurityTestKernel::ENV_FILTER, '/api/memos', self::ANONYMOUS];
        yield 'request variable, admin' => [SecurityTestKernel::ENV_FILTER, '/api/memos', 'admin'];
        yield 'object-dependent with switch off, anonymous' => [SecurityTestKernel::ENV_HIDE_OBJECT, '/api/memos/m1', self::ANONYMOUS];
        yield 'object-dependent with switch off, member' => [SecurityTestKernel::ENV_HIDE_OBJECT, '/api/memos/m1', 'member'];
    }

    #[DataProvider('hiddenButAllowedRequests')]
    public function testHiddenButAllowedOperationRendersSwaggerUiWithoutPreselection(string $environment, string $uri, string $caller): void
    {
        $client = self::clientFor($environment);

        $response = self::get($client, $uri, $caller, self::HTML);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $data = self::swaggerData($response);
        self::assertArrayNotHasKey('operationId', $data);
        self::assertArrayNotHasKey('path', $data);
        self::assertNotContains(parse_url($uri, \PHP_URL_PATH), $data['specPaths']);
        self::assertContains('/api/pamphlets', $data['specPaths']);
    }

    public function testVisibleOperationIsStillPreselected(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        $data = self::swaggerData(self::get($client, '/api/pamphlets', self::ANONYMOUS, self::HTML));
        self::assertSame('api_pamphlets_get_collection', $data['operationId']);
        self::assertSame('/api/pamphlets', $data['path']);
        self::assertSame('get', $data['method']);

        $data = self::swaggerData(self::get($client, '/api/strongboxes/s1', 'admin', self::HTML));
        self::assertSame('/api/strongboxes/{id}', $data['path']);
        self::assertSame('get', $data['method']);
    }

    public function testObjectDependentOperationIsPreselectedWhenListed(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        $data = self::swaggerData(self::get($client, '/api/memos/m1', self::ANONYMOUS, self::HTML));
        self::assertSame('/api/memos/{id}', $data['path']);
        self::assertSame('get', $data['method']);
    }

    /**
     * The Swagger UI data as rendered by the kernel's Twig stand-in.
     *
     * @return array<string, mixed>
     */
    private static function swaggerData(Response $response): array
    {
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $content = (string) $response->getContent();
        $json = substr($content, (int) strpos($content, '-->') + 3);
        $data = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
