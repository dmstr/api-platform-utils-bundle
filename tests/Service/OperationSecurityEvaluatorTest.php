<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:47:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Service;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use ApiPlatform\Symfony\Security\ObjectVariableCheckerInterface;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityDecision;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperationSecurityEvaluatorTest extends TestCase
{
    private const EXPRESSION = "is_granted('thing:write')";
    private const RESOURCE_CLASS = \stdClass::class;

    // --- isAvailable() ------------------------------------------------------

    public function testAvailableWithAccessChecker(): void
    {
        $evaluator = new OperationSecurityEvaluator($this->createStub(ResourceAccessCheckerInterface::class));

        self::assertTrue($evaluator->isAvailable());
    }

    public function testUnavailableWithoutAccessChecker(): void
    {
        self::assertFalse((new OperationSecurityEvaluator())->isAvailable());
        self::assertFalse((new OperationSecurityEvaluator(null))->isAvailable());
    }

    public function testUnavailableEvaluatorDeniesSecuredOperation(): void
    {
        $evaluator = new OperationSecurityEvaluator(null);

        self::assertSame(OperationSecurityDecision::Denied, $evaluator->evaluate($this->securedOperation()));
    }

    // --- hasSecurityExpression() --------------------------------------------

    /**
     * @return iterable<string, array{Operation, bool}>
     */
    public static function operationsAndExpressions(): iterable
    {
        yield 'security null' => [new Get(class: self::RESOURCE_CLASS), false];
        yield 'security empty string' => [new Get(class: self::RESOURCE_CLASS, security: ''), false];
        yield 'no resource class, no security' => [new GetCollection(), false];
        yield 'security set' => [new Get(class: self::RESOURCE_CLASS, security: self::EXPRESSION), true];
        yield 'security set, no resource class' => [new Get(security: self::EXPRESSION), true];
    }

    #[DataProvider('operationsAndExpressions')]
    public function testHasSecurityExpression(Operation $operation, bool $expected): void
    {
        $evaluator = new OperationSecurityEvaluator($this->createStub(ResourceAccessCheckerInterface::class));

        self::assertSame($expected, $evaluator->hasSecurityExpression($operation));
        self::assertSame($expected, (new OperationSecurityEvaluator(null))->hasSecurityExpression($operation));
    }

    public function testStringableSecurityExpressionCounts(): void
    {
        $operation = new Get(class: self::RESOURCE_CLASS, security: $this->stringable(self::EXPRESSION));

        self::assertTrue((new OperationSecurityEvaluator(null))->hasSecurityExpression($operation));
    }

    // --- evaluate(): no expression ------------------------------------------

    public function testNoExpressionIsGrantedWithoutCallingTheAccessChecker(): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        $evaluator = new OperationSecurityEvaluator($accessChecker);

        self::assertSame(
            OperationSecurityDecision::Granted,
            $evaluator->evaluate(new Get(class: self::RESOURCE_CLASS))
        );
        self::assertSame(
            OperationSecurityDecision::Granted,
            $evaluator->evaluate(new Get(class: self::RESOURCE_CLASS, security: ''))
        );
        self::assertSame(
            OperationSecurityDecision::Granted,
            (new OperationSecurityEvaluator(null))->evaluate(new Get(class: self::RESOURCE_CLASS))
        );
    }

    // --- evaluate(): granted / denied ---------------------------------------

    /**
     * @return iterable<string, array{bool, OperationSecurityDecision}>
     */
    public static function decisions(): iterable
    {
        yield 'granted' => [true, OperationSecurityDecision::Granted];
        yield 'denied' => [false, OperationSecurityDecision::Denied];
    }

    #[DataProvider('decisions')]
    public function testEvaluateReturnsTheAccessCheckerDecision(bool $granted, OperationSecurityDecision $expected): void
    {
        $calls = [];
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willReturnCallback(static function (...$args) use (&$calls, $granted): bool {
                $calls[] = $args;

                return $granted;
            });

        $result = (new OperationSecurityEvaluator($accessChecker))->evaluate($this->securedOperation());

        self::assertSame($expected, $result);
        self::assertSame([[self::RESOURCE_CLASS, self::EXPRESSION, ['object' => null]]], $calls);
    }

    public function testEvaluatePassesTheObjectAndAStringExpression(): void
    {
        $subject = new \stdClass();
        $calls = [];
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willReturnCallback(static function (...$args) use (&$calls): bool {
                $calls[] = $args;

                return true;
            });

        $operation = new Get(class: self::RESOURCE_CLASS, security: $this->stringable(self::EXPRESSION));
        $result = (new OperationSecurityEvaluator($accessChecker))->evaluate($operation, $subject);

        self::assertSame(OperationSecurityDecision::Granted, $result);
        self::assertSame([[self::RESOURCE_CLASS, self::EXPRESSION, ['object' => $subject]]], $calls);
    }

    public function testExpressionWithoutResourceClassDenies(): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        self::assertSame(
            OperationSecurityDecision::Denied,
            (new OperationSecurityEvaluator($accessChecker))->evaluate(new Get(security: self::EXPRESSION))
        );
    }

    public function testDecisionEnumIsBacked(): void
    {
        self::assertSame('granted', OperationSecurityDecision::Granted->value);
        self::assertSame('denied', OperationSecurityDecision::Denied->value);
        self::assertTrue(OperationSecurityDecision::Granted->isGranted());
        self::assertFalse(OperationSecurityDecision::Denied->isGranted());
    }

    // --- evaluate(): fail closed --------------------------------------------

    /**
     * @return iterable<string, array{\Throwable}>
     */
    public static function evaluationFailures(): iterable
    {
        // what ExpressionLanguage raises for an unknown variable such as `request`
        yield 'parse error (unknown variable)' => [new \RuntimeException('Variable "request" is not valid around position 1 for expression `request.isMethod("GET")`.')];
        // what ResourceAccessChecker raises without symfony/expression-language
        yield 'missing expression language' => [new \LogicException('The "symfony/expression-language" library must be installed to use the "security" attribute.')];
        yield 'error' => [new \TypeError('expression failed')];
    }

    #[DataProvider('evaluationFailures')]
    public function testEvaluationFailureDenies(\Throwable $failure): void
    {
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::once())
            ->method('isGranted')
            ->willThrowException($failure);

        $evaluator = new OperationSecurityEvaluator($accessChecker);

        self::assertSame(OperationSecurityDecision::Denied, $evaluator->evaluate($this->securedOperation()));
    }

    // --- isObjectDependent() ------------------------------------------------

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function objectExpressions(): iterable
    {
        yield 'object' => ['object.owner == user', true];
        yield 'previous_object' => ['previous_object.status == "draft"', true];
        yield 'neither' => [self::EXPRESSION, false];
    }

    #[DataProvider('objectExpressions')]
    public function testObjectDependencyIsAskedFromTheObjectVariableChecker(string $expression, bool $expected): void
    {
        $calls = [];
        $objectVariableChecker = $this->createMock(ObjectVariableCheckerInterface::class);
        $objectVariableChecker->expects(self::once())
            ->method('usesObjectVariable')
            ->willReturnCallback(static function (string $expression, array $variables = []) use (&$calls): bool {
                $calls[] = [$expression, $variables];

                return str_contains($expression, 'object');
            });

        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        $evaluator = new OperationSecurityEvaluator($accessChecker, $objectVariableChecker);
        $operation = new Get(class: self::RESOURCE_CLASS, security: $expression);

        self::assertTrue($evaluator->canDetectObjectDependency());
        self::assertSame($expected, $evaluator->isObjectDependent($operation));
        self::assertCount(1, $calls);
        self::assertSame($expression, $calls[0][0]);
        // both object variables are declared, so the parser accepts them
        self::assertArrayHasKey('object', $calls[0][1]);
        self::assertArrayHasKey('previous_object', $calls[0][1]);
        self::assertNull($calls[0][1]['object']);
        self::assertNull($calls[0][1]['previous_object']);
    }

    public function testAccessCheckerImplementingTheObjectVariableCheckerIsUsedAsFallback(): void
    {
        $accessChecker = $this->createMockForIntersectionOfInterfaces([
            ResourceAccessCheckerInterface::class,
            ObjectVariableCheckerInterface::class,
        ]);
        $accessChecker->expects(self::exactly(2))
            ->method('usesObjectVariable')
            ->willReturnCallback(static fn (string $expression): bool => str_contains($expression, 'object'));
        $accessChecker->expects(self::never())->method('isGranted');

        $evaluator = new OperationSecurityEvaluator($accessChecker);

        self::assertTrue($evaluator->canDetectObjectDependency());
        self::assertTrue($evaluator->isObjectDependent(new Get(class: self::RESOURCE_CLASS, security: 'object.owner == user')));
        self::assertFalse($evaluator->isObjectDependent($this->securedOperation()));
    }

    public function testNoExpressionIsNotObjectDependent(): void
    {
        $objectVariableChecker = $this->createMock(ObjectVariableCheckerInterface::class);
        $objectVariableChecker->expects(self::never())->method('usesObjectVariable');

        $evaluator = new OperationSecurityEvaluator(
            $this->createStub(ResourceAccessCheckerInterface::class),
            $objectVariableChecker
        );

        self::assertFalse($evaluator->isObjectDependent(new Get(class: self::RESOURCE_CLASS)));
        self::assertFalse((new OperationSecurityEvaluator(null))->isObjectDependent(new Get(class: self::RESOURCE_CLASS)));
    }

    public function testWithoutObjectVariableCheckerAnExpressionIsAssumedObjectDependent(): void
    {
        // a plain access checker that does not implement ObjectVariableCheckerInterface
        $accessChecker = $this->createMock(ResourceAccessCheckerInterface::class);
        $accessChecker->expects(self::never())->method('isGranted');

        $evaluator = new OperationSecurityEvaluator($accessChecker);

        self::assertFalse($evaluator->canDetectObjectDependency());
        self::assertTrue($evaluator->isObjectDependent($this->securedOperation()));
        self::assertTrue((new OperationSecurityEvaluator(null))->isObjectDependent($this->securedOperation()));
    }

    public function testDetectionFailureIsNotObjectDependentAndEvaluationDenies(): void
    {
        // a parse error (e.g. unknown variable `request`) cannot be classified;
        // the expression is handed on to evaluate(), which fails closed
        $objectVariableChecker = $this->createStub(ObjectVariableCheckerInterface::class);
        $objectVariableChecker->method('usesObjectVariable')
            ->willThrowException(new \RuntimeException('Variable "request" is not valid'));

        $accessChecker = $this->createStub(ResourceAccessCheckerInterface::class);
        $accessChecker->method('isGranted')
            ->willThrowException(new \RuntimeException('Variable "request" is not valid'));

        $evaluator = new OperationSecurityEvaluator($accessChecker, $objectVariableChecker);
        $operation = new Get(class: self::RESOURCE_CLASS, security: 'request.isMethod("GET")');

        self::assertFalse($evaluator->isObjectDependent($operation));
        self::assertSame(OperationSecurityDecision::Denied, $evaluator->evaluate($operation));
    }

    private function securedOperation(): Get
    {
        return new Get(class: self::RESOURCE_CLASS, security: self::EXPRESSION);
    }

    private function stringable(string $value): \Stringable
    {
        return new class($value) implements \Stringable {
            public function __construct(private readonly string $value)
            {
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }
}
