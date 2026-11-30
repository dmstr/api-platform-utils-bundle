<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use PHPUnit\Framework\TestCase;

final class GrantSetTest extends TestCase
{
    public function testHashIsIndependentOfOrder(): void
    {
        $a = new GrantSet(['security:a' => true, 'access_control:rule:0' => false, 'security:b' => false]);
        $b = new GrantSet(['security:b' => false, 'security:a' => true, 'access_control:rule:0' => false]);

        self::assertSame($a->hash(), $b->hash());
        self::assertSame($a->decisions(), $b->decisions());
    }

    public function testHashDependsOnDecisionsOnly(): void
    {
        $decisions = ['security:a' => true, 'security:b' => false];

        $a = new GrantSet($decisions, ['/x' => ['GET' => ['security:a']]]);
        $b = new GrantSet($decisions, ['/y' => ['POST' => ['security:b']]]);
        $flipped = new GrantSet(['security:a' => true, 'security:b' => true]);
        $fewer = new GrantSet(['security:a' => true]);

        self::assertSame($a->hash(), $b->hash());
        self::assertNotSame($a->hash(), $flipped->hash());
        self::assertNotSame($a->hash(), $fewer->hash());
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $a->hash());
    }

    public function testLookupRequiresAllKeys(): void
    {
        $grantSet = new GrantSet(
            ['security:a' => true, 'security:b' => false],
            ['/x' => ['GET' => ['security:a'], 'post' => ['security:a', 'security:b'], 'DELETE' => []]],
        );

        self::assertTrue($grantSet->isGranted('/x', 'GET'));
        self::assertTrue($grantSet->isGranted('/x', 'get'));
        self::assertFalse($grantSet->isGranted('/x', 'POST'));
        self::assertTrue($grantSet->isGranted('/x', 'DELETE'), 'no key: nothing restricts');
    }

    public function testUnknownPathIsDeniedAndUnknownWebhookIsKept(): void
    {
        $grantSet = new GrantSet(['security:a' => false], [], ['hook' => ['POST' => ['security:a']]]);

        self::assertFalse($grantSet->isGranted('/unknown', 'GET'));
        self::assertFalse($grantSet->isWebhookGranted('hook', 'POST'));
        self::assertTrue($grantSet->isWebhookGranted('other', 'POST'));
    }

    public function testKeyWithoutDecisionIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new GrantSet([], ['/x' => ['GET' => ['security:missing']]]);
    }
}
