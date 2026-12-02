<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:37:51 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\TamperingDocumentationListener;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ETag of the per-caller Hydra documentation: API Platform hashes the
 * unfiltered body, the filter replaces it afterwards, so the ETag has to
 * be the one API Platform would compute for the final, filtered body
 * (`xxh3` of the content, strong). Otherwise two callers with different
 * documents share one ETag, and a conditional request of one caller is
 * confirmed by the ETag of another.
 *
 * API Platform never answers 304 itself and the kernel always answers 200,
 * so conditional requests are checked with {@see Response::isNotModified()}.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit.
 */
#[RunTestsInSeparateProcesses]
final class HydraDocumentationEtagKernelTest extends HydraFilterKernelTestCase
{
    public function testCallersWithDifferentDocumentsGetDifferentEtags(): void
    {
        $client = self::clientFor();

        $anonymous = self::request($client, self::ANONYMOUS);
        $admin = self::request($client, 'admin');

        self::assertNotSame($anonymous->getContent(), $admin->getContent());
        self::assertNotNull($anonymous->getEtag());
        self::assertNotNull($admin->getEtag());
        self::assertNotSame($anonymous->getEtag(), $admin->getEtag());
    }

    public function testSameDocumentGetsSameEtag(): void
    {
        $client = self::clientFor();

        $first = self::request($client, 'member');
        $second = self::request($client, 'member');

        self::assertSame($first->getContent(), $second->getContent());
        self::assertNotNull($first->getEtag());
        self::assertSame($first->getEtag(), $second->getEtag());
    }

    public function testEtagIsApiPlatformsHashOfTheFinalBody(): void
    {
        $client = self::clientFor();

        foreach ([self::ANONYMOUS, 'member', 'admin'] as $caller) {
            $response = self::request($client, $caller);
            self::assertSame(200, $response->getStatusCode(), $caller);
            self::assertSame(self::expectedEtag($response), $response->getEtag(), $caller);
        }
    }

    public function testEtagOfAnotherCallerIsNotConfirmed(): void
    {
        $client = self::clientFor();

        $admin = self::request($client, 'admin');
        $etag = (string) $admin->getEtag();

        $anonymous = self::request($client, self::ANONYMOUS, server: ['HTTP_IF_NONE_MATCH' => $etag]);
        $conditional = Request::create('/api/docs.jsonld', 'GET', server: ['HTTP_IF_NONE_MATCH' => $etag]);

        self::assertFalse($anonymous->isNotModified($conditional));

        // the caller's own ETag still is
        $own = Request::create('/api/docs.jsonld', 'GET', server: ['HTTP_IF_NONE_MATCH' => (string) $anonymous->getEtag()]);
        self::assertTrue(self::request($client, self::ANONYMOUS)->isNotModified($own));
    }

    public function testFailClosedDocumentGetsEtagOfItsBody(): void
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_TAMPER);
        $header = 'HTTP_' . strtoupper(str_replace('-', '_', TamperingDocumentationListener::HEADER));

        $response = self::request($client, 'admin', server: [$header => 'non-json']);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString('this is not json', (string) $response->getContent());
        self::assertSame(self::expectedEtag($response), $response->getEtag());
    }

    public function testNoEtagWhenApiPlatformsEtagIsOff(): void
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_NO_ETAG);

        foreach ([self::ANONYMOUS, 'admin'] as $caller) {
            $response = self::request($client, $caller);
            self::assertSame(200, $response->getStatusCode(), $caller);
            self::assertStringContainsString('"hydra:supportedClass"', (string) $response->getContent(), $caller);
            self::assertNull($response->getEtag(), $caller);
        }
    }

    /**
     * API Platform 4.4 answers HEAD with 200, an empty body and no ETag
     * (nothing the filter replaces). Should it ever send one, it has to be
     * the ETag of the caller's own document.
     */
    public function testHeadCarriesNoForeignEtag(): void
    {
        $client = self::clientFor();

        foreach ([self::ANONYMOUS, 'admin'] as $caller) {
            $get = self::request($client, $caller);
            $head = self::request($client, $caller, method: 'HEAD');

            self::assertSame(200, $head->getStatusCode(), $caller);
            self::assertContains($head->getEtag(), [null, $get->getEtag()], $caller);
        }
    }

    private static function expectedEtag(Response $response): string
    {
        return '"' . hash('xxh3', (string) $response->getContent()) . '"';
    }
}
