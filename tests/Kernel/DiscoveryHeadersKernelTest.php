<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:59:54 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache headers of the per-caller Hydra documentation (on
 * {@see HydraFilterTestKernel}, `hydra:` prefix), of the entrypoint in
 * JSON-LD, HAL and JSON:API and of its JSON-LD context
 * `/api/contexts/Entrypoint` (on {@see EntrypointFilterTestKernel}): with
 * the filter on they are `Cache-Control: private` with
 * `Vary: Authorization`, also under a public HTTP cache configuration;
 * with the filter off API Platform's headers stay as they are. Class
 * contexts, `Error` and `ConstraintViolationList` are the same for every
 * caller and keep API Platform's headers with the filter on, too.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class DiscoveryHeadersKernelTest extends WebTestCase
{
    private const string ANONYMOUS = 'anonymous';
    private const array CALLERS = [self::ANONYMOUS, 'member', 'admin'];

    /** @var class-string<\Symfony\Component\HttpKernel\KernelInterface> */
    private static string $kernelClass = HydraFilterTestKernel::class;

    protected static function getKernelClass(): string
    {
        return self::$kernelClass;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::ensureKernelShutdown();
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function hydraDocumentation(): iterable
    {
        yield '/api/docs.jsonld' => ['/api/docs.jsonld', []];
        yield '/api/docs, negotiated' => ['/api/docs', ['HTTP_ACCEPT' => 'application/ld+json']];
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('hydraDocumentation')]
    public function testHydraDocumentationIsPrivateAndVariesByAuthorization(string $uri, array $server): void
    {
        $client = self::clientFor(HydraFilterTestKernel::class, HydraFilterTestKernel::ENV_FILTER);

        foreach (self::CALLERS as $caller) {
            $response = self::get($client, $uri, $caller, $server);
            self::assertStringStartsWith('application/ld+json', (string) $response->headers->get('Content-Type'), $caller);
            self::assertStringContainsString('"hydra:supportedClass"', (string) $response->getContent(), $caller);
            self::assertPrivateAndVaryingByAuthorization($response, $caller);
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function entrypoints(): iterable
    {
        yield '/api' => ['/api', 'application/ld+json'];
        yield '/api/index.jsonld' => ['/api/index.jsonld', 'application/ld+json'];
        yield '/api/index.jsonhal' => ['/api/index.jsonhal', 'application/hal+json'];
        yield '/api/index.jsonapi' => ['/api/index.jsonapi', 'application/vnd.api+json'];
        yield '/api/contexts/Entrypoint' => ['/api/contexts/Entrypoint', 'application/ld+json'];
        yield '/api/contexts/Entrypoint.jsonld' => ['/api/contexts/Entrypoint.jsonld', 'application/ld+json'];
    }

    #[DataProvider('entrypoints')]
    public function testEntrypointIsPrivateAndVariesByAuthorizationInEveryFormat(string $uri, string $mediaType): void
    {
        $client = self::clientFor(EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER);

        foreach (self::CALLERS as $caller) {
            $response = self::get($client, $uri, $caller);
            self::assertStringStartsWith($mediaType, (string) $response->headers->get('Content-Type'), $caller);
            self::assertPrivateAndVaryingByAuthorization($response, $caller);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function discoveryUrlsUnderAPublicCache(): iterable
    {
        foreach (self::entrypoints() as $name => [$uri]) {
            yield $name => [$uri];
        }
        yield '/api/docs.jsonld' => ['/api/docs.jsonld'];
    }

    /**
     * `http_cache.public: true` with `max_age` 60 and `shared_max_age` 120:
     * `public` and `s-maxage` are dropped, `max-age` stays, the existing
     * `Vary` values are kept and `Authorization` is appended.
     */
    #[DataProvider('discoveryUrlsUnderAPublicCache')]
    public function testPublicCacheConfigurationDoesNotMakeThemShared(string $uri): void
    {
        $client = self::clientFor(EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_PUBLIC_CACHE);

        foreach (self::CALLERS as $caller) {
            $response = self::get($client, $uri, $caller);
            self::assertPrivateAndVaryingByAuthorization($response, $caller);
            self::assertSame('max-age=60, private', $response->headers->get('Cache-Control'), $caller);
            self::assertSame(['Accept', 'Authorization'], $response->getVary(), $caller);
        }
    }

    /**
     * @return iterable<string, array{class-string, string, string}>
     */
    public static function filterOff(): iterable
    {
        yield 'Hydra documentation' => [HydraFilterTestKernel::class, HydraFilterTestKernel::ENV_FILTER_OFF, '/api/docs.jsonld'];
        yield 'entrypoint' => [HydraFilterTestKernel::class, HydraFilterTestKernel::ENV_FILTER_OFF, '/api'];
        yield 'entrypoint, HAL' => [EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER_OFF, '/api/index.jsonhal'];
        yield 'entrypoint, JSON:API' => [EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER_OFF, '/api/index.jsonapi'];
        yield 'entrypoint context' => [EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER_OFF, '/api/contexts/Entrypoint'];
        yield 'entrypoint context, .jsonld' => [EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER_OFF, '/api/contexts/Entrypoint.jsonld'];
    }

    /**
     * @param class-string<\Symfony\Component\HttpKernel\KernelInterface> $kernelClass
     */
    #[DataProvider('filterOff')]
    public function testFilterOffKeepsApiPlatformsHeaders(string $kernelClass, string $environment, string $uri): void
    {
        $client = self::clientFor($kernelClass, $environment);

        $response = self::get($client, $uri, 'member');

        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame(['Accept'], $response->getVary());
    }

    /**
     * Contexts that are the same for every caller.
     *
     * @return iterable<string, array{string}>
     */
    public static function unfilteredContexts(): iterable
    {
        yield 'class context (admin only)' => ['/api/contexts/Vault'];
        yield 'class context, .jsonld' => ['/api/contexts/Vault.jsonld'];
        yield 'Error' => ['/api/contexts/Error'];
        yield 'ConstraintViolationList' => ['/api/contexts/ConstraintViolationList'];
    }

    #[DataProvider('unfilteredContexts')]
    public function testUnfilteredContextsKeepTheirHeadersWithTheFilterOn(string $uri): void
    {
        $off = self::headersOf(self::get(self::clientFor(EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER_OFF), $uri, 'member'));
        $on = self::headersOf(self::get(self::clientFor(EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_FILTER), $uri, 'member'));

        self::assertSame($off, $on);
        self::assertSame(['Accept'], $on['vary'] ?? null);
    }

    /**
     * Under a public HTTP cache configuration they stay shared.
     */
    #[DataProvider('unfilteredContexts')]
    public function testUnfilteredContextsStaySharedUnderAPublicCache(string $uri): void
    {
        $client = self::clientFor(EntrypointFilterTestKernel::class, EntrypointFilterTestKernel::ENV_PUBLIC_CACHE);

        foreach (self::CALLERS as $caller) {
            $response = self::get($client, $uri, $caller);
            self::assertSame(200, $response->getStatusCode(), $caller . ': ' . $response->getContent());
            self::assertSame('max-age=60, public, s-maxage=120', $response->headers->get('Cache-Control'), $caller);
            self::assertSame(['Accept'], $response->getVary(), $caller);
        }
    }

    /**
     * Response headers without `Date`, which differs between two requests.
     *
     * @return array<string, list<string|null>>
     */
    private static function headersOf(Response $response): array
    {
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $headers = $response->headers->all();
        unset($headers['date']);
        ksort($headers);

        return $headers;
    }

    /**
     * @param class-string<\Symfony\Component\HttpKernel\KernelInterface> $kernelClass
     */
    private static function clientFor(string $kernelClass, string $environment): KernelBrowser
    {
        self::ensureKernelShutdown();
        self::$kernelClass = $kernelClass;

        return static::createClient(['environment' => $environment, 'debug' => true]);
    }

    /**
     * @param array<string, string> $server
     */
    private static function get(KernelBrowser $client, string $uri, string $caller, array $server = []): Response
    {
        $credentials = self::ANONYMOUS === $caller ? [] : ['PHP_AUTH_USER' => $caller, 'PHP_AUTH_PW' => $caller];
        $client->request('GET', $uri, [], [], $credentials + $server);

        return $client->getResponse();
    }

    private static function assertPrivateAndVaryingByAuthorization(Response $response, string $caller): void
    {
        self::assertSame(200, $response->getStatusCode(), $caller . ': ' . $response->getContent());
        self::assertTrue($response->headers->hasCacheControlDirective('private'), $caller);
        self::assertFalse($response->headers->hasCacheControlDirective('public'), $caller);
        self::assertFalse($response->headers->hasCacheControlDirective('s-maxage'), $caller);
        self::assertContains('Authorization', $response->getVary(), $caller);
    }
}

// - revised 2026-12-02 (JSON-LD context of the entrypoint marked private)
