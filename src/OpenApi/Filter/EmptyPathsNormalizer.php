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
 * Only the formats `json` and `jsonopenapi` are touched. The `yamlopenapi`
 * encoder already writes an empty array as an empty map and would write an
 * `\ArrayObject` as `null`. A non-empty `paths` is never touched.
 *
 * It decorates API Platform's `OpenApiNormalizer` directly, so API
 * Platform's own outer steps (API Gateway, OpenAPI 3.0 downgrade) receive
 * the `\ArrayObject` for an empty `paths`; both iterate it, which works the
 * same for an empty `\ArrayObject` as for an empty array.
 */
final class EmptyPathsNormalizer implements NormalizerInterface
{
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
