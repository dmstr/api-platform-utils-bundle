<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\TamperingDocumentationListener;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * When a consumer changes the Hydra documentation before the filter, every
 * entry it added or moved is denied, never passed through, even for an
 * admin who may execute everything. See {@see TamperingDocumentationListener}.
 *
 * Each test runs in its own process: every environment of
 * HydraFilterTestKernel compiles and loads a container of its own, and
 * together with the other kernel tests they exceed PHP's default 128 MB
 * memory limit in one process.
 */
#[RunTestsInSeparateProcesses]
final class HydraFilterTamperingKernelTest extends HydraFilterKernelTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function tampered(string $mode, string $caller = 'admin'): array
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_TAMPER);

        return self::documentFor($client, $caller, server: ['HTTP_' . strtoupper(str_replace('-', '_', TamperingDocumentationListener::HEADER)) => $mode]);
    }

    public function testUntamperedDocumentShowsEverythingToTheAdmin(): void
    {
        $document = self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_TAMPER), 'admin');

        self::assertSame(['GET /api/tickets/{id}', 'DELETE /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
    }

    public function testAddedClassAndPropertyAreRemoved(): void
    {
        $document = self::tampered('add-class');

        self::assertNull(self::classOf($document, 'Intruder'));
        self::assertArrayNotHasKey('#Entrypoint/intruder', self::entrypointProperties($document));
        self::assertNotNull(self::classOf($document, 'Vault'));
    }

    public function testAddedOperationIsRemoved(): void
    {
        self::assertSame(
            ['GET /api/tickets/{id}', 'DELETE /api/tickets/{id}'],
            self::classOperations(self::tampered('add-operation'), 'Ticket'),
        );
    }

    public function testReorderedOperationsAreRemoved(): void
    {
        $document = self::tampered('reorder');

        self::assertSame([], self::classOperations($document, 'Ticket'));
        self::assertSame(['GET /api/tickets', 'POST /api/tickets'], self::entrypointProperties($document)['#Entrypoint/ticket']);
    }

    public function testReorderedOperationsOfAClassWithoutOtherOperationsRemoveTheClass(): void
    {
        // anonymous: the Ticket property is gone anyway, so the class loses
        // its last operation through the reordering
        self::assertNull(self::classOf(self::tampered('reorder', self::ANONYMOUS), 'Ticket'));
    }

    public function testMethodMismatchIsRemovedAtThatPositionOnly(): void
    {
        self::assertSame(['DELETE /api/tickets/{id}'], self::classOperations(self::tampered('method-mismatch'), 'Ticket'));
    }

    public function testBodyThatIsNoJsonBecomesAnEmptyDocument(): void
    {
        self::assertSame(['supportedClass' => []], self::tampered('non-json'));
    }

    public function testBodyThatIsNoJsonObjectBecomesAnEmptyDocument(): void
    {
        self::assertSame(['supportedClass' => []], self::tampered('non-object'));
    }
}
