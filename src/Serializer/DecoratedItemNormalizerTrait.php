<?php
// file generated with AI assistance: Claude Code - 2026-12-21 23:55:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Serializer;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * Everything a decorator of one of API Platform's item normalizers has to
 * pass through unchanged: the item normalizer is normalizer, denormalizer
 * and serializer-aware in one service, and the decorator replaces that
 * service, so it has to be all three as well.
 *
 * `supportsNormalization()` and `getSupportedTypes()` are delegated as they
 * are, which keeps the Serializer's per-type normalizer cache intact.
 *
 * The using class declares `private readonly NormalizerInterface $decorated`
 * and implements {@see NormalizerInterface}, {@see DenormalizerInterface}
 * and {@see SerializerAwareInterface}.
 */
trait DecoratedItemNormalizerTrait
{
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->decorated->supportsNormalization($data, $format, $context);
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (!$this->decorated instanceof DenormalizerInterface) {
            throw new \LogicException(\sprintf('The decorated normalizer must implement "%s".', DenormalizerInterface::class));
        }

        return $this->decorated->denormalize($data, $type, $format, $context);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return $this->decorated instanceof DenormalizerInterface
            && $this->decorated->supportsDenormalization($data, $type, $format, $context);
    }

    public function getSupportedTypes(?string $format): array
    {
        return $this->decorated->getSupportedTypes($format);
    }

    public function setSerializer(SerializerInterface $serializer): void
    {
        if ($this->decorated instanceof SerializerAwareInterface) {
            $this->decorated->setSerializer($serializer);
        }
    }
}
