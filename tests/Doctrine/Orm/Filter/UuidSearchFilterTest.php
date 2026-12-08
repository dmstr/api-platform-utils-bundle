<?php
// file generated with AI assistance: Claude Code - 2026-12-08 12:40:16 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Doctrine\Orm\Filter;

use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\IriConverterInterface;
use Dmstr\ApiPlatformUtils\Doctrine\Orm\Filter\UuidSearchFilter;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\AutoOrder\Book;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * The decorator re-binds UUID parameters left behind by the SearchFilter so
 * they match the column representation of the Doctrine bridge's UID types:
 * BINARY(16) on MySQL/MariaDB, a native `uuid` column on PostgreSQL. Binding
 * an `IN (...)` list as binary on PostgreSQL fails (`invalid input syntax for
 * type uuid`), so the array binding must follow the platform.
 *
 * The inner SearchFilter gets no filters; the parameters it would have set
 * are put on the QueryBuilder up front.
 */
final class UuidSearchFilterTest extends TestCase
{
    private const FIRST = '0192f0c6-8a8e-7c8e-9b1a-3f4c5d6e7f80';
    private const SECOND = '0192f0c6-8a8e-7c8e-9b1a-3f4c5d6e7f81';

    public function testSingleValueIsBoundWithTheUuidTypeOnMysql(): void
    {
        $parameter = $this->applyWith(new MySQLPlatform(), Uuid::fromString(self::FIRST));

        self::assertEquals(Uuid::fromString(self::FIRST), $parameter->getValue());
        self::assertSame('uuid', $parameter->getType());
    }

    public function testSingleValueIsBoundWithTheUuidTypeOnPostgresql(): void
    {
        $parameter = $this->applyWith(new PostgreSQLPlatform(), Uuid::fromString(self::FIRST));

        self::assertEquals(Uuid::fromString(self::FIRST), $parameter->getValue());
        self::assertSame('uuid', $parameter->getType());
    }

    public function testMultipleValuesAreBoundAsBinaryOnMysql(): void
    {
        $parameter = $this->applyWith(new MySQLPlatform(), [Uuid::fromString(self::FIRST), Uuid::fromString(self::SECOND)]);

        self::assertSame(
            [Uuid::fromString(self::FIRST)->toBinary(), Uuid::fromString(self::SECOND)->toBinary()],
            $parameter->getValue(),
        );
        self::assertSame(ArrayParameterType::BINARY, $parameter->getType());
    }

    public function testMultipleValuesAreBoundAsBinaryOnMariadb(): void
    {
        $parameter = $this->applyWith(new MariaDBPlatform(), [Uuid::fromString(self::FIRST), Uuid::fromString(self::SECOND)]);

        self::assertSame(
            [Uuid::fromString(self::FIRST)->toBinary(), Uuid::fromString(self::SECOND)->toBinary()],
            $parameter->getValue(),
        );
        self::assertSame(ArrayParameterType::BINARY, $parameter->getType());
    }

    public function testMultipleValuesAreBoundAsRfc4122StringsOnPostgresql(): void
    {
        $parameter = $this->applyWith(new PostgreSQLPlatform(), [Uuid::fromString(self::FIRST), Uuid::fromString(self::SECOND)]);

        self::assertSame([self::FIRST, self::SECOND], $parameter->getValue());
        self::assertSame(ArrayParameterType::STRING, $parameter->getType());
    }

    public function testSingleElementArrayIsBoundAsRfc4122StringOnPostgresql(): void
    {
        $parameter = $this->applyWith(new PostgreSQLPlatform(), [Uuid::fromString(self::FIRST)]);

        self::assertSame([self::FIRST], $parameter->getValue());
        self::assertSame(ArrayParameterType::STRING, $parameter->getType());
    }

    public function testNonUuidParametersAreLeftAlone(): void
    {
        $parameter = $this->applyWith(new PostgreSQLPlatform(), ['a', 'b']);

        self::assertSame(['a', 'b'], $parameter->getValue());
        self::assertSame(ArrayParameterType::STRING, $parameter->getType());
    }

    public function testAlreadyConvertedArrayIsNotConvertedTwice(): void
    {
        $queryBuilder = $this->queryBuilder(new PostgreSQLPlatform());
        $queryBuilder->setParameter('id_p1', [Uuid::fromString(self::FIRST)]);

        // Several SearchFilter decorators walk the same QueryBuilder.
        $this->apply($queryBuilder);
        $this->apply($queryBuilder);

        $parameter = $queryBuilder->getParameter('id_p1');
        self::assertSame([self::FIRST], $parameter->getValue());
        self::assertSame(ArrayParameterType::STRING, $parameter->getType());
    }

    private function applyWith(AbstractPlatform $platform, mixed $value): Parameter
    {
        $queryBuilder = $this->queryBuilder($platform);
        $queryBuilder->setParameter('id_p1', $value);

        $this->apply($queryBuilder);

        $parameter = $queryBuilder->getParameter('id_p1');
        self::assertNotNull($parameter);

        return $parameter;
    }

    private function apply(QueryBuilder $queryBuilder): void
    {
        $inner = new SearchFilter(
            $this->createStub(ManagerRegistry::class),
            $this->createStub(IriConverterInterface::class),
        );

        (new UuidSearchFilter($inner))->apply(
            $queryBuilder,
            $this->createStub(QueryNameGeneratorInterface::class),
            Book::class,
            null,
            ['filters' => []],
        );
    }

    private function queryBuilder(AbstractPlatform $platform): QueryBuilder
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return (new QueryBuilder($entityManager))->select('o')->from(Book::class, 'o');
    }
}
