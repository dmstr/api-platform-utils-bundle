<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Discovery documents filtered per caller

[Documentation index](README.md) · [Package README](../README.md)

`SecurityFilteredOpenApiFactory` decorates `api_platform.openapi.factory` and removes from the OpenAPI document (`/api/docs.jsonopenapi`, `/api/docs.json`, `/api/docs.yamlopenapi`, Swagger UI) every operation the current caller could not execute. A client, a generated SDK or a person reading Swagger UI sees what they may call, not every operation of the API.

The same filter covers three discovery documents: the OpenAPI document, the Hydra documentation `/api/docs.jsonld` and the entrypoint `/api` / `/api/index.<format>` in JSON-LD, HAL and JSON:API (see [Hydra documentation and entrypoint](#hydra-documentation-and-entrypoint)). The rule below is the same for all three; one service, `OperationAccessDecider`, decides it. The JSON-LD context of the entrypoint, `/api/contexts/Entrypoint`, follows the JSON-LD entrypoint (see [Entrypoint context](#entrypoint-context-apicontextsentrypoint)); the other JSON-LD contexts are not filtered.

## The rule

An operation stays in the document only if both of these allow the current token:

- the operation's `security` expression, evaluated with `object = null` like the runtime `hydra:operation` filter ([hydra-operations.md](hydra-operations.md)). No expression: no restriction. An evaluation error or an unparsable expression hides the operation (fail closed);
- the firewall's `access_control` rule for the operation's path and method, decided the way Symfony's `AccessListener` decides it: the first matching rule wins, a rule without roles allows, otherwise the access decision manager decides the rule's attributes for the current token (a `NullToken` for an anonymous caller).

## Switches

Configuration (defaults shown):

```yaml
dmstr_api_platform_utils:
    discovery:
        # false: documents, services and response headers as without this bundle
        filter_operations_by_security: true
        # list operations whose expression needs the object (object, previous_object)
        show_object_dependent_operations: true
    openapi:
        # seconds a built OpenAPI document is cached; 0 disables the cache
        cache_lifetime: 3600
        # service id of a tag-aware pool of the application; null: the bundle's own
        cache_pool: ~
```

Both `discovery.*` switches apply to all three discovery documents together, and so to the Entrypoint context, which follows the JSON-LD entrypoint. `filter_operations_by_security` decides at container build time which services are registered, so it takes only `true` or `false`; `show_object_dependent_operations` is read at runtime and may come from an environment variable.

The deprecated `openapi.*` aliases of both switches and the configuration errors at container build are listed in [configuration.md](configuration.md#deprecated-openapi-switches-and-configuration-errors).

## OpenAPI document

### What each caller sees

- **Anonymous**: only the operations an anonymous request may execute. Operations behind `access_control` roles or behind an expression such as `is_granted('ROLE_USER')` are gone. Clients that read the document anonymously, for example to take operation input schemas from it before the user logs in, get fewer operations or none; send the user's token with that request, or switch the filter off.
- **Authenticated callers**: every operation their roles and permissions allow, no more. Two callers with the same decisions get the same document.
- **Paths**: a path without a remaining operation disappears; on a path with several methods each method is decided on its own. Paths that another decorator adds without an API Platform operation behind them are decided by `access_control` alone.
- **Schemas and tags**: `components.schemas` that only hidden operations referenced are removed (transitively via `$ref`), a schema still referenced by a visible operation stays. The global `tags` list keeps only tags of remaining operations, configured tags included. The short name of a fully hidden resource therefore appears nowhere in the caller's document.
- **For everyone**: `components.securitySchemes` and the global `security` requirement are never removed, also when no operation remains, so Swagger UI can still offer the login.
- **Webhooks**: decided by their `security` expression only; `access_control` does not apply to a request the API sends.

The console has no caller: without a main request (`api:openapi:export`, a factory call from a command) the document is returned unfiltered.

### Object-dependent operations

An expression that references `object` or `previous_object` cannot be decided without the object, which a document does not have. `show_object_dependent_operations` decides instead: `true` (default) lists them, `false` hides them for every caller, in all three discovery documents and in the Entrypoint context. `access_control` applies to them either way. In the Hydra documentation a class that loses its last operation this way is removed like any other class without a remaining operation. Detecting object dependency needs API Platform's Symfony `ResourceAccessChecker`; with another access checker every expression is evaluated with `object = null`, and an object-dependent one usually fails and is hidden.

Expressions with other variables than the object, such as `request`, cannot be evaluated without a request for the operation and are hidden for every caller.

### Without security component or expression language

- Without `symfony/security-bundle` there is no access checker and no `access_control`: operations carrying a `security` expression are hidden, all others stay.
- Without `symfony/expression-language` expressions cannot be evaluated: operations carrying one are hidden.

Apps in this situation that want the complete document switch the filter off.

### Cache and invalidation

Building a document costs time, so `OpenApiDocumentCache` keeps two stages: the unfiltered document per base URL and spec version, and the filtered document per grant set, the set of decisions for the caller. Two callers with the same decisions share one entry; the key never names a person. The grant set itself is resolved on every request. Requests with `filter_tags` are built without the cache, and so is a request whose base URL is no string.

An entry is dropped when:

- its lifetime ends: `openapi.cache_lifetime` (default 3600 seconds, `0` disables the cache);
- the container is rebuilt: every key contains the container build id, so a deploy, a changed `access_control` or changed resources never serve documents of the previous build;
- the application invalidates the documents (below);
- the pool is cleared: `cache:clear` empties the bundle's default pool, which derives from `cache.system`.

Anything else that changes a document without changing a decision, the build, the base URL or the spec version, for example data that an own decorator of `api_platform.openapi.factory` reads from the database, is not seen until one of these happens.

#### Invalidating the documents

After a state change the documents depend on, call `Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface::invalidate()`. One call drops the unfiltered document and the filtered document of every grant set, for every base URL and spec version, also the entries another container build (a worker or console process next to the web process) wrote to the same storage; the next request builds them anew. The call works through a cache tag that every entry carries, so the caller needs neither cache keys nor the tag name.

```php
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface;
use Doctrine\ORM\EntityManagerInterface;

final class SettingsUpdater
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OpenApiDocumentInvalidatorInterface $openApiDocuments,
    ) {
    }

    public function save(): void
    {
        $this->entityManager->flush();         // commit the change first
        $this->openApiDocuments->invalidate(); // then drop the documents
    }
}
```

The interface is autowirable in every configuration; its alias is private, so inject it instead of fetching it with `$container->get()`. With `openapi.cache_lifetime: 0` or `discovery.filter_operations_by_security: false` nothing is cached and the call does nothing; it does not throw. It throws:

- `Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException` (a `LogicException`) when the pool in use is not tag-aware, which happens only when the application replaced the service `dmstr_api_platform_utils.cache.openapi` with such a pool, or set `openapi.cache_pool` to a pool whose class the build could not check; set `openapi.cache_pool` to a tag-aware pool instead (see [configuration.md](configuration.md#the-cache-pool-openapicache_pool));
- a `RuntimeException` when the pool cannot store the invalidation.

Limits of the invalidation:

- call it after the transaction that changed the state has committed: a document built from uncommitted state in between would be cached;
- an invalidation that races with a build in progress can be followed by an entry built from the old state; it lives until the next invalidation or until its lifetime ends;
- changes made past the application (direct database edits, another system) are not seen; nothing calls `invalidate()` by itself;
- only the OpenAPI document is dropped, not the resource metadata, the Hydra documentation or the JSON-LD context of the entrypoint; the latter two are not cached by the bundle (see [Cache headers and ETags](#cache-headers-and-etags-of-the-hydra-documentation-the-entrypoint-and-its-context)).

#### The pool and several processes

The default pool `dmstr_api_platform_utils.cache.openapi` is a `TagAwareAdapter` around a child of `cache.system`, which is local to one server (APCu or PHP files under `var/cache`). An invalidation from a worker or console process therefore reaches the web process only when both use the same storage; APCu, for example, is not shared between PHP-FPM and the CLI. Setups with several processes or hosts set `openapi.cache_pool` to the service id of a shared tag-aware store of the application:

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

The bundle itself knows no store. A pool outside `cache.system` is not emptied by `cache:clear`; entries of a previous build are unreachable, because the build id is part of every key, and expire with the lifetime. The rules and build errors of the key are in [configuration.md](configuration.md#the-cache-pool-openapicache_pool).

### Response headers

The document now depends on the `Authorization` header, so `OpenApiDocsCacheHeadersListener` forces `Cache-Control: private` (removes `public` and `s-maxage`, also when `api_platform.http_cache` sets them) and adds `Vary: Authorization` on the OpenAPI and HTML formats of `/api/docs` and on Swagger UI rendered for a resource URL. The Hydra documentation, the entrypoint and the Entrypoint context `/api/contexts/Entrypoint` get the same headers, see [Cache headers and ETags of the Hydra documentation, the entrypoint and its context](#cache-headers-and-etags-of-the-hydra-documentation-the-entrypoint-and-its-context).

### Swagger UI on resource URLs

API Platform answers an HTML request on a resource URL with Swagger UI and pre-selects the requested operation; it fails with a 500 when that operation is missing from the document. Operations the caller may not execute never get there (API Platform's access checker or the firewall answers 401/403 first). For an operation the document hides although the request is allowed (an expression with `request`, an object-dependent one with `show_object_dependent_operations: false`), `SwaggerUiPreselectionProcessor` renders Swagger UI with the caller's document and without a pre-selected operation.

### Your own OpenAPI decorators

The filter must run last to see the final document. It is registered at `SecurityFilteredOpenApiFactory::DECORATION_PRIORITY` (`-1000`); an app's own decorators of `api_platform.openapi.factory` (a JWT security decorator at `-10`, for example) must use a higher priority. A decorator registered further outside bypasses the filter: paths it adds stay visible to everyone, and operations it changes are not re-checked. The result of the decorators inside the filter is cached with the document: when one of them depends on application state (database, settings), the application calls `OpenApiDocumentInvalidatorInterface::invalidate()` after that state changes (see [Invalidating the documents](#invalidating-the-documents)).

## Hydra documentation and entrypoint

With `discovery.filter_operations_by_security` on (the default, see [the configuration above](#switches)), the Hydra documentation and the entrypoint are filtered by the same rule as the OpenAPI document: an operation is shown only if its `security` expression and the firewall's `access_control` rule for its path and method allow the current token. `show_object_dependent_operations` and the limits listed for the OpenAPI document apply here too.

- **Hydra documentation**: `/api/docs.jsonld`, and `/api/docs` negotiated to JSON-LD, in every successful response.
- **Entrypoint**: `/api` and `/api/index.<format>` in JSON-LD, HAL and JSON:API.
- **Entrypoint context**: `/api/contexts/Entrypoint` (with and without `.jsonld`), which follows the JSON-LD entrypoint. No other JSON-LD context is filtered.

`hydra_operations.filter_operations_by_security` is a different switch: it filters the runtime `hydra:operation` of item and collection responses (see [Security filtering](hydra-operations.md#security-filtering-hateoas)) and is unchanged.

### Requirement: `hydra_prefix: true`

The filter reads the Hydra documentation by its `hydra:` keys, so API Platform must emit them:

```yaml
api_platform:
    serializer:
        hydra_prefix: true
```

Without the prefix (API Platform's default) the filter does not recognise the document and answers with a document without classes (`@context`, `@id`, `@type`, the title and an empty class list), never with the unfiltered one. The same empty document replaces a body that is no JSON object, and a document the filter fails on. Either enable the prefix or switch the filter off.

### Hydra documentation rules

- A `hydra:supportedOperation` entry the caller may not execute disappears, on the class and on its entrypoint property.
- A class that had operations (on the class or on its entrypoint property) and lost all of them is removed, together with its entrypoint property. A class keeps its place when only its collection side is gone.
- Classes that never had operations (e.g. `ConstraintViolationList`) stay. The `Entrypoint` class stays with its own operation, also when no property is left.
- Error classes always stay with their documented operations, for every caller and without a grant decision: resources that are an `ErrorResource` (in API Platform 4.4 `Error` and `ConstraintViolation`) and operations that are an `Error` operation. They are documented so that clients can read error responses; showing them grants nothing.
- An entrypoint property keeps exactly the allowed operations: an allowed `POST` with a denied `GET` collection keeps the property with the `POST`.
- An entry that cannot be matched to the operation it was built from is denied (fail closed), even when the caller may execute everything. This covers entries another listener added or reordered and entries whose `hydra:method` does not match.
- The remaining classes lose their references to removed classes: the name is dropped from `range`, `hydra:expects` and `subClassOf`, the property or operation that carried it stays. `hydra:returns` deliberately keeps the name: clients built on `@api-platform/api-doc-parser` discard an operation without it, and a caller who may execute the operation sees that type in the response anyway. A name that a remaining class also carries (two resources with the same short name) is kept.

### Entrypoint links

- A format shows a resource's link only if the caller may execute the operation behind the URL that format emits, and every other API Platform `GET` operation served on the same path. The formats link different operations of a resource with several collection operations (JSON-LD the first one not hidden from Hydra, HAL the last one, JSON:API the last one without URI variables), and no format falls back to another allowed operation, so the link lists of the formats can differ for such resources.
- Filtered are the top-level members except `@context`, `@id` and `@type` (JSON-LD), `_links` except `self` (HAL) and `links` except `self` (JSON:API).
- A link that cannot be matched to an API Platform route is dropped, also one outside the request's base URL. Without a current request every link is dropped.
- An absolute link whose host differs from the request's host is dropped. Behind a proxy that changes the host, configure Symfony's trusted proxies and trusted headers so the request carries the public host, or the entrypoint loses those links.
- The entrypoint links only collections. An allowed `POST` alone therefore gives no link there, while the entrypoint property in `/api/docs.jsonld` stays with that `POST`.

### Entrypoint context (`/api/contexts/Entrypoint`)

`EntrypointContextFilter` (service `dmstr_api_platform_utils.entrypoint_filter.jsonld_context`) decorates `api_platform.jsonld.context_builder` and is registered only with `discovery.filter_operations_by_security: true`; there is no configuration key of its own.

- `/api/contexts/Entrypoint` and `/api/contexts/Entrypoint.jsonld` contain exactly the resource keys whose link the JSON-LD entrypoint `/api` shows the same caller, plus the entries that name no resource (`@vocab`, `hydra`). The yardstick is the JSON-LD entrypoint, not HAL or JSON:API, whose link lists can differ (see above).
- The allowed keys are taken from the filtered JSON-LD entrypoint normalizer (`EntrypointLinkFilterNormalizer`), so page and context share one decision (`security`, `access_control`, `show_object_dependent_operations`) and cannot drift apart. Unlike the Hydra documentation, the context does not need `hydra_prefix: true`.
- The context is smaller than API Platform's for every caller, also for one with all rights: a resource that never has a link on `/api` (no collection operation, collection operations hidden for Hydra only, or hidden for everyone) has no key, and neither have `error` and `constraintViolation`, which API Platform lists there.
- Fail closed: without the Security component, entries behind a `security` expression vanish, as on the entrypoint. Without a current request, without the JSON-LD entrypoint normalizer, or when the decision throws, only the base entries remain.

The contexts of the resource classes (`/api/contexts/<ShortName>`), `/api/contexts/Error` and `/api/contexts/ConstraintViolationList` are not filtered on purpose: they keep API Platform's content and headers and answer 200 also for a class the caller sees in no discovery document. A visible response may embed an object of a hidden class, and a JSON-LD client then needs that class's context to expand it. The consequence: a class context still names the property names of its class, and its 200 instead of a 404 reveals that the class exists. The filter removes names from the list in the Entrypoint context, it does not hide a class.

### Cache headers and ETags of the Hydra documentation, the entrypoint and its context

Filtered responses of the Hydra documentation, of the entrypoint (every format) and of the Entrypoint context `/api/contexts/Entrypoint` (with and without `.jsonld`) carry `Cache-Control: private` (`public` and `s-maxage` removed, other directives such as `max-age` kept) and `Vary: Authorization` (existing `Vary` values kept), also under a public cache configuration (`api_platform.http_cache.public: true`). All other JSON-LD contexts keep API Platform's headers. With the filter off, API Platform's headers stay. There is no per-grant-set cache for these documents: they are filtered on every request, and `openapi.cache_lifetime` applies to the OpenAPI document only.

ETags follow the filtered content, so callers with different documents get different ETags and a conditional request never confirms another caller's document. API Platform computes the ETag of `/api/docs.jsonld` from the unfiltered body, before `HydraDocumentationFilterListener` replaces it; the listener therefore recomputes it from the final body (`xxh3`, strong, as API Platform's `AddHeadersProcessor` does) whenever the response already carries one. With `api_platform.defaults.cache_headers.etag: false` no ETag is added. The OpenAPI document, the entrypoint and the Entrypoint context are filtered before serialisation, so their ETags are derived from the filtered content already.

### Clients built on `@api-platform/api-doc-parser`

Clients that read the Hydra documentation with `@api-platform/api-doc-parser` (react-admin, `@api-platform/admin`):

- need `hydra_prefix: true` (see above);
- must reload the documentation after login, and after any change of the caller, because it now depends on the caller;
- receive, for a caller without any allowed operation, an `Entrypoint` class without properties, which the parser rejects with an error;
- may find in `hydra:returns` a class that is not in the document.

## Limits

- `access_control` is matched against a synthetic request: the document path with every `{placeholder}` replaced by `00000000-0000-4000-8000-000000000000`, the operation's method, and host, port, scheme and client IP of the real request. Matchers on route attributes or request conditions do not match it like the real request; a path regex that accepts only a certain id format is tested with the dummy UUID; voters that inspect the subject see the synthetic request.
- Voters that depend on runtime data (time, database) are asked on every request, but a cached document is rebuilt only when a decision or the build changes, its lifetime ends or the application invalidates it.
- These limits apply to the Hydra documentation and the entrypoint as well, which are decided by the same rule, and to the Entrypoint context, which follows the JSON-LD entrypoint. Of the JSON-LD contexts only `/api/contexts/Entrypoint` is filtered; it is smaller than API Platform's also for a caller with all rights. The contexts of the resource classes, `Error` and `ConstraintViolationList` stay unfiltered on purpose: they still name the property names of a class, and answer 200 instead of 404 for a class the caller sees in no discovery document, which reveals that the class exists. See [Entrypoint context](#entrypoint-context-apicontextsentrypoint).
- Verified on API Platform 4.x; `^3.0` is allowed by the version constraint but untested.

## Switching it off

```yaml
dmstr_api_platform_utils:
    discovery:
        filter_operations_by_security: false
```

All three discovery documents and the Entrypoint context are then unchanged, none of the filter's services is registered and no response header is changed.

See also: [configuration.md](configuration.md), [openapi-guard-test.md](openapi-guard-test.md), [hydra-operations.md](hydra-operations.md), [upgrading.md](upgrading.md)
