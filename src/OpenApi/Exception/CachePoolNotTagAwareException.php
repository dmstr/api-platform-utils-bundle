<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Exception;

use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * The OpenAPI documents cannot be invalidated because the cache pool in use
 * does not implement {@see TagAwareCacheInterface}. That happens when the
 * service `dmstr_api_platform_utils.cache.openapi` was replaced by such a
 * pool, or when `dmstr_api_platform_utils.openapi.cache_pool` names such a
 * pool whose class could not be checked at container build (a factory
 * without a class, or with an interface as class). A configuration error,
 * fixed by setting a tag-aware pool through
 * `dmstr_api_platform_utils.openapi.cache_pool`.
 */
final class CachePoolNotTagAwareException extends \LogicException
{
    public static function forPool(object $pool): self
    {
        return new self(\sprintf(
            'The OpenAPI documents cannot be invalidated: the cache pool "%s" (%s) is not tag-aware (it does not implement %s). Use a tag-aware pool (e.g. a FrameworkBundle cache pool with "tags: true") and set its service id as "dmstr_api_platform_utils.openapi.cache_pool".',
            OpenApiDocumentCache::POOL,
            $pool::class,
            TagAwareCacheInterface::class,
        ));
    }
}
