<?php

/*
 * This file is part of the Austral Entity Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Austral\EntityBundle\Tests\Repository;

use Austral\EntityBundle\Repository\EntityRepository;
use Austral\EntityBundle\Tests\Fixtures\Note;
use Austral\EntityBundle\Tests\Fixtures\NoteRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\PDO\PgSQL\Driver;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every callable given to the repository is called with the query builder, whatever its form:
 * a filter that is ignored returns, or deletes, the whole table.
 */
#[CoversClass(EntityRepository::class)]
final class EntityRepositoryTest extends TestCase
{
  private EntityManager $doctrine;

  private NoteRepository $repository;

  /**
   * @var string
   */
  private string $title = 'Second';

  protected function setUp(): void
  {
    $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__).'/Fixtures'], true);
    $config->enableNativeLazyObjects(true);
    $this->doctrine = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config);
    new SchemaTool($this->doctrine)->createSchema([$this->doctrine->getClassMetadata(Note::class)]);
    foreach (['a' => 'First', 'b' => 'Second', 'c' => 'Third'] as $id => $title)
    {
      $this->doctrine->persist(new Note($id, $title));
    }
    $this->doctrine->flush();
    $this->doctrine->clear();
    $repository = $this->doctrine->getRepository(Note::class);
    self::assertInstanceOf(NoteRepository::class, $repository);
    $this->repository = $repository;
  }

  /**
   * Each callable keeps only the note "Second".
   *
   * @return iterable<string, array{callable(QueryBuilder): void}>
   */
  public static function filters(): iterable
  {
    $filter = new TitleFilter('Second');

    yield 'closure' => [function (QueryBuilder $queryBuilder): void {
      $queryBuilder->andWhere('root.title = :title')->setParameter('title', 'Second');
    }];
    yield 'static closure' => [static function (QueryBuilder $queryBuilder): void {
      $queryBuilder->andWhere('root.title = :title')->setParameter('title', 'Second');
    }];
    yield 'invokable object' => [$filter];
    yield 'callable array' => [[$filter, 'apply']];
    yield 'first-class callable' => [$filter->apply(...)];
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testSelectByClosure(callable $filter): void
  {
    self::assertSame(['b'], $this->ids($this->repository->selectByClosure($filter)));
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testSelectAll(callable $filter): void
  {
    self::assertSame(['b'], $this->ids($this->repository->selectAll(closure: $filter)));
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testCountAll(callable $filter): void
  {
    self::assertSame(1, $this->repository->countAll($filter));
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testRetrieveByKey(callable $filter): void
  {
    self::assertSame('b', $this->repository->retrieveByKey('id', 'b', $filter)?->getId());
    self::assertNull($this->repository->retrieveByKey('id', 'a', $filter), 'The filter is added to the condition on the key.');
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testRetrieveByClosure(callable $filter): void
  {
    self::assertSame('b', $this->repository->retrieveByClosure($filter)?->getId());
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testPaginatorByClosure(callable $filter): void
  {
    $result = $this->repository->paginatorByClosure($filter);

    self::assertNull($result->getException());
    self::assertSame(1, $result->getCount());
    self::assertSame(['b'], $this->ids($result->getObjects()));
  }

  public function testWithoutClosureNothingIsFiltered(): void
  {
    self::assertSame(['a', 'b', 'c'], $this->ids($this->repository->selectByClosure(null)));
    self::assertCount(3, $this->repository->selectAll());
    self::assertSame(3, $this->repository->countAll());
  }

  public function testThisStaysTheCallerInTheClosure(): void
  {
    $caller = null;
    $notes = $this->repository->selectByClosure(function (QueryBuilder $queryBuilder) use (&$caller): void {
      $caller = $this;
      $queryBuilder->andWhere('root.title = :title')->setParameter('title', $this->title);
    });

    self::assertSame($this, $caller);
    self::assertSame(['b'], $this->ids($notes));
  }

  /**
   * @param callable(QueryBuilder): void $filter
   */
  #[DataProvider('filters')]
  public function testDeleteByClosureDeletesOnlyTheFilteredRows(callable $filter): void
  {
    self::assertTrue($this->repository->deleteByClosure($filter));
    self::assertSame(['a', 'c'], $this->savedIds());
  }

  public function testDeleteByClosureWithoutMatchingRowDeletesNothing(): void
  {
    self::assertTrue($this->repository->deleteByClosure(new TitleFilter('Unknown')));
    self::assertSame(['a', 'b', 'c'], $this->savedIds());
  }

  public function testDeleteByClosureWithAnotherAlias(): void
  {
    $this->repository->deleteByClosure(static function (QueryBuilder $queryBuilder): void {
      $queryBuilder->where('note.title = :title')->setParameter('title', 'Second');
    }, 'note');

    self::assertSame(['a', 'c'], $this->savedIds());
  }

  /**
   * @return iterable<string, array{(callable(QueryBuilder): void)|null}>
   */
  public static function closuresWithoutCondition(): iterable
  {
    yield 'null' => [null];
    yield 'empty closure' => [function (QueryBuilder $queryBuilder): void {
    }];
    yield 'order and limit only' => [function (QueryBuilder $queryBuilder): void {
      $queryBuilder->orderBy('root.title')->setMaxResults(1);
    }];
  }

  /**
   * @param (callable(QueryBuilder): void)|null $closure
   */
  #[DataProvider('closuresWithoutCondition')]
  public function testDeleteByClosureWithoutConditionIsRefused(?callable $closure): void
  {
    $exception = null;
    try
    {
      $this->repository->deleteByClosure($closure);
    }
    catch (\LogicException $exception)
    {
    }

    self::assertSame(['a', 'b', 'c'], $this->savedIds(), 'Nothing is deleted.');
    self::assertInstanceOf(\LogicException::class, $exception);
    self::assertStringContainsString('truncate()', $exception->getMessage());
  }

  /**
   * @return iterable<string, array{AbstractPlatform, bool}>
   */
  public static function platforms(): iterable
  {
    yield 'PostgreSQL' => [new PostgreSQLPlatform(), true];
    yield 'MySQL' => [new MySQLPlatform(), false];
  }

  /**
   * The middlewares of Doctrine (logs, profiler) wrap the driver: only the platform tells the database.
   */
  #[DataProvider('platforms')]
  public function testIsPgsqlWithAWrappedDriver(AbstractPlatform $platform, bool $expected): void
  {
    $connection = $this->createStub(Connection::class);
    $connection->method('getDatabasePlatform')->willReturn($platform);
    $connection->method('getDriver')->willReturn(new class(new Driver()) extends AbstractDriverMiddleware {});
    $doctrine = $this->createStub(EntityManagerInterface::class);
    $doctrine->method('getConnection')->willReturn($connection);

    self::assertSame($expected, new NoteRepository($doctrine, new ClassMetadata(Note::class))->isPgsql());
  }

  /**
   * @param array<array-key, object> $notes
   *
   * @return list<string>
   */
  private function ids(array $notes): array
  {
    $ids = [];
    foreach ($notes as $note)
    {
      self::assertInstanceOf(Note::class, $note);
      $ids[] = $note->getId();
    }
    sort($ids);

    return $ids;
  }

  /**
   * @return list<mixed>
   */
  private function savedIds(): array
  {
    return $this->doctrine->getConnection()->fetchFirstColumn('SELECT id FROM Note ORDER BY id');
  }
}

/**
 * @internal
 */
final class TitleFilter
{
  public function __construct(private readonly string $title)
  {
  }

  public function __invoke(QueryBuilder $queryBuilder): void
  {
    $this->apply($queryBuilder);
  }

  public function apply(QueryBuilder $queryBuilder): void
  {
    $queryBuilder->andWhere('root.title = :title')->setParameter('title', $this->title);
  }
}
