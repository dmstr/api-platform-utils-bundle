<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

| Command | Purpose |
|---|---|
| `dmstr:generate-encryption-key` (alias `app:generate-encryption-key`) | print a new key for `credential_encryption.key` |
| `app:db:export-json` | export the table of an entity as JSON |
| `app:db:import-json` | import such a file into the table |

All three are registered by the bundle.

## `dmstr:generate-encryption-key`

```bash
bin/console dmstr:generate-encryption-key
```

Prints `CREDENTIALS_ENCRYPTION_KEY=<base64 of 32 random bytes>`. The bundle does not read this variable by itself; pass it to the configuration with `%env(base64:CREDENTIALS_ENCRYPTION_KEY)%`, see [uuid-and-encryption.md](uuid-and-encryption.md#credential-encryption-credentialencryption).

## `app:db:export-json`

```bash
bin/console app:db:export-json <entity> [-o|--output=<file>] [--pretty]
```

`<entity>` is an entity class name, its short name or the table name. Without `--output` the JSON goes to stdout. The file has the shape:

```json
{
    "_meta": {"entity": "...", "table": "...", "exportedAt": "...", "count": 2, "fields": {"<field>": {"type": "..."}}},
    "records": [{"<field>": "<value>"}]
}
```

UUIDs are written as RFC 4122 strings, date-time values as ISO 8601 strings, JSON columns inline as objects or arrays, booleans, integers and strings as native JSON.

## `app:db:import-json`

```bash
bin/console app:db:import-json <input-file> [--entity=<entity>] [--mode=insert|upsert] [--truncate] [--dry-run]
```

- `<input-file>`: a file written by `app:db:export-json`, or `-` for stdin.
- `--entity`: overrides `_meta.entity`.
- `--mode`: `insert` (default) fails on a duplicate id; `upsert` updates existing rows by id.
- `--truncate`: empties the table first. Destructive.
- `--dry-run`: parses and validates, writes nothing.

The import writes through DBAL, bypassing Doctrine lifecycle callbacks, so timestamps, UUIDs and JSON columns are restored as exported.

## `AbstractJsonSchemaInputCommand`

A base class for an application's own commands that mirror a REST operation with a JSON Schema body. It needs [dmstr/openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle), whose `OperationInputSchemaResolver` loads the operation's input schema. The constructor takes that resolver, so with autowiring the subclass needs no service definition. The subclass names the operation and receives the validated input:

```php
use Dmstr\ApiPlatformUtils\Command\AbstractJsonSchemaInputCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:survey:publish')]
final class PublishSurveyCommand extends AbstractJsonSchemaInputCommand
{
    protected function getOperationName(): string
    {
        return 'survey_publish';
    }

    protected function executeWithInput(array $input, InputInterface $input_, OutputInterface $output): int
    {
        // $input matches the REST body
        return Command::SUCCESS;
    }
}
```

The command gets `--file=<path.json>`, `--config='<inline JSON>'` and one `--c-<property>` option per top-level schema property (camelCase becomes kebab-case). They are merged in this order, later ones win, and the result is validated against the schema; invalid input prints the errors and exits with code 1. Without an input schema file for the operation (`OperationInputSchemaResolver::loadSchema()` finds none), only `--file` and `--config` exist and the input is passed on unvalidated.

See also: [uuid-and-encryption.md](uuid-and-encryption.md), [configuration.md](configuration.md)
