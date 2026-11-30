<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\GuardCall;
use Dmstr\ApiPlatformUtils\Test\GuardViolation;
use Dmstr\ApiPlatformUtils\Test\OpenApiGuardTrait;
use Dmstr\ApiPlatformUtils\Test\PathPlaceholderFiller;
use Dmstr\ApiPlatformUtils\Test\ViolationKind;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\GuardTestKernel;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\NoteProcessor;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The guard trait against the real GuardTestKernel: real OpenAPI filter,
 * real firewall, real API Platform requests.
 */
final class OpenApiGuardKernelTest extends WebTestCase
{
    use OpenApiGuardTrait;

    /** @var array<string, array<string, string>> */
    private array $callers = [
        'anonymous' => [],
        'user' => ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => 'user'],
        'admin' => ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'admin'],
    ];

    /** @var list<string> */
    private array $writingMethods = [];

    /** @var list<string> */
    private array $exclusions = [];

    private ?PathPlaceholderFiller $filler = null;

    protected function setUp(): void
    {
        NoteProcessor::reset();
    }

    protected static function getKernelClass(): string
    {
        return GuardTestKernel::class;
    }

    protected function openApiGuardCallers(): array
    {
        return $this->callers;
    }

    protected function openApiGuardWritingMethods(): array
    {
        return $this->writingMethods;
    }

    protected function openApiGuardExclusions(): array
    {
        return $this->exclusions;
    }

    protected function openApiGuardPlaceholderFiller(): PathPlaceholderFiller
    {
        return $this->filler ?? new PathPlaceholderFiller();
    }

    public function testConsistentFixtureIsClean(): void
    {
        $report = $this->assertOpenApiGuard(self::client(GuardTestKernel::ENV_CONSISTENT));

        self::assertSame([], $report->violations());
        self::assertSame([
            'anonymous GET /api/notes 200',
            'anonymous GET /api/notes/{id} 404',
            'user GET /api/notes 200',
            'user GET /api/notes/{id} 404',
            'admin GET /api/notes 200',
            'admin GET /api/notes/{id} 404',
            'admin GET /api/reports 200',
        ], self::callList($report->calls()));
    }

    public function testDummyIdAnswers404WithoutViolation(): void
    {
        $report = $this->runOpenApiGuard(self::client(GuardTestKernel::ENV_CONSISTENT));

        $itemCalls = array_values(array_filter(
            $report->calls(),
            static fn (GuardCall $call): bool => '/api/notes/{id}' === $call->path,
        ));
        self::assertCount(3, $itemCalls);
        foreach ($itemCalls as $call) {
            self::assertSame('/api/notes/' . PathPlaceholderFiller::DEFAULT_VALUE, $call->uri);
            self::assertSame(404, $call->status);
        }
        self::assertTrue($report->isClean());
    }

    public function testPlaceholderOverrideReachesAnExistingItem(): void
    {
        $this->filler = new PathPlaceholderFiller(byName: ['id' => 'n1']);

        $report = $this->runOpenApiGuard(self::client(GuardTestKernel::ENV_CONSISTENT));

        self::assertSame(200, $report->statusOf('user', 'GET /api/notes/{id}'));
    }

    public function testDocumentedButForbiddenOperationIsReported(): void
    {
        $report = $this->runOpenApiGuard(self::client(GuardTestKernel::ENV_INCONSISTENT));

        self::assertSame(
            ['[forbidden] user GET /api/vaults 403'],
            self::violationList($report->violations()),
        );
        // anonymous sees the vault documented too, but is answered 401
        self::assertSame(401, $report->statusOf('anonymous', 'GET /api/vaults'));
        self::assertSame(200, $report->statusOf('admin', 'GET /api/vaults'));
    }

    public function testAssertionFailsAndListsEveryViolation(): void
    {
        $this->callers['second user'] = $this->callers['user'];
        $client = self::client(GuardTestKernel::ENV_INCONSISTENT);

        try {
            $this->assertOpenApiGuard($client);
        } catch (AssertionFailedError $e) {
            self::assertStringContainsString('2 violation(s)', $e->getMessage());
            self::assertStringContainsString('[forbidden] user: GET /api/vaults -> 403', $e->getMessage());
            self::assertStringContainsString('[forbidden] second user: GET /api/vaults -> 403', $e->getMessage());

            return;
        }

        self::fail('assertOpenApiGuard() did not fail on a documented but forbidden operation.');
    }

    public function testExclusionSuppressesTheViolation(): void
    {
        $this->exclusions = ['GET /api/vaults'];

        $report = $this->assertOpenApiGuard(self::client(GuardTestKernel::ENV_INCONSISTENT));

        self::assertTrue($report->isClean());
        self::assertNull($report->statusOf('user', 'GET /api/vaults'));
    }

    public function testServerErrorIsReportedDistinctly(): void
    {
        $report = $this->runOpenApiGuard(self::client(GuardTestKernel::ENV_BROKEN));

        self::assertSame([
            '[server error] anonymous GET /api/boilers 500',
            '[server error] user GET /api/boilers 500',
            '[server error] admin GET /api/boilers 500',
        ], self::violationList($report->violations()));
        self::assertSame([], $report->violationsOfKind(ViolationKind::Forbidden));
    }

    public function testWritingOperationsAreNotCalledWithoutOptIn(): void
    {
        $report = $this->runOpenApiGuard(self::client(GuardTestKernel::ENV_CONSISTENT));

        self::assertSame([], NoteProcessor::$calls);
        self::assertNull($report->statusOf('user', 'POST /api/notes'));
    }

    public function testWritingOperationsAreCalledAfterOptIn(): void
    {
        $this->writingMethods = ['POST'];

        $report = $this->assertOpenApiGuard(self::client(GuardTestKernel::ENV_CONSISTENT));

        // anonymous does not see the POST: its security expression hides it
        self::assertNull($report->statusOf('anonymous', 'POST /api/notes'));
        self::assertSame(201, $report->statusOf('user', 'POST /api/notes'));
        self::assertSame(201, $report->statusOf('admin', 'POST /api/notes'));
        self::assertCount(2, NoteProcessor::$calls);
    }

    public function testDefaultClientIsCreatedWhenNoneIsPassed(): void
    {
        $report = $this->assertOpenApiGuard();

        self::assertSame(200, $report->statusOf('admin', 'GET /api/reports'));
    }

    private static function client(string $environment): KernelBrowser
    {
        return self::createClient(['environment' => $environment]);
    }

    /**
     * @param list<GuardCall> $calls
     *
     * @return list<string>
     */
    private static function callList(array $calls): array
    {
        return array_map(
            static fn (GuardCall $call): string => \sprintf('%s %s %s %d', $call->caller, $call->method, $call->path, $call->status),
            $calls,
        );
    }

    /**
     * @param list<GuardViolation> $violations
     *
     * @return list<string>
     */
    private static function violationList(array $violations): array
    {
        return array_map(
            static fn (GuardViolation $v): string => \sprintf('[%s] %s %s %s %d', $v->kind->value, $v->call->caller, $v->call->method, $v->call->path, $v->call->status),
            $violations,
        );
    }
}
