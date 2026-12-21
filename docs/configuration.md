<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

Root key `dmstr_api_platform_utils`. Only `credential_encryption.key` is required. `bin/console config:dump-reference dmstr_api_platform_utils` prints the same tree with a description per key.

## Full tree with defaults

```yaml
dmstr_api_platform_utils:
    credential_encryption:
        enabled: true            # no effect
        key: ~                   # required, 32 raw bytes
    relation_field_decorator:
        enabled: true            # no effect
        api_prefix: '/api'
        decoration_priority: 10  # no effect
        label_property_candidates: [name, title, label, displayName, email]
    schema_default_cleanup:
        enabled: true
    empty_objects:
        enabled: true
    discovery:
        filter_operations_by_security: true      # no default in the tree, true when unset
        show_object_dependent_operations: true   # no default in the tree, true when unset
    openapi:
        filter_operations_by_security: ~         # deprecated alias, removed in 0.13.0
        show_object_dependent_operations: ~      # deprecated alias, removed in 0.13.0
        cache_lifetime: 3600
        cache_pool: ~                            # the bundle's own pool
    hydra_operations:
        enabled: true            # no effect
        api_prefix: '/api'
        event_priority: -10      # no effect
        filter_operations_by_security: true
    hydra_documentation:
        enabled: true            # no effect
        api_prefix: '/api'
    custom_operation_hydra:
        enabled: true            # no effect
        api_prefix: '/api'
    auto_order:
        enabled: false
        default_order:
            name: ASC
            createdAt: DESC
    relation_labels:
        enabled: false
    stable_order:
        enabled: false
    partial_uuid_item_provider:
        enabled: false
```

## Keys

| Key | Default | Meaning |
|---|---|---|
| `credential_encryption.key` | required | key of `CredentialEncryption`, exactly 32 raw bytes, see [uuid-and-encryption.md](uuid-and-encryption.md#credential-encryption-credentialencryption) |
| `relation_field_decorator.api_prefix` | `/api` | prefix of the `x-collection` URLs, see [schema-enhancements.md](schema-enhancements.md) |
| `relation_field_decorator.label_property_candidates` | `[name, title, label, displayName, email]` | label property of a relation, in order of preference; also used by `auto_order` and `relation_labels`. Lists from several files are appended and de-duplicated |
| `schema_default_cleanup.enabled` | `true` | drop schema defaults the property schema rejects, see [schema-enhancements.md](schema-enhancements.md#invalid-defaults-in-schemas-schema_default_cleanup) |
| `empty_objects.enabled` | `true` | serialise an empty map as `{}` where the output schema says `type: object`, see [schema-enhancements.md](schema-enhancements.md#empty-objects-in-responses-empty_objects) |
| `discovery.filter_operations_by_security` | `true` | filter the OpenAPI document, the Hydra documentation and the entrypoint per caller, see [discovery-filter.md](discovery-filter.md). Build time: `true` or `false` only, no environment variable |
| `discovery.show_object_dependent_operations` | `true` | list operations whose expression needs `object` or `previous_object`. Runtime: an environment variable is allowed |
| `openapi.cache_lifetime` | `3600` | seconds a built OpenAPI document is cached, `0` disables the cache |
| `openapi.cache_pool` | `null` | service id (without `@`) of a tag-aware cache pool of the application to keep the OpenAPI documents in, e.g. a store shared by web and worker processes; `null` uses the bundle's own pool derived from `cache.system`. See [The cache pool](#the-cache-pool-openapicache_pool) and [discovery-filter.md](discovery-filter.md#cache-and-invalidation) |
| `hydra_operations.api_prefix` | `/api` | prefix of the runtime `hydra:operation` URLs, see [hydra-operations.md](hydra-operations.md) |
| `hydra_operations.filter_operations_by_security` | `true` | omit runtime `hydra:operation` entries the caller may not execute |
| `hydra_documentation.api_prefix` | `/api` | prefix of the URL carriers in `/api/docs.jsonld` for operations that are not custom actions |
| `custom_operation_hydra.api_prefix` | `/api` | prefix of the URL carriers of custom actions, see [custom-actions.md](custom-actions.md) |
| `auto_order.enabled` | `false` | generated `order[<property>]` parameters, requires API Platform >= 4.3, see [sorting.md](sorting.md) |
| `auto_order.default_order` | `{name: ASC, createdAt: DESC}` | default sort, the first sortable entry wins; `{}` switches it off. Replaced, not merged, across files |
| `relation_labels.enabled` | `false` | embed the label of to-one relations in JSON-LD collection responses |
| `stable_order.enabled` | `false` | append `ORDER BY <identifier> ASC` to collection queries |
| `partial_uuid_item_provider.enabled` | `false` | accept UUID prefixes in item URLs, see [uuid-and-encryption.md](uuid-and-encryption.md) |

Keys without effect: `credential_encryption.enabled`, `relation_field_decorator.enabled`, `relation_field_decorator.decoration_priority`, `hydra_operations.enabled`, `hydra_operations.event_priority`, `hydra_documentation.enabled` and `custom_operation_hydra.enabled`. They are accepted but not read: the services are always registered with fixed priorities.

## Environment variables

The bundle reads no environment variable by itself. The key command prints this name, and the examples use it:

| Variable | Purpose |
|---|---|
| `CREDENTIALS_ENCRYPTION_KEY` | base64 of the 32-byte key, passed as `'%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'` |

## Deprecated `openapi.*` switches and configuration errors

`openapi.filter_operations_by_security` and `openapi.show_object_dependent_operations` are deprecated aliases of the `discovery.*` keys and will be removed in `0.13.0`. Setting one of them still works and triggers the deprecation `The "<key>" option under "dmstr_api_platform_utils.openapi" is deprecated, use "dmstr_api_platform_utils.discovery.<key>" instead; it will be removed in 0.13.0.` Setting neither triggers no deprecation; the effective value is `discovery.*`, else `openapi.*`, else `true`. `openapi.cache_lifetime` is not deprecated.

The container build fails with an `InvalidConfigurationException` when:

- the old and the new key are both set to different values (`Contradictory configuration: "dmstr_api_platform_utils.openapi.<key>" (deprecated) is false, but "dmstr_api_platform_utils.discovery.<key>" is true. Set only "dmstr_api_platform_utils.discovery.<key>".`). This also happens when another package prepends the old key and the app sets the new one, so a package that prepends configuration for this bundle must prepend `discovery.*` only, never the old key;
- `filter_operations_by_security` (old or new key) is set from an environment variable or another runtime value (`"…" cannot be set from an environment variable or another runtime value: it decides at container build time which services are registered, a runtime value would never take effect. Set it to true or false.`);
- both `show_object_dependent_operations` keys are set to values that cannot be proven equal at build time: an environment variable against a literal, or two different environment expressions (`Ambiguous configuration: … Set only "dmstr_api_platform_utils.discovery.show_object_dependent_operations".`). The same literal or the same environment expression in both keys passes.

## The cache pool (`openapi.cache_pool`)

Without the key the OpenAPI documents are kept in the bundle's own pool `dmstr_api_platform_utils.cache.openapi`, a `TagAwareAdapter` around a child of `cache.system`, cleared by `cache:clear` and by `bin/console cache:pool:clear dmstr_api_platform_utils.cache.openapi`.

With the key set, the service must implement `Symfony\Contracts\Cache\TagAwareCacheInterface`, for example a FrameworkBundle pool with `tags: true`:

```yaml
framework:
    cache:
        pools:
            app.cache.openapi:
                adapter: cache.adapter.redis
                tags: true

dmstr_api_platform_utils:
    openapi:
        cache_pool: app.cache.openapi
```

- The service id `dmstr_api_platform_utils.cache.openapi` becomes an alias of that pool; the bundle's own pool and its storage are not registered. `cache:pool:clear dmstr_api_platform_utils.cache.openapi` therefore no longer exists: clear the pool by its own name (`cache:pool:clear app.cache.openapi`).
- A pool outside `cache.system` is not emptied by `cache:clear`. Entries of a previous container build stay unreachable, because every key contains the build id, and expire with `cache_lifetime`.
- The key is ignored while the cache is off (`openapi.cache_lifetime: 0` or `discovery.filter_operations_by_security: false`); the pool is then not checked either.

The container build fails with an `InvalidConfigurationException` when:

- the value is an empty string, starts with `@` or is no string (`Expected the service id of a tag-aware cache pool (a non-empty string without "@") or null, got …`);
- the service does not exist (`The service "<id>" set as "dmstr_api_platform_utils.openapi.cache_pool" does not exist. Set the service id of a tag-aware cache pool.`);
- the class of the service does not implement `TagAwareCacheInterface` (`The service "<id>" set as "dmstr_api_platform_utils.openapi.cache_pool" is not a tag-aware cache pool: its class "<class>" does not implement "Symfony\Contracts\Cache\TagAwareCacheInterface". …`).

A pool whose class cannot be determined at build time (a factory without a class, or with an interface as class) passes the build; if it is not tag-aware, it caches without tags and `OpenApiDocumentInvalidatorInterface::invalidate()` throws `CachePoolNotTagAwareException`.

Use the key instead of replacing the service `dmstr_api_platform_utils.cache.openapi` in the application's container. A replacement keeps working for caching; when it is not tag-aware, its entries are untagged and `invalidate()` throws `Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException`. The bundle's own storage is then not registered, so `cache:clear` and `cache:pool:clear` know a pool of that name only if the replacement carries a `cache.pool` tag itself.

## Container parameters

Every key is also a parameter `dmstr_api_platform_utils.<section>.<key>`, e.g. `dmstr_api_platform_utils.openapi.cache_lifetime`. `dmstr_api_platform_utils.discovery.*` hold the effective values of the two switches; `dmstr_api_platform_utils.openapi.filter_operations_by_security` and `dmstr_api_platform_utils.openapi.show_object_dependent_operations` hold the same effective values for consumers of 0.9.

## Other packages

The bundle prepends no configuration to other bundles. The Hydra documentation filter and patch need `api_platform.serializer.hydra_prefix: true`, see [discovery-filter.md](discovery-filter.md#requirement-hydra_prefix-true).

See also: [discovery-filter.md](discovery-filter.md), [upgrading.md](upgrading.md)
