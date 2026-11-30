<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use ApiPlatform\OpenApi\Attributes\Webhook;
use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\HostRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\IpsRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMapInterface;

final class GrantSetResolverTest extends TestCase
{
    private const string OWNED = 'Fixture\\Owned';

    // --- mapping -------------------------------------------------------------

    public function testOperationsOnTheSamePathAreDecidedPerMethod(): void
    {
        $grantSet = $this->resolve((new SecurityStack())->login('user'));

        self::assertTrue($grantSet->isGranted('/api/things', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things', 'POST'));
        self::assertTrue($grantSet->isGranted('/api/things/{id}', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things/{id}', 'DELETE'));
    }

    public function testPathIsTakenFromTheRouterWhenTheRouteExists(): void
    {
        $routes = new RouteCollection();
        $routes->add('thing_get', new Route('/v2/things/{id}.{_format}'));
        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);

        $operations = [OpenApiFilterFixture::THING => [
            new Get(uriTemplate: '/things/{id}{._format}', shortName: 'Thing', class: OpenApiFilterFixture::THING, name: 'thing_get', routePrefix: '/api', security: OpenApiFilterFixture::ADMIN),
        ]];
        $document = $this->documentWith(['/v2/things/{id}' => ['GET'], '/api/things/{id}' => ['GET']]);
        $resolver = OpenApiFilterFixture::resolver((new SecurityStack())->login('user'), $operations, withAccessControl: false, router: $router);

        $grantSet = $resolver->resolve($document, Request::create('/'));

        // the operation lives at the router's path, not at routePrefix + uriTemplate
        self::assertFalse($grantSet->isGranted('/v2/things/{id}', 'GET'));
        self::assertTrue($grantSet->isGranted('/api/things/{id}', 'GET'));
    }

    public function testOperationsExcludedFromOpenApiAreNotMapped(): void
    {
        $operations = [OpenApiFilterFixture::THING => [
            new Get(uriTemplate: '/hidden', shortName: 'Thing', class: OpenApiFilterFixture::THING, name: 'hidden', routePrefix: '/api', security: OpenApiFilterFixture::ADMIN, openapi: false),
        ]];
        $document = $this->documentWith(['/api/hidden' => ['GET']]);

        $grantSet = OpenApiFilterFixture::resolver((new SecurityStack())->anonymous(), $operations)
            ->resolve($document, Request::create('/'));

        // only access_control (PUBLIC_ACCESS under ^/api) decides
        self::assertTrue($grantSet->isGranted('/api/hidden', 'GET'));
    }

    public function testOperationIdIsNotUsedForMapping(): void
    {
        $document = OpenApiFilterFixture::document();
        // swap the operationIds of an open and an admin-only operation
        $paths = $document->getPaths();
        $paths->addPath('/api/things', $paths->getPath('/api/things')
            ->withGet(OpenApiFilterFixture::operation('thing_create', 'Thing', null))
            ->withPost(OpenApiFilterFixture::operation('thing_list', 'Thing', null)));

        $grantSet = OpenApiFilterFixture::resolver((new SecurityStack())->login('user'))->resolve($document, Request::create('/'));

        self::assertTrue($grantSet->isGranted('/api/things', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things', 'POST'));
    }

    // --- security expressions ------------------------------------------------

    /**
     * @return iterable<string, array{bool}>
     */
    public static function switchValues(): iterable
    {
        yield 'shown' => [true];
        yield 'hidden' => [false];
    }

    #[DataProvider('switchValues')]
    public function testObjectDependentExpressionsFollowTheSwitch(bool $show): void
    {
        $grantSet = $this->resolveOwned((new SecurityStack())->login('user'), $show, withAccessControl: false);

        self::assertSame($show, $grantSet->isGranted('/api/owned/{id}', 'GET'), 'object');
        self::assertSame($show, $grantSet->isGranted('/api/owned/{id}', 'PATCH'), 'previous_object');
        self::assertContains(GrantSetResolver::KEY_SECURITY_OBJECT . self::OWNED . "\nobject.owner == user", array_keys($grantSet->decisions()));
    }

    public function testAccessControlAppliesToObjectDependentExpressions(): void
    {
        $accessMap = SecurityStack::accessMap([['^/api/owned', ['ROLE_ADMIN']]]);

        $user = $this->resolveOwned((new SecurityStack())->login('user'), true, accessMap: $accessMap);
        $admin = $this->resolveOwned((new SecurityStack())->login('admin', ['ROLE_ADMIN']), true, accessMap: $accessMap);

        self::assertFalse($user->isGranted('/api/owned/{id}', 'GET'));
        self::assertTrue($admin->isGranted('/api/owned/{id}', 'GET'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unevaluableExpressions(): iterable
    {
        yield 'request variable' => ["request.isMethod('GET')"];
        yield 'unknown variable' => ['foo == 1'];
        yield 'syntax error' => ['is_granted(('];
    }

    #[DataProvider('unevaluableExpressions')]
    public function testUnevaluableExpressionIsDenied(string $expression): void
    {
        $operations = [OpenApiFilterFixture::THING => [
            new GetCollection(uriTemplate: '/things', shortName: 'Thing', class: OpenApiFilterFixture::THING, name: 'thing_list', routePrefix: '/api', security: $expression),
        ]];

        $grantSet = OpenApiFilterFixture::resolver((new SecurityStack())->login('admin', ['ROLE_ADMIN']), $operations)
            ->resolve($this->documentWith(['/api/things' => ['GET']]), Request::create('/'));

        self::assertFalse($grantSet->isGranted('/api/things', 'GET'));
    }

    public function testThrowingAccessCheckerDeniesSecuredOperations(): void
    {
        $accessChecker = new class implements ResourceAccessCheckerInterface {
            public function isGranted(string $resourceClass, string $expression, array $extraVariables = []): bool
            {
                throw new \RuntimeException('boom');
            }
        };

        $grantSet = OpenApiFilterFixture::resolver($accessChecker)->resolve(OpenApiFilterFixture::document(), Request::create('/'));

        self::assertTrue($grantSet->isGranted('/api/things', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things/{id}', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/secrets', 'GET'));
    }

    public function testAccessCheckerWithoutObjectDetectionEvaluatesEveryExpression(): void
    {
        // A custom access checker that cannot detect object dependency: the
        // evaluator would call every expression object-dependent, which must
        // not show every secured operation.
        $accessChecker = new class implements ResourceAccessCheckerInterface {
            public function isGranted(string $resourceClass, string $expression, array $extraVariables = []): bool
            {
                return OpenApiFilterFixture::AUTHENTICATED === $expression;
            }
        };

        $grantSet = OpenApiFilterFixture::resolver($accessChecker)->resolve(OpenApiFilterFixture::document(), Request::create('/'));

        self::assertTrue($grantSet->isGranted('/api/things/{id}', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things/{id}', 'DELETE'));
        self::assertFalse($grantSet->isGranted('/api/secrets', 'GET'));
    }

    public function testWithoutSecurityComponentOperationsWithExpressionAreDenied(): void
    {
        // no access checker, no access map, no decision manager, no token storage
        $grantSet = OpenApiFilterFixture::resolver(null)->resolve(OpenApiFilterFixture::document(), Request::create('/'));

        self::assertTrue($grantSet->isGranted('/api/things', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/things', 'POST'));
        self::assertFalse($grantSet->isGranted('/api/things/{id}', 'GET'));
        self::assertFalse($grantSet->isGranted('/api/reports', 'GET'));
        // foreign paths: nothing restricts them
        self::assertTrue($grantSet->isGranted('/api/health', 'GET'));
        self::assertTrue($grantSet->isGranted('/api/admin/stats', 'GET'));
    }

    public function testWithoutSecurityComponentObjectDependentExpressionsAreDenied(): void
    {
        $grantSet = $this->resolveOwned(null, true, withAccessControl: false);

        self::assertFalse($grantSet->isGranted('/api/owned/{id}', 'GET'));
    }

    // --- access_control ------------------------------------------------------

    public function testPathOnlyRulesAreDecidedOncePerRule(): void
    {
        $grantSet = $this->resolve((new SecurityStack())->login('user'));
        $keys = array_keys($grantSet->decisions());

        self::assertContains(GrantSetResolver::KEY_ACCESS_RULE . '0', $keys);
        self::assertContains(GrantSetResolver::KEY_ACCESS_RULE . '1', $keys);
        self::assertContains(GrantSetResolver::KEY_ACCESS_RULE . '2', $keys);
        self::assertSame([], array_filter($keys, static fn (string $key): bool => str_starts_with($key, GrantSetResolver::KEY_ACCESS_REQUEST)));
    }

    public function testAllowIfRulesAreDecidedPerPathAndMethod(): void
    {
        $accessMap = SecurityStack::accessMap([['^/api', [new Expression("is_granted('ROLE_ADMIN') or request.getMethod() == 'GET'")]]]);

        $user = $this->resolve((new SecurityStack())->login('user'), $accessMap);
        $admin = $this->resolve((new SecurityStack())->login('admin', ['ROLE_ADMIN']), $accessMap);

        self::assertArrayHasKey(GrantSetResolver::KEY_ACCESS_REQUEST . 'GET /api/things', $user->decisions());
        self::assertArrayHasKey(GrantSetResolver::KEY_ACCESS_REQUEST . 'DELETE /api/things/{id}', $user->decisions());
        // the expression sees the synthetic request with the operation's method
        self::assertTrue($user->decisions()[GrantSetResolver::KEY_ACCESS_REQUEST . 'GET /api/health']);
        self::assertFalse($user->decisions()[GrantSetResolver::KEY_ACCESS_REQUEST . 'POST /api/things']);
        self::assertTrue($admin->decisions()[GrantSetResolver::KEY_ACCESS_REQUEST . 'POST /api/things']);
    }

    public function testIpRulesUseTheClientIpOfTheRealRequestAndAreDecidedPerPath(): void
    {
        $accessMap = SecurityStack::accessMap([
            [new ChainRequestMatcher([new PathRequestMatcher('^/api/admin'), new IpsRequestMatcher('10.0.0.0/8')]), ['PUBLIC_ACCESS']],
            ['^/api/admin', ['ROLE_ADMIN']],
        ]);
        $stack = (new SecurityStack())->anonymous();
        $document = OpenApiFilterFixture::document();

        $internal = OpenApiFilterFixture::resolver($stack, accessMap: $accessMap)
            ->resolve($document, Request::create('/api/docs', server: ['REMOTE_ADDR' => '10.1.2.3']));
        $external = OpenApiFilterFixture::resolver($stack, accessMap: $accessMap)
            ->resolve($document, Request::create('/api/docs', server: ['REMOTE_ADDR' => '192.0.2.10']));

        self::assertTrue($internal->isGranted('/api/admin/stats', 'GET'));
        self::assertArrayHasKey(GrantSetResolver::KEY_ACCESS_REQUEST . 'GET /api/admin/stats', $internal->decisions());
        self::assertFalse($external->isGranted('/api/admin/stats', 'GET'));
        self::assertNotSame($internal->hash(), $external->hash());
    }

    public function testHostRulesUseTheHostOfTheRealRequest(): void
    {
        $accessMap = SecurityStack::accessMap([
            [new ChainRequestMatcher([new PathRequestMatcher('^/api'), new HostRequestMatcher('^internal\.example\.test$')]), ['PUBLIC_ACCESS']],
            ['^/api', ['ROLE_ADMIN']],
        ]);
        $stack = (new SecurityStack())->anonymous();
        $document = OpenApiFilterFixture::document();

        $internal = OpenApiFilterFixture::resolver($stack, accessMap: $accessMap)->resolve($document, Request::create('https://internal.example.test/api/docs'));
        $public = OpenApiFilterFixture::resolver($stack, accessMap: $accessMap)->resolve($document, Request::create('https://www.example.test/api/docs'));

        self::assertTrue($internal->isGranted('/api/health', 'GET'));
        self::assertFalse($public->isGranted('/api/health', 'GET'));
    }

    public function testPathPlaceholdersAreReplacedByAUuidShapedSegment(): void
    {
        $accessMap = SecurityStack::accessMap([
            ['^/api/things/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$', ['ROLE_ADMIN']],
            ['^/api', ['PUBLIC_ACCESS']],
        ]);

        $grantSet = $this->resolve((new SecurityStack())->login('user'), $accessMap);

        self::assertFalse($grantSet->isGranted('/api/things/{id}', 'GET'));
        self::assertTrue($grantSet->isGranted('/api/things', 'GET'));
    }

    public function testRuleWithoutAttributesAndNoMatchingRuleAllow(): void
    {
        $accessMap = SecurityStack::accessMap([['^/api/health', []]]);

        $grantSet = $this->resolve((new SecurityStack())->anonymous(), $accessMap);

        self::assertTrue($grantSet->isGranted('/api/health', 'GET'));
        self::assertTrue($grantSet->isGranted('/api/admin/stats', 'GET'));
        self::assertSame([], array_filter(array_keys($grantSet->decisions()), static fn (string $key): bool => str_starts_with($key, 'access_control:')));
    }

    public function testForeignAccessMapIsDecidedPerPathAndMethod(): void
    {
        $accessMap = new class implements AccessMapInterface {
            public function getPatterns(Request $request): array
            {
                return str_starts_with($request->getPathInfo(), '/api/admin') ? [['ROLE_ADMIN'], null] : [null, null];
            }
        };

        $user = $this->resolve((new SecurityStack())->login('user'), $accessMap);

        self::assertFalse($user->isGranted('/api/admin/stats', 'GET'));
        self::assertArrayHasKey(GrantSetResolver::KEY_ACCESS_REQUEST . 'GET /api/admin/stats', $user->decisions());
        self::assertTrue($user->isGranted('/api/health', 'GET'));
    }

    // --- hash ----------------------------------------------------------------

    public function testHashDoesNotDependOnPathOrder(): void
    {
        $document = OpenApiFilterFixture::document();
        $reversed = new Paths();
        foreach (array_reverse($document->getPaths()->getPaths(), true) as $path => $pathItem) {
            $reversed->addPath($path, $pathItem);
        }

        $stack = (new SecurityStack())->login('user');
        $a = OpenApiFilterFixture::resolver($stack)->resolve($document, Request::create('/'));
        $b = OpenApiFilterFixture::resolver($stack)->resolve($document->withPaths($reversed), Request::create('/'));

        self::assertSame($a->hash(), $b->hash());
    }

    // --- webhooks --------------------------------------------------------------

    public function testWebhooksAreDecidedByTheirExpressionAndUnknownOnesAreKept(): void
    {
        $operations = [OpenApiFilterFixture::THING => [
            new Post(uriTemplate: '/things', shortName: 'Thing', class: OpenApiFilterFixture::THING, name: 'thing_created', routePrefix: '/api', security: OpenApiFilterFixture::ADMIN, openapi: new Webhook('thingCreated')),
        ]];
        $document = new OpenApi(new Info('t', '1'), [], new Paths(), webhooks: new \ArrayObject([
            'thingCreated' => new PathItem(post: OpenApiFilterFixture::operation('thing_created', 'Thing', null)),
            'foreign' => new PathItem(post: OpenApiFilterFixture::operation('foreign', 'Foreign', null)),
        ]));

        $user = OpenApiFilterFixture::resolver((new SecurityStack())->login('user'), $operations)->resolve($document, Request::create('/'));
        $admin = OpenApiFilterFixture::resolver((new SecurityStack())->login('admin', ['ROLE_ADMIN']), $operations)->resolve($document, Request::create('/'));

        self::assertFalse($user->isWebhookGranted('thingCreated', 'POST'));
        self::assertTrue($admin->isWebhookGranted('thingCreated', 'POST'));
        self::assertTrue($user->isWebhookGranted('foreign', 'POST'));
    }

    // --- helpers -------------------------------------------------------------

    private function resolve(SecurityStack $stack, ?AccessMapInterface $accessMap = null): GrantSet
    {
        return OpenApiFilterFixture::resolver($stack, accessMap: $accessMap)
            ->resolve(OpenApiFilterFixture::document(), Request::create('https://api.example.test/api/docs'));
    }

    private function resolveOwned(?SecurityStack $stack, bool $show, bool $withAccessControl = true, ?AccessMapInterface $accessMap = null): GrantSet
    {
        $operations = [self::OWNED => [
            new Get(uriTemplate: '/owned/{id}', shortName: 'Owned', class: self::OWNED, name: 'owned_get', routePrefix: '/api', security: 'object.owner == user'),
            new Patch(uriTemplate: '/owned/{id}', shortName: 'Owned', class: self::OWNED, name: 'owned_patch', routePrefix: '/api', security: "is_granted('ROLE_ADMIN') or previous_object.owner == user"),
        ]];

        return OpenApiFilterFixture::resolver($stack, $operations, $show, $accessMap, $withAccessControl)
            ->resolve($this->documentWith(['/api/owned/{id}' => ['GET', 'PATCH']]), Request::create('/'));
    }

    /**
     * @param array<string, list<string>> $methodsByPath
     */
    private function documentWith(array $methodsByPath): OpenApi
    {
        $paths = new Paths();
        foreach ($methodsByPath as $path => $methods) {
            $pathItem = new PathItem();
            foreach ($methods as $method) {
                $pathItem = $pathItem->{'with' . ucfirst(strtolower($method))}(OpenApiFilterFixture::operation(strtolower($method) . $path, 'T', null));
            }
            $paths->addPath($path, $pathItem);
        }

        return new OpenApi(new Info('t', '1'), [], $paths);
    }
}
