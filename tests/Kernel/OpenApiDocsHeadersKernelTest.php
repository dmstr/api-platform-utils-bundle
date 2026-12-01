<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Dmstr\ApiPlatformUtils\EventListener\OpenApiDocsCacheHeadersListener;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\SwaggerUiPreselectionProcessor;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Response;

/**
 * Response headers of the per-caller discovery documents (OpenAPI, Swagger
 * UI, Hydra documentation, entrypoint) with API Platform's
 * `http_cache.public: true` and `shared_max_age` set (see
 * {@see SecurityTestKernel}), and the kernel with the filter switched off.
 */
final class OpenApiDocsHeadersKernelTest extends OpenApiFilterKernelTestCase
{
    private const array FILTER_SERVICES = [
        SecurityFilteredOpenApiFactory::class,
        GrantSetResolver::class,
        OpenApiDocumentFilter::class,
        OpenApiDocumentCache::class,
        OpenApiDocumentCache::POOL,
        OpenApiDocsCacheHeadersListener::class,
        SwaggerUiPreselectionProcessor::class,
    ];

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function perCallerDocumentation(): iterable
    {
        yield 'OpenAPI document' => ['/api/docs.jsonopenapi', []];
        yield 'Swagger UI on /api/docs' => ['/api/docs', ['HTTP_ACCEPT' => 'text/html']];
        yield 'Swagger UI on a resource URL' => ['/api/pamphlets', ['HTTP_ACCEPT' => 'text/html']];
        yield 'Hydra documentation' => ['/api/docs.jsonld', []];
        yield 'Hydra documentation, negotiated' => ['/api/docs', ['HTTP_ACCEPT' => 'application/ld+json']];
        yield 'entrypoint' => ['/api', []];
        yield 'entrypoint, JSON-LD' => ['/api/index.jsonld', []];
        yield 'entrypoint, HTML' => ['/api', ['HTTP_ACCEPT' => 'text/html']];
        yield 'entrypoint, index.html' => ['/api/index.html', []];
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('perCallerDocumentation')]
    public function testPerCallerDocumentationIsPrivateAndVariesByAuthorization(string $uri, array $server): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        foreach ([self::ANONYMOUS, 'member'] as $caller) {
            $response = self::get($client, $uri, $caller, $server);
            self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
            self::assertTrue($response->headers->hasCacheControlDirective('private'), $caller);
            self::assertFalse($response->headers->hasCacheControlDirective('public'), $caller);
            self::assertFalse($response->headers->hasCacheControlDirective('s-maxage'), $caller);
            self::assertContains('Authorization', $response->getVary(), $caller);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function hydraDocumentationAndEntrypoint(): iterable
    {
        yield 'Hydra documentation' => ['/api/docs.jsonld'];
        yield 'entrypoint' => ['/api'];
        yield 'entrypoint, JSON-LD' => ['/api/index.jsonld'];
    }

    /**
     * Formerly `testHydraDocumentationIsUntouched`: `public` and `s-maxage`
     * from `http_cache` are dropped, `max-age` stays, `Vary: Accept` is
     * kept and `Authorization` appended.
     */
    #[DataProvider('hydraDocumentationAndEntrypoint')]
    public function testHydraDocumentationAndEntrypointArePrivateAndKeepMaxAge(string $uri): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        foreach ([self::ANONYMOUS, 'member'] as $caller) {
            $response = self::get($client, $uri, $caller);
            self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
            self::assertSame('max-age=60, private', $response->headers->get('Cache-Control'), $caller);
            self::assertSame(['Accept', 'Authorization'], $response->getVary(), $caller);
        }
    }

    /**
     * @return iterable<string, array{string, array<string, string>}>
     */
    public static function documentationUrls(): iterable
    {
        yield 'OpenAPI document' => ['/api/docs.jsonopenapi', []];
        yield 'Hydra documentation' => ['/api/docs.jsonld', []];
        yield 'entrypoint' => ['/api', []];
        yield 'entrypoint, JSON-LD' => ['/api/index.jsonld', []];
    }

    /**
     * @param array<string, string> $server
     */
    #[DataProvider('documentationUrls')]
    public function testFilterOffKeepsApiPlatformsHeaders(string $uri, array $server): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER_OFF);

        self::assertApiPlatformDefaults(self::get($client, $uri, 'member', $server));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function filterSwitch(): iterable
    {
        yield 'on' => [SecurityTestKernel::ENV_FILTER, true];
        yield 'off' => [SecurityTestKernel::ENV_FILTER_OFF, false];
    }

    #[DataProvider('filterSwitch')]
    public function testFilterServicesExistOnlyWithTheFilterOn(string $environment, bool $registered): void
    {
        $container = self::clientFor($environment)->getContainer();

        foreach (self::FILTER_SERVICES as $id) {
            self::assertSame($registered, $container->has($id), $id);
        }
    }

    /**
     * With the filter off, every caller gets the document the console
     * export of the filtering kernel produces (the unfiltered one).
     */
    public function testFilterOffServesTheUnfilteredDocument(): void
    {
        $kernel = self::bootKernel(['environment' => SecurityTestKernel::ENV_FILTER]);
        $tester = new CommandTester((new Application($kernel))->find('api:openapi:export'));
        self::assertSame(0, $tester->execute([]));
        $unfiltered = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        $client = self::clientFor(SecurityTestKernel::ENV_FILTER_OFF);
        foreach ([self::ANONYMOUS, 'member', 'admin'] as $caller) {
            self::assertSame($unfiltered, self::documentFor($client, $caller), $caller);
        }
    }

    /**
     * `public` and `s-maxage` from the fixture's `http_cache` settings, no
     * `Vary: Authorization`.
     */
    private static function assertApiPlatformDefaults(Response $response): void
    {
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertTrue($response->headers->hasCacheControlDirective('public'));
        self::assertSame('120', $response->headers->getCacheControlDirective('s-maxage'));
        self::assertNotContains('Authorization', $response->getVary());
    }
}

// - revised 2026-11-30 (Hydra documentation and entrypoint marked private)
