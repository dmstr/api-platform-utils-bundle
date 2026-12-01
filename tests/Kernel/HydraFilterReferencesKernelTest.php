<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * References to a class the caller may not see disappear from the classes
 * that stay, on the real `/api/docs.jsonld` through a real firewall.
 * Fixtures `Gadget`, `Gizmo` and `Widget` in
 * `tests/Fixtures/HydraFilter/Resource`, environment
 * {@see HydraFilterTestKernel::ENV_REFERENCES}: the member sees Gadget and
 * Gizmo but not Widget, the admin sees all three.
 *
 * Each test runs in its own process: every environment of
 * HydraFilterTestKernel compiles and loads a container of its own, and
 * together with the other kernel tests they exceed PHP's default 128 MB
 * memory limit in one process.
 */
#[RunTestsInSeparateProcesses]
final class HydraFilterReferencesKernelTest extends HydraFilterKernelTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function documentAs(string $caller): array
    {
        return self::documentFor(self::clientFor(HydraFilterTestKernel::ENV_REFERENCES), $caller);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed> the `hydra:property` of `Gadget.widget`
     */
    private static function widgetRelation(array $document): array
    {
        foreach (self::classOf($document, 'Gadget')['hydra:supportedProperty'] as $property) {
            if ('widget' === $property['hydra:title']) {
                return $property['hydra:property'];
            }
        }
        self::fail('Gadget.widget is not documented');
    }

    /**
     * @param list<array<string, mixed>> $operations
     *
     * @return array<string, mixed> the operation titled `$title`
     */
    private static function operationTitled(array $operations, string $title): array
    {
        foreach ($operations as $operation) {
            if ($title === ($operation['hydra:title'] ?? null)) {
                return $operation;
            }
        }
        self::fail('no operation ' . $title);
    }

    public function testCallersSeeTheExpectedClasses(): void
    {
        $member = self::documentAs('member');
        self::assertNull(self::classOf($member, 'Widget'));
        self::assertNotNull(self::classOf($member, 'Gadget'));
        self::assertNotNull(self::classOf($member, 'Gizmo'));

        self::assertNotNull(self::classOf(self::documentAs('admin'), 'Widget'));
    }

    public function testRangeOfARelationToAHiddenClassIsDropped(): void
    {
        self::assertSame(
            ['@id' => '#Gadget/widget', '@type' => 'hydra:Link', 'domain' => '#Gadget', 'label' => 'widget', 'owl:maxCardinality' => 1],
            self::widgetRelation(self::documentAs('member')),
            'the property stays, its range goes',
        );
        self::assertSame('#Widget', self::widgetRelation(self::documentAs('admin'))['range']);
    }

    public function testExpectsOfACustomActionWithAHiddenInputTypeIsDropped(): void
    {
        $member = self::documentAs('member');
        $attach = self::operationTitled(self::classOf($member, 'Gadget')['hydra:supportedOperation'], 'gadget_attach');
        $import = self::operationTitled(self::entrypointOperationsOf($member, '#Entrypoint/gadget'), 'gadget_import');
        foreach ([$attach, $import] as $operation) {
            self::assertArrayNotHasKey('hydra:expects', $operation, $operation['hydra:title']);
            self::assertArrayNotHasKey('expects', $operation, $operation['hydra:title']);
            self::assertSame('owl:Nothing', $operation['hydra:returns'], $operation['hydra:title']);
        }
        self::assertSame('PATCH', $attach['hydra:method']);
        self::assertSame('/api/gadgets/{id}/attach', $attach['hydra:uriTemplate']);

        $admin = self::documentAs('admin');
        self::assertSame('Widget', self::operationTitled(self::classOf($admin, 'Gadget')['hydra:supportedOperation'], 'gadget_attach')['hydra:expects']);
        self::assertSame('Widget', self::operationTitled(self::entrypointOperationsOf($admin, '#Entrypoint/gadget'), 'gadget_import')['hydra:expects']);
    }

    public function testSuperclassThatIsHiddenIsDropped(): void
    {
        $member = self::classOf(self::documentAs('member'), 'Gizmo');
        self::assertArrayNotHasKey('subClassOf', $member);
        self::assertSame(['GET /api/gizmos/{id}'], self::operationKeys($member['hydra:supportedOperation']));

        self::assertSame('#Widget', self::classOf(self::documentAs('admin'), 'Gizmo')['subClassOf']);
    }

    public function testReferencesToVisibleClassesStay(): void
    {
        $member = self::documentAs('member');
        $admin = self::documentAs('admin');

        // the error classes are never removed, `Error` stays their superclass
        foreach (['Error', 'ConstraintViolation'] as $title) {
            self::assertSame('Error', self::classOf($member, $title)['subClassOf'] ?? null, $title);
            self::assertSame(self::classOf($admin, $title), self::classOf($member, $title), $title);
        }
        $post = self::operationTitled(self::entrypointOperationsOf($member, '#Entrypoint/ticket'), 'postTicket');
        self::assertSame('Ticket', $post['hydra:expects']);
        self::assertSame('Ticket', $post['hydra:returns']);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<array<string, mixed>>
     */
    private static function entrypointOperationsOf(array $document, string $id): array
    {
        foreach (self::classOf($document, 'Entrypoint')['hydra:supportedProperty'] as $property) {
            if ($id === $property['hydra:property']['@id']) {
                return $property['hydra:property']['hydra:supportedOperation'];
            }
        }
        self::fail($id . ' is not documented');
    }
}
