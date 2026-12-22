<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Schema enhancements

[Documentation index](README.md) · [Package README](../README.md)

What the bundle adds to the JSON Schemas and the OpenAPI document beyond API Platform's own output, so that a generic client can build forms, pickers and lists from them.

## Relation labels in schemas (`x-label-property`)

`RelationFieldSchemaDecorator` adds `x-*` extensions to relation properties (`format: iri-reference`) of Doctrine resources:

Input and output schemas get the same five extensions: `x-collection`, `x-label-property`, `x-value-property`, `x-search-property` and `x-resource-class`. Forms built from the read schema (resources with serialization groups have no plain schema) get the autocomplete picker, and lists can show and sort a relation by its label (`order[<relation>.<label>]`, offered by `auto_order` only when the label is one of the candidates). The label is the first candidate the target class declares, else its first string property. Properties inside `allOf` are decorated too, which is where JSON-LD output definitions keep them. The resource's own definition gets `x-label-property` as well, so a client can title a record with the same property a relation to it uses.

The relation decorator has no switch: `relation_field_decorator.enabled` and `relation_field_decorator.decoration_priority` have no effect, it is always registered at decoration priority `10`. `relation_field_decorator.api_prefix` (default `/api`) is the prefix of the `x-collection` URLs, and `relation_field_decorator.label_property_candidates` (default `[name, title, label, displayName, email]`) the candidate list for the label.

## Labels in collection responses (`relation_labels`)

The schema names the label property, but a plain relation value is just the IRI. With `relation_labels` enabled, JSON-LD collection responses embed the label next to it:

```json
"parent": { "@id": "/api/rooms/0b1…", "name": "Ground floor" }
```

```yaml
dmstr_api_platform_utils:
    relation_labels:
        enabled: true
```

Only collection operations are affected; item responses keep the plain IRI, because forms edit relations as `iri-reference` strings and API Platform rejects nested documents on write. Each embedded label initialises the related entity, one query per distinct related row and page unless the collection query fetch-joins it.

## Empty objects in responses (`empty_objects`)

PHP has one `array` for lists and maps, so a JSON column mapped to `array` is serialised as `{"a": 1}` when filled and as `[]` when empty. The schema says `type: object`, the response then violates it, and a client that validates records against the schema reports "must be of type object" on correct data. With `empty_objects.enabled` (default `true`), an empty array becomes `{}` wherever the output schema of the resource declares the property as an object:

```json
"settings": {}, "tags": []
```

No attribute or tag is needed on the resource. The decision comes from the schema `api_platform.json_schema.schema_factory` builds, with all its decorators, so whatever makes the schema say `object` is enough: `#[ApiProperty(schema: ['type' => 'object'])]`, a PHPDoc type like `array<string, mixed>`, or a schema another bundle puts in place of the property.

Rules:

- A property counts when its `type` is `object`, or `object` together with `null`. `array`, a schema with only `anyOf`/`oneOf`, and `$ref` do not count; an empty list stays `[]`.
- Nested properties are followed through inline `properties`. Objects inside list items (`items`) and under `additionalProperties` are not.
- Formats `json` and `jsonld`: items, collection members and embedded resources. HAL and JSON:API are not covered.
- A property the schema declares as `array` although it holds a map is not changed; correct its schema first.

`EmptyObjectNormalizer` decorates the item normalizers of both formats. The object paths of a class are read from the schema once and kept in the pool `dmstr_api_platform_utils.cache.empty_objects` (a child of `cache.system`, in-memory in debug mode); the schema factory is not even created on a request served from that pool. A class without object properties costs one array lookup per normalised object.

The same release fixes `AddHydraOperationsSubscriber`, which decoded JSON-LD bodies associatively to append `hydra:operation` and thereby wrote every empty object of the body back as `[]`.

## Invalid defaults in schemas (`schema_default_cleanup`)

API Platform derives a property's `default` in the JSON/OpenAPI schema from the PHP property initializer. `private string $slug = '';` next to a slug `#[Assert\Regex]` therefore produces `default: ""` that the property's own `pattern` rejects, and a form client that fills in schema defaults shows a validation error before anyone typed. With `schema_default_cleanup.enabled` (default `true`), `InvalidDefaultSchemaDecorator` decorates `api_platform.json_schema.schema_factory` and removes a `default` that the property's own schema rejects. Valid defaults are untouched.

Rules:

- Checked keywords: `pattern`, `minLength`, `maxLength`, `enum`. A `default` that violates one of them is removed.
- The cleanup visits every sub-schema reachable through `properties`, `items` (single schema and tuple form), `prefixItems`, `additionalProperties` (when it is a schema), `allOf`, `anyOf` and `oneOf`.
- `default: null` is judged by `enum` only: it is removed when an `enum` exists that does not contain `null`. The typical case is a nullable enum property whose `enum` lacks `null`.
- Patterns are evaluated with PHP's PCRE, with `$` matching only at the very end of the string (ECMA reading: a trailing newline does not match).

Known limits:

- `$ref` is not resolved, so a `default` next to a `$ref` is not checked.
- A pattern PHP cannot compile keeps its default; nothing is removed.
- There is no full translation of ECMA-262 regular expressions to PCRE, so a pattern that relies on ECMA-specific syntax may be judged differently than a browser would judge it.
- Server-side validation is unchanged; only the emitted schema changes.

To switch the cleanup off:

```yaml
dmstr_api_platform_utils:
    schema_default_cleanup:
        enabled: false
```

## IRI lists without a relation (`#[IriReferenceArray]`)

`#[IriReferenceArray]` marks a JSON column that holds a list of UUIDs of another resource, a "soft" foreign key without a join table, so that clients treat it like a to-many relation:

```php
use Dmstr\ApiPlatformUtils\Attribute\IriReferenceArray;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Column(name: 'module_ids', type: Types::JSON)]
#[IriReferenceArray(collection: '/api/modules', resourceClass: 'Module')]
private array $moduleIds = [];
```

| Argument | Default | Meaning |
|---|---|---|
| `collection` | required | collection path of the target, also the base of the IRIs |
| `resourceClass` | required | short name of the target resource, emitted as `x-resource-class` |
| `labelProperty` | `name` | `x-label-property` and `x-search-property` |
| `valueProperty` | `@id` | `x-value-property` |

Three services take part, and the bundle registers only the first:

- `IriReferenceArrayDoctrineListener` (registered, Doctrine `postLoad`): expands the stored UUIDs to IRIs (`<collection>/<uuid>`) after hydration.
- `IriReferenceArraySchemaFactory` (not registered): rewrites the property schema to `{type: array, items: {type: string, format: iri-reference, x-collection, x-label-property, x-value-property, x-search-property, x-resource-class}}` in input and output schemas.
- `IriReferenceArrayPersistProcessor` (not registered): reduces incoming IRIs to bare UUIDs before the flush and expands them again on the returned entity.

The application wires the two others:

```yaml
services:
    Dmstr\ApiPlatformUtils\OpenApi\IriReferenceArraySchemaFactory:
        decorates: 'api_platform.json_schema.schema_factory'
        decoration_priority: 100
        arguments:
            $decorated: '@.inner'
            $mapper: '@Dmstr\ApiPlatformUtils\Service\IriReferenceArrayMapper'

    Dmstr\ApiPlatformUtils\State\IriReferenceArrayPersistProcessor:
        decorates: 'api_platform.doctrine.orm.state.persist_processor'
        arguments:
            $decorated: '@.inner'
            $mapper: '@Dmstr\ApiPlatformUtils\Service\IriReferenceArrayMapper'
```

The listener changes the loaded entity, so Doctrine sees the IRIs as a change. Writes through API Platform pass the processor and store UUIDs; code that loads such an entity and flushes it outside API Platform stores the IRIs unless it calls `IriReferenceArrayMapper::denormalizeEntity()` first. The mapper is a public service.

## Bearer security scheme (`JwtSecurityDecorator`)

`Dmstr\ApiPlatformUtils\OpenApi\JwtSecurityDecorator` decorates the OpenAPI factory and adds the security scheme `JWT` (`type: http`, `scheme: bearer`, `bearerFormat: JWT`) plus a global `security` requirement, so Swagger UI shows a bearer token field and lock icons. With an OpenID Connect discovery URL it also adds the scheme `OIDC` (`type: openIdConnect`) as an alternative requirement. The bundle does not register it; an application that wants it adds:

```yaml
services:
    Dmstr\ApiPlatformUtils\OpenApi\JwtSecurityDecorator:
        decorates: 'api_platform.openapi.factory'
        decoration_priority: -10
        arguments:
            $decorated: '@.inner'
            $description: 'JWT bearer token'
            $openIdConnectUrl: '%env(OIDC_ISSUER_URL)%/.well-known/openid-configuration'
```

Both arguments after `$decorated` are optional (defaults `'JWT bearer token'` and none). Keep the priority above `-1000`, so the [discovery filter](discovery-filter.md#your-own-openapi-decorators) sees the scheme; security schemes are never removed by it.

See also: [sorting.md](sorting.md), [uuid-and-encryption.md](uuid-and-encryption.md), [configuration.md](configuration.md)
