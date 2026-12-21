<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\PathItemOperations;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\CacheClearer\Psr6CacheClearer;

/**
 * Base of the kernel tests that run the OpenAPI filter end to end on
 * {@see SecurityTestKernel}: real firewall, real `access_control`, real
 * ExpressionLanguage, real HTTP requests through a {@see KernelBrowser}.
 */
abstract class OpenApiFilterKernelTestCase extends WebTestCase
{
    public const string ANONYMOUS = 'anonymous';

    protected static function getKernelClass(): string
    {
        return SecurityTestKernel::class;
    }

    protected static function clientFor(string $environment): KernelBrowser
    {
        self::ensureKernelShutdown();

        return static::createClient(['environment' => $environment, 'debug' => true]);
    }

    /**
     * Client of `$environment` whose default document cache pool (derived
     * from `cache.system`) has been cleared through the system clearer.
     */
    protected static function clientWithEmptyPool(string $environment): KernelBrowser
    {
        $client = self::clientFor($environment);
        $clearer = $client->getContainer()->get('cache.system_clearer');
        self::assertInstanceOf(Psr6CacheClearer::class, $clearer);
        self::assertTrue($clearer->hasPool(OpenApiDocumentCache::POOL));
        $clearer->clearPool(OpenApiDocumentCache::POOL);

        return $client;
    }

    /**
     * Server parameters of a caller: HTTP basic with password = user name,
     * none for {@see self::ANONYMOUS}.
     *
     * @return array<string, string>
     */
    protected static function serverFor(string $caller): array
    {
        return self::ANONYMOUS === $caller ? [] : ['PHP_AUTH_USER' => $caller, 'PHP_AUTH_PW' => $caller];
    }

    /**
     * @param array<string, string> $server
     */
    protected static function get(KernelBrowser $client, string $uri, string $caller, array $server = []): Response
    {
        $client->request('GET', $uri, [], [], self::serverFor($caller) + $server);

        return $client->getResponse();
    }

    /**
     * `/api/docs.jsonopenapi` as `$caller`, decoded.
     *
     * @return array<string, mixed>
     */
    protected static function documentFor(KernelBrowser $client, string $caller, string $query = ''): array
    {
        $response = self::get($client, '/api/docs.jsonopenapi' . $query, $caller);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());

        $document = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }

    /**
     * Sorted `"METHOD /path"` list of a decoded document.
     *
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    protected static function operationsOf(array $document): array
    {
        $operations = [];
        foreach ($document['paths'] ?? [] as $path => $pathItem) {
            foreach (array_keys((array) $pathItem) as $key) {
                $method = strtoupper((string) $key);
                if (\in_array($method, ['GET', 'PUT', 'POST', 'DELETE', 'OPTIONS', 'HEAD', 'PATCH', 'TRACE'], true)) {
                    $operations[] = $method . ' ' . $path;
                }
            }
        }
        sort($operations);

        return $operations;
    }

    /**
     * Sorted `"METHOD /path"` list of an OpenAPI model.
     *
     * @return list<string>
     */
    protected static function operationsOfModel(OpenApi $openApi): array
    {
        $operations = [];
        foreach ($openApi->getPaths()->getPaths() as $path => $pathItem) {
            foreach (array_keys(PathItemOperations::of($pathItem)) as $method) {
                $operations[] = $method . ' ' . $path;
            }
        }
        sort($operations);

        return $operations;
    }

    /**
     * @param list<string> $operations
     *
     * @return list<string>
     */
    protected static function sorted(array $operations): array
    {
        sort($operations);

        return $operations;
    }
}
