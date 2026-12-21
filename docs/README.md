<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [configuration.md](configuration.md) | Full configuration tree, defaults, keys without effect, environment variables, deprecated keys, the OpenAPI cache pool |
| [discovery-filter.md](discovery-filter.md) | OpenAPI document, Hydra documentation, entrypoint and its context filtered per caller; document cache and its invalidation, cache headers, ETags, limits |
| [openapi-guard-test.md](openapi-guard-test.md) | Test case for applications that calls every documented operation per caller |
| [hydra-operations.md](hydra-operations.md) | Runtime `hydra:operation` on items and collections, patched `/api/docs.jsonld`, `rdfs:label` |
| [custom-actions.md](custom-actions.md) | The `custom_action` marker and the Hydra metadata of custom actions |
| [sorting.md](sorting.md) | Generated `order[...]` parameters, default sort, `#[AutoOrder]`, stable pagination |
| [schema-enhancements.md](schema-enhancements.md) | Relation `x-*` extensions, relation labels in collections, invalid default cleanup, `#[IriReferenceArray]`, bearer security scheme |
| [uuid-and-encryption.md](uuid-and-encryption.md) | Partial UUIDs, IRI filters on Uid columns, credential encryption |
| [console-commands.md](console-commands.md) | Key generation, DB-JSON export and import, `AbstractJsonSchemaInputCommand` |
| [upgrading.md](upgrading.md) | Upgrade steps for breaking releases |
| [development.md](development.md) | Running the tests |

Where to start: [discovery-filter.md](discovery-filter.md), because the filter is on by default and changes what every caller sees.
