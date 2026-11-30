<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Decorates `api_platform.openapi.factory` so that the OpenAPI document
 * (`/api/docs.jsonopenapi`, Swagger UI) lists only the operations the
 * current caller may use: both the operation's `security` expression and
 * the matching firewall `access_control` rule must allow the current token
 * (see {@see GrantSetResolver} and {@see OpenApiDocumentFilter}).
 *
 * Registered with {@see self::DECORATION_PRIORITY}, far below the other
 * known decorators (JwtSecurityDecorator at -10, others at 0), so it wraps
 * them all and filters the final document, including paths and security
 * schemes they add.
 *
 * Without a main request (console, `api:openapi:export`) the document is
 * returned unfiltered: there is no caller to filter for. The request is
 * taken from the request stack, not from `$context`, because Swagger UI's
 * provider calls the factory without a request in the context.
 *
 * With an {@see OpenApiDocumentCache} (registered unless
 * `openapi.cache_lifetime` is 0) the build is cached in two stages: the
 * user-independent unfiltered document, then the filtered document per
 * grant set hash. The grant set itself is resolved on every request; only
 * document builds are cached. The no-request path uses the unfiltered
 * entry only, which is the same document a request starts from, so it
 * neither reads nor writes a filtered entry. A context with `filter_tags`
 * is built uncached.
 */
final class SecurityFilteredOpenApiFactory implements OpenApiFactoryInterface
{
    /**
     * Decoration priority: lower runs later (outermost). Far below the
     * priorities of the other OpenAPI factory decorators in use.
     */
    public const int DECORATION_PRIORITY = -1000;

    public function __construct(
        private readonly OpenApiFactoryInterface $decorated,
        private readonly GrantSetResolver $grantSetResolver,
        private readonly OpenApiDocumentFilter $documentFilter,
        private readonly RequestStack $requestStack,
        private readonly ?OpenApiDocumentCache $documentCache = null,
    ) {
    }

    public function __invoke(array $context = []): OpenApi
    {
        $build = fn (): OpenApi => ($this->decorated)($context);
        $document = null !== $this->documentCache ? $this->documentCache->unfiltered($context, $build) : $build();

        $request = $this->requestStack->getMainRequest();
        if (null === $request) {
            return $document;
        }

        $grantSet = $this->grantSetResolver->resolve($document, $request);
        $filter = fn (): OpenApi => $this->documentFilter->filter($document, $grantSet);

        return null !== $this->documentCache ? $this->documentCache->filtered($context, $grantSet, $filter) : $filter();
    }
}

// - revised 2026-11-30 (cache per grant set)
