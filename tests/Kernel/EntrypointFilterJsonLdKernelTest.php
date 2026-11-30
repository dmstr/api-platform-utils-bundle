<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * JSON-LD entrypoint: the first collection operation not hidden from Hydra
 * of each resource is linked, relative to the host.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointFilterJsonLdKernelTest extends EntrypointFilterKernelTestCase
{
    private const string FORMAT = 'jsonld';

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>}>
     */
    public static function linksPerCaller(): iterable
    {
        yield 'anonymous' => [self::ANONYMOUS, [
            'archive' => '/api/archives',
            'notice' => '/api/notices',
        ]];
        yield 'member' => [self::MEMBER, [
            'archive' => '/api/archives',
            'bulletin' => '/api/bulletins',
            'notice' => '/api/notices',
        ]];
        yield 'admin' => [self::ADMIN, [
            'archive' => '/api/archives',
            'bulletin' => '/api/bulletins',
            'dossier' => '/api/dossiers',
            'entry' => '/api/entries',
            'gauge' => '/api/gauges',
            'gaugeReport' => '/api/gauges',
            'notice' => '/api/notices',
            'relic' => '/api/relics',
            'vault' => '/api/vaults',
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

    public function testKeepsTheContextIdAndType(): void
    {
        $document = self::entrypoint(self::clientFor(), '/api/index.jsonld', self::ANONYMOUS);

        self::assertSame([
            '@context' => '/api/contexts/Entrypoint',
            '@id' => '/api',
            '@type' => 'Entrypoint',
        ], self::frameOf(self::FORMAT, $document));
    }

    public function testDeniedFirstCollectionOperationDropsTheLinkWithoutFallback(): void
    {
        $client = self::clientFor();

        // Dossier: /api/dossiers (first, admin only) is denied; the second
        // collection operation is allowed, as the HAL link proves, but
        // JSON-LD does not fall back to it
        self::assertArrayNotHasKey('dossier', self::linksFor($client, self::FORMAT, self::MEMBER));
        self::assertSame('/api/public-dossiers', self::linksFor($client, 'jsonhal', self::MEMBER)['dossier'] ?? null);
    }

    public function testHydraHiddenOperationIsNotWhatJsonLdLinks(): void
    {
        // Archive: JSON-LD skips the hidden, admin-only /api/hidden-archives
        // and links /api/archives, which everybody may follow
        self::assertSame('/api/archives', self::linksFor(self::clientFor(), self::FORMAT, self::ANONYMOUS)['archive'] ?? null);
    }
}
