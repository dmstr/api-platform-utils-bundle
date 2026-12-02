<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:44:38 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ETag of the per-caller JSON-LD context of the entrypoint
 * (`/api/contexts/Entrypoint`): the filter runs inside the context builder,
 * before API Platform's `AddHeadersProcessor` hashes the body, so the ETag
 * is the hash of what the caller actually got. A caller's ETag must
 * therefore never validate another caller's different document.
 *
 * API Platform never answers 304 itself and the test kernel always answers
 * 200, so the tests compare ETags and ask
 * {@see Response::isNotModified()} what a conditional request would get.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointContextEtagKernelTest extends EntrypointFilterKernelTestCase
{
    private const array CALLERS = [self::ANONYMOUS, self::MEMBER, self::ADMIN];

    /**
     * @return iterable<string, array{string}>
     */
    public static function contexts(): iterable
    {
        yield '/api/contexts/Entrypoint' => ['/api/contexts/Entrypoint'];
        yield '/api/contexts/Entrypoint.jsonld' => ['/api/contexts/Entrypoint.jsonld'];
    }

    #[DataProvider('contexts')]
    public function testEtagIsTheHashOfTheCallersBody(string $uri): void
    {
        $client = self::clientFor();

        foreach (self::CALLERS as $caller) {
            $response = self::get($client, $uri, $caller);
            self::assertSame('"' . hash('xxh3', (string) $response->getContent()) . '"', $response->getEtag(), $caller);
        }
    }

    #[DataProvider('contexts')]
    public function testDifferentContentGetsADifferentEtag(string $uri): void
    {
        $client = self::clientFor();
        $anonymous = self::get($client, $uri, self::ANONYMOUS);
        $admin = self::get($client, $uri, self::ADMIN);

        self::assertNotSame($anonymous->getContent(), $admin->getContent());
        self::assertNotSame($anonymous->getEtag(), $admin->getEtag());
    }

    /**
     * Pairwise over all callers: equal ETags exactly when the bodies are
     * equal, and the same caller twice gets the same ETag.
     */
    #[DataProvider('contexts')]
    public function testSameContentGetsTheSameEtag(string $uri): void
    {
        $client = self::clientFor();
        $responses = [];
        foreach (self::CALLERS as $caller) {
            $responses[$caller] = self::get($client, $uri, $caller);
            $again = self::get($client, $uri, $caller);
            self::assertSame($responses[$caller]->getContent(), $again->getContent(), $caller);
            self::assertSame($responses[$caller]->getEtag(), $again->getEtag(), $caller);
        }

        foreach ($responses as $a => $responseA) {
            foreach ($responses as $b => $responseB) {
                self::assertSame(
                    $responseA->getContent() === $responseB->getContent(),
                    $responseA->getEtag() === $responseB->getEtag(),
                    $a . ' / ' . $b,
                );
            }
        }
    }

    #[DataProvider('contexts')]
    public function testAnotherCallersEtagDoesNotValidate(string $uri): void
    {
        $client = self::clientFor();
        $admin = self::get($client, $uri, self::ADMIN);
        $anonymous = self::get($client, $uri, self::ANONYMOUS);
        self::assertNotNull($admin->getEtag());
        self::assertNotNull($anonymous->getEtag());

        // the admin's cached ETag sent with an anonymous request, and back
        self::assertFalse((clone $anonymous)->isNotModified(self::conditional($uri, $admin->getEtag())));
        self::assertFalse((clone $admin)->isNotModified(self::conditional($uri, $anonymous->getEtag())));

        // the caller's own ETag is accepted
        self::assertTrue((clone $anonymous)->isNotModified(self::conditional($uri, $anonymous->getEtag())));
        self::assertTrue((clone $admin)->isNotModified(self::conditional($uri, $admin->getEtag())));
    }

    private static function get(KernelBrowser $client, string $uri, string $caller): Response
    {
        $server = self::ANONYMOUS === $caller ? [] : ['PHP_AUTH_USER' => $caller, 'PHP_AUTH_PW' => $caller];
        $client->request('GET', $uri, [], [], $server);
        $response = $client->getResponse();
        self::assertSame(200, $response->getStatusCode(), $caller . ': ' . $response->getContent());
        self::assertNotNull($response->getEtag(), $caller);

        return $response;
    }

    private static function conditional(string $uri, string $etag): Request
    {
        return Request::create($uri, 'GET', server: ['HTTP_IF_NONE_MATCH' => $etag]);
    }
}
