<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * JSON:API entrypoint: the last collection operation without URI
 * variables of each resource is linked, as absolute URL.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointFilterJsonApiKernelTest extends EntrypointFilterKernelTestCase
{
    private const string FORMAT = 'jsonapi';
    private const string HOST = 'http://localhost';

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>}>
     */
    public static function linksPerCaller(): iterable
    {
        yield 'anonymous' => [self::ANONYMOUS, [
            'dossier' => self::HOST . '/api/public-dossiers',
            'notice' => self::HOST . '/api/notices',
        ]];
        yield 'member' => [self::MEMBER, [
            'bulletin' => self::HOST . '/api/bulletins',
            'dossier' => self::HOST . '/api/public-dossiers',
            'notice' => self::HOST . '/api/notices',
        ]];
        yield 'admin' => [self::ADMIN, [
            'archive' => self::HOST . '/api/hidden-archives',
            'bulletin' => self::HOST . '/api/bulletins',
            'dossier' => self::HOST . '/api/public-dossiers',
            'entry' => self::HOST . '/api/entries',
            'gauge' => self::HOST . '/api/gauges',
            'gaugeReport' => self::HOST . '/api/gauges',
            'notice' => self::HOST . '/api/notices',
            'relic' => self::HOST . '/api/relics',
            'vault' => self::HOST . '/api/vaults',
        ]];
    }

    /**
     * @param array<string, string> $expected
     */
    #[DataProvider('linksPerCaller')]
    public function testShowsOnlyTheLinksTheCallerMayFollow(string $caller, array $expected): void
    {
        self::assertSame($expected, self::linksFor(self::clientFor(), self::FORMAT, $caller));
    }

    public function testKeepsSelf(): void
    {
        $document = self::entrypoint(self::clientFor(), '/api/index.jsonapi', self::ANONYMOUS);

        self::assertSame(['self' => self::HOST . '/api'], self::frameOf(self::FORMAT, $document));
    }

    public function testSubResourceCollectionIsSkippedAndTheLinkedOneDecides(): void
    {
        $client = self::clientFor();

        // Entry: the unrestricted sub-resource collection has URI variables,
        // JSON:API links the admin-only /api/entries
        self::assertArrayNotHasKey('entry', self::linksFor($client, self::FORMAT, self::MEMBER));
        self::assertSame(self::HOST . '/api/entries', self::linksFor($client, self::FORMAT, self::ADMIN)['entry'] ?? null);
    }

    public function testMatchesAbsoluteUrlsOfTheRequestHost(): void
    {
        $links = self::linksFor(self::clientFor(), self::FORMAT, self::ANONYMOUS, ['HTTP_HOST' => 'api.example:8080']);

        self::assertSame('http://api.example:8080/api/notices', $links['notice'] ?? null);
    }
}
