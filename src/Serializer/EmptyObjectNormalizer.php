<?php
// file generated with AI assistance: Claude Code - 2026-12-21 23:58:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Serializer;

use Dmstr\ApiPlatformUtils\Service\EmptyObjectPathResolver;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerAwareInterface;

/**
 * Serialises an empty map as `{}` where the schema says `type: object`.
 *
 * A JSON column mapped to a PHP `array` comes out as `{"a": 1}` when filled
 * and as `[]` when empty, because an empty PHP array is neither list nor
 * map. The response then violates the resource's own schema, and a client
 * that validates against it reports "must be of type object" on correct
 * data. This decorator replaces such a `[]` with an {@see EmptyObject},
 * which the JSON encoder writes as `{}`.
 *
 * Which properties are objects is decided by the schema alone
 * ({@see EmptyObjectPathResolver}); no attribute or tag is needed on the
 * resource. An empty list stays `[]`.
 *
 * Decorates the item normalizers of the formats `json` and `jsonld`. They
 * normalise every resource object, so items, collection members and embedded
 * relations are all covered. A class without object properties costs one
 * array lookup; the others one visit per object path, never a walk over the
 * normalised data.
 */
final class EmptyObjectNormalizer implements NormalizerInterface, DenormalizerInterface, SerializerAwareInterface
{
    use DecoratedItemNormalizerTrait;

    /**
     * The generic item normalizer also serves every format without one of
     * its own, and plain `normalize()` calls without a format, whose result
     * is PHP data that code may compare or store: only encoded JSON gets the
     * marker.
     */
    private const FORMATS = ['json' => true, 'jsonld' => true];

    /** Namespace marker of Doctrine proxy classes (ORM < 3 without native lazy objects). */
    private const PROXY_MARKER = '\\__CG__\\';

    public function __construct(
        private readonly NormalizerInterface $decorated,
        private readonly EmptyObjectPathResolver $pathResolver,
    ) {
    }

    public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
    {
        $normalized = $this->decorated->normalize($data, $format, $context);

        if (!isset(self::FORMATS[$format ?? '']) || !\is_array($normalized) || !\is_object($data)) {
            return $normalized;
        }

        foreach ($this->pathResolver->resolve(self::classOf($data)) as $path) {
            $node = &$normalized;
            foreach ($path as $key) {
                if (!\is_array($node) || !\array_key_exists($key, $node)) {
                    continue 2;
                }
                $node = &$node[$key];
            }
            if ([] === $node) {
                $node = new EmptyObject();
            }
        }
        unset($node);

        return $normalized;
    }

    private static function classOf(object $data): string
    {
        $class = $data::class;
        $marker = strrpos($class, self::PROXY_MARKER);

        return false === $marker ? $class : substr($class, $marker + \strlen(self::PROXY_MARKER));
    }
}
