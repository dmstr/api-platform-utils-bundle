<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## Before 0.13.0

`openapi.filter_operations_by_security` and `openapi.show_object_dependent_operations` are deprecated since 0.10.0 and will be removed in 0.13.0 (announced for 0.12.0 before; 0.12.0 keeps them). Move them to `discovery.*`; a package that prepends configuration for this bundle must prepend `discovery.*` only. See [configuration.md](configuration.md#deprecated-openapi-switches-and-configuration-errors).

## 0.11.x to 0.12.0

Nothing to do with the default configuration. The deprecated aliases `openapi.filter_operations_by_security` and `openapi.show_object_dependent_operations` still work unchanged; their removal moves to 0.13.0, see [Before 0.13.0](#before-0130). The OpenAPI document cache is now tag-aware, and `OpenApiDocumentInvalidatorInterface::invalidate()` drops the cached documents on request, see [discovery-filter.md](discovery-filter.md#invalidating-the-documents). Keys, lifetime and the clearing by `cache:clear` are unchanged. Action is needed only in these cases:

1. Applications that replaced the service `dmstr_api_platform_utils.cache.openapi` in their own container keep caching as before, but with a pool that is not tag-aware `invalidate()` throws `CachePoolNotTagAwareException`. Remove the replacement and set `openapi.cache_pool` to a tag-aware pool, or make the replacement tag-aware. The bundle's own storage is no longer registered for them, so `cache:clear` and `cache:pool:clear dmstr_api_platform_utils.cache.openapi` reach the replacement only if it carries a `cache.pool` tag itself. See [configuration.md](configuration.md#the-cache-pool-openapicache_pool).
2. Applications that set `openapi.cache_pool` and clear the pool by name: `cache:pool:clear dmstr_api_platform_utils.cache.openapi` no longer exists then; clear the application's pool by its own name. `cache:clear` does not empty a pool outside `cache.system`.
3. `CredentialEncryption::decrypt()` throws a `RuntimeException` (`Decryption failed - payload too short`) instead of a `SodiumException` for a payload shorter than nonce and MAC. Code that catches `\SodiumException` around `decrypt()` no longer catches that case; catch `\RuntimeException`, which `decrypt()` throws for every invalid payload.

## 0.10.x to 0.11.0

`/api/contexts/Entrypoint` is filtered per caller and lists only the resources whose link the caller's JSON-LD entrypoint shows, fewer than API Platform's also for a caller with all rights.

1. Clients that read resources from `/api/contexts/Entrypoint` must expect fewer entries and reload the context after login.
2. Tests that assert the context without a token now see only the anonymous entrypoint's keys.
3. ETags of `/api/docs.jsonld` change and differ per caller.

`discovery.filter_operations_by_security: false` restores API Platform's context.

## 0.9.x to 0.10.0

The per-caller filter now covers the Hydra documentation and the entrypoint as well.

1. Set `api_platform.serializer.hydra_prefix: true`, or switch the filter off with `discovery.filter_operations_by_security: false`. Without the prefix `/api/docs.jsonld` is answered with a document without classes.
2. Clients that read `/api/docs.jsonld` or the entrypoint must reload them after login; anonymous and low-privilege callers see fewer operations and links.
3. `filter_operations_by_security` set from an environment variable now fails the container build; set `true` or `false`.

## 0.8.x to 0.9.0

The OpenAPI document is filtered per caller, on by default.

1. Clients that read the document anonymously, for example to take input schemas from it, send the user's token or get fewer operations.
2. Apps without `symfony/security-bundle` or `symfony/expression-language` lose every operation with a `security` expression from the document; install them or switch the filter off.
3. Own decorators of `api_platform.openapi.factory` need a priority above `-1000`, or they bypass the filter.
4. `/api/docs` in OpenAPI and HTML formats is no longer shared-cacheable.

`openapi.filter_operations_by_security: false` (since 0.10.0 `discovery.filter_operations_by_security: false`) keeps the previous behaviour.

## 0.8.1 to 0.8.2

The grant decision of `AddHydraOperationsSubscriber` moved into `Dmstr\ApiPlatformUtils\Service\OperationGrantChecker`. Consumers that override the subscriber arguments `$resourceAccessChecker` or `$filterOperationsBySecurity` in their own container config must move that override to `OperationGrantChecker`; without an override nothing changes.

## 0.7.x to 0.8.0

1. Custom actions are classified by the marker only; the path heuristic is gone. Set `extraProperties: ['custom_action' => true]` on every real action, or it loses `schema:Action` and drops out of the clients' actions menus without an error. Give each action a `name`, it becomes the `hydra:title`. See [custom-actions.md](custom-actions.md).
2. In `/api/docs.jsonld` every documented operation carries its own URL, paired by position with the metadata operation API Platform built it from. Clients that relied on "the first GET of the resource is the item route" must re-check which operation they take the URL from.

## 0.6.x to 0.7.0

`schema_default_cleanup` is on by default and removes schema defaults the property's own schema rejects, among them `default: null` on nullable enum properties whose `enum` lacks `null`. Check forms that relied on such a default, or set `schema_default_cleanup.enabled: false`.

See also: [configuration.md](configuration.md), [discovery-filter.md](discovery-filter.md)
