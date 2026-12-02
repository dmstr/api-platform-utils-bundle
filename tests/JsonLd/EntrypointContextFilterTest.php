<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:38:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\JsonLd;

use ApiPlatform\Hydra\Serializer\EntrypointNormalizer;
use ApiPlatform\JsonLd\ContextBuilder;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use ApiPlatform\Metadata\Resource\ResourceNameCollection;
use ApiPlatform\Metadata\UrlGeneratorInterface;
use Dmstr\ApiPlatformUtils\JsonLd\EntrypointContextFilter;
use Dmstr\ApiPlatformUtils\Serializer\EntrypointLinkFilterNormalizer;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Unit tests of {@see EntrypointContextFilter} on API Platform's real
 * {@see ContextBuilder} and real Hydra {@see EntrypointNormalizer} over
 * fixed metadata:
 *
 * - `Notice`: one collection operation, linked;
 * - `Hidden`: its only collection operation is hidden from Hydra
 *   (`hideHydraOperation: true`), so the JSON-LD entrypoint never links it
 *   (HAL and JSON:API would);
 * - `Plaque`: an item operation only.
 */
final class EntrypointContextFilterTest extends TestCase
{
    private const array BASE = [
        '@vocab' => '/api/docs.jsonld#',
        'hydra' => 'http://www.w3.org/ns/hydra/core#',
    ];

    private const array NOTICE_ENTRY = ['@id' => 'Entrypoint/notice', '@type' => '@id'];

    public function testUnfilteredContextListsEveryResource(): void
    {
        // precondition of the tests below: API Platform's own context
        self::assertSame(['@vocab', 'hydra', 'notice', 'hidden', 'plaque'], array_keys(self::innerBuilder()->getEntrypointContext()));
    }

    public function testKeepsOnlyKeysTheJsonLdEntrypointLinks(): void
    {
        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), self::hydraNormalizer());

        self::assertSame(self::BASE + ['notice' => self::NOTICE_ENTRY], $filter->getEntrypointContext());
    }

    public function testCollectionHiddenFromHydraOnlyHasNoKey(): void
    {
        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), self::hydraNormalizer());

        self::assertArrayNotHasKey('hidden', $filter->getEntrypointContext());
        self::assertArrayNotHasKey('plaque', $filter->getEntrypointContext());
    }

    public function testWithoutRequestTheLinkFilterLeavesOnlyTheBaseEntries(): void
    {
        $linkFilter = new EntrypointLinkFilterNormalizer(
            self::hydraNormalizer(),
            new OperationAccessDecider(new OperationSecurityEvaluator()),
            self::metadataFactory(),
            self::createStub(RouterInterface::class),
            new RequestStack(),
        );
        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), $linkFilter);

        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    public function testThrowingNormalizerLeavesOnlyTheBaseEntries(): void
    {
        $normalizer = self::createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willThrowException(new \LogicException('boom'));

        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), $normalizer);

        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    public function testThrowingNameCollectionLeavesOnlyTheBaseEntries(): void
    {
        $names = self::createStub(ResourceNameCollectionFactoryInterface::class);
        $names->method('create')->willThrowException(new \RuntimeException('boom'));

        $filter = new EntrypointContextFilter(self::innerBuilder(), $names, self::hydraNormalizer());

        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    public function testNonArrayNormalizationLeavesOnlyTheBaseEntries(): void
    {
        $normalizer = self::createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturn(new \ArrayObject(['notice' => '/api/notices']));

        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), $normalizer);

        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    public function testMissingNormalizerLeavesOnlyTheBaseEntries(): void
    {
        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory());

        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    public function testAtMembersAndUnknownKeysOfTheEntrypointAllowNothing(): void
    {
        $normalizer = self::createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturn([
            '@context' => '/api/contexts/Entrypoint',
            '@id' => '/api',
            '@type' => 'Entrypoint',
            'hydra' => '/api/hydra',
            'unknown' => '/api/unknown',
            'notice' => '/api/notices',
        ]);

        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), $normalizer);

        // the base entry `hydra` keeps its own value
        self::assertSame(self::BASE + ['notice' => self::NOTICE_ENTRY], $filter->getEntrypointContext());
    }

    public function testEntrypointContextForwardsTheReferenceType(): void
    {
        $inner = new RecordingContextBuilder();
        $filter = new EntrypointContextFilter($inner, self::nameCollectionFactory(), null);

        $filter->getEntrypointContext(UrlGeneratorInterface::ABS_URL);
        $filter->getEntrypointContext();

        self::assertSame([
            ['getBaseContext', [UrlGeneratorInterface::ABS_URL]],
            ['getEntrypointContext', [UrlGeneratorInterface::ABS_URL]],
            ['getBaseContext', []],
            ['getEntrypointContext', []],
        ], $inner->calls);
    }

    public function testEveryOtherMethodDelegatesUnchanged(): void
    {
        $inner = new RecordingContextBuilder();
        $filter = new EntrypointContextFilter($inner, self::nameCollectionFactory(), self::hydraNormalizer());
        $operation = new Get(shortName: 'Notice');
        $object = new \stdClass();

        self::assertSame(['getBaseContext'], $filter->getBaseContext());
        self::assertSame(['getBaseContext'], $filter->getBaseContext(UrlGeneratorInterface::ABS_PATH));
        self::assertSame(['getResourceContext'], $filter->getResourceContext('App\\Notice'));
        self::assertSame(['getResourceContext'], $filter->getResourceContext('App\\Notice', UrlGeneratorInterface::ABS_URL));
        self::assertSame('getResourceContextUri', $filter->getResourceContextUri('App\\Notice'));
        self::assertSame('getResourceContextUri', $filter->getResourceContextUri('App\\Notice', null));
        self::assertSame(['getAnonymousResourceContext'], $filter->getAnonymousResourceContext($object, ['iri' => '/x'], UrlGeneratorInterface::ABS_URL));
        self::assertSame('getResourceContextUriFromOperation', $filter->getResourceContextUriFromOperation($operation));
        self::assertSame(['getResourceContextFromOperation'], $filter->getResourceContextFromOperation($operation, 'App\\Notice'));

        self::assertSame([
            ['getBaseContext', []],
            ['getBaseContext', [UrlGeneratorInterface::ABS_PATH]],
            ['getResourceContext', ['App\\Notice']],
            ['getResourceContext', ['App\\Notice', UrlGeneratorInterface::ABS_URL]],
            ['getResourceContextUri', ['App\\Notice']],
            ['getResourceContextUri', ['App\\Notice', null]],
            ['getAnonymousResourceContext', [$object, ['iri' => '/x'], UrlGeneratorInterface::ABS_URL]],
            ['getResourceContextUriFromOperation', [$operation]],
            ['getResourceContextFromOperation', [$operation, 'App\\Notice']],
        ], $inner->calls);
    }

    public function testKeepsNoStateBetweenCalls(): void
    {
        $allowed = ['notice' => '/api/notices'];
        $normalizer = self::createStub(NormalizerInterface::class);
        $normalizer->method('normalize')->willReturnCallback(static function () use (&$allowed): array {
            return $allowed;
        });
        $filter = new EntrypointContextFilter(self::innerBuilder(), self::nameCollectionFactory(), $normalizer);

        self::assertArrayHasKey('notice', $filter->getEntrypointContext());
        $allowed = [];
        self::assertSame(self::BASE, $filter->getEntrypointContext());
    }

    private static function innerBuilder(): ContextBuilder
    {
        $urlGenerator = self::createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/api/docs.jsonld');

        return new ContextBuilder(
            self::nameCollectionFactory(),
            self::metadataFactory(),
            self::createStub(PropertyNameCollectionFactoryInterface::class),
            self::createStub(PropertyMetadataFactoryInterface::class),
            $urlGenerator,
        );
    }

    private static function hydraNormalizer(): EntrypointNormalizer
    {
        $iriConverter = self::createStub(IriConverterInterface::class);
        $iriConverter->method('getIriFromResource')->willReturnCallback(
            static fn (object|string $resource, int $referenceType = UrlGeneratorInterface::ABS_PATH, ?Operation $operation = null): string => '/api/' . strtolower((string) $operation?->getShortName()) . 's',
        );
        $urlGenerator = self::createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/api');

        return new EntrypointNormalizer(self::metadataFactory(), $iriConverter, $urlGenerator);
    }

    private static function nameCollectionFactory(): ResourceNameCollectionFactoryInterface
    {
        $factory = self::createStub(ResourceNameCollectionFactoryInterface::class);
        $factory->method('create')->willReturn(new ResourceNameCollection(['App\\Notice', 'App\\Hidden', 'App\\Plaque']));

        return $factory;
    }

    private static function metadataFactory(): ResourceMetadataCollectionFactoryInterface
    {
        $resources = [
            'App\\Notice' => [new GetCollection(name: 'notices', shortName: 'Notice', class: 'App\\Notice')],
            'App\\Hidden' => [new GetCollection(name: 'hiddens', shortName: 'Hidden', class: 'App\\Hidden', hideHydraOperation: true)],
            'App\\Plaque' => [new Get(name: 'plaque', shortName: 'Plaque', class: 'App\\Plaque')],
        ];

        $factory = self::createStub(ResourceMetadataCollectionFactoryInterface::class);
        $factory->method('create')->willReturnCallback(static function (string $resourceClass) use ($resources): ResourceMetadataCollection {
            $operations = [];
            foreach ($resources[$resourceClass] ?? [] as $operation) {
                $operations[(string) $operation->getName()] = $operation;
            }
            $shortName = substr($resourceClass, (int) strrpos($resourceClass, '\\') + 1);

            return new ResourceMetadataCollection($resourceClass, [
                new ApiResource(shortName: $shortName, class: $resourceClass, operations: $operations),
            ]);
        });

        return $factory;
    }
}
