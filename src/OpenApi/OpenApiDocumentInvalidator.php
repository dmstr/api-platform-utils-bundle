<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi;

use Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Invalidates the tag {@see OpenApiDocumentCache::TAG} that every entry of
 * the document cache carries in a tag-aware pool.
 *
 * `$pool` is the pool of the document cache
 * (`dmstr_api_platform_utils.cache.openapi`); the extension passes it only
 * while the cache is active. Without it (`openapi.cache_lifetime: 0`,
 * discovery filter off) there is nothing cached and the call does nothing.
 */
final class OpenApiDocumentInvalidator implements OpenApiDocumentInvalidatorInterface
{
    public function __construct(
        private readonly ?CacheInterface $pool = null,
    ) {
    }

    public function invalidate(): void
    {
        if (null === $this->pool) {
            return;
        }

        if (!$this->pool instanceof TagAwareCacheInterface) {
            throw CachePoolNotTagAwareException::forPool($this->pool);
        }

        if (!$this->pool->invalidateTags([OpenApiDocumentCache::TAG])) {
            throw new \RuntimeException(\sprintf('The OpenAPI documents could not be invalidated: the cache pool "%s" (%s) failed to store the invalidation of its tag.', OpenApiDocumentCache::POOL, $this->pool::class));
        }
    }
}
