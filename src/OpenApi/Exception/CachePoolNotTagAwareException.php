<?php
// file generated with AI assistance: Claude Code - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Exception;

use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * The OpenAPI documents cannot be invalidated because the cache pool in use
 * is not tag-aware: the service `dmstr_api_platform_utils.cache.openapi`
 * was replaced by a pool that does not implement
 * {@see TagAwareCacheInterface}. A configuration
 * error, fixed by configuring a tag-aware pool through
 * `dmstr_api_platform_utils.openapi.cache_pool`.
 */
final class CachePoolNotTagAwareException extends \LogicException
{
    public static function forPool(object $pool): self
    {
        return new self(\sprintf(
            'The OpenAPI documents cannot be invalidated: the cache pool "%s" (%s) is not tag-aware (it does not implement %s). Set "dmstr_api_platform_utils.openapi.cache_pool" to the service id of a tag-aware pool (e.g. a FrameworkBundle cache pool with "tags: true") instead of replacing the service "%s".',
            OpenApiDocumentCache::POOL,
            $pool::class,
            TagAwareCacheInterface::class,
            OpenApiDocumentCache::POOL,
        ));
    }
}
