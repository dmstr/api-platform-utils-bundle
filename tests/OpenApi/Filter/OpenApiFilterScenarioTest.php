<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Resolver and filter together, on the fixture document, with the real
 * Symfony security pieces: what each caller gets to see.
 */
final class OpenApiFilterScenarioTest extends TestCase
{
    /**
     * @return iterable<string, array{\Closure(SecurityStack): SecurityStack, list<string>}>
     */
    public static function callers(): iterable
    {
        yield 'anonymous' => [
            static fn (SecurityStack $s): SecurityStack => $s->anonymous(),
            ['GET /api/health', 'GET /api/things'],
        ];
        yield 'role-less token' => [
            static fn (SecurityStack $s): SecurityStack => $s->login('user'),
            ['GET /api/health', 'GET /api/things', 'GET /api/things/{id}'],
        ];
        yield 'admin' => [
            static fn (SecurityStack $s): SecurityStack => $s->login('admin', ['ROLE_ADMIN']),
            [
                'DELETE /api/things/{id}',
                'GET /api/admin/stats',
                'GET /api/health',
                'GET /api/reports',
                'GET /api/secrets',
                'GET /api/secrets/{id}',
                'GET /api/things',
                'GET /api/things/{id}',
                'POST /api/things',
            ],
        ];
    }

    /**
     * @param \Closure(SecurityStack): SecurityStack $login
     * @param list<string>                         $expected
     */
    #[DataProvider('callers')]
    public function testCallerSeesExpectedOperations(\Closure $login, array $expected): void
    {
        $filtered = $this->filterFor($login(new SecurityStack()));

        self::assertSame($expected, OpenApiFilterFixture::operationList($filtered));
    }

    public function testAccessControlHidesOperationWhoseExpressionAllowsIt(): void
    {
        // /api/reports: expression IS_AUTHENTICATED allows the user,
        // access_control requires ROLE_ADMIN.
        $user = (new SecurityStack())->login('user');

        $withAccessControl = $this->filterFor($user);
        $withoutAccessControl = $this->filterFor($user, withAccessControl: false);

        self::assertNull($withAccessControl->getPaths()->getPath('/api/reports'));
        self::assertNotNull($withoutAccessControl->getPaths()->getPath('/api/reports'));
    }

    public function testForeignPathIsDecidedByAccessControlAlone(): void
    {
        $user = $this->filterFor((new SecurityStack())->login('user'));
        $admin = $this->filterFor((new SecurityStack())->login('admin', ['ROLE_ADMIN']));

        self::assertNotNull($user->getPaths()->getPath('/api/health'));
        self::assertNull($user->getPaths()->getPath('/api/admin/stats'));
        self::assertNotNull($admin->getPaths()->getPath('/api/admin/stats'));
    }

    public function testPathWithoutRemainingOperationDisappears(): void
    {
        $filtered = $this->filterFor((new SecurityStack())->anonymous());

        // GET (IS_AUTHENTICATED) and DELETE (ROLE_ADMIN) are both denied.
        self::assertNull($filtered->getPaths()->getPath('/api/things/{id}'));
        self::assertArrayNotHasKey('/api/things/{id}', $filtered->getPaths()->getPaths());
    }

    public function testSecuritySchemesAndGlobalSecurityStayForEveryCaller(): void
    {
        foreach ([(new SecurityStack())->anonymous(), (new SecurityStack())->login('user'), (new SecurityStack())->login('admin', ['ROLE_ADMIN'])] as $stack) {
            $filtered = $this->filterFor($stack);

            self::assertSame([['JWT' => []]], $filtered->getSecurity());
            self::assertArrayHasKey('JWT', $filtered->getComponents()->getSecuritySchemes()->getArrayCopy());
        }
    }

    public function testSecuritySchemesAndGlobalSecurityStayWhenNothingRemains(): void
    {
        // Every path under a ROLE_ADMIN rule: an anonymous caller keeps nothing.
        $stack = (new SecurityStack())->anonymous();
        $resolver = OpenApiFilterFixture::resolver($stack, accessMap: SecurityStack::accessMap([['^/', ['ROLE_ADMIN']]]));
        $document = OpenApiFilterFixture::document();

        $filtered = (new OpenApiDocumentFilter())->filter($document, $resolver->resolve($document, Request::create('/api/docs')));

        self::assertSame([], $filtered->getPaths()->getPaths());
        self::assertSame([['JWT' => []]], $filtered->getSecurity());
        self::assertSame(['type' => 'http', 'scheme' => 'bearer'], $filtered->getComponents()->getSecuritySchemes()['JWT']->getArrayCopy());
    }

    public function testSerializedDocumentDoesNotMentionHiddenResource(): void
    {
        $anonymous = OpenApiFilterFixture::json($this->filterFor((new SecurityStack())->anonymous()));
        $admin = OpenApiFilterFixture::json($this->filterFor((new SecurityStack())->login('admin', ['ROLE_ADMIN'])));

        self::assertStringNotContainsString('Secret', $anonymous);
        self::assertStringNotContainsString('secret', $anonymous);
        self::assertStringNotContainsString('Report', $anonymous);
        self::assertStringContainsString('Secret', $admin);
        self::assertStringContainsString('Report', $admin);
    }

    public function testHashIsEqualForDifferentUsersWithEqualDecisions(): void
    {
        $document = OpenApiFilterFixture::document();
        $request = Request::create('/api/docs');

        $alice = (new SecurityStack())->login('alice', ['ROLE_ADMIN']);
        $bob = (new SecurityStack())->login('bob', ['ROLE_ADMIN']);
        $carol = (new SecurityStack())->login('carol');

        $aliceSet = OpenApiFilterFixture::resolver($alice)->resolve($document, $request);
        $bobSet = OpenApiFilterFixture::resolver($bob)->resolve($document, $request);
        $carolSet = OpenApiFilterFixture::resolver($carol)->resolve($document, $request);

        self::assertSame($aliceSet->hash(), $bobSet->hash());
        self::assertNotSame($aliceSet->hash(), $carolSet->hash());
        self::assertStringNotContainsString('alice', json_encode($aliceSet->decisions(), \JSON_THROW_ON_ERROR));
    }

    private function filterFor(SecurityStack $stack, bool $withAccessControl = true): OpenApi
    {
        $document = OpenApiFilterFixture::document();
        $grantSet = OpenApiFilterFixture::resolver($stack, withAccessControl: $withAccessControl)
            ->resolve($document, Request::create('https://api.example.test/api/docs'));

        return (new OpenApiDocumentFilter())->filter($document, $grantSet);
    }
}
