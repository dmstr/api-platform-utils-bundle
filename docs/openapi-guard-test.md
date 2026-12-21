<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:37:53 UTC -->

# OpenAPI guard test for applications

[Documentation index](README.md) · [Package README](../README.md)

The [discovery filter](discovery-filter.md) promises that a caller can execute what the document lists. The guard test checks that promise in the app's own test suite: per caller it fetches `/api/docs.jsonopenapi` and calls every documented operation. Requires `phpunit/phpunit` and `symfony/browser-kit` as dev dependencies of the app.

```php
use Dmstr\ApiPlatformUtils\Test\OpenApiGuardTestCase;

final class OpenApiGuardTest extends OpenApiGuardTestCase
{
    protected function openApiGuardCallers(): array
    {
        return [
            'anonymous' => [],
            'editor' => ['HTTP_AUTHORIZATION' => 'Bearer ' . self::editorToken()],
        ];
    }

    protected function openApiGuardExclusions(): array
    {
        return ['GET /api/reports/{id}/download', '* /api/legacy'];
    }
}
```

Or use `OpenApiGuardTrait` in an existing `WebTestCase` and call `assertOpenApiGuard()` (or `runOpenApiGuard()` for the report without assertion).

## Options

Methods to override:

- `openApiGuardCallers()` (required): caller name => server parameters, `[]` is anonymous.
- `openApiGuardDocumentUri()`: URL of the OpenAPI document, default `/api/docs.jsonopenapi`.
- `openApiGuardReadingMethods()`: default `['GET']`, `HEAD` may be added.
- `openApiGuardWritingMethods()`: default none; see the warning below.
- `openApiGuardRequestBody()`: body of writing requests, default `{}`.
- `openApiGuardExclusions()`: `'METHOD /path/template'` as documented, or `'* /path'` for every method; they apply to all callers.
- `openApiGuardPlaceholderFiller()`: values for path placeholders, default a UUID that no fixture is expected to use (`PathPlaceholderFiller` maps names or name patterns to values).
- `openApiGuardConfigureClient()`: hook before each caller's first request, e.g. for `$client->loginUser($user)` instead of server parameters.
- `openApiGuardClient()`: the browser used when none is passed, default `static::createClient()` in a `WebTestCase`, else the `test.client` service.

## Status rules

- 403 on a documented operation is a `forbidden` violation; any status of 500 or above is a `server error` violation. There is no tolerance switch: exclude the operation instead.
- 401, 404, 400, 405, 415 and 422 are fine. 401 is never a violation, so an expired test token shows only as a skipped caller or as 401 calls.
- A caller who gets 401 or 403 on the document itself is skipped (`skippedCallers()`); any other failure to read the document is a `document unavailable` violation.

## Limits

`servers` are ignored, query and header parameters are not filled, exclusions and placeholder values apply to all callers.

**Warning:** the guard sends real requests to the app's test kernel. With writing methods opted in it sends POST, PUT, PATCH and DELETE to every documented operation for every caller, with all their side effects: database writes, messages, mails, calls to external services. Opt in only against a disposable test database and with external services stubbed.

See also: [discovery-filter.md](discovery-filter.md), [development.md](development.md)
