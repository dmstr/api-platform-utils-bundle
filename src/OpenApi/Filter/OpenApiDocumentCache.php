<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:11:49 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use ApiPlatform\OpenApi\OpenApi;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Caches the OpenAPI documents built by
 * {@see \Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory} in
 * two stages:
 *
 * 1. the unfiltered document, which does not depend on the caller. It is
 *    needed first, because the grant set is resolved against its paths,
 *    including paths that other OpenAPI factory decorators add;
 * 2. the filtered document per grant set ({@see GrantSet::hash()}). Two
 *    callers with the same decisions share one entry; the key never names
 *    the caller.
 *
 * Cache keys (each a sha256 over a JSON list, with a readable prefix):
 *
 * - `openapi_unfiltered.` + sha256([build id, base_url, spec_version])
 * - `openapi_filtered.` + sha256([build id, base_url, spec_version, grant set hash])
 *
 * The context is normalized before it enters a key, so that caller input
 * cannot grow the key space:
 *
 * - `base_url`: missing or `''` becomes `'/'` (API Platform's
 *   OpenApiFactory renders both as the server `/`; SwaggerUiProvider passes
 *   `base_url ?: '/'`, DocumentationAction passes `''`). A non-string value
 *   bypasses the cache;
 * - `spec_version`: only `'3.0.0'` changes the document (OpenApiFactory's
 *   schema serializer context); every other value, including a missing,
 *   empty or unknown one, maps to `'default'`;
 * - every other context key is ignored, except `filter_tags`: a non-empty
 *   `filter_tags` (DocumentationAction and SwaggerUiProvider always pass the
 *   key, as an empty list when the query has none) bypasses the cache
 *   completely, nothing is read or written.
 *
 * The build id (`container.build_id`, set by the PhpDumper from the
 * container hash and its build time) is part of every key. The system cache
 * falls back to PhpFilesAdapter, which ignores the pool version, so without
 * it a deploy that keeps the cache directory, or a changed configuration
 * or `access_control`, could serve documents of the previous build. Any
 * rebuild of the container changes the id and misses all old entries; it
 * covers more inputs than a hash over the access map and configuration
 * would (resource metadata, voters, role hierarchy, decorators).
 *
 * A lifetime of 0 (or less) disables the cache: every call builds.
 *
 * Every entry of both stages carries the bundle-internal tag
 * {@see self::TAG} when the pool is tag-aware
 * ({@see TagAwareCacheInterface}), so all documents can be dropped at once
 * by invalidating that tag, also from another process that cannot compute
 * the keys (they contain the build id); consumers do that through
 * {@see \Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface}.
 * The bundle's default pool and a pool set through `openapi.cache_pool` are
 * tag-aware; a pool that is not (a plain adapter a consumer puts in place
 * of the service) gets the same entries untagged and cannot be invalidated.
 *
 * Assumptions and limits:
 *
 * - the unfiltered document must depend on `base_url` and `spec_version`
 *   only, also for foreign decorators of the OpenAPI factory below
 *   {@see \Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory};
 * - voters that read runtime data (time, database, request) can change
 *   their result without anything in the cache key changing, but only as
 *   far as the grant set is itself cached. It is not: the grant set is
 *   resolved on every request, so such a voter is asked every time, and a
 *   changed decision changes the hash and selects (or builds) another
 *   entry. Only document builds are cached, for at most the lifetime;
 *   anything that changes a document without changing a decision, the
 *   build id, `base_url` or `spec_version` is not seen until the entry
 *   expires.
 */
final class OpenApiDocumentCache
{
    /**
     * Service id of the bundle's cache pool: a TagAwareAdapter around
     * {@see self::INNER_POOL}, keeping its tag versions in that pool as
     * well (see config/services_openapi_filter.yaml). With
     * `openapi.cache_pool` set, an alias of that pool instead.
     */
    public const string POOL = 'dmstr_api_platform_utils.cache.openapi';

    /**
     * Service id of the storage behind {@see self::POOL}, derived from
     * `cache.system` and registered with the system cache clearer under the
     * name {@see self::POOL}.
     *
     * @internal
     */
    public const string INNER_POOL = '.dmstr_api_platform_utils.cache.openapi.inner';

    /**
     * Tag of every entry written to a tag-aware pool.
     *
     * @internal implementation detail of the bundle; consumers never need it
     */
    public const string TAG = 'dmstr_api_platform_utils.openapi_document';

    public const string DEFAULT_SPEC_VERSION = 'default';

    /** spec_version values that change the document; all others map to the default */
    private const array SPEC_VERSIONS = ['3.0.0'];

    public function __construct(
        private readonly CacheInterface $pool,
        private readonly string $buildId,
        private readonly int $lifetime = 3600,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->lifetime > 0;
    }

    /**
     * The user-independent unfiltered document for `$context`, built with
     * `$build` on a miss.
     *
     * @param array<string, mixed>  $context the OpenAPI factory context
     * @param callable(): OpenApi   $build
     */
    public function unfiltered(array $context, callable $build): OpenApi
    {
        $key = $this->key('openapi_unfiltered', $context);

        return null === $key ? $build() : $this->fetch($key, $build);
    }

    /**
     * The document filtered for `$grantSet`, built with `$build` on a miss.
     *
     * @param array<string, mixed>  $context the OpenAPI factory context
     * @param callable(): OpenApi   $build
     */
    public function filtered(array $context, GrantSet $grantSet, callable $build): OpenApi
    {
        $key = $this->key('openapi_filtered', $context, $grantSet->hash());

        return null === $key ? $build() : $this->fetch($key, $build);
    }

    /**
     * Normalized key parts of `$context`, or null when the context must not
     * be cached (cache disabled, `filter_tags` set, non-string `base_url`).
     *
     * @param array<string, mixed> $context
     *
     * @return array{base_url: string, spec_version: string}|null
     */
    public function normalizeContext(array $context): ?array
    {
        if (!$this->isEnabled() || !empty($context['filter_tags'])) {
            return null;
        }

        $baseUrl = $context['base_url'] ?? '';
        if (!\is_string($baseUrl)) {
            return null;
        }

        $specVersion = $context['spec_version'] ?? null;

        return [
            'base_url' => '' === $baseUrl ? '/' : $baseUrl,
            'spec_version' => \in_array($specVersion, self::SPEC_VERSIONS, true) ? $specVersion : self::DEFAULT_SPEC_VERSION,
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function key(string $prefix, array $context, ?string $grantSetHash = null): ?string
    {
        $normalized = $this->normalizeContext($context);
        if (null === $normalized) {
            return null;
        }

        $parts = [$this->buildId, $normalized['base_url'], $normalized['spec_version']];
        if (null !== $grantSetHash) {
            $parts[] = $grantSetHash;
        }

        return $prefix . '.' . hash('sha256', json_encode($parts, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param callable(): OpenApi $build
     */
    private function fetch(string $key, callable $build): OpenApi
    {
        return $this->pool->get($key, function (ItemInterface $item) use ($build): OpenApi {
            $item->expiresAfter($this->lifetime);
            if ($this->pool instanceof TagAwareCacheInterface) {
                $item->tag(self::TAG);
            }

            return $build();
        });
    }
}
