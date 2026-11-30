<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:11:49 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\EventListener;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\OpenApi\OpenApi;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Makes the per-caller OpenAPI documentation privately cacheable only.
 *
 * With the OpenAPI document filtered per caller
 * ({@see \Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory})
 * the response differs per `Authorization` header, but API Platform's
 * `AddHeadersProcessor` puts the global `api_platform.http_cache` defaults
 * (`public`, `s_maxage`) on the docs response too, so a shared cache could
 * serve one caller's document to another. This late `kernel.response`
 * listener forces `Cache-Control: private` (drops `public` and `s-maxage`,
 * keeps e.g. `max-age`) and appends `Vary: Authorization` (existing Vary
 * values are kept) on:
 *
 * 1. the route `api_doc` (`/docs.{_format}`) in an OpenAPI format or HTML:
 *    `jsonopenapi`, `yamlopenapi`, `json` (DocumentationAction serves
 *    OpenAPI for it) and `html` (Swagger UI, ReDoc, Scalar). The format is
 *    the `_format` route attribute; without one (`/docs` with content
 *    negotiation) DocumentationAction does not store the negotiated format
 *    on the request, so the response `Content-Type` decides. `jsonld`
 *    (`/docs.jsonld`, Hydra documentation) is left untouched;
 * 2. Swagger UI rendered on any other URL: API Platform's
 *    `SwaggerUiProvider` answers a `text/html` request of any operation
 *    (and of the entrypoint) with Swagger UI, and replaces the request
 *    attribute `_api_operation` with a `Get` on {@see OpenApi}::class
 *    (the originally requested operation moves to
 *    `_api_requested_operation`). Such a request has the request format
 *    `html` and an `_api_operation` whose class is {@see OpenApi}.
 *
 * Every other response, including sub-requests, is left untouched.
 * Registered only while the OpenAPI filter is on.
 */
final class OpenApiDocsCacheHeadersListener
{
    /** Late, after API Platform's and Symfony's own response listeners. */
    public const int PRIORITY = -1010;

    public const string DOCS_ROUTE = 'api_doc';

    /** route `_format` values of `api_doc` that serve OpenAPI or HTML */
    private const array DOCS_FORMATS = ['jsonopenapi', 'yamlopenapi', 'json', 'html'];

    /** response media types of `api_doc` that serve OpenAPI or HTML */
    private const array DOCS_MEDIA_TYPES = [
        'application/vnd.openapi+json',
        'application/vnd.openapi+yaml',
        'application/json',
        'text/html',
    ];

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();
        if (!$this->isDocsResponse($request, $response) && !$this->isSwaggerUi($request)) {
            return;
        }

        // Start from the effective (computed) header, not only the explicit
        // directives: a response without any keeps Symfony's conservative
        // `no-cache, private` instead of becoming a bare `private`.
        $directives = HeaderUtils::combine(HeaderUtils::split((string) $response->headers->get('Cache-Control', ''), ',='));
        unset($directives['public'], $directives['s-maxage']);
        $directives['private'] = true;
        $response->headers->set('Cache-Control', HeaderUtils::toString($directives, ','));

        foreach ($response->getVary() as $vary) {
            if (0 === strcasecmp($vary, 'Authorization')) {
                return;
            }
        }
        $response->setVary('Authorization', false);
    }

    private function isDocsResponse(Request $request, Response $response): bool
    {
        if (self::DOCS_ROUTE !== $request->attributes->get('_route')) {
            return false;
        }

        $format = $request->attributes->get('_format');
        if (\is_string($format) && '' !== $format) {
            return \in_array($format, self::DOCS_FORMATS, true);
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));

        return \in_array($mediaType, self::DOCS_MEDIA_TYPES, true);
    }

    private function isSwaggerUi(Request $request): bool
    {
        $operation = $request->attributes->get('_api_operation');

        return $operation instanceof Operation
            && OpenApi::class === $operation->getClass()
            // same check (and default) as SwaggerUiProvider
            && 'html' === $request->getRequestFormat();
    }
}
