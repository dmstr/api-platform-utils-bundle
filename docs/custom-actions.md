<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Custom actions

[Documentation index](README.md) · [Package README](../README.md)

A custom action is an operation that is not plain CRUD on the resource, such as approving, importing or re-sending something. Clients such as an admin UI build an actions menu from the Hydra documentation `/api/docs.jsonld`, which lists only the operations the caller may execute while the discovery filter is on: they pick the operations typed `schema:Action`. API Platform itself types every operation by its HTTP method (`schema:CreateAction` for any `POST`), so an action cannot be told apart from a create. `CustomOperationHydraFactory` therefore gives every operation the author marked as a custom action its own Hydra metadata. Which operations those are is the author's decision, stated with the marker `custom_action`:

```php
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;

#[ApiResource(operations: [
    new Post(
        uriTemplate: '/things/{id}/approve',
        name: 'approve_thing',
        description: 'Approves the thing',
        extraProperties: ['custom_action' => true],
    ),
])]
final class Thing
{
}
```

Rules (`Dmstr\ApiPlatformUtils\Metadata\CustomAction::isCustomAction()` is the single source):

- Only the boolean `true` marks. A missing key, `false`, `1`, `'true'` or `'1'` do not; there is no type coercion.
- API Platform 4.x merges `extraProperties` flatly: operation over `#[ApiResource]` over `api_platform.defaults.extra_properties`. A marker on the resource or in the global defaults therefore marks all operations it reaches, and `'custom_action' => false` on an operation exempts that operation from an inherited marker.
- API Platform's `NotExposed` stub is never a custom action, even when it inherits a resource marker.
- The path plays no part: a marked operation is a custom action at any path depth, also on `/things` or `/things/{id}`.
- An unmarked operation stays an ordinary operation at any path depth: it keeps API Platform's own `@type` and `hydra:title`, and `HydraDocumentationSubscriber` gives it its own URL carrier.

Set the marker per operation. On the resource or in the global defaults it also marks the resource's `Get`, `Post`, `Patch` and `Delete`, and a client would offer them as actions.

Naming: the `hydra:title` of a custom action is the operation `name`, taken literally. Name the action via `name` or set `hydraContext['hydra:title']`; without an operation name no title is generated. Keys the author sets in `hydraContext` always win over the generated ones.

What the factory writes into the Hydra context of a custom action:

- `@type`: `["hydra:Operation", "schema:Action"]`
- `hydra:title`: the operation `name` (omitted without one)
- `hydra:expects` / `hydra:returns`: short class name of the input / output class, or `owl:Nothing` without one
- `hydra:description`: the operation `description`, if set
- exactly one URL carrier, built from API prefix, route prefix and URI template with `{._format}` stripped: `@id` when the URL has no placeholder, `hydra:uriTemplate` when it has one (e.g. `/api/things/{id}/approve`). An author-set `@id` or `hydra:uriTemplate` in `hydraContext` is the only carrier then.

There is no fallback based on the path: only the marker counts. Upgrading from 0.7 or older, where deeper paths counted as custom actions automatically, see [upgrading.md](upgrading.md#07x-to-080).

Configuration: the custom actions and the other documented operations get their URL carrier from two separate services, each with its own prefix key. Both prefixes are prepended to the URL carrier.

```yaml
dmstr_api_platform_utils:
    custom_operation_hydra:
        api_prefix: '/api'   # URL carrier of custom actions
    hydra_documentation:
        api_prefix: '/api'   # URL carrier of all other documented operations
```

The inheritance rules are verified for API Platform 4.x only; `^3.0` is allowed by the version constraint but untested.

See also: [hydra-operations.md](hydra-operations.md), [discovery-filter.md](discovery-filter.md), [configuration.md](configuration.md)
