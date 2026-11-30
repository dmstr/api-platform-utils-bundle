<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:42 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Service;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationAccessMemo;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\SecurityStack;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

final class OperationAccessDeciderTest extends TestCase
{
    private const string THING = 'Fixture\\Thing';
    private const string ADMIN = "is_granted('ROLE_ADMIN')";

    private const array RULES = [
        ['^/api/admin', ['ROLE_ADMIN']],
        ['^/api', ['PUBLIC_ACCESS']],
    ];

    public function testOperationWithoutRestrictionIsGranted(): void
    {
        $decider = $this->decider((new SecurityStack())->anonymous());

        self::assertTrue($decider->isGranted($this->operation('/things'), Request::create('/')));
    }

    public function testOperationExcludedFromOpenApiIsDecidedLikeAnyOther(): void
    {
        $stack = new SecurityStack();
        $decider = $this->decider($stack);
        $hidden = $this->operation('/hidden', security: self::ADMIN, openapi: false);
        $hiddenAdminPath = $this->operation('/admin/hidden', openapi: false);

        $stack->login('user', ['ROLE_USER']);
        self::assertFalse($decider->isGranted($hidden, Request::create('/')));
        self::assertFalse($decider->isGranted($hiddenAdminPath, Request::create('/')));

        $stack->login('admin', ['ROLE_ADMIN']);
        self::assertTrue($decider->isGranted($hidden, Request::create('/')));
        self::assertTrue($decider->isGranted($hiddenAdminPath, Request::create('/')));
    }

    public function testDeniedSecurityExpressionDenies(): void
    {
        $decider = $this->decider((new SecurityStack())->login('user', ['ROLE_USER']));
        $memo = new OperationAccessMemo();

        self::assertFalse($decider->isGranted($this->operation('/things', security: self::ADMIN), Request::create('/'), $memo));
        self::assertSame([OperationAccessDecider::KEY_SECURITY . self::THING . "\n" . self::ADMIN => false], $memo->all());
    }

    public function testAccessControlDenialDenies(): void
    {
        $decider = $this->decider((new SecurityStack())->login('user', ['ROLE_USER']));
        $memo = new OperationAccessMemo();

        // no security expression: access_control alone decides
        self::assertFalse($decider->isGranted($this->operation('/admin/stats'), Request::create('/'), $memo));
        self::assertTrue($decider->isGranted($this->operation('/things'), Request::create('/'), $memo));
        self::assertSame([
            OperationAccessDecider::KEY_ACCESS_RULE . '0' => false,
            OperationAccessDecider::KEY_ACCESS_RULE . '1' => true,
        ], $memo->all());
    }

    public function testThrowingSecurityCheckDenies(): void
    {
        $accessChecker = new class implements ResourceAccessCheckerInterface {
            public function isGranted(string $resourceClass, string $expression, array $extraVariables = []): bool
            {
                throw new \RuntimeException('boom');
            }
        };
        $decider = new OperationAccessDecider(new OperationSecurityEvaluator($accessChecker));

        self::assertFalse($decider->isGranted($this->operation('/things', security: self::ADMIN), Request::create('/')));
    }

    public function testThrowingAccessDecisionManagerDenies(): void
    {
        $stack = (new SecurityStack())->login('admin', ['ROLE_ADMIN']);
        $accessDecisionManager = new class implements AccessDecisionManagerInterface {
            public function decide(TokenInterface $token, array $attributes, mixed $object = null, bool|AccessDecision|null $accessDecision = null, bool $allowMultipleAttributes = false): bool
            {
                throw new \RuntimeException('boom');
            }
        };
        $decider = new OperationAccessDecider(
            new OperationSecurityEvaluator($stack->resourceAccessChecker),
            accessMap: SecurityStack::accessMap(self::RULES),
            accessDecisionManager: $accessDecisionManager,
            tokenStorage: $stack->tokenStorage,
        );

        self::assertFalse($decider->isGranted($this->operation('/things'), Request::create('/')));
    }

    public function testWithoutSecurityComponentOnlySecuredOperationsAreDenied(): void
    {
        $decider = new OperationAccessDecider(new OperationSecurityEvaluator());

        self::assertFalse($decider->isGranted($this->operation('/things', security: self::ADMIN), Request::create('/')));
        self::assertTrue($decider->isGranted($this->operation('/things'), Request::create('/')));
        self::assertTrue($decider->isGranted($this->operation('/admin/stats'), Request::create('/')));
    }

    public function testObjectDependentExpressionFollowsTheSwitch(): void
    {
        $operation = $this->operation('/things/{id}', security: 'object.owner == user', class: Get::class);
        $stack = (new SecurityStack())->login('user', ['ROLE_USER']);

        self::assertTrue($this->decider($stack)->isGranted($operation, Request::create('/')));
        self::assertFalse($this->decider($stack, showObjectDependentOperations: false)->isGranted($operation, Request::create('/')));
    }

    public function testOperationWithoutPathIsDeniedOnlyWhileAccessControlIsActive(): void
    {
        $operation = new Post(shortName: 'Thing', class: self::THING);
        $stack = (new SecurityStack())->login('admin', ['ROLE_ADMIN']);

        self::assertFalse($this->decider($stack)->isGranted($operation, Request::create('/')));
        self::assertTrue((new OperationAccessDecider(new OperationSecurityEvaluator($stack->resourceAccessChecker)))->isGranted($operation, Request::create('/')));
    }

    public function testNoDecisionSurvivesBetweenTwoCallers(): void
    {
        $stack = new SecurityStack();
        $decider = $this->decider($stack);
        $secured = $this->operation('/things', security: self::ADMIN);
        $admin = $this->operation('/admin/stats');

        $stack->login('admin', ['ROLE_ADMIN']);
        self::assertTrue($decider->isGranted($secured, Request::create('/')));
        self::assertTrue($decider->isGranted($admin, Request::create('/')));

        $stack->login('user', ['ROLE_USER']);
        self::assertFalse($decider->isGranted($secured, Request::create('/')));
        self::assertFalse($decider->isGranted($admin, Request::create('/')));

        $stack->anonymous();
        self::assertFalse($decider->isGranted($secured, Request::create('/')));
        self::assertFalse($decider->isGranted($admin, Request::create('/')));

        $stack->login('admin', ['ROLE_ADMIN']);
        self::assertTrue($decider->isGranted($secured, Request::create('/')));
        self::assertTrue($decider->isGranted($admin, Request::create('/')));
    }

    public function testMemoSharesDecisionsWithinOneCaller(): void
    {
        $stack = (new SecurityStack())->login('admin', ['ROLE_ADMIN']);
        $decider = $this->decider($stack);
        $memo = new OperationAccessMemo();

        self::assertTrue($decider->isGranted($this->operation('/things', security: self::ADMIN), Request::create('/'), $memo));
        self::assertCount(2, $memo->all());

        // a second operation with the same expression and access rule adds no decision
        self::assertTrue($decider->isGranted($this->operation('/things/{id}', security: self::ADMIN, class: Get::class), Request::create('/'), $memo));
        self::assertCount(2, $memo->all());
    }

    public function testPathOfStripsTheFormatSuffix(): void
    {
        $decider = new OperationAccessDecider(new OperationSecurityEvaluator());

        self::assertSame('/api/things/{id}', $decider->pathOf($this->operation('/things/{id}{._format}')));
    }

    /**
     * @param class-string<HttpOperation> $class
     */
    private function operation(string $uriTemplate, ?string $security = null, bool $openapi = true, string $class = GetCollection::class): HttpOperation
    {
        return new $class(
            uriTemplate: $uriTemplate,
            shortName: 'Thing',
            class: self::THING,
            name: 'thing_' . md5($class . $uriTemplate),
            routePrefix: '/api',
            security: $security,
            openapi: $openapi ? null : false,
        );
    }

    private function decider(SecurityStack $stack, bool $showObjectDependentOperations = true): OperationAccessDecider
    {
        return new OperationAccessDecider(
            new OperationSecurityEvaluator($stack->resourceAccessChecker),
            $showObjectDependentOperations,
            null,
            SecurityStack::accessMap(self::RULES),
            $stack->accessDecisionManager,
            $stack->tokenStorage,
        );
    }
}
