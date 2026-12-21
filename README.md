<!-- file generated with AI assistance: Claude Code - 2026-06-09 19:27:00 UTC -->

# dmstr/api-platform-utils-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/api-platform-utils-bundle)](https://packagist.org/packages/dmstr/api-platform-utils-bundle) [![Tests](https://github.com/dmstr/api-platform-utils-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/api-platform-utils-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/api-platform-utils-bundle)](LICENSE)

Utilities for API Platform applications whose clients build their interface from the API itself. The bundle filters the OpenAPI document, the Hydra documentation and the entrypoint per caller, so each caller sees only the operations it may execute, and adds runtime `hydra:operation` links, typed custom actions, generated sort parameters and schema hints for relation pickers. Smaller helpers cover partial UUIDs, credential encryption and a JSON export and import of tables.

## Installation

Requirements: PHP >= 8.4 with `ext-sodium`, Symfony 7 with FrameworkBundle, API Platform 4 (`^3.0` is allowed but untested; `auto_order` needs 4.3), Doctrine ORM 2 or 3 with DoctrineBundle. The discovery filter evaluates `security` expressions with Symfony SecurityBundle and ExpressionLanguage; without them, operations that carry an expression are hidden.

```bash
composer require dmstr/api-platform-utils-bundle
```

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php`:

```php
Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle::class => ['all' => true],
```

## Configuration

The encryption key is required; the container build fails without it. Generate one and store it as a secret:

```bash
bin/console dmstr:generate-encryption-key
```

```yaml
# config/packages/dmstr_api_platform_utils.yaml
dmstr_api_platform_utils:
    credential_encryption:
        key: '%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'
    # opt-in, all off by default
    auto_order: { enabled: true }
    stable_order: { enabled: true }
    relation_labels: { enabled: true }

# config/packages/api_platform.yaml: the Hydra documentation filter needs the prefix
api_platform:
    serializer:
        hydra_prefix: true
```

| Variable | Purpose |
|---|---|
| `CREDENTIALS_ENCRYPTION_KEY` | base64 of the 32-byte key for `CredentialEncryption`, decoded by the `base64` env processor |

The discovery filter is on by default (`discovery.filter_operations_by_security: true`). The bundle declares no permissions of its own: the filter evaluates the application's `security` expressions and `access_control` rules for the current token. The full tree, the keys without effect and the deprecated keys are in [docs/configuration.md](docs/configuration.md).

## Usage

Mark an operation as a custom action, so clients that build an actions menu from `/api/docs.jsonld` find it as `schema:Action`:

```php
#[ApiResource(operations: [
    new Post(
        uriTemplate: '/things/{id}/approve',
        name: 'approve_thing',
        extraProperties: ['custom_action' => true],
    ),
])]
final class Thing
{
}
```

Check in the application's tests that every caller can execute what its OpenAPI document lists:

```php
final class OpenApiGuardTest extends \Dmstr\ApiPlatformUtils\Test\OpenApiGuardTestCase
{
    protected function openApiGuardCallers(): array
    {
        return ['anonymous' => [], 'editor' => ['HTTP_AUTHORIZATION' => 'Bearer ' . self::editorToken()]];
    }
}
```

| Entry point | Purpose |
|---|---|
| `/api/docs.jsonopenapi`, `/api/docs.json`, Swagger UI | OpenAPI document, filtered per caller |
| `/api/docs.jsonld` | Hydra documentation, filtered per caller, with URL carriers, custom actions and `rdfs:label` |
| `/api`, `/api/index.<format>`, `/api/contexts/Entrypoint` | entrypoint and its JSON-LD context, filtered per caller |
| item and collection responses (JSON-LD) | runtime `hydra:operation` of the caller |
| `dmstr:generate-encryption-key` | print a new encryption key |
| `app:db:export-json`, `app:db:import-json` | export and import the table of an entity as JSON |
| `UuidResolver`, `CredentialEncryption` | public services for partial UUID lookups and encryption |
| `#[AutoOrder]`, `#[IriReferenceArray]` | attributes for sorting and IRI lists |
| `OpenApiGuardTestCase`, `OpenApiGuardTrait` | guard test for applications |

## Features

- OpenAPI document, Hydra documentation, entrypoint and Entrypoint context filtered by `security` and `access_control` and marked private; the OpenAPI document is cached per grant set and dropped on request through `OpenApiDocumentInvalidatorInterface` ([docs/discovery-filter.md](docs/discovery-filter.md))
- Guard test that calls every documented operation per caller and reports 403 and 5xx ([docs/openapi-guard-test.md](docs/openapi-guard-test.md))
- Runtime `hydra:operation` on items and collections, filtered per caller ([docs/hydra-operations.md](docs/hydra-operations.md))
- `/api/docs.jsonld` with prefixed keys, one URL per operation and `rdfs:label` from the resource ([docs/hydra-operations.md](docs/hydra-operations.md))
- Custom actions typed `schema:Action` by an explicit marker ([docs/custom-actions.md](docs/custom-actions.md))
- Generated `order[<property>]` parameters, default sort, `#[AutoOrder]` and a stable-pagination tie-breaker ([docs/sorting.md](docs/sorting.md))
- `x-collection`, `x-label-property` and related hints on relation properties, labels embedded in collections ([docs/schema-enhancements.md](docs/schema-enhancements.md))
- Removal of schema defaults that the property's own schema rejects ([docs/schema-enhancements.md](docs/schema-enhancements.md))
- `#[IriReferenceArray]` for JSON lists of UUIDs and a bearer security scheme, wired by the application ([docs/schema-enhancements.md](docs/schema-enhancements.md))
- Partial UUID lookups, UUID prefixes in item URLs and IRI filters on binary Uid columns ([docs/uuid-and-encryption.md](docs/uuid-and-encryption.md))
- Credential encryption with libsodium ([docs/uuid-and-encryption.md](docs/uuid-and-encryption.md))
- Table export and import as JSON, base class for schema-validated commands ([docs/console-commands.md](docs/console-commands.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
