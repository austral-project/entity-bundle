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

namespace Austral\EntityBundle\Tests\Listener;

use Austral\EntityBundle\Listener\DoctrineListener;
use Austral\EntityBundle\Sanitizer\AustralHtmlSanitizer;
use Austral\EntityBundle\Sanitizer\AustralTextSanitizer;
use Austral\EntityBundle\Services\Sanitizer;
use Austral\EntityBundle\Tests\Fixtures\TextEntity;
use Doctrine\Common\EventManager;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The values are read in the database: a sanitized entity is not enough, Doctrine must save its new values.
 */
#[CoversClass(DoctrineListener::class)]
final class DoctrineListenerTest extends TestCase
{
  private EntityManager $doctrine;

  protected function setUp(): void
  {
    $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__).'/Fixtures'], true);
    $config->enableNativeLazyObjects(true);
    $eventManager = new EventManager();
    $listener = new DoctrineListener(new Sanitizer([new AustralHtmlSanitizer(), new AustralTextSanitizer()]));
    $eventManager->addEventListener([Events::prePersist, Events::preUpdate, Events::onFlush], $listener);
    $this->doctrine = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config, $eventManager);
    new SchemaTool($this->doctrine)->createSchema([$this->doctrine->getClassMetadata(TextEntity::class)]);
  }

  public function testANewEntityIsSanitized(): void
  {
    $this->doctrine->persist(new TextEntity('1', 'A <b>title</b>', '<p>Text</p><script>alert(1)</script>'));
    $this->doctrine->flush();

    self::assertSame(['title' => 'A title', 'body' => '<p>Text</p>'], $this->saved());
  }

  public function testAValueModifiedBetweenPersistAndFlushIsSanitized(): void
  {
    $entity = new TextEntity('1', 'Title');
    $this->doctrine->persist($entity);
    $entity->title = 'A <b>title</b>';
    $entity->body = '<p>Text</p><script>alert(1)</script>';
    $this->doctrine->flush();

    self::assertSame(['title' => 'A title', 'body' => '<p>Text</p>'], $this->saved());
    self::assertSame('A title', $entity->title);
  }

  public function testAnUpdateIsSanitized(): void
  {
    $entity = new TextEntity('1', 'Title', '<p>Text</p>');
    $this->doctrine->persist($entity);
    $this->doctrine->flush();
    $entity->title = 'New <b>title</b>';
    $entity->body = '<p>New text</p><script>alert(1)</script>';
    $this->doctrine->flush();

    self::assertSame(['title' => 'New title', 'body' => '<p>New text</p>'], $this->saved());
  }

  public function testTheHtmlIsKept(): void
  {
    $html = '<h2>Title</h2><p>A <strong>text</strong> and a <a href="/contact">link</a></p>';
    $entity = new TextEntity('1');
    $this->doctrine->persist($entity);
    $entity->body = $html;
    $this->doctrine->flush();

    self::assertSame(['title' => null, 'body' => $html], $this->saved());
  }

  /**
   * @return array<string, mixed>|false
   */
  private function saved(): array|false
  {
    return $this->doctrine->getConnection()->fetchAssociative('SELECT title, body FROM TextEntity WHERE id = 1');
  }
}
