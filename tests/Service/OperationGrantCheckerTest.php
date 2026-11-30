<?php
// file generated with AI assistance: Claude Code - 2026-11-30 16:48:56 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Service;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use Dmstr\ApiPlatformUtils\Service\OperationGrantChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperationGrantCheckerTest extends TestCase
{
    private const EXPRESSION = "is_granted('thing:write')";
    private const RESOURCE_CLASS = \stdClass::class;

    // --- isActive() ---------------------------------------------------------

    /**
     * @return iterable<string, array{bool, bool, bool}>
     */
    public static function activeCombinations(): iterable
    {
        yield 'switch on, checker present' => [true, true, true];
        yield 'switch on, checker null' => [true, false, false];
        yield 'switch off, checker present' => [false, true, false];
        yield 'switch off, checker null' => [false, false, false];
    }

    #[DataProvider('activeCombinations')]
    public function testIsActiveOnlyWithSwitchOnAndCheckerPresent(bool $switch, bool $withChecker, bool $expected): void
    {
        $checker = $withChecker ? $this->createStub(ResourceAccessCheckerInterface::class) : null;

        self::assertSame($expected, (new OperationGrantChecker($checker, $switch))->isActive());
    }

    // --- inactive: granted without asking the access checker ----------------

    public function testSwitchOffGrantsWithoutCallingTheAccessChecker(): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        $grantChecker = new OperationGrantChecker($accessChecker, false);

        self::assertTrue($grantChecker->isGranted($this->securedOperation()));
        self::assertTrue($grantChecker->isGranted($this->securedOperation(), new \stdClass()));
    }

    public function testMissingAccessCheckerGrantsEvenWithSwitchOn(): void
    {
        $grantChecker = new OperationGrantChecker(null, true);

        self::assertTrue($grantChecker->isGranted($this->securedOperation()));
        self::assertTrue($grantChecker->isGranted($this->securedOperation(), new \stdClass()));
    }

    // --- active, but nothing to evaluate ------------------------------------

    /**
     * @return iterable<string, array{Operation}>
     */
    public static function operationsWithoutEvaluation(): iterable
    {
        yield 'security null' => [new Get(class: self::RESOURCE_CLASS)];
        yield 'security empty string' => [new Get(class: self::RESOURCE_CLASS, security: '')];
        yield 'no resource class, security set' => [new Get(security: self::EXPRESSION)];
        yield 'no resource class, no security' => [new GetCollection()];
    }

    #[DataProvider('operationsWithoutEvaluation')]
    public function testGrantedWithoutCallingTheAccessChecker(Operation $operation): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        $grantChecker = new OperationGrantChecker($accessChecker, true);
        self::assertTrue($grantChecker->isActive());

        self::assertTrue($grantChecker->isGranted($operation));
        self::assertTrue($grantChecker->isGranted($operation, new \stdClass()));
    }

    // --- active: the access checker decides ---------------------------------

    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function decisionsAndSubjects(): iterable
    {
        yield 'granted, with subject' => [true, true];
        yield 'granted, without subject' => [true, false];
        yield 'denied, with subject' => [false, true];
        yield 'denied, without subject' => [false, false];
    }

    #[DataProvider('decisionsAndSubjects')]
    public function testAccessCheckerIsCalledOnceAndItsResultReturned(bool $decision, bool $withSubject): void
    {
        $subject = $withSubject ? new \stdClass() : null;
        $calls = [];

        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willReturnCallback(static function (...$args) use (&$calls, $decision): bool {
                $calls[] = $args;

                return $decision;
            });

        $result = (new OperationGrantChecker($accessChecker, true))
            ->isGranted($this->securedOperation(), $subject);

        self::assertSame($decision, $result);
        self::assertCount(1, $calls);
        [$resourceClass, $expression, $extraVariables] = $calls[0];
        self::assertSame(self::RESOURCE_CLASS, $resourceClass);
        self::assertIsString($expression);
        self::assertSame(self::EXPRESSION, $expression);
        self::assertIsArray($extraVariables);
        self::assertArrayHasKey('object', $extraVariables);
        self::assertSame(['object' => $subject], $extraVariables);
    }

    public function testObjectKeyIsPresentAndNullWithoutSubject(): void
    {
        $captured = null;

        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willReturnCallback(static function (string $class, string $expression, array $extra = []) use (&$captured): bool {
                $captured = $extra;

                return true;
            });

        (new OperationGrantChecker($accessChecker, true))->isGranted($this->securedOperation());

        self::assertIsArray($captured);
        self::assertArrayHasKey('object', $captured);
        self::assertSame(['object' => null], $captured);
    }

    public function testStringableSecurityExpressionIsPassedAsString(): void
    {
        $stringable = new class(self::EXPRESSION) implements \Stringable {
            public function __construct(private readonly string $expression)
            {
            }

            public function __toString(): string
            {
                return $this->expression;
            }
        };
        $captured = null;

        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willReturnCallback(static function (...$args) use (&$captured): bool {
                $captured = $args[1];

                return true;
            });

        $operation = new Get(class: self::RESOURCE_CLASS, security: $stringable);

        self::assertTrue((new OperationGrantChecker($accessChecker, true))->isGranted($operation));
        self::assertIsString($captured);
        self::assertSame(self::EXPRESSION, $captured);
    }

    // --- fail closed --------------------------------------------------------

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function evaluationFailures(): iterable
    {
        yield 'exception' => [new \RuntimeException('expression failed')];
        yield 'error' => [new \TypeError('expression failed')];
    }

    #[DataProvider('evaluationFailures')]
    public function testEvaluationFailureDenies(\Throwable $failure): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willThrowException($failure);

        self::assertFalse(
            (new OperationGrantChecker($accessChecker, true))->isGranted($this->securedOperation(), new \stdClass())
        );
    }

    private function securedOperation(): Get
    {
        return new Get(class: self::RESOURCE_CLASS, security: self::EXPRESSION);
    }
}
