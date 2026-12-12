<?php

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Keeps `paths` a JSON object when the OpenAPI document has no path.
 *
 * API Platform's `OpenApiNormalizer` turns the `Paths` model into a plain
 * PHP array (its `paths` callback), so a document without paths is encoded
 * as `"paths":[]`, while OpenAPI defines the Paths Object as a map. The
 * per-caller filter makes that document common: every caller who may
 * execute no operation gets it. This decorator replaces the empty array by
 * an empty `\ArrayObject`, which the JSON encoder writes as `{}`.
 *
 * Only the JSON formats are touched. The YAML encoder already writes an
 * empty array as an empty map and would write an `\ArrayObject` as `null`.
 * A non-empty `paths` is never touched.
 */
final class EmptyPathsNormalizer implements NormalizerInterface
{
    /**
     * `serializer.normalizer` priority: above every step of API Platform's
     * OpenAPI normalizer chain, which carry 0 and -795.
     */
    public const int PRIORITY = 16;

    /** Formats of API Platform's OpenApiNormalizer that are JSON-encoded */
    private const array JSON_FORMATS = ['json', 'jsonopenapi'];

    public function __construct(private readonly NormalizerInterface $decorated)
    {
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        $normalized = $this->decorated->normalize($data, $format, $context);

        if (\is_array($normalized) && \in_array($format, self::JSON_FORMATS, true) && [] === ($normalized['paths'] ?? null)) {
            $normalized['paths'] = new \ArrayObject();
        }

        return $normalized;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $this->decorated->supportsNormalization($data, $format, $context);
    }

    public function getSupportedTypes(?string $format): array
    {
        return $this->decorated->getSupportedTypes($format);
    }
}
