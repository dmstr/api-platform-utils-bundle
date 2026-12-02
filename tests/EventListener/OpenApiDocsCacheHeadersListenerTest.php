<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:11:49 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\EventListener;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\EventListener\OpenApiDocsCacheHeadersListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class OpenApiDocsCacheHeadersListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string|null, 1: string}>
     */
    public static function openApiDocsResponses(): iterable
    {
        yield 'jsonopenapi' => ['jsonopenapi', 'application/vnd.openapi+json; charset=utf-8'];
        yield 'yamlopenapi' => ['yamlopenapi', 'application/vnd.openapi+yaml; charset=utf-8'];
        yield 'json (OpenAPI in DocumentationAction)' => ['json', 'application/json'];
        yield 'html (Swagger UI / ReDoc)' => ['html', 'text/html; charset=UTF-8'];
        yield 'negotiated openapi json' => [null, 'application/vnd.openapi+json; charset=utf-8'];
        yield 'negotiated yaml' => [null, 'application/vnd.openapi+yaml'];
        yield 'negotiated html' => [null, 'text/html; charset=UTF-8'];
    }

    #[DataProvider('openApiDocsResponses')]
    public function testOpenApiDocsBecomePrivateAndVaryByAuthorization(?string $format, string $contentType): void
    {
        $response = $this->sharedResponse($contentType);

        $this->dispatch($this->docsRequest($format), $response);

        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
        self::assertFalse($response->headers->hasCacheControlDirective('s-maxage'));
        self::assertSame(['Accept', 'Origin', 'Authorization'], $response->getVary());
    }

    public function testMaxAgeIsKept(): void
    {
        $response = $this->sharedResponse('application/vnd.openapi+json');

        $this->dispatch($this->docsRequest('jsonopenapi'), $response);

        self::assertSame('600', $response->headers->getCacheControlDirective('max-age'));
    }

    public function testAuthorizationIsNotAddedTwice(): void
    {
        $response = $this->sharedResponse('application/vnd.openapi+json');
        $response->setVary(['Accept', 'authorization']);

        $this->dispatch($this->docsRequest('jsonopenapi'), $response);

        self::assertSame(['Accept', 'authorization'], $response->getVary());
    }

    public function testResponseWithoutCacheHeadersBecomesPrivate(): void
    {
        $response = new Response('{}', 200, ['Content-Type' => 'application/vnd.openapi+json']);

        $this->dispatch($this->docsRequest('jsonopenapi'), $response);

        // Symfony's conservative default stays effective
        self::assertSame('no-cache, private', $response->headers->get('Cache-Control'));
        self::assertSame(['Authorization'], $response->getVary());
    }

    public function testOtherDirectivesAreKept(): void
    {
        $response = new Response('{}', 200, ['Content-Type' => 'application/vnd.openapi+json']);
        $response->headers->set('Cache-Control', 'public, s-maxage=3600, max-age=0, must-revalidate');

        $this->dispatch($this->docsRequest('jsonopenapi'), $response);

        self::assertSame('max-age=0, must-revalidate, private', $response->headers->get('Cache-Control'));
    }

    /**
     * @return iterable<string, array{0: string|null, 1: string}>
     */
    public static function hydraDocumentationResponses(): iterable
    {
        yield 'jsonld' => ['jsonld', 'application/ld+json; charset=utf-8'];
        yield 'negotiated jsonld' => [null, 'application/ld+json; charset=utf-8'];
    }

    #[DataProvider('hydraDocumentationResponses')]
    public function testHydraDocumentationBecomesPrivateAndVariesByAuthorization(?string $format, string $contentType): void
    {
        $response = $this->sharedResponse($contentType);

        $this->dispatch($this->docsRequest($format), $response);

        self::assertPrivateAndVaryingByAuthorization($response);
    }

    public function testNegotiatedDocsWithAnUnknownMediaTypeAreUntouched(): void
    {
        $response = $this->sharedResponse('application/xml');
        $before = $response->headers->all();

        $this->dispatch($this->docsRequest(null), $response);

        self::assertSame($before, $response->headers->all());
    }

    /**
     * @return iterable<string, array{0: string, 1: string|null, 2: string}>
     */
    public static function entrypointResponses(): iterable
    {
        yield '/api (negotiated JSON-LD)' => ['/api', null, 'application/ld+json; charset=utf-8'];
        yield '/api/index.jsonld' => ['/api/index.jsonld', 'jsonld', 'application/ld+json; charset=utf-8'];
        yield '/api/index.jsonhal' => ['/api/index.jsonhal', 'jsonhal', 'application/hal+json; charset=utf-8'];
        yield '/api/index.jsonapi' => ['/api/index.jsonapi', 'jsonapi', 'application/vnd.api+json; charset=utf-8'];
        yield '/api/index.html' => ['/api/index.html', 'html', 'text/html; charset=UTF-8'];
        yield '/api/index.json' => ['/api/index.json', 'json', 'application/json'];
    }

    #[DataProvider('entrypointResponses')]
    public function testEntrypointBecomesPrivateAndVariesByAuthorizationInEveryFormat(string $uri, ?string $format, string $contentType): void
    {
        $request = Request::create('https://api.example.test' . $uri);
        $request->attributes->set('_route', 'api_entrypoint');
        $request->attributes->set('_format', $format);
        $request->attributes->set('index', 'index');
        $response = $this->sharedResponse($contentType);

        $this->dispatch($request, $response);

        self::assertPrivateAndVaryingByAuthorization($response);
        self::assertSame('600', $response->headers->getCacheControlDirective('max-age'));
    }

    public function testEntrypointSubRequestIsIgnored(): void
    {
        $request = Request::create('https://api.example.test/api');
        $request->attributes->set('_route', 'api_entrypoint');
        $response = $this->sharedResponse('application/ld+json');
        $before = $response->headers->all();

        $this->dispatch($request, $response, HttpKernelInterface::SUB_REQUEST);

        self::assertSame($before, $response->headers->all());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function entrypointContexts(): iterable
    {
        yield '/api/contexts/Entrypoint' => ['/api/contexts/Entrypoint'];
        yield '/api/contexts/Entrypoint.jsonld' => ['/api/contexts/Entrypoint.jsonld'];
    }

    #[DataProvider('entrypointContexts')]
    public function testEntrypointContextBecomesPrivateAndVariesByAuthorization(string $uri): void
    {
        $response = $this->sharedResponse('application/ld+json; charset=utf-8');

        $this->dispatch($this->contextRequest($uri, 'Entrypoint'), $response);

        self::assertPrivateAndVaryingByAuthorization($response);
        self::assertSame('600', $response->headers->getCacheControlDirective('max-age'));
    }

    public function testEntrypointContextSubRequestIsIgnored(): void
    {
        $response = $this->sharedResponse('application/ld+json');
        $before = $response->headers->all();

        $this->dispatch($this->contextRequest('/api/contexts/Entrypoint.jsonld', 'Entrypoint'), $response, HttpKernelInterface::SUB_REQUEST);

        self::assertSame($before, $response->headers->all());
    }

    /**
     * Contexts that are the same for every caller.
     *
     * @return iterable<string, array{0: string}>
     */
    public static function otherContexts(): iterable
    {
        yield 'class context' => ['Revier'];
        yield 'Error' => ['Error'];
        yield 'ConstraintViolationList' => ['ConstraintViolationList'];
        yield 'lower-case entrypoint' => ['entrypoint'];
    }

    #[DataProvider('otherContexts')]
    public function testOtherContextsAreUntouched(string $shortName): void
    {
        $response = $this->sharedResponse('application/ld+json');
        $before = $response->headers->all();

        $this->dispatch($this->contextRequest('/api/contexts/' . $shortName . '.jsonld', $shortName), $response);

        self::assertSame($before, $response->headers->all());
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function otherRoutes(): iterable
    {
        yield 'genid' => ['api_genid', 'application/ld+json'];
        yield 'validation errors' => ['api_validation_errors', 'application/ld+json'];
        yield 'no route' => ['', 'application/ld+json'];
    }

    /**
     * Carries `shortName` `Entrypoint`: only the context route reads it.
     */
    #[DataProvider('otherRoutes')]
    public function testOtherRoutesAreUntouched(string $route, string $contentType): void
    {
        $request = Request::create('https://api.example.test/api/contexts/Entrypoint.jsonld');
        if ('' !== $route) {
            $request->attributes->set('_route', $route);
        }
        $request->attributes->set('_format', 'jsonld');
        $request->attributes->set('shortName', 'Entrypoint');
        $request->setRequestFormat('jsonld');
        $response = $this->sharedResponse($contentType);
        $before = $response->headers->all();

        $this->dispatch($request, $response);

        self::assertSame($before, $response->headers->all());
    }

    public function testOrdinaryApiResponseIsUntouched(): void
    {
        $request = Request::create('https://api.example.test/api/things');
        $request->attributes->set('_route', '_api_/things{._format}_get_collection');
        $request->attributes->set('_format', 'jsonld');
        $request->attributes->set('_api_operation', new GetCollection(class: 'App\\Thing'));
        $request->setRequestFormat('jsonld');
        $response = $this->sharedResponse('application/ld+json; charset=utf-8');
        $before = $response->headers->all();

        $this->dispatch($request, $response);

        self::assertSame($before, $response->headers->all());
    }

    public function testOrdinaryHtmlResponseOutsideTheDocsIsUntouched(): void
    {
        $request = Request::create('https://api.example.test/some/page');
        $request->attributes->set('_route', 'some_page');
        $request->setRequestFormat('html');
        $response = $this->sharedResponse('text/html; charset=UTF-8');
        $before = $response->headers->all();

        $this->dispatch($request, $response);

        self::assertSame($before, $response->headers->all());
    }

    public function testSwaggerUiOnAResourceUrlBecomesPrivate(): void
    {
        // SwaggerUiProvider replaces _api_operation with a Get on OpenApi::class
        // and renders Swagger UI for text/html requests of any operation
        $request = Request::create('https://api.example.test/api/things', server: ['HTTP_ACCEPT' => 'text/html']);
        $request->attributes->set('_route', '_api_/things{._format}_get_collection');
        $request->attributes->set('_api_requested_operation', new GetCollection(class: 'App\\Thing'));
        $request->attributes->set('_api_operation', new Get(class: OpenApi::class, processor: 'api_platform.swagger_ui.processor'));
        $request->setRequestFormat('html');
        $response = $this->sharedResponse('text/html; charset=UTF-8');

        $this->dispatch($request, $response);

        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
        self::assertFalse($response->headers->hasCacheControlDirective('s-maxage'));
        self::assertSame(['Accept', 'Origin', 'Authorization'], $response->getVary());
    }

    public function testSubRequestIsIgnored(): void
    {
        $response = $this->sharedResponse('application/vnd.openapi+json');
        $before = $response->headers->all();

        $this->dispatch($this->docsRequest('jsonopenapi'), $response, HttpKernelInterface::SUB_REQUEST);

        self::assertSame($before, $response->headers->all());
    }

    public function testRunsLate(): void
    {
        self::assertLessThan(-255, OpenApiDocsCacheHeadersListener::PRIORITY);
    }

    private static function assertPrivateAndVaryingByAuthorization(Response $response): void
    {
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
        self::assertFalse($response->headers->hasCacheControlDirective('s-maxage'));
        self::assertSame(['Accept', 'Origin', 'Authorization'], $response->getVary());
    }

    private function docsRequest(?string $format): Request
    {
        $request = Request::create('https://api.example.test/api/docs' . (null === $format ? '' : '.' . $format));
        $request->attributes->set('_route', 'api_doc');
        $request->attributes->set('_format', $format);

        return $request;
    }

    /**
     * A request as the router leaves it for `api_jsonld_context`, which
     * defaults `_format` to `jsonld` also without the `.jsonld` suffix.
     */
    private function contextRequest(string $uri, string $shortName): Request
    {
        $request = Request::create('https://api.example.test' . $uri);
        $request->attributes->set('_route', 'api_jsonld_context');
        $request->attributes->set('_format', 'jsonld');
        $request->attributes->set('shortName', $shortName);
        $request->setRequestFormat('jsonld');

        return $request;
    }

    /**
     * A response as AddHeadersProcessor leaves it with the global
     * `api_platform.http_cache` defaults (public, s_maxage, vary).
     */
    private function sharedResponse(string $contentType): Response
    {
        $response = new Response('{}', 200, ['Content-Type' => $contentType]);
        $response->setCache(['public' => true, 'max_age' => 600, 's_maxage' => 3600]);
        $response->setVary(['Accept', 'Origin']);

        return $response;
    }

    private function dispatch(Request $request, Response $response, int $type = HttpKernelInterface::MAIN_REQUEST): void
    {
        $event = new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, $type, $response);

        (new OpenApiDocsCacheHeadersListener())->onKernelResponse($event);
    }
}

// - revised 2026-11-30 (Hydra documentation and entrypoint marked private)
// - revised 2026-12-02 (JSON-LD context of the entrypoint marked private)
