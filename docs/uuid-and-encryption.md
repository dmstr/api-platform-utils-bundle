<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# UUIDs and credential encryption

[Documentation index](README.md) · [Package README](../README.md)

## Partial UUIDs (`UuidResolver`)

`Dmstr\ApiPlatformUtils\Service\UuidResolver` (public service) finds an entity by its full UUID or by a prefix of it, such as the first eight characters a person copies from a log line:

```php
$entity = $uuidResolver->findByPartialUuid(Room::class, '12527a4c');
```

- A full UUID is looked up with `find()` first.
- Otherwise the prefix is matched against the `id` column. On a string column (Doctrine type `guid`) the input is used as given, `LIKE '<input>%'`, so case and hyphens matter: `12527A4C` or a hyphen-free prefix longer than 8 characters finds nothing there. Every other id type goes through native SQL with the hyphen-free, lower-cased prefix: `HEX()` and `BIN_TO_UUID()` on MySQL/MariaDB (`BINARY(16)`), `::text` on PostgreSQL.
- No match returns `null`; more than one match throws a `RuntimeException` ("Ambiguous partial UUID").

The identifier field must be called `id`.

## Partial UUIDs in item URLs (`partial_uuid_item_provider`)

With `partial_uuid_item_provider.enabled: true` (default `false`), `PartialUuidItemProvider` decorates `api_platform.doctrine.orm.state.item_provider`, so every Doctrine item operation accepts a UUID prefix in `{id}`:

```yaml
dmstr_api_platform_utils:
    partial_uuid_item_provider:
        enabled: true
```

A full UUID, a `Uuid` object or a missing id takes API Platform's provider unchanged; only a value that is not a full UUID goes through `UuidResolver`. No match gives 404; an ambiguous prefix raises the resolver's `RuntimeException`, which API Platform answers with 500. The provider is meant for the CLI, ad-hoc `curl` and debugging; clients should send full UUIDs.

## IRI filters on Uid columns (`UuidSearchFilter`)

API Platform's `SearchFilter` binds a Symfony `Uid` value as its 36-character string. On a `BINARY(16)` column MySQL then returns no row and no error, so `?owner=/api/users/<uuid>` finds nothing. The compiler pass `UuidSearchFilterCompilerPass` wraps every `SearchFilter` service, such as those `#[ApiFilter(SearchFilter::class, ...)]` creates, in `UuidSearchFilter`, which rebinds such parameters with the Doctrine type `uuid`. It is always active and has no configuration.

## Credential encryption (`CredentialEncryption`)

`Dmstr\ApiPlatformUtils\Service\CredentialEncryption` (public service) encrypts an array, typically API credentials stored in a database column, with libsodium `crypto_secretbox` (XSalsa20-Poly1305):

```php
$stored = $encryption->encrypt(['user' => 'api', 'password' => $password]); // base64 string
$credentials = $encryption->decrypt($stored);                              // the array again
```

`encrypt()` JSON-encodes the array and returns base64 of a random nonce plus the ciphertext. `decrypt()` throws a `RuntimeException` for invalid base64, a payload shorter than nonce and MAC, a wrong key or tampered data. A `JsonException` is only possible for data that authenticates but is not JSON, that is data not written by `encrypt()`.

The key is mandatory: `credential_encryption.key` has no default, and the container build fails without it. It must be exactly 32 raw bytes. `dmstr:generate-encryption-key` prints a base64-encoded one as `CREDENTIALS_ENCRYPTION_KEY=...`; store it as a secret and decode it with the `base64` env processor:

```yaml
dmstr_api_platform_utils:
    credential_encryption:
        key: '%env(base64:CREDENTIALS_ENCRYPTION_KEY)%'
```

A key of another length fails when the service is first created (`Encryption key must be exactly 32 bytes`). Losing the key makes every stored value unreadable; changing it needs a re-encryption of all values by the application. `credential_encryption.enabled` has no effect.

See also: [console-commands.md](console-commands.md), [configuration.md](configuration.md), [schema-enhancements.md](schema-enhancements.md)
