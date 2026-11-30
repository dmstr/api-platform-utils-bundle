<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Requests the real `/api/docs.jsonld` through a real firewall and checks
 * that every caller sees exactly the operations it may execute (security
 * expression plus `access_control`), and the classes that keep at least
 * one of them. Fixtures: `tests/Fixtures/HydraFilter/Resource`.
 *
 * Each test runs in its own process: every environment of
 * HydraFilterTestKernel compiles and loads a container of its own, and
 * together with the other kernel tests they exceed PHP's default 128 MB
 * memory limit in one process.
 */
#[RunTestsInSeparateProcesses]
final class HydraFilterKernelTest extends HydraFilterKernelTestCase
{
    private const array ERRORS = ['GET /api/errors/{status}'];
    private const array VIOLATIONS = [
        'GET /api/validation_errors/{id}',
        'GET /api/validation_errors/{id}',
        'GET /api/validation_errors/{id}',
        'GET /api/validation_errors/{id}',
    ];

    public function testAnonymousCallerSeesOnlyPublicOperations(): void
    {
        $document = self::documentFor(self::clientFor(), self::ANONYMOUS);

        self::assertSame(
            ['Error', 'ConstraintViolation', 'Dossier', 'Leaflet', 'Lever', 'Probe', 'Ticket', 'Twin', 'Entrypoint', 'ConstraintViolationList'],
            self::classTitles($document),
        );
        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
        self::assertSame(
            ['#Entrypoint/probe' => ['GET /api/probes'], '#Entrypoint/twin' => ['GET /api/twins/open']],
            self::entrypointProperties($document),
        );
    }

    public function testAuthenticatedCallerSeesWhatAuthenticationGrants(): void
    {
        $document = self::documentFor(self::clientFor(), 'member');

        self::assertNull(self::classOf($document, 'Vault'));
        self::assertNull(self::classOf($document, 'Archive'));
        // allowed POST, denied GET collection: the property keeps POST only
        self::assertSame(['POST /api/tickets'], self::entrypointProperties($document)['#Entrypoint/ticket']);
        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
    }

    public function testAdminSeesEverything(): void
    {
        $document = self::documentFor(self::clientFor(), 'admin');

        self::assertSame(
            ['Error', 'ConstraintViolation', 'Archive', 'Dossier', 'Gauge', 'Leaflet', 'Lever', 'Probe', 'Ticket', 'Twin', 'Twin', 'Vault', 'Entrypoint', 'ConstraintViolationList'],
            self::classTitles($document),
        );
        self::assertSame(['GET /api/tickets/{id}', 'DELETE /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
        self::assertSame(['GET /api/tickets', 'POST /api/tickets'], self::entrypointProperties($document)['#Entrypoint/ticket']);
        self::assertSame(['GET /api/vaults/{id}'], self::classOperations($document, 'Vault'));
        self::assertSame(['GET /api/vaults'], self::entrypointProperties($document)['#Entrypoint/vault']);
    }

    public function testClassWithoutAllowedOperationIsRemovedWithItsEntrypointProperty(): void
    {
        $document = self::documentFor(self::clientFor(), 'member');

        self::assertNull(self::classOf($document, 'Vault'));
        self::assertArrayNotHasKey('#Entrypoint/vault', self::entrypointProperties($document));
        // never had operations: stays
        self::assertNotNull(self::classOf($document, 'ConstraintViolationList'));
    }

    public function testClassWithHiddenCollectionKeepsItsItemOperations(): void
    {
        $document = self::documentFor(self::clientFor(), self::ANONYMOUS);

        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
        self::assertArrayNotHasKey('#Entrypoint/ticket', self::entrypointProperties($document));
    }

    public function testSameShortNameOneClassRemovedOneKept(): void
    {
        $client = self::clientFor();

        $anonymous = self::documentFor($client, self::ANONYMOUS);
        $twins = self::classes($anonymous, 'Twin');
        self::assertCount(1, $twins);
        self::assertSame(['GET /api/twins/open/{id}'], self::operationKeys($twins[0]['hydra:supportedOperation']));
        self::assertArrayNotHasKey('#Entrypoint/twin#2', self::entrypointProperties($anonymous));

        $admin = self::documentFor($client, 'admin');
        self::assertCount(2, self::classes($admin, 'Twin'));
        self::assertSame(['GET /api/twins/sealed'], self::entrypointProperties($admin)['#Entrypoint/twin#2']);
    }

    public function testOperationsLeftOutOfOpenApiAreJudgedOneByOne(): void
    {
        $client = self::clientFor();

        self::assertSame(['GET /api/leaflets/{id}'], self::classOperations(self::documentFor($client, self::ANONYMOUS), 'Leaflet'));
        self::assertSame(
            ['GET /api/leaflets/{id}', 'GET /api/leaflets/{id}/secret'],
            self::classOperations(self::documentFor($client, 'admin'), 'Leaflet'),
        );
    }

    public function testRoutePrefixIsPartOfTheDecidedPath(): void
    {
        $client = self::clientFor();

        // `^/api/admin` requires ROLE_ADMIN; without the prefix it would be public
        self::assertNull(self::classOf(self::documentFor($client, self::ANONYMOUS), 'Archive'));
        self::assertNull(self::classOf(self::documentFor($client, 'member'), 'Archive'));

        $admin = self::documentFor($client, 'admin');
        self::assertSame(['GET /api/admin/archives/{id}'], self::classOperations($admin, 'Archive'));
        self::assertSame(['GET /api/admin/archives'], self::entrypointProperties($admin)['#Entrypoint/archive']);
    }

    public function testCustomActionsAreJudgedLikeAnyOperation(): void
    {
        $client = self::clientFor();

        $anonymous = self::documentFor($client, self::ANONYMOUS);
        self::assertSame(['GET /api/levers/{id}', 'GET /api/levers/{id}/status'], self::classOperations($anonymous, 'Lever'));
        self::assertArrayNotHasKey('#Entrypoint/lever', self::entrypointProperties($anonymous));

        $pull = self::documentFor($client, 'admin');
        self::assertSame(['POST /api/levers/{id}/pull'], self::entrypointProperties($pull)['#Entrypoint/lever']);
    }

    public function testAccessControlWithAllowIfIsDecidedForTheRequest(): void
    {
        $client = self::clientFor();

        self::assertNull(self::classOf(self::documentFor($client, self::ANONYMOUS), 'Gauge'));

        $trusted = self::documentFor($client, self::ANONYMOUS, server: ['HTTP_HOST' => HydraFilterTestKernel::TRUSTED_HOST]);
        self::assertSame(['GET /api/gauges/{id}'], self::classOperations($trusted, 'Gauge'));
        self::assertSame(['GET /api/gauges'], self::entrypointProperties($trusted)['#Entrypoint/gauge']);

        self::assertNotNull(self::classOf(self::documentFor($client, 'admin'), 'Gauge'));
    }

    public function testSecurityExpressionUsingRequestIsDeniedForEveryCaller(): void
    {
        $client = self::clientFor();

        foreach ([self::ANONYMOUS, 'member', 'admin'] as $caller) {
            $document = self::documentFor($client, $caller);
            self::assertSame([], self::classOperations($document, 'Probe'), $caller);
            self::assertSame(['GET /api/probes'], self::entrypointProperties($document)['#Entrypoint/probe'], $caller);
        }
    }

    public function testObjectDependentOperationIsListedByDefault(): void
    {
        self::assertSame(['GET /api/dossiers/{id}'], self::classOperations(self::documentFor(self::clientFor(), self::ANONYMOUS), 'Dossier'));
    }

    public function testClassLosingItsLastObjectDependentOperationIsRemoved(): void
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_HIDE_OBJECT);

        foreach ([self::ANONYMOUS, 'admin'] as $caller) {
            $document = self::documentFor($client, $caller);
            self::assertNull(self::classOf($document, 'Dossier'), $caller);
            self::assertNotNull(self::classOf($document, 'Ticket'), $caller);
        }
    }

    public function testErrorClassesStayWhenTheApiIsLocked(): void
    {
        $document = self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_LOCKED), self::ANONYMOUS);

        self::assertSame(['Error', 'ConstraintViolation', 'Entrypoint', 'ConstraintViolationList'], self::classTitles($document));
        self::assertSame(self::ERRORS, self::classOperations($document, 'Error'));
        self::assertSame(self::VIOLATIONS, self::classOperations($document, 'ConstraintViolation'));
        // the Entrypoint class stays with its own operation and no property
        $entrypoint = self::classOf($document, 'Entrypoint');
        self::assertSame([], $entrypoint['hydra:supportedProperty']);
        self::assertSame('GET', $entrypoint['hydra:supportedOperation']['hydra:method']);
    }

    public function testLockedApiOpensForAnAuthenticatedCaller(): void
    {
        $document = self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_LOCKED), 'member');

        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
        self::assertSame(['POST /api/tickets'], self::entrypointProperties($document)['#Entrypoint/ticket']);
    }

    public function testDocumentWithoutEntrypoint(): void
    {
        $document = self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_NO_ENTRYPOINT), self::ANONYMOUS);

        // Without Entrypoint properties, collections and POSTs are not
        // documented at all: Probe loses its only documented operation and
        // goes, the sealed Twin never had one and stays.
        self::assertSame(
            ['Error', 'ConstraintViolation', 'Dossier', 'Leaflet', 'Lever', 'Ticket', 'Twin', 'Twin', 'ConstraintViolationList'],
            self::classTitles($document),
        );
        self::assertSame(['GET /api/twins/open/{id}'], self::operationKeys(self::classes($document, 'Twin')[0]['hydra:supportedOperation']));
        self::assertSame([], self::classes($document, 'Twin')[1]['hydra:supportedOperation']);
        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
    }

    public function testDocumentWithoutHydraPrefixBecomesAnEmptyDocument(): void
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_UNPREFIXED);

        foreach ([self::ANONYMOUS, 'admin'] as $caller) {
            $document = self::documentFor($client, $caller);
            self::assertSame(['@context', '@id', '@type', 'title', 'supportedClass'], array_keys($document), $caller);
            self::assertSame('Hydra Filter Test API', $document['title']);
            self::assertSame([], $document['supportedClass'], $caller);
        }
    }

    public function testDocsNegotiatedToJsonLdWithoutExtensionAreFiltered(): void
    {
        $document = self::documentFor(self::clientFor(), self::ANONYMOUS, '/api/docs');

        self::assertNull(self::classOf($document, 'Vault'));
        self::assertSame(['GET /api/tickets/{id}'], self::classOperations($document, 'Ticket'));
    }

    public function testHeadRequestDoesNotBreak(): void
    {
        $response = self::request(self::clientFor(), self::ANONYMOUS, method: 'HEAD');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString('Vault', (string) $response->getContent());
    }

    public function testErrorResponseOfTheDocsRouteIsLeftAlone(): void
    {
        $response = self::request(self::clientFor(), self::ANONYMOUS, '/api/docs.unknown');

        self::assertSame(404, $response->getStatusCode());
        $body = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(404, $body['status'] ?? null);
    }

    public function testTwoCallersInOneKernelEachGetTheirOwnResult(): void
    {
        $client = self::clientFor();
        $client->disableReboot();

        $anonymous = self::documentFor($client, self::ANONYMOUS);
        $admin = self::documentFor($client, 'admin');
        $member = self::documentFor($client, 'member');
        $anonymousAgain = self::documentFor($client, self::ANONYMOUS);

        self::assertNotNull(self::classOf($admin, 'Vault'));
        self::assertNull(self::classOf($member, 'Vault'));
        self::assertArrayHasKey('#Entrypoint/ticket', self::entrypointProperties($member));
        self::assertSame($anonymous, $anonymousAgain);
    }

    public function testFilterSwitchedOffLeavesTheDocumentUnchanged(): void
    {
        $client = self::clientFor(HydraFilterTestKernel::ENV_FILTER_OFF);

        $anonymous = self::documentFor($client, self::ANONYMOUS);
        self::assertSame($anonymous, self::documentFor($client, 'admin'));
        self::assertSame(['GET /api/vaults/{id}'], self::classOperations($anonymous, 'Vault'));
        self::assertSame(['GET /api/tickets', 'POST /api/tickets'], self::entrypointProperties($anonymous)['#Entrypoint/ticket']);
        self::assertSame(['GET /api/probes/{id}'], self::classOperations($anonymous, 'Probe'));
    }

    /**
     * @return iterable<string, array{string, list<string>|null}>
     */
    public static function withoutSecurityBundle(): iterable
    {
        yield 'expression denied: Vault' => ['Vault', null];
        yield 'no expression, no access_control: Archive' => ['Archive', ['GET /api/admin/archives/{id}']];
        yield 'no expression: Gauge' => ['Gauge', ['GET /api/gauges/{id}']];
        yield 'mixed: Ticket' => ['Ticket', ['GET /api/tickets/{id}']];
        yield 'error class: Error' => ['Error', self::ERRORS];
    }

    /**
     * @param list<string>|null $expected
     */
    #[DataProvider('withoutSecurityBundle')]
    public function testWithoutSecurityBundleOperationsWithExpressionDisappear(string $shortName, ?array $expected): void
    {
        $document = self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_NO_SECURITY), self::ANONYMOUS);

        self::assertSame($expected, self::classOperations($document, $shortName));
        self::assertArrayNotHasKey('#Entrypoint/ticket', self::entrypointProperties($document));
    }
}
