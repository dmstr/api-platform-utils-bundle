<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi;

use Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException;

/**
 * Drops the cached OpenAPI documents after a state change the documents
 * depend on (e.g. data a decorator of the OpenAPI factory reads), so that
 * the next read builds them anew.
 *
 * One call drops both stages of the document cache, the unfiltered
 * document and the filtered document of every grant set, for every
 * `base_url` and `spec_version`, and also the entries another container
 * build (another `container.build_id`, e.g. a worker or console process
 * next to the web process) wrote to the same storage. It works through a
 * cache tag, never through cache keys, so the caller needs to know neither.
 *
 * Always registered and autowirable through this interface, also when
 * there is nothing to drop: with `openapi.cache_lifetime: 0` and with
 * `discovery.filter_operations_by_security: false` the call does nothing.
 *
 * Limits:
 *
 * - call it after the transaction that changed the state has committed: a
 *   document built from uncommitted state in between would be cached;
 * - an invalidation that races with a build in progress can be followed by
 *   an entry built from the old state; it lives until the next
 *   invalidation or until it expires (`openapi.cache_lifetime`);
 * - changes made past the application (direct database edits, another
 *   system) are not seen; nothing calls this method by itself;
 * - only the OpenAPI document is dropped, not the resource metadata, the
 *   Hydra documentation or the JSON-LD context of the entrypoint.
 */
interface OpenApiDocumentInvalidatorInterface
{
    /**
     * @throws CachePoolNotTagAwareException when the cache pool in use is
     *                                       not tag-aware (the service
     *                                       `dmstr_api_platform_utils.cache.openapi`
     *                                       was replaced by such a pool, or
     *                                       `openapi.cache_pool` names such
     *                                       a pool whose class could not be
     *                                       checked at container build);
     *                                       set a tag-aware pool through
     *                                       `openapi.cache_pool`
     * @throws \RuntimeException             when the pool reports that the
     *                                       invalidation could not be stored
     */
    public function invalidate(): void;
}
