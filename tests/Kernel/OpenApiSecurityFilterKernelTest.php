<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\ForeignPathDecorator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The OpenAPI filter end to end on {@see SecurityTestKernel}: which
 * path+method each caller gets from `/api/docs.jsonopenapi`, decided by
 * operation `security` expressions and the firewall's `access_control`.
 */
final class OpenApiSecurityFilterKernelTest extends OpenApiFilterKernelTestCase
{
    /** Every operation of the fixture document, as the console export sees it */
    private const array ALL = [
        'DELETE /api/pamphlets/{id}',
        'GET /api/admin/consoles',
        'GET /api/admin/consoles/{id}',
        'GET /api/foreign/private',
        'GET /api/foreign/status',
        'GET /api/ledger-overview',
        'GET /api/ledgers/{code}/years/{year}',
        'GET /api/memos',
        'GET /api/memos/{id}',
        'GET /api/pamphlets',
        'GET /api/pamphlets/{id}',
        'GET /api/strongboxes',
        'GET /api/strongboxes/{id}',
        'PATCH /api/memos/{id}',
        'POST /api/memos',
        'POST /api/pamphlets',
    ];

    /** Hidden for every caller: the expressions use `request` or an unknown variable */
    private const array NEVER = ['GET /api/memos', 'POST /api/memos'];

    /** Object-dependent (`object`, `previous_object`) */
    private const array OBJECT_DEPENDENT = ['GET /api/memos/{id}', 'PATCH /api/memos/{id}'];

    private const array ANONYMOUS_SET = [
        'GET /api/foreign/status',
        'GET /api/ledger-overview',
        'GET /api/ledgers/{code}/years/{year}',
        'GET /api/memos/{id}',
        'GET /api/pamphlets',
        'GET /api/pamphlets/{id}',
        'PATCH /api/memos/{id}',
    ];

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function callers(): iterable
    {
        yield 'anonymous' => [self::ANONYMOUS, self::ANONYMOUS_SET];
        // + the foreign path that access_control opens to authenticated
        // callers; POST /api/pamphlets stays hidden: its own expression
        // allows every authenticated caller, access_control only ROLE_ADMIN
        yield 'role-less member' => ['member', self::sorted([...self::ANONYMOUS_SET, 'GET /api/foreign/private'])];
        yield 'admin' => ['admin', array_values(array_diff(self::ALL, self::NEVER))];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('callers')]
    public function testEachCallerGetsExactlyTheOperationsItMayExecute(string $caller, array $expected): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        self::assertSame($expected, self::operationsOf(self::documentFor($client, $caller)));
    }

    public function testTwoOperationsOnOnePathAreDecidedIndependently(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        $member = self::documentFor($client, 'member')['paths']['/api/pamphlets/{id}'];
        self::assertArrayHasKey('get', $member);
        self::assertArrayNotHasKey('delete', $member);

        $admin = self::documentFor($client, 'admin')['paths']['/api/pamphlets/{id}'];
        self::assertArrayHasKey('get', $admin);
        self::assertArrayHasKey('delete', $admin);
    }

    public function testPathWithoutRemainingOperationDisappears(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        $paths = self::documentFor($client, 'member')['paths'];

        // hidden by their own expression
        self::assertArrayNotHasKey('/api/strongboxes', $paths);
        self::assertArrayNotHasKey('/api/strongboxes/{id}', $paths);
        // hidden by access_control only (the collection's own expression allows everyone)
        self::assertArrayNotHasKey('/api/admin/consoles', $paths);
        self::assertArrayNotHasKey('/api/admin/consoles/{id}', $paths);
        // both operations hidden for every caller
        self::assertArrayNotHasKey('/api/memos', $paths);
    }

    /**
     * Every operation of the unfiltered document (console export) that
     * stems from an API Platform operation must be mapped to it: in the
     * locked variant every operation without an own expression requires
     * ROLE_ADMIN, so an unmapped operation would show up for the role-less
     * member, and the admin must get everything but the two operations no
     * caller gets.
     */
    public function testMappingCoversEveryOperationOfTheRealBuild(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);
        $factory = $client->getContainer()->get('api_platform.openapi.factory');
        self::assertInstanceOf(OpenApiFactoryInterface::class, $factory);
        $unfiltered = self::operationsOfModel($factory(['base_url' => '/']));
        self::assertSame(self::ALL, $unfiltered);

        self::assertSame(array_values(array_diff($unfiltered, self::NEVER)), self::operationsOf(self::documentFor($client, 'admin')));

        // only operations whose own expression grants the member, and the
        // foreign paths (no API Platform operation, access_control only)
        self::assertSame([
            'GET /api/admin/consoles',
            'GET /api/foreign/private',
            'GET /api/foreign/status',
            'GET /api/memos/{id}',
            'PATCH /api/memos/{id}',
            'POST /api/pamphlets',
        ], self::operationsOf(self::documentFor($client, 'member')));
    }

    public function testRoutePrefixAndCustomUriTemplateAreMapped(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);

        $operations = self::operationsOf(self::documentFor($client, 'member'));

        // routePrefix: mapped, own expression decides
        self::assertContains('GET /api/admin/consoles', $operations);
        // routePrefix and custom uri templates without own expression:
        // mapped, so the ROLE_ADMIN default denies them
        self::assertNotContains('GET /api/admin/consoles/{id}', $operations);
        self::assertNotContains('GET /api/ledger-overview', $operations);
        self::assertNotContains('GET /api/ledgers/{code}/years/{year}', $operations);
    }

    /**
     * ForeignPathDecorator runs at -10, inside the filter: its security
     * scheme and global `security` reach every caller, also when no
     * operation is left, and its paths are decided by access_control.
     */
    public function testDecoratorInsideTheFilterIsSeenAndItsSecurityStaysForEveryCaller(): void
    {
        foreach ([SecurityTestKernel::ENV_FILTER, SecurityTestKernel::ENV_HIDE_OBJECT, SecurityTestKernel::ENV_LOCKED] as $environment) {
            $client = self::clientFor($environment);
            foreach ([self::ANONYMOUS, 'member', 'admin'] as $caller) {
                $document = self::documentFor($client, $caller);
                $context = $environment . ' / ' . $caller;
                self::assertSame([[ForeignPathDecorator::SCHEME => []]], $document['security'] ?? null, $context);
                self::assertArrayHasKey(ForeignPathDecorator::SCHEME, $document['components']['securitySchemes'] ?? [], $context);
            }
        }

        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);
        self::assertSame([], self::operationsOf(self::documentFor($client, self::ANONYMOUS)), 'access_control requires authentication for every path');

        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);
        self::assertContains('GET ' . ForeignPathDecorator::PUBLIC_PATH, self::operationsOf(self::documentFor($client, self::ANONYMOUS)));
        self::assertNotContains('GET ' . ForeignPathDecorator::PRIVATE_PATH, self::operationsOf(self::documentFor($client, self::ANONYMOUS)));
        self::assertContains('GET ' . ForeignPathDecorator::PRIVATE_PATH, self::operationsOf(self::documentFor($client, 'member')));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function objectDependentSwitch(): iterable
    {
        yield 'listed (default)' => [SecurityTestKernel::ENV_FILTER, true];
        yield 'hidden' => [SecurityTestKernel::ENV_HIDE_OBJECT, false];
    }

    #[DataProvider('objectDependentSwitch')]
    public function testObjectDependentOperationsFollowTheSwitch(string $environment, bool $listed): void
    {
        $client = self::clientFor($environment);

        foreach ([self::ANONYMOUS, 'member', 'admin'] as $caller) {
            $operations = self::operationsOf(self::documentFor($client, $caller));
            foreach (self::OBJECT_DEPENDENT as $operation) {
                self::assertSame($listed, \in_array($operation, $operations, true), $caller . ': ' . $operation);
            }
            // `request` and unknown variables: hidden regardless of the switch
            foreach (self::NEVER as $operation) {
                self::assertNotContains($operation, $operations, $caller);
            }
        }
    }

    public function testHiddenResourceLeavesNoTraceAndSharedSchemaStays(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_FILTER);

        $client->request('GET', '/api/docs.jsonopenapi');
        $json = (string) $client->getResponse()->getContent();
        self::assertStringNotContainsString('Strongbox', $json);
        self::assertStringNotContainsString('Console', $json);

        $document = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('Stamp.jsonld', $document['components']['schemas']);
        self::assertArrayHasKey('Pamphlet.jsonld', $document['components']['schemas']);
        $tags = array_column($document['tags'], 'name');
        self::assertContains('Pamphlet', $tags);
        self::assertNotContains('Strongbox', $tags);

        // the admin's document has them, so the filter removed them
        $admin = self::documentFor($client, 'admin');
        self::assertArrayHasKey('Strongbox.jsonld', $admin['components']['schemas']);
        self::assertArrayHasKey('StrongboxSeal.jsonld', $admin['components']['schemas']);
        self::assertContains('Strongbox', array_column($admin['tags'], 'name'));
        self::assertContains('Console', array_column($admin['tags'], 'name'));
    }

    /**
     * The anonymous caller of the locked variant may execute no operation,
     * so its document has no path. OpenAPI defines `paths` as an object;
     * the raw body is checked because a decoded array cannot tell `[]`
     * from `{}`.
     *
     * @return iterable<string, array{string}>
     */
    public static function jsonDocumentUris(): iterable
    {
        yield 'jsonopenapi' => ['/api/docs.jsonopenapi'];
        yield 'jsonopenapi as OpenAPI 3.0' => ['/api/docs.jsonopenapi?spec_version=3.0.0'];
    }

    #[DataProvider('jsonDocumentUris')]
    public function testDocumentWithoutVisibleOperationsSerialisesPathsAsAnObject(string $uri): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);

        $response = self::get($client, $uri, self::ANONYMOUS);
        self::assertSame(200, $response->getStatusCode());
        $json = (string) $response->getContent();

        self::assertStringContainsString('"paths":{}', $json);
        self::assertStringNotContainsString('"paths":[]', $json);
        // the other map the filter can empty stays an object as well
        self::assertStringContainsString('"schemas":{}', $json);
        self::assertSame([], self::operationsOf(json_decode($json, true, 512, \JSON_THROW_ON_ERROR)));
    }

    public function testDocumentWithoutVisibleOperationsKeepsAnEmptyYamlMap(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);

        $response = self::get($client, '/api/docs.yamlopenapi', self::ANONYMOUS);
        self::assertSame(200, $response->getStatusCode());

        self::assertStringContainsString('paths: {  }', (string) $response->getContent());
    }

    public function testDocumentWithVisibleOperationsKeepsItsPaths(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_LOCKED);

        $response = self::get($client, '/api/docs.jsonopenapi', 'member');
        self::assertSame(200, $response->getStatusCode());
        $json = (string) $response->getContent();

        self::assertMatchesRegularExpression('#"paths":\{"\\\\/api\\\\/#', $json);
        self::assertSame([
            'GET /api/admin/consoles',
            'GET /api/foreign/private',
            'GET /api/foreign/status',
            'GET /api/memos/{id}',
            'PATCH /api/memos/{id}',
            'POST /api/pamphlets',
        ], self::operationsOf(json_decode($json, true, 512, \JSON_THROW_ON_ERROR)));
    }

    public function testFactoryWithoutRequestReturnsTheUnfilteredDocument(): void
    {
        self::bootKernel(['environment' => SecurityTestKernel::ENV_FILTER]);
        $factory = self::getContainer()->get('api_platform.openapi.factory');
        self::assertInstanceOf(OpenApiFactoryInterface::class, $factory);

        self::assertSame(self::ALL, self::operationsOfModel($factory(['base_url' => '/'])));
    }

    public function testConsoleExportIsUnfiltered(): void
    {
        $kernel = self::bootKernel(['environment' => SecurityTestKernel::ENV_FILTER]);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('api:openapi:export'));

        self::assertSame(0, $tester->execute([]));
        $document = json_decode($tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        self::assertSame(self::ALL, self::operationsOf($document));
        self::assertStringContainsString('Strongbox', $tester->getDisplay());
    }
}
