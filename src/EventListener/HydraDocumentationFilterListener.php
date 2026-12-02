<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:24:40 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\EventListener;

use ApiPlatform\Metadata\HttpOperation;
use Dmstr\ApiPlatformUtils\Hydra\DocumentedOperationMap;
use Dmstr\ApiPlatformUtils\Hydra\HydraDocumentationFilter;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationAccessMemo;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Shows each caller of the Hydra documentation (`/api/docs.jsonld`, and
 * `/api/docs` negotiated to JSON-LD) only the operations the caller may
 * execute, decided by {@see OperationAccessDecider} (`security` expression
 * plus `access_control`), the same rule as the OpenAPI filter.
 *
 * Applies to every successful (2xx) JSON-LD response of the route
 * `api_doc` with a body. Maps the unmodified document with
 * {@see DocumentedOperationMap} first, then lets
 * {@see HydraDocumentationFilter} remove what the caller may not see. A body
 * that is no JSON object, or a document of a shape the filter does not
 * understand (e.g. without the `hydra:` prefix), is replaced by an empty
 * document, never passed through.
 *
 * Runs after the enrichment of
 * {@see \Dmstr\ApiPlatformUtils\EventSubscriber\HydraDocumentationSubscriber}
 * (-32) and before the cache headers of
 * {@see OpenApiDocsCacheHeadersListener} (-1010). The only header it
 * touches is the ETag: API Platform computed it from the unfiltered body,
 * so whenever the body is replaced and the response carries an ETag, it is
 * recomputed from the final body the way API Platform does
 * (`xxh3`, strong). Without that, callers with different documents would
 * share one ETag. With `cache_headers.etag: false` none is added.
 *
 * Keeps no per-caller state: one {@see OperationAccessMemo} per response,
 * dropped afterwards.
 */
final class HydraDocumentationFilterListener implements EventSubscriberInterface
{
    public const int PRIORITY = -40;

    private const string ROUTE = 'api_doc';

    public function __construct(
        private readonly DocumentedOperationMap $documentedOperationMap,
        private readonly OperationAccessDecider $accessDecider,
        private readonly HydraDocumentationFilter $filter,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['filter', self::PRIORITY],
        ];
    }

    public function filter(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (self::ROUTE !== $request->attributes->get('_route')) {
            return;
        }

        $response = $event->getResponse();
        if (!$response->isSuccessful()
            || !str_contains(strtolower((string) $response->headers->get('Content-Type', '')), 'application/ld+json')) {
            return;
        }

        $body = $response->getContent();
        if (false === $body || '' === $body) {
            return;
        }

        try {
            $document = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $document = null;
        }

        if (!HydraDocumentationFilter::isFilterable($document)) {
            self::replaceContent($response, self::encode(HydraDocumentationFilter::emptyDocument($document)));

            return;
        }

        try {
            // Before anything is removed: the matches refer to positions.
            $matches = $this->documentedOperationMap->resolve($document);
            $memo = new OperationAccessMemo();
            $result = $this->filter->filter(
                $document,
                $matches,
                fn (HttpOperation $operation): bool => $this->accessDecider->isGranted($operation, $request, $memo),
            );
            $filtered = $result->document;
        } catch (\Throwable) {
            $filtered = HydraDocumentationFilter::emptyDocument($document);
        }

        self::replaceContent($response, self::encode($filtered));
    }

    /**
     * Sets the body and, if the response already carries an ETag, replaces
     * it by the one API Platform's AddHeadersProcessor computes for it.
     */
    private static function replaceContent(Response $response, string $content): void
    {
        $response->setContent($content);
        if (null !== $response->getEtag()) {
            $response->setEtag(hash('xxh3', $content));
        }
    }

    /**
     * @param array<mixed> $document
     */
    private static function encode(array $document): string
    {
        $json = json_encode($document);
        if (false !== $json) {
            return $json;
        }

        return (string) json_encode(HydraDocumentationFilter::emptyDocument($document), \JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}

// - revised 2026-12-02 (ETag recomputed from the filtered body)
