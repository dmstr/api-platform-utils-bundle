<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Hydra operations

[Documentation index](README.md) · [Package README](../README.md)

`AddHydraOperationsSubscriber` enriches JSON-LD runtime responses with a `hydra:operation` array so clients can discover the available operations of a concrete item or collection without parsing the Hydra documentation `/api/docs.jsonld`:

- **Item GET responses** list every operation of the resource whose URI template contains the `{id}` placeholder (e.g. `GET`, `PUT`, `PATCH`, `DELETE`, `POST /things/{id}/approve`), with `{id}` resolved to the actual identifier.
- **Collection GET responses** (`hydra:Collection`) list every operation whose URI template does not contain `{id}` (e.g. `GET`, create `POST`, `POST /things/import`).

The split is made by the `{id}` placeholder alone, at any path depth. This subscriber lists operations regardless of the `custom_action` marker (see [Custom actions](custom-actions.md)); marked and unmarked operations appear alike, typed `hydra:Operation`. The `hydra:title` is the operation's `description`, otherwise a title derived from an author-chosen operation name, otherwise a generated CRUD title such as "Retrieves a Thing resource".

## Security filtering (HATEOAS)

By default each operation is checked against the current security token via API Platform's `ResourceAccessChecker` (`api_platform.security.resource_access_checker`); operations whose `security` expression does not grant access are omitted. The server therefore only advertises what the current user may actually execute — a UI can derive `canCreate`/`canUpdate`/`canDelete` directly from the runtime `hydra:operation`. The Hydra documentation `/api/docs.jsonld` is filtered per caller as well (see [discovery-filter.md](discovery-filter.md)), but it decides without an object, so only the runtime `hydra:operation` reflects object-dependent expressions for the loaded entity.

Rules:

- Operations **without** a `security` expression stay visible (default: allowed).
- Item operations are evaluated with the loaded entity as `object` (when resolvable from the request); collection operations are evaluated with `object = null`.
- Only collection-level operations are checked on collection responses — one check per operation, never per `hydra:member`.
- Expression evaluation errors fail closed (the operation is hidden).
- Without `symfony/security-bundle` the checker service is absent and filtering is skipped.
- The filter is expression-neutral: it hands the operation's `security` expression to the `ResourceAccessChecker` unchanged. A permission attribute such as `is_granted('thing:write')` (an example; this bundle defines no permissions of its own) is evaluated like any other expression. Collection operations are checked with `object = null`, so the voter answering the attribute must accept a `null` subject. With Symfony's default access-decision strategy the operation stays hidden when no voter answers the attribute.

Configuration:

```yaml
dmstr_api_platform_utils:
    hydra_operations:
        api_prefix: '/api'
        # set to false to restore the unfiltered (pre-0.4) behavior
        filter_operations_by_security: true
```

`hydra_operations.enabled` and `hydra_operations.event_priority` exist in the configuration tree but have no effect: the subscriber is always registered and listens on `kernel.response` at priority `-10`.

## HTTP caching

With filtering active, item and collection responses become **user-dependent**: the subscriber emits `Vary: Authorization` so shared HTTP caches never serve one user's operation set to another. The Hydra documentation `/api/docs.jsonld`, the entrypoint and its JSON-LD context `/api/contexts/Entrypoint` depend on the caller too while the discovery filter is on; they are marked private separately (see [discovery-filter.md](discovery-filter.md#cache-headers-and-etags-of-the-hydra-documentation-the-entrypoint-and-its-context)). If your stack caches API responses in a reverse proxy, verify it honors `Vary` — otherwise exclude these responses from caching.

## Patched Hydra documentation (`/api/docs.jsonld`)

`HydraDocumentationSubscriber` rewrites the JSON-LD documentation response (`/api/docs.jsonld`, and `/api/docs` negotiated to JSON-LD) on `kernel.response` at priority `-32`, before the [discovery filter](discovery-filter.md) runs at `-40`. It reads the document by its `hydra:supportedClass` key, so it needs `api_platform.serializer.hydra_prefix: true` as well; without the prefix it leaves the document alone.

Three changes, on every entry under `hydra:supportedOperation` of a class and of an entrypoint property:

- **Prefixed keys**: API Platform writes `expects` and `returns` without the `hydra:` prefix even with `hydra_prefix: true`; they are renamed to `hydra:expects` and `hydra:returns`.
- **URL carrier**: every documented operation that is not a [custom action](custom-actions.md) and has neither `@id` nor `hydra:uriTemplate` gets its own URL, built from `hydra_documentation.api_prefix`, the route prefix and the URI template without `{._format}`: `@id` when the URL has no placeholder, `hydra:uriTemplate` when it has one. Each entry is paired by position with the metadata operation API Platform built it from (`DocumentedOperationMap`), so two operations with the same method get their own URLs. Custom actions get their carrier from `CustomOperationHydraFactory` instead.
- **Display label**: a class whose resource declares `extraProperties: ['label' => '...']` gets that string as `rdfs:label`, unless the class already has one. `hydra:title` stays the short name, the technical key; a UI can show `rdfs:label` in menus and headings.

```php
#[ApiResource(extraProperties: ['label' => 'Meeting rooms'])]
final class Room
{
}
```

```yaml
dmstr_api_platform_utils:
    hydra_documentation:
        api_prefix: '/api'
```

`hydra_documentation.enabled` has no effect: the subscriber is always registered.

See also: [custom-actions.md](custom-actions.md), [discovery-filter.md](discovery-filter.md), [configuration.md](configuration.md)
