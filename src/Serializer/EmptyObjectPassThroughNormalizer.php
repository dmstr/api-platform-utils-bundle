<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:30:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Serializer;

use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Returns an {@see EmptyObject} unchanged when already normalised data is
 * normalised again (an embedded resource inside its parent). Without it the
 * Serializer would iterate the object and return `[]`.
 */
final class EmptyObjectPassThroughNormalizer implements NormalizerInterface
{
    public function normalize(mixed $data, ?string $format = null, array $context = []): \ArrayObject
    {
        \assert($data instanceof EmptyObject);

        return $data;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof EmptyObject;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [EmptyObject::class => true];
    }
}
