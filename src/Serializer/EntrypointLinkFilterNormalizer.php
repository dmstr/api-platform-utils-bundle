<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Serializer;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationAccessMemo;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Removes from the API entrypoint (`/api`, `/api/index.<format>`) every
 * link the current caller may not follow. Decorates API Platform's
 * entrypoint normalizers of JSON-LD, HAL and JSON:API; the same rule as the
 * OpenAPI filter decides ({@see OperationAccessDecider}: `security`
 * expression plus the firewall's `access_control`).
 *
 * The formats link different operations of a resource with several
 * collection operations (JSON-LD the first one not hidden from Hydra, HAL
 * the last one, JSON:API the last one without URI variables), and API
 * Platform may link another operation's URL (status 301). The filter
 * therefore judges the EMITTED URL, never the metadata: the URL is matched
 * to its route, and the link stays only if every API Platform GET operation
 * served at that route's path is granted. Nothing falls back to another
 * allowed operation, so the link lists of the formats may differ.
 *
 * Fails closed: a URL that is not a string, has a foreign host, lies
 * outside the request's base URL, matches no route, matches a route that
 * is no API Platform operation (e.g. a skolem IRI) or whose operation
 * cannot be loaded is dropped; without a current request every link is
 * dropped.
 *
 * Where the links live (all other members stay untouched):
 * - `jsonld`: top-level members except `@*` (`@context`, `@id`, `@type`);
 * - `jsonhal`: `_links` except `self`;
 * - `jsonapi`: `links` except `self`.
 *
 * Matching uses a fresh {@see RequestContext} per call, the shared router
 * context is never modified. The access memo, the route index and the
 * decisions live only for one normalize call: no per-caller state survives
 * the request (safe in worker mode).
 */
final class EntrypointLinkFilterNormalizer implements NormalizerInterface
{
    public function __construct(
        private readonly NormalizerInterface $decorated,
        private readonly OperationAccessDecider $accessDecider,
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadataFactory,
        private readonly RouterInterface $router,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        $normalized = $this->decorated->normalize($data, $format, $context);
        if (!\is_array($normalized)) {
            return $normalized;
        }

        $isAllowed = $this->linkJudge();

        switch ($format) {
            case 'jsonld':
                foreach ($normalized as $key => $value) {
                    if (!str_starts_with((string) $key, '@') && !$isAllowed($value)) {
                        unset($normalized[$key]);
                    }
                }
                break;
            case 'jsonhal':
                if (\is_array($normalized['_links'] ?? null)) {
                    $normalized['_links'] = $this->filterLinks($normalized['_links'], static fn (mixed $link): mixed => \is_array($link) ? ($link['href'] ?? null) : null, $isAllowed);
                }
                break;
            case 'jsonapi':
                if (\is_array($normalized['links'] ?? null)) {
                    $normalized['links'] = $this->filterLinks($normalized['links'], static fn (mixed $link): mixed => $link, $isAllowed);
                }
                break;
        }

        return $normalized;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->decorated->supportsNormalization($data, $format, $context);
    }

    public function getSupportedTypes(?string $format): array
    {
        return $this->decorated->getSupportedTypes($format);
    }

    /**
     * Removes the denied links of a link object; `self` stays.
     *
     * @param array<mixed>           $links
     * @param \Closure(mixed): mixed $urlOf
     * @param \Closure(mixed): bool  $isAllowed
     *
     * @return array<mixed>
     */
    private function filterLinks(array $links, \Closure $urlOf, \Closure $isAllowed): array
    {
        foreach ($links as $key => $link) {
            if ('self' !== $key && !$isAllowed($urlOf($link))) {
                unset($links[$key]);
            }
        }

        return $links;
    }

    /**
     * Decision function for the links of ONE normalize call: decisions,
     * access memo and route index are local to it.
     *
     * @return \Closure(mixed): bool
     */
    private function linkJudge(): \Closure
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request) {
            return static fn (mixed $url): bool => false;
        }

        $memo = new OperationAccessMemo();
        $decisions = [];
        $routes = null;
        $pathIndex = null;

        return function (mixed $url) use ($request, $memo, &$decisions, &$routes, &$pathIndex): bool {
            if (!\is_string($url)) {
                return false;
            }
            if (isset($decisions[$url])) {
                return $decisions[$url];
            }

            try {
                $routes ??= $this->router->getRouteCollection();
                $pathIndex ??= self::pathIndex($routes);

                return $decisions[$url] = $this->isUrlGranted($url, $request, $routes, $pathIndex, $memo);
            } catch (\Throwable) {
                return $decisions[$url] = false;
            }
        };
    }

    /**
     * @param array<string, list<array{0: string, 1: string}>> $pathIndex
     */
    private function isUrlGranted(string $url, Request $request, RouteCollection $routes, array $pathIndex, OperationAccessMemo $memo): bool
    {
        $pathInfo = self::pathInfoOf($url, $request);
        if (null === $pathInfo) {
            return false;
        }

        $context = (new RequestContext())->fromRequest($request);
        $context->setBaseUrl('');
        $context->setMethod('GET');
        $context->setPathInfo($pathInfo);
        $context->setQueryString('');

        $attributes = (new UrlMatcher($routes, $context))->match($pathInfo);
        $route = $routes->get((string) ($attributes['_route'] ?? ''));
        if (null === $route
            || !\is_string($attributes['_api_resource_class'] ?? null)
            || !\is_string($attributes['_api_operation_name'] ?? null)
        ) {
            return false;
        }

        // every GET operation served at the path, as in the OpenAPI document
        $operations = $pathIndex[self::normalizedPath($route->getPath())] ?? [];
        $operations[] = [$attributes['_api_resource_class'], $attributes['_api_operation_name']];

        foreach ($operations as [$resourceClass, $operationName]) {
            $operation = $this->resourceMetadataFactory->create($resourceClass)->getOperation($operationName);
            if (!$operation instanceof HttpOperation
                || 'GET' !== strtoupper($operation->getMethod())
                || !$this->accessDecider->isGranted($operation, $request, $memo)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Path of the URL relative to the application: scheme, host and the
     * request's base URL (e.g. the script name `/index.php`) removed. Null
     * for a URL the application does not serve.
     */
    private static function pathInfoOf(string $url, Request $request): ?string
    {
        $parts = parse_url($url);
        if (false === $parts) {
            return null;
        }
        if (isset($parts['host']) && strtolower($parts['host']) !== strtolower($request->getHost())) {
            return null;
        }

        $path = $parts['path'] ?? '';
        if (!str_starts_with($path, '/')) {
            return null;
        }

        $baseUrl = $request->getBaseUrl();
        if ('' !== $baseUrl) {
            if ($path !== $baseUrl && !str_starts_with($path, $baseUrl . '/')) {
                return null;
            }
            $path = substr($path, \strlen($baseUrl));
        }

        return '' === $path ? '/' : $path;
    }

    /**
     * API Platform GET operations by route path (format suffix removed).
     *
     * @return array<string, list<array{0: string, 1: string}>>
     */
    private static function pathIndex(RouteCollection $routes): array
    {
        $index = [];
        foreach ($routes as $route) {
            $resourceClass = $route->getDefault('_api_resource_class');
            $operationName = $route->getDefault('_api_operation_name');
            $methods = $route->getMethods();
            if (!\is_string($resourceClass) || !\is_string($operationName) || ([] !== $methods && !\in_array('GET', $methods, true))) {
                continue;
            }
            $index[self::normalizedPath($route->getPath())][] = [$resourceClass, $operationName];
        }

        return $index;
    }

    private static function normalizedPath(string $path): string
    {
        if (str_ends_with($path, '{._format}') || str_ends_with($path, '.{_format}')) {
            $path = substr($path, 0, -10);
        }

        return $path;
    }
}
