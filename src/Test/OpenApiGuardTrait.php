<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

use PHPUnit\Framework\Assert;
use Symfony\Component\BrowserKit\AbstractBrowser;

/**
 * OpenAPI guard for an app's own test suite: checks that every operation
 * the OpenAPI document lists for a caller can be executed by that caller,
 * i.e. does not answer 403 (and does not crash with a 5xx). See
 * {@see OpenApiGuard} for how calls are made and judged.
 *
 * Use it in a Symfony `WebTestCase` (or a `KernelTestCase`, the client is
 * then taken from the `test.client` service), implement
 * {@see self::openApiGuardCallers()} and call
 * {@see self::assertOpenApiGuard()}; or extend {@see OpenApiGuardTestCase},
 * which does exactly that. Override the other `openApiGuard*()` methods to
 * change the defaults.
 *
 * Needs `phpunit/phpunit` and `symfony/browser-kit` (dev dependencies of
 * the app).
 *
 * WARNING: the guard sends real requests to the app's test kernel. By
 * default only GET. Returning methods from
 * {@see self::openApiGuardWritingMethods()} makes it send POST/PUT/PATCH/
 * DELETE requests too, which run with all their side effects (database
 * writes, messages, mails, external calls) in the test environment.
 */
trait OpenApiGuardTrait
{
    /**
     * The callers to check, each with the server parameters that
     * authenticate its requests; `[]` is anonymous. Example:
     * `['anonymous' => [], 'editor' => ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]]`
     * or HTTP basic via `['PHP_AUTH_USER' => …, 'PHP_AUTH_PW' => …]`.
     *
     * @return array<string, array<string, string>>
     */
    abstract protected function openApiGuardCallers(): array;

    /**
     * URL of the OpenAPI document (JSON); default `/api/docs.jsonopenapi`.
     */
    protected function openApiGuardDocumentUri(): string
    {
        return OpenApiGuard::DEFAULT_DOCUMENT_URI;
    }

    /**
     * Reading methods to call; default `['GET']`, `HEAD` may be added.
     *
     * @return list<string>
     */
    protected function openApiGuardReadingMethods(): array
    {
        return ['GET'];
    }

    /**
     * Writing methods to call, from POST, PUT, PATCH, DELETE; default none.
     *
     * Opt-in with real side effects: every listed method is executed for
     * every caller and every documented operation (minus exclusions) as a
     * real request in the app's test environment, with the body from
     * {@see self::openApiGuardRequestBody()}. Use it only against a
     * disposable test database.
     *
     * @return list<string>
     */
    protected function openApiGuardWritingMethods(): array
    {
        return [];
    }

    /**
     * Operations the app deliberately exempts, as `METHOD /path/template`
     * exactly as documented (`GET /api/things/{id}`); `* /path` exempts
     * every method of the path. Applies to all callers.
     *
     * @return list<string>
     */
    protected function openApiGuardExclusions(): array
    {
        return [];
    }

    /**
     * Dummy values for path placeholders; default: a UUID for every
     * placeholder, see {@see PathPlaceholderFiller}.
     */
    protected function openApiGuardPlaceholderFiller(): PathPlaceholderFiller
    {
        return new PathPlaceholderFiller();
    }

    /**
     * Body of a writing request (only with writing methods opted in);
     * default `{}`.
     */
    protected function openApiGuardRequestBody(DocumentedOperation $operation, string $caller): string
    {
        return OpenApiGuard::DEFAULT_REQUEST_BODY;
    }

    /**
     * Hook before each caller's first request, e.g. for
     * `$client->loginUser($user)` instead of server parameters. Default:
     * nothing.
     */
    protected function openApiGuardConfigureClient(AbstractBrowser $client, string $caller): void
    {
    }

    /**
     * The browser used when none is passed: `static::createClient()` in a
     * WebTestCase, the `test.client` service otherwise.
     */
    protected function openApiGuardClient(): AbstractBrowser
    {
        if (method_exists(static::class, 'createClient')) {
            $client = static::createClient();
        } else {
            static::bootKernel();
            $client = static::getContainer()->get('test.client');
        }
        if (!$client instanceof AbstractBrowser) {
            throw new \LogicException('No BrowserKit client available; pass one to the OpenAPI guard.');
        }

        return $client;
    }

    /**
     * Runs the guard and returns the report without asserting anything.
     */
    protected function runOpenApiGuard(?AbstractBrowser $client = null): GuardReport
    {
        $guard = new OpenApiGuard(
            $this->openApiGuardDocumentUri(),
            new OperationSelection(
                $this->openApiGuardReadingMethods(),
                $this->openApiGuardWritingMethods(),
                $this->openApiGuardExclusions(),
            ),
            $this->openApiGuardPlaceholderFiller(),
            $this->openApiGuardRequestBody(...),
        );

        return $guard->run(
            $client ?? $this->openApiGuardClient(),
            $this->openApiGuardCallers(),
            $this->openApiGuardConfigureClient(...),
        );
    }

    /**
     * Runs the guard and fails with every violation listed (caller, method,
     * path, status) if there is any. Returns the report for further checks.
     */
    protected function assertOpenApiGuard(?AbstractBrowser $client = null): GuardReport
    {
        $report = $this->runOpenApiGuard($client);

        Assert::assertTrue($report->isClean(), $report->failureMessage());

        return $report;
    }
}
