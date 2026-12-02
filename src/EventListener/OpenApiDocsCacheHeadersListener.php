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
 * Makes the per-caller discovery documents privately cacheable only.
 *
 * With the discovery documents filtered per caller (OpenAPI:
 * {@see \Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory},
 * Hydra documentation: {@see HydraDocumentationFilterListener}, entrypoint:
 * {@see \Dmstr\ApiPlatformUtils\Serializer\EntrypointLinkFilterNormalizer},
 * JSON-LD context of the entrypoint:
 * {@see \Dmstr\ApiPlatformUtils\JsonLd\EntrypointContextFilter})
 * the response differs per `Authorization` header, but API Platform's
 * `AddHeadersProcessor` puts the global `api_platform.http_cache` defaults
 * (`public`, `s_maxage`) on these responses too, so a shared cache could
 * serve one caller's document to another. This late `kernel.response`
 * listener forces `Cache-Control: private` (drops `public` and `s-maxage`,
 * keeps e.g. `max-age`) and appends `Vary: Authorization` (existing Vary
 * values are kept) on:
 *
 * 1. the route `api_doc` (`/docs.{_format}`) in an OpenAPI format, HTML or
 *    JSON-LD: `jsonopenapi`, `yamlopenapi`, `json` (DocumentationAction
 *    serves OpenAPI for it), `html` (Swagger UI, ReDoc, Scalar) and
 *    `jsonld` (Hydra documentation). The format is the `_format` route
 *    attribute; without one (`/docs` with content negotiation)
 *    DocumentationAction does not store the negotiated format on the
 *    request, so the response `Content-Type` decides;
 * 2. the route `api_entrypoint` (`/`, `/index.{_format}`) in every format
 *    (JSON-LD, HAL, JSON:API, HTML, ...): the links it lists depend on the
 *    caller;
 * 3. Swagger UI rendered on any other URL: API Platform's
 *    `SwaggerUiProvider` answers a `text/html` request of any operation
 *    with Swagger UI, and replaces the request attribute `_api_operation`
 *    with a `Get` on {@see OpenApi}::class (the originally requested
 *    operation moves to `_api_requested_operation`). Such a request has the
 *    request format `html` and an `_api_operation` whose class is
 *    {@see OpenApi};
 * 4. the route `api_jsonld_context` (`/contexts/{shortName}.{_format}`)
 *    with the route attribute `shortName` exactly `Entrypoint` (with and
 *    without `.jsonld`): the keys it lists depend on the caller. Class
 *    contexts, `Error` and `ConstraintViolationList` are the same for
 *    every caller and keep their headers.
 *
 * Every other response, including sub-requests, is left untouched.
 * Registered only while `discovery.filter_operations_by_security` is on.
 */
final class OpenApiDocsCacheHeadersListener
{
    /** Late, after API Platform's and Symfony's own response listeners. */
    public const int PRIORITY = -1010;

    public const string DOCS_ROUTE = 'api_doc';

    /** every format of this route is filtered per caller */
    public const string ENTRYPOINT_ROUTE = 'api_entrypoint';

    public const string CONTEXT_ROUTE = 'api_jsonld_context';

    /** `shortName` of the only context on CONTEXT_ROUTE filtered per caller */
    public const string ENTRYPOINT_CONTEXT = 'Entrypoint';

    /** route `_format` values of `api_doc` that serve OpenAPI, HTML or Hydra */
    private const array DOCS_FORMATS = ['jsonopenapi', 'yamlopenapi', 'json', 'html', 'jsonld'];

    /** response media types of `api_doc` that serve OpenAPI, HTML or Hydra */
    private const array DOCS_MEDIA_TYPES = [
        'application/vnd.openapi+json',
        'application/vnd.openapi+yaml',
        'application/json',
        'text/html',
        'application/ld+json',
    ];

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();
        if (!$this->isDocsResponse($request, $response)
            && !$this->isEntrypoint($request)
            && !$this->isEntrypointContext($request)
            && !$this->isSwaggerUi($request)) {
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

    private function isEntrypoint(Request $request): bool
    {
        return self::ENTRYPOINT_ROUTE === $request->attributes->get('_route');
    }

    private function isEntrypointContext(Request $request): bool
    {
        return self::CONTEXT_ROUTE === $request->attributes->get('_route')
            && self::ENTRYPOINT_CONTEXT === $request->attributes->get('shortName');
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

// - revised 2026-11-30 (Hydra documentation and entrypoint marked private)
// - revised 2026-12-02 (JSON-LD context of the entrypoint marked private)
