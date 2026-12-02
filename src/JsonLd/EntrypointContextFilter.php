<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:38:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\JsonLd;

use ApiPlatform\Documentation\Entrypoint;
use ApiPlatform\JsonLd\AnonymousContextBuilderInterface;
use ApiPlatform\JsonLd\OperationContextBuilderInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\UrlGeneratorInterface;
use Dmstr\ApiPlatformUtils\Serializer\EntrypointLinkFilterNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Filters the JSON-LD context of the API entrypoint
 * (`/api/contexts/Entrypoint`) per caller: it keeps exactly the resource
 * entries whose link the JSON-LD entrypoint (`/api`) shows the same caller,
 * plus the base entries that name no resource (`@vocab`, `hydra`).
 *
 * Decorates API Platform's JSON-LD context builder; every method except
 * {@see self::getEntrypointContext()} is delegated unchanged (class
 * contexts stay untouched). The allowed keys come from the JSON-LD
 * entrypoint normalizer as the container wires it, i.e. decorated by
 * {@see EntrypointLinkFilterNormalizer}: page and context share one
 * decision and cannot drift apart.
 *
 * Fails closed: without a normalizer, or when the normalizer or the
 * resource name collection throws or returns no array, only the base
 * entries remain. The decorator keeps no state between calls (safe in
 * worker mode).
 */
final class EntrypointContextFilter implements AnonymousContextBuilderInterface, OperationContextBuilderInterface
{
    public function __construct(
        private readonly AnonymousContextBuilderInterface&OperationContextBuilderInterface $decorated,
        private readonly ResourceNameCollectionFactoryInterface $resourceNameCollectionFactory,
        private readonly ?NormalizerInterface $entrypointNormalizer = null,
    ) {
    }

    /**
     * Base entries plus the inner entrypoint entries the caller's JSON-LD
     * entrypoint links. Arguments are forwarded as passed, so the inner
     * builder's own defaults apply.
     */
    public function getEntrypointContext(int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $arguments = \func_get_args();
        $context = $this->decorated->getBaseContext(...$arguments);
        $allowed = $this->allowedKeys();

        foreach ($this->decorated->getEntrypointContext(...$arguments) as $key => $value) {
            if (!\array_key_exists($key, $context) && isset($allowed[(string) $key])) {
                $context[$key] = $value;
            }
        }

        return $context;
    }

    public function getBaseContext(int $referenceType = UrlGeneratorInterface::ABS_URL): array
    {
        return $this->decorated->getBaseContext(...\func_get_args());
    }

    public function getResourceContext(string $resourceClass, int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        return $this->decorated->getResourceContext(...\func_get_args());
    }

    public function getResourceContextUri(string $resourceClass, ?int $referenceType = null): string
    {
        return $this->decorated->getResourceContextUri(...\func_get_args());
    }

    public function getAnonymousResourceContext(object $object, array $context = [], int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        return $this->decorated->getAnonymousResourceContext(...\func_get_args());
    }

    public function getResourceContextUriFromOperation(HttpOperation $operation, ?int $referenceType = null): string
    {
        return $this->decorated->getResourceContextUriFromOperation(...\func_get_args());
    }

    public function getResourceContextFromOperation(HttpOperation $operation, string $resourceClass, int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        return $this->decorated->getResourceContextFromOperation(...\func_get_args());
    }

    /**
     * Resource keys of the JSON-LD entrypoint as the current caller sees
     * it (members not starting with `@`); empty on any failure.
     *
     * @return array<string, true>
     */
    private function allowedKeys(): array
    {
        if (null === $this->entrypointNormalizer) {
            return [];
        }

        try {
            $entrypoint = $this->entrypointNormalizer->normalize(new Entrypoint($this->resourceNameCollectionFactory->create()), 'jsonld');
        } catch (\Throwable) {
            return [];
        }
        if (!\is_array($entrypoint)) {
            return [];
        }

        $allowed = [];
        foreach (array_keys($entrypoint) as $key) {
            $key = (string) $key;
            if (!str_starts_with($key, '@')) {
                $allowed[$key] = true;
            }
        }

        return $allowed;
    }
}
