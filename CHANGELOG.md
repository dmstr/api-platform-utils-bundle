<!-- file generated with AI assistance: Claude Code - 2026-07-22 -->

# Changelog

## [Unreleased]

### Changed

- **Response shape**: an empty PHP array is serialised as `{}` instead of `[]` in JSON and JSON-LD responses wherever the output schema of the resource declares the property as `type: object` (new key `empty_objects.enabled`, default `true`). The response now matches the schema; a client that relied on `[]` for an empty map sets `empty_objects.enabled: false`. Decided by the schema alone, no attribute on the resource; empty lists stay `[]`. Covers items, collection members, embedded resources and nested inline `properties`. See [docs/schema-enhancements.md](docs/schema-enhancements.md#empty-objects-in-responses-empty_objects).

### Fixed

- `AddHydraOperationsSubscriber` re-encoded JSON-LD bodies from an associative decode when it appended `hydra:operation`, which wrote every empty JSON object of the body back as `[]`. The body is now decoded as objects and keeps `{}` and `[]` as they came.

## 0.12.0 (2026-12-21)

The OpenAPI document cache can be dropped on request: `OpenApiDocumentInvalidatorInterface::invalidate()` drops the unfiltered and every filtered document through a cache tag, and the new key `openapi.cache_pool` keeps the documents in a tag-aware pool of the application, e.g. a store shared by web and worker processes. Nothing changes with the default configuration; consumer action only for applications that replaced the service `dmstr_api_platform_utils.cache.openapi` or set `openapi.cache_pool`, see [docs/upgrading.md](docs/upgrading.md#011x-to-0120). UUID lookups work on PostgreSQL: `UuidSearchFilter` binds UUID lists per platform, and `UuidResolver` resolves partial `guid` ids there through native SQL (the same fix as 0.6.1 for the 0.6 line). The deprecated `openapi.*` aliases of the discovery switches stay until 0.13.0.

### Changed

- The default pool `dmstr_api_platform_utils.cache.openapi` of the OpenAPI document cache is a `TagAwareAdapter` around a child of `cache.system` (`.dmstr_api_platform_utils.cache.openapi.inner`, registered with the cache clearers under the name of the outer pool), and every entry of both stages, the unfiltered document and the filtered document per grant set, carries one bundle-internal tag. Keys, lifetime, the bypasses and the life cycle of the system cache are unchanged; a pool that is not tag-aware gets the same entries untagged. Consumer action only for applications that replaced the service `dmstr_api_platform_utils.cache.openapi`: with a pool that is not tag-aware, `invalidate()` throws `CachePoolNotTagAwareException`, and the bundle's storage is no longer registered, so the cache clearers know a pool of that name only if the replacement carries a `cache.pool` tag. See [docs/upgrading.md](docs/upgrading.md).
- The removal of the deprecated aliases `openapi.filter_operations_by_security` and `openapi.show_object_dependent_operations` moves from `0.12.0` to `0.13.0`; they keep working unchanged. The deprecation message and `config:dump-reference` name `0.13.0`. See [docs/upgrading.md](docs/upgrading.md).
- `symfony/cache` (`^7.0`) and `symfony/cache-contracts` (`^3.0`) are required explicitly; they were already installed through `symfony/framework-bundle`.
- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (configuration, discovery filter, guard test, Hydra operations, custom actions, sorting, schema enhancements, UUIDs and encryption, console commands, upgrading, development). New in the documentation: the patched `/api/docs.jsonld` with `rdfs:label`, the manual wiring of `IriReferenceArraySchemaFactory`, `IriReferenceArrayPersistProcessor` and `JwtSecurityDecorator`, `UuidSearchFilter`, the partial UUID item provider and the console commands.
- `config:dump-reference` states which keys have no effect (`credential_encryption.enabled`, `relation_field_decorator.enabled` and `.decoration_priority`, `hydra_operations.enabled` and `.event_priority`), and that `credential_encryption.key` takes 32 raw bytes, not base64.
- The package description names the per-caller discovery filter and no API Platform major, as `^3.0|^4.0` is allowed.
- Comments and test data use neutral examples instead of internal names and German data.

### Fixed

- `UuidSearchFilter` binds UUID lists (`IN (...)`, e.g. `?relation[]=…`) per platform, with the same decision as the Doctrine bridge's UID types: RFC 4122 strings with `ArrayParameterType::STRING` on platforms with a native GUID type (PostgreSQL `uuid`), 16-byte binaries with `ArrayParameterType::BINARY` everywhere else. They were always bound as binary, so `exact` filters on UUID relations failed on PostgreSQL. MySQL, MariaDB and SQLite are unchanged; single values keep the `uuid` type.
- `UuidResolver` resolves partial ids of `guid` identifiers on PostgreSQL through the native SQL lookup with a `::text` cast: `guid` is a native `uuid` column there, and the DQL `LIKE` failed with `operator does not exist: uuid ~~ unknown`. Other platforms keep the DQL `LIKE`.
- The kernel tests ran out of memory with PHP's 128M default; `phpunit.dist.xml` now sets 512M for every runner.
- `CredentialEncryption::decrypt()` threw a `SodiumException` instead of a `RuntimeException` for a payload shorter than nonce and MAC.
- `composer.json` suggests `dmstr/openapi-json-schema-bundle`, which `AbstractJsonSchemaInputCommand` needs.
- Docblocks named a nonexistent `IriReferenceArrayDenormalizer`, `App\` classes and the wrong cipher (`crypto_secretbox` is XSalsa20-Poly1305).

### Added

- `Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface::invalidate()` drops the cached OpenAPI documents, the unfiltered and every filtered document together, also entries another container build wrote to the same storage, through the cache tag; consumers need neither keys nor the tag name. Autowirable in every configuration; with `openapi.cache_lifetime: 0` or the discovery filter off it does nothing. It throws `Dmstr\ApiPlatformUtils\OpenApi\Exception\CachePoolNotTagAwareException` (a `LogicException`) when the pool in use is not tag-aware, and a `RuntimeException` when the pool cannot store the invalidation. Call it after the transaction has committed; it does not see changes made past the application and drops neither resource metadata, the Hydra documentation nor the entrypoint context. See [docs/discovery-filter.md](docs/discovery-filter.md#invalidating-the-documents).
- `openapi.cache_pool` (default `null`, the bundle's own pool): the service id (without `@`) of a tag-aware pool (`Symfony\Contracts\Cache\TagAwareCacheInterface`) of the application, e.g. a store shared by web and worker processes, which an invalidation from another process must reach. `dmstr_api_platform_utils.cache.openapi` then is an alias of that pool and the bundle's own pool is not registered, so `cache:pool:clear dmstr_api_platform_utils.cache.openapi` no longer exists; clear the pool by its own name. A missing service or a pool that is not tag-aware fails the container build with a message naming the key and the service id. Ignored while the cache is off. See [docs/configuration.md](docs/configuration.md#the-cache-pool-openapicache_pool).
- `LICENSE` file (MIT, as declared in `composer.json`).

## 0.11.0 (2026-12-02)

Closes issue #21: the last discovery document follows the per-caller filter, the JSON-LD context of the entrypoint `/api/contexts/Entrypoint`. **The observable break of this release:** `/api/contexts/Entrypoint` lists only the resources whose link the caller's JSON-LD entrypoint `/api` shows, and it is smaller than API Platform's for every caller, also for one with all rights. No configuration key was added; `discovery.filter_operations_by_security: false` restores API Platform's context.

### Added

- Entrypoint context filtered per caller (`Dmstr\ApiPlatformUtils\JsonLd\EntrypointContextFilter`, service `dmstr_api_platform_utils.entrypoint_filter.jsonld_context`, decorating `api_platform.jsonld.context_builder`, registered only with `discovery.filter_operations_by_security: true`): `/api/contexts/Entrypoint` (with and without `.jsonld`) contains exactly the resource keys whose link the JSON-LD entrypoint `/api` shows the same caller, plus the entries that name no resource (`@vocab`, `hydra`). The yardstick is the JSON-LD entrypoint, not HAL or JSON:API. The allowed keys come from the filtered JSON-LD entrypoint normalizer (`EntrypointLinkFilterNormalizer`), so page and context share one decision (`security`, `access_control`, `discovery.show_object_dependent_operations`) and cannot drift apart; unlike the Hydra documentation the context does not depend on the `hydra:` prefix. Resources that never have a link on `/api` (no collection operation, collection operations hidden for Hydra only, hidden for everyone) have no key for any caller, and neither have `error` and `constraintViolation`, which API Platform lists there. Fail closed: without the Security component entries behind a `security` expression vanish as on the entrypoint; without a current request, without the normalizer, or when the decision throws, only the base entries remain. With the filter off the context is API Platform's.
- Kernel and unit tests for the Entrypoint context (callers, JSON-LD as yardstick, error entries, fail-closed cases, untouched class contexts, headers and ETags) and for the ETag of the Hydra documentation.

### Changed

- `OpenApiDocsCacheHeadersListener` also marks the filtered Entrypoint context (route `api_jsonld_context` with `shortName` `Entrypoint`) `Cache-Control: private` (without `public` and `s-maxage`) with `Vary: Authorization`, existing `Vary` values kept, also with `api_platform.http_cache.public: true`. All other contexts keep API Platform's headers. There is no per-grant-set cache for the context.
- Unfiltered on purpose: the contexts of the resource classes (`/api/contexts/<ShortName>`), `/api/contexts/Error` and `/api/contexts/ConstraintViolationList` keep API Platform's content and headers and answer 200 also for a class the caller sees in no discovery document, because a visible response may embed an object of a hidden class and a JSON-LD client then needs that context. A class context therefore still names the property names of its class and reveals by 200 instead of 404 that the class exists; the filter hides names only from the list in the Entrypoint context.
- Consumer action: clients that read resources from `/api/contexts/Entrypoint` see fewer entries, also with full rights: they get an entry for every key of their `/api`, nothing beyond.
- Consumer action: tests that assert the content of `/api/contexts/Entrypoint` without a token change, because the anonymous context now holds only the anonymous entrypoint's keys.
- Consumer action: clients must not share a cached Entrypoint context across a login; reload it after login, like the other discovery documents.

### Fixed

- ETag of the filtered Hydra documentation: API Platform computed the ETag of `/api/docs.jsonld` from the unfiltered body before `HydraDocumentationFilterListener` replaced it, so callers with different documents shared one ETag and a conditional request could confirm another caller's content. The listener now recomputes the ETag (`xxh3`, strong, as API Platform's `AddHeadersProcessor`) from the final body whenever the response already carries one; with `api_platform.defaults.cache_headers.etag: false` none is added. Consumer action: ETags of `/api/docs.jsonld` change and now differ per caller. The ETags of the OpenAPI document, the entrypoint and the Entrypoint context were already derived from the filtered content (filtered before serialisation); tests now pin that for the context.

## 0.10.0 (2026-12-01)

The per-caller filter of 0.9.0 now covers all three discovery documents: the OpenAPI document, the Hydra documentation `/api/docs.jsonld` and the entrypoint. **Consumer action, the observable break of this release:** set `api_platform.serializer.hydra_prefix: true`, or switch the filter off with `discovery.filter_operations_by_security: false`. Without the `hydra:` prefix (API Platform's default) `/api/docs.jsonld` is answered with a document without classes.

### Added

- `discovery.filter_operations_by_security` (default `true`) and `discovery.show_object_dependent_operations` (default `true`) switch the filter of all three discovery documents together. The filter switch decides at container build time which services are registered; `show_object_dependent_operations` is read at runtime and may come from an environment variable. With `false`, object-dependent operations are hidden in every document; a Hydra class that loses its last operation that way is removed like any other.
- Hydra documentation filtered per caller (`HydraDocumentationFilterListener`, `kernel.response` at `-40`): `/api/docs.jsonld` (and `/api/docs` negotiated to JSON-LD) shows only the operations whose `security` expression and `access_control` rule allow the current token, decided by the same `OperationAccessDecider` as the OpenAPI document. A class that lost all its operations is removed with its entrypoint property; classes that never had operations stay; the `Entrypoint` class stays, also without properties. An entrypoint property keeps exactly the allowed operations (an allowed `POST` with a denied `GET` collection keeps the property with the `POST`). Entries that cannot be matched to the operation they were built from (added or reordered by another listener, `hydra:method` mismatch) are denied. A document without the `hydra:` prefix, a body that is no JSON object and a document the filter fails on are replaced by a document without classes, never passed through unfiltered.
- Error classes stay for every caller: the classes of an `ErrorResource` (in API Platform 4.4 `Error` and `ConstraintViolation`) keep all their documented operations, and `Error` operations stay on any class, without a grant decision; documenting them grants nothing.
- References to removed classes are dropped from the remaining classes: `range`, `hydra:expects` and `subClassOf` lose the name, the property or operation stays documented. `hydra:returns` keeps the name on purpose: `@api-platform/api-doc-parser` discards an operation without it, and a caller who may execute the operation sees that type in the response anyway.
- Entrypoint filtered per caller (`EntrypointLinkFilterNormalizer`, decorating the JSON-LD, HAL and JSON:API entrypoint normalizers): `/api` and `/api/index.<format>` show a resource's link only if the caller may execute the operation behind the URL that format emits, and every other API Platform `GET` operation on the same path. No format falls back to another allowed operation, so the link lists of the formats can differ for resources with several collection operations. A link that cannot be matched to a route is dropped, and so is an absolute link whose host differs from the request's host (behind a proxy that changes the host, configure trusted proxies so the request carries the public host). The entrypoint links only collections, so an allowed `POST` alone gives no link there, while the entrypoint property in `/api/docs.jsonld` stays.
- Kernel tests for the Hydra documentation (callers, error classes, unprefixed and tampered documents, references), the entrypoint in all three formats, the configuration switches and the response headers.

### Changed

- `Cache-Control: private` (without `public` and `s-maxage`) and `Vary: Authorization` on the filtered responses of the Hydra documentation and of the entrypoint in every format, also with `api_platform.http_cache.public: true`. With the filter off API Platform's headers stay. There is no per-grant-set cache for these two documents; `openapi.cache_lifetime` applies to the OpenAPI document only.
- Configuration errors at container build (`InvalidConfigurationException`): the old and the new key set to different values (`Contradictory configuration: …`), also when another package prepends the old key, so a package must prepend `discovery.*` only, never the old key; `filter_operations_by_security` (old or new key) set from an environment variable, which before silently enabled the filter and now fails the build (`… cannot be set from an environment variable or another runtime value …`); both `show_object_dependent_operations` keys set to values that cannot be proven equal at build time, an environment variable against a literal or two different environment expressions (`Ambiguous configuration: …`).
- Consumer action: set `api_platform.serializer.hydra_prefix: true` or switch the filter off; otherwise clients lose the Hydra documentation.
- Consumer action: anonymous and low-privilege clients that read `/api/docs.jsonld` or the entrypoint see fewer operations and links. Clients that cached a discovery document across a login must reload it after login.
- Consumer action: clients built on `@api-platform/api-doc-parser` (react-admin, `@api-platform/admin`) need `hydra_prefix: true` and must reload the documentation after login. A caller without any allowed operation gets an `Entrypoint` class without properties, which the parser rejects with an error. `hydra:returns` may name a class that is not in the document.
- `hydra_operations.filter_operations_by_security` is a different switch (runtime `hydra:operation`) and unchanged.
- The parameters `dmstr_api_platform_utils.openapi.filter_operations_by_security` and `dmstr_api_platform_utils.openapi.show_object_dependent_operations` stay and hold the effective values; new parameters `dmstr_api_platform_utils.discovery.*` carry the same values.
- Refactoring, no behaviour change for the OpenAPI document: the per-operation access decision moved from `GrantSetResolver` into `Dmstr\ApiPlatformUtils\Service\OperationAccessDecider`, shared by all three filters; the mapping of a documented Hydra entry to its operation moved from `HydraDocumentationSubscriber` into the service `Dmstr\ApiPlatformUtils\Hydra\DocumentedOperationMap`.

### Deprecated

- `openapi.filter_operations_by_security` and `openapi.show_object_dependent_operations`, aliases of the `discovery.*` keys, removed in `0.12.0`. Setting one triggers `The "<key>" option under "dmstr_api_platform_utils.openapi" is deprecated, use "dmstr_api_platform_utils.discovery.<key>" instead; it will be removed in 0.12.0.`; setting neither triggers no deprecation. Consumer action: move to `discovery.*` before `0.12.0`. `openapi.cache_lifetime` is not deprecated.

## 0.9.0 (2026-11-30)

Part of issue #21 (the filtering of the Hydra documentation `/api/docs.jsonld` stays open).

### Added

- OpenAPI document filtered per caller, on by default (`openapi.filter_operations_by_security: true`): `SecurityFilteredOpenApiFactory` decorates `api_platform.openapi.factory` at `DECORATION_PRIORITY` (`-1000`) and removes every operation the current token could not execute, judged by the operation's `security` expression and the firewall's `access_control` rule for its path and method. Paths without a remaining operation, schemas only hidden operations referenced and unused global tags are removed; `components.securitySchemes` and the global `security` stay for every caller. Paths other decorators add without an API Platform operation are decided by `access_control` alone, webhooks by their `security` expression only. Without a main request (`api:openapi:export`) the document stays unfiltered.
- `openapi.show_object_dependent_operations` (default `true`): operations whose expression references `object` or `previous_object` are listed; `false` hides them. Expressions with other variables such as `request` are hidden for every caller.
- `openapi.cache_lifetime` (default `3600`, `0` disables): the unfiltered document per base URL and spec version and the filtered document per grant set are cached in the pool `dmstr_api_platform_utils.cache.openapi` (derived from `cache.system`), keyed by the container build id; requests with `filter_tags` bypass the cache.
- `Cache-Control: private` (without `public` and `s-maxage`) and `Vary: Authorization` on the OpenAPI and HTML responses of `/api/docs` and on Swagger UI rendered for a resource URL. `/api/docs.jsonld` is unchanged.
- `SwaggerUiPreselectionProcessor` decorates `api_platform.swagger_ui.processor`: Swagger UI on a resource URL whose operation the filtered document hides, although the request is allowed, renders without a pre-selected operation instead of API Platform's 500 ("The operation … cannot be found in the Swagger specification").
- OpenAPI guard test for apps under `Dmstr\ApiPlatformUtils\Test` (`OpenApiGuardTestCase`, `OpenApiGuardTrait`): per configured caller it reads the OpenAPI document and calls every documented operation; 403 is a `forbidden` violation, 500 or above a `server error` violation. Only GET by default; writing methods are an explicit opt-in and run as real requests with all side effects (database writes, messages, mails, external calls).
- New dev requirements `symfony/security-bundle`, `symfony/expression-language`, `symfony/browser-kit`, PHPUnit `^12.0|^13.0`; `suggest` names `symfony/security-bundle` and `symfony/expression-language` for the filter and `phpunit/phpunit` and `symfony/browser-kit` for the guard test.
- Kernel tests with a real firewall (`tests/Kernel/SecurityTestKernel.php`) cover callers, path mapping, decorator order, object-dependent operations, pruning, cache, headers, the console export and Swagger UI.

### Changed

- Consumer action: anonymous and low-privilege clients that read the OpenAPI document see fewer operations. A client that takes operation input schemas from the document anonymously gets less or nothing; send the token with that request, or switch the filter off.
- Consumer action: apps without `symfony/security-bundle` (or without `symfony/expression-language`) lose every operation that carries a `security` expression from the document until they switch the filter off.
- Consumer action: apps with their own decorators of `api_platform.openapi.factory` must register them at a priority above `-1000`; a decorator further outside bypasses the filter.
- The OpenAPI and Swagger UI responses of `/api/docs` are no longer `public` or shared-cacheable, even with `api_platform.http_cache.public: true`.
- To keep the previous behaviour: `openapi.filter_operations_by_security: false` leaves the document unchanged, registers none of the filter's services and changes no response header.
- Refactoring, no behaviour change for Hydra: the evaluation of a `security` expression moved from `OperationGrantChecker` into the new switch-free `Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator` (enum `OperationSecurityDecision`); `OperationGrantChecker` delegates to it under its own switch, the OpenAPI filter uses it directly. Constructor, service definition and the `hydra:operation` output are unchanged.
- Verified on API Platform 4.x; `^3.0` is allowed by the version constraint but untested.

## 0.8.2 (2026-11-30)

### Changed

- Refactoring only, no behaviour change: the grant decision of the runtime `hydra:operation` subscriber (`AddHydraOperationsSubscriber`) moved into the new private service `Dmstr\ApiPlatformUtils\Service\OperationGrantChecker` (`isActive()`, `isGranted(Operation $operation, ?object $subject = null)`), which the subscriber delegates to (preparation for issue #21). Service IDs, configuration keys, parameters, the `Vary: Authorization` header, the fail-closed rule and the emitted `hydra:operation` entries are unchanged.
- `AddHydraOperationsSubscriber` keeps its four constructor arguments and gains an optional fifth `?OperationGrantChecker $grantChecker`; without it the subscriber builds a checker from arguments three and four, with it the given checker wins.
- In `config/services.yaml` the optional reference to `api_platform.security.resource_access_checker` and the parameter `dmstr_api_platform_utils.hydra_operations.filter_operations_by_security` moved from the subscriber definition to the checker definition; only consumers that override the subscriber arguments `$resourceAccessChecker` or `$filterOperationsBySecurity` in their own container config need to move that override to `OperationGrantChecker`.

## 0.8.1 (2026-11-26)

### Changed

- `RelationFieldSchemaDecorator` no longer writes `debug` log records while building schemas (issue #14). It wrote several records per definition and per property on every schema build, which flooded dev logs and cost time. Only the log output changes: generated schemas, the constructor, service definitions and configuration are unchanged.

## 0.8.0 (2026-11-26)

### Changed

- **BREAKING**: custom actions in `/api/docs.jsonld` are classified by the marker `extraProperties: ['custom_action' => true]` only; the former path heuristic (every operation deeper than `/resource` or `/resource/{id}` counted as a custom action) is gone, with no fallback of any kind (issues #7 and #8). Only the boolean `true` marks; a missing key, `false`, `1`, `'true'` or `'1'` do not, without type coercion. API Platform 4.x merges `extraProperties` flatly (operation over `#[ApiResource]` over `api_platform.defaults.extra_properties`), so a marker on the resource marks all its operations and `custom_action: false` on an operation exempts that operation from an inherited marker. API Platform's `NotExposed` stub is never a custom action, even when it inherits a resource marker: no `schema:Action`, no extra entry. A marked operation is a custom action at any path depth, also `/resource` or `/resource/{id}`; an unmarked one is an ordinary operation at any depth. Recommended: set the marker per operation, not on the resource or in the global defaults.
- Consumer action: set `custom_action: true` on every real action. Until then those operations lose `@type: schema:Action`, and clients that build an actions menu from this output (the ZA7 admin UI does) show nothing for them, without an error. Known affected bundles: `dmstr/flowable-bundle`, `dmstr/api-configuration-bundle`, `dmstr/firecrawl-bundle`, `dmstr/neuron-ai-bundle`.
- Operations that are no longer custom actions get `@type`, `hydra:title` and `hydra:expects`/`hydra:returns` from API Platform again (e.g. `schema:CreateAction` and `postThing` for a POST), and their URL carrier from `HydraDocumentationSubscriber`. A marked operation on a one-segment path (`/resource`, `/resource/{id}`) gets the custom-action keys for the first time. `hydra:title` of a custom action still comes from the operation name: name the action via `name` or `hydraContext['hydra:title']`. Without an operation name no title is generated any more (the fallback from method and URI segments is removed; in the bundle's wiring API Platform names every operation before the factory runs).
- New class `Dmstr\ApiPlatformUtils\Metadata\CustomAction` (`MARKER` = `'custom_action'`, `isCustomAction()`) as the single source of the classification, used by `CustomOperationHydraFactory` and `HydraDocumentationSubscriber`; constructors, service IDs and configuration keys are unchanged.
- README section "Custom actions" documents the marker, its rules and how to name an action.
- Unchanged: the runtime `hydra:operation` subscriber (`AddHydraOperationsSubscriber`) does not classify custom actions and ignores the marker.
- Inheritance is verified for API Platform 4.x only; `^3.0` is allowed by the constraint but untested.

### Fixed

- URL carriers in `/api/docs.jsonld`: `HydraDocumentationSubscriber` pairs each documented operation with the metadata operation API Platform built it from, by position, instead of taking the first operation with the same method and placeholder flag; every operation carries its own URL. Consumers that relied on "the first GET of the resource is the item route" must re-check. Operations under properties other than the Entrypoint's are no longer filled.
- `CustomOperationHydraFactory` strips `{._format}` before choosing the URL carrier, as the subscriber does, so a marked operation with a generated template such as `/widgets{._format}` or `/widgets/{id}{._format}` gets `@id: /api/widgets` or `hydra:uriTemplate: /api/widgets/{id}` instead of a template with `{._format}`.
- `CustomOperationHydraFactory` no longer adds a generated `@id` or `hydra:uriTemplate` when the author set either one in `hydraContext`, so a custom action never carries both.

## 0.7.0 (2026-11-26)

### Changed

- `schema_default_cleanup` (on by default): `InvalidDefaultSchemaDecorator` removes a property `default` from the JSON/OpenAPI schemas when the property's own schema rejects it (`pattern`, `minLength`, `maxLength`, `enum`). API Platform derives `default` from the PHP initializer, so `private string $slug = '';` next to a slug `#[Assert\Regex]` produced `default: ""` that its own `pattern` rejects, and form clients showed a validation error before anyone typed. Valid defaults are untouched. The cleanup descends into `properties`, `items` (single schema and tuple form), `prefixItems`, `additionalProperties` (when it is a schema), `allOf`, `anyOf` and `oneOf`. `default: null` is judged by `enum` only and is removed when an `enum` exists that does not contain `null`. Patterns are evaluated with PHP's PCRE, `$` matching only at the very end (a trailing newline does not match). Limits: `$ref` is not resolved, so a default next to a `$ref` is not checked; a pattern PHP cannot compile keeps its default; ECMA-262 regular expressions are not fully translated to PCRE. Server-side validation is unchanged. Consumers: check forms that rely on a default that is now removed, among them `default: null` on nullable enum properties whose `enum` does not contain `null`, or switch the cleanup off with `schema_default_cleanup.enabled: false`.
- Tests and documentation only, no behaviour change: the Hydra operation filter test uses a permission attribute (`is_granted('thing:write')`) instead of a role name in the `security` expression, and a regression test proves the expression reaches the `ResourceAccessChecker` unchanged with `object = null` for collection operations. The filter is expression-neutral; this bundle defines no permissions of its own. README: how to use the filter with permission attributes.

## 0.6.0 (2026-10-15)

### Added

- `relation_labels` (opt-in, default off): `RelationLabelNormalizer` decorates `api_platform.jsonld.normalizer.item` and embeds `{"@id": <iri>, <label>: <value>}` instead of the plain IRI for to-one relations in JSON-LD collection responses, so lists can show a related record by name. Item responses keep plain IRIs (forms edit relations as `iri-reference` strings, and API Platform rejects nested documents on write). Relations already embedded via serialization groups are left alone; a related row that cannot be loaded (e.g. hidden by row-level security) keeps its IRI.
- `x-label-property` on the resource's own definition, so clients can title a record the same way a relation to it is labelled. Only set when the label property is a mapped field; an existing hint is kept.

### Changed

- The label property inference moved into `RelationLabelPropertyResolver`, shared by `RelationFieldSchemaDecorator` and `RelationLabelNormalizer`, so schema hint and embedded label always name the same property.

## 0.5.0 (2026-10-09)

### Added

- `auto_order` (opt-in, default off): generated `order[<property>]` query parameters (API Platform `SortFilter`) for the `GetCollection` operations of Doctrine ORM resources — sortable scalar fields (type whitelist, identifiers excluded) and to-one relations as `order[<relation>.<label>]`, label from `relation_field_decorator.label_property_candidates` only. Only API-readable properties (name collection, `readable`, normalization groups) are offered; explicit `#[ApiFilter(OrderFilter::class)]` declarations and parameters the operation declares itself win per property; operations with their own `provider` are skipped; DTO resources are mapped via `stateOptions` `entityClass`. Requires API Platform >= 4.3.
- `auto_order.default_order` (default `{name: ASC, createdAt: DESC}`): default sort for `GetCollection` operations without an own `order`; the first key that is a sortable property of the resource wins.
- `#[AutoOrder(enabled: false)]` / `#[AutoOrder(exclude: [...])]` attribute to switch auto-ordering off or restrict it per class.
- `stable_order` (opt-in, default off): `StableOrderExtension` appends `ORDER BY <identifier> ASC` to Doctrine ORM collection queries that do not sort by the identifier yet (priority -40, between `OrderExtension` and pagination), for stable paging over non-unique sort columns. Skipped for composite/foreign identifiers and `GROUP BY` queries.

### Changed

- `email` added to the default `relation_field_decorator.label_property_candidates` (`name`, `title`, `label`, `displayName`, `email`). Projects that set the list explicitly are not affected.
- Label property candidates from several config files are de-duplicated (list nodes are appended to each other when merged).
- `symfony/yaml` moved from `require-dev` to `require`: the bundle extension always loads `config/services.yaml` via `YamlFileLoader`, so it is a runtime dependency.

### Fixed

- Relation extensions are also added to properties inside `allOf` (JSON-LD output definitions wrap their properties next to the Hydra base schema), so JSON-LD read schemas get the hints introduced in 0.4.1.

## 0.4.1 (2026-10-09)

### Fixed

- `RelationFieldSchemaDecorator` also decorates output (read) schemas: `x-collection`, `x-label-property`, `x-value-property`, `x-search-property` and `x-resource-class` were only added to input schemas, so clients building forms from the read schema (resources with serialization groups have no plain schema) got no type-ahead for `iri-reference` fields

## 0.4.0 (2026-07-22)

### Added

- `hydra:operation` on collection GET responses (`hydra:Collection`): collection-level operations (create `POST`, custom collection actions), analogous to the existing item enrichment (#5)
- Security filtering for `hydra:operation`: operations whose `security` expression does not grant access to the current token are omitted, evaluated via API Platform's `ResourceAccessChecker`; item operations are checked with the loaded entity as `object` (#5)
- New config flag `hydra_operations.filter_operations_by_security` (default `true`) to switch the filtering off (#5)
- `Vary: Authorization` header on enriched responses while filtering is active — the advertised operations are user-dependent (#5)

### Fixed

- Duplicate `partial_uuid_item_provider` node in the bundle configuration tree (and the duplicate parameter assignment in the extension)

## 0.3.1 and earlier

See git history.

[Unreleased]: https://github.com/dmstr/api-platform-utils-bundle/compare/0.12.0...HEAD
