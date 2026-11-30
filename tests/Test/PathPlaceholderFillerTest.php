<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\PathPlaceholderFiller;
use PHPUnit\Framework\TestCase;

final class PathPlaceholderFillerTest extends TestCase
{
    public function testDefaultValueIsUuidShaped(): void
    {
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            PathPlaceholderFiller::DEFAULT_VALUE,
        );
    }

    public function testFillsEveryPlaceholderWithTheDefault(): void
    {
        $filler = new PathPlaceholderFiller();

        self::assertSame(
            '/api/owners/' . PathPlaceholderFiller::DEFAULT_VALUE . '/things/' . PathPlaceholderFiller::DEFAULT_VALUE,
            $filler->fill('/api/owners/{ownerId}/things/{id}'),
        );
    }

    public function testPathWithoutPlaceholderIsUnchanged(): void
    {
        self::assertSame('/api/things', (new PathPlaceholderFiller())->fill('/api/things'));
    }

    public function testValueByNameWinsOverPatternAndDefault(): void
    {
        $filler = new PathPlaceholderFiller(
            byName: ['id' => '42'],
            byPattern: ['/id$/i' => '7'],
        );

        self::assertSame('/api/owners/7/things/42', $filler->fill('/api/owners/{ownerId}/things/{id}'));
        self::assertSame('42', $filler->valueFor('id'));
        self::assertSame('7', $filler->valueFor('ownerId'));
        self::assertSame(PathPlaceholderFiller::DEFAULT_VALUE, $filler->valueFor('slug'));
    }

    public function testFirstMatchingPatternWins(): void
    {
        $filler = new PathPlaceholderFiller(byPattern: ['/^year$/' => '2026', '/^y/' => 'y']);

        self::assertSame('/api/stats/2026/y', $filler->fill('/api/stats/{year}/{yAxis}'));
    }

    public function testDefaultIsOverridable(): void
    {
        self::assertSame('/api/things/0', (new PathPlaceholderFiller(default: '0'))->fill('/api/things/{id}'));
    }

    public function testValuesAreUrlEncoded(): void
    {
        $filler = new PathPlaceholderFiller(byName: ['code' => 'a b/c']);

        self::assertSame('/api/codes/a%20b%2Fc', $filler->fill('/api/codes/{code}'));
    }

    public function testInvalidPatternIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PathPlaceholderFiller(byPattern: ['not a regex' => 'x']);
    }
}
