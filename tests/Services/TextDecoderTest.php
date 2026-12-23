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

namespace Austral\EntityBundle\Tests\Services;

use Austral\EntityBundle\Sanitizer\AustralHtmlSanitizer;
use Austral\EntityBundle\Sanitizer\AustralTextSanitizer;
use Austral\EntityBundle\Services\Sanitizer;
use Austral\EntityBundle\Services\TextDecoder;
use Austral\EntityBundle\Tests\Fixtures\TextEntity;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The texts saved as HTML by Austral 3 are converted, the HTML and the other texts are kept.
 */
#[CoversClass(TextDecoder::class)]
final class TextDecoderTest extends TestCase
{
  public function testTheConversion(): void
  {
    $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__).'/Fixtures'], true);
    $config->enableNativeLazyObjects(true);
    $doctrine = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $config);
    new SchemaTool($doctrine)->createSchema([$doctrine->getClassMetadata(TextEntity::class)]);
    $doctrine->persist(new TextEntity('1', 'L&#039;été &amp; <strong>co</strong>', '<p>L&#039;été</p>'));
    $doctrine->persist(new TextEntity('2', 'Typed: a < b', null));
    $doctrine->persist(new TextEntity('3'));
    $doctrine->flush();
    $decoder = new TextDecoder($doctrine, new Sanitizer([new AustralHtmlSanitizer(), new AustralTextSanitizer()]));

    self::assertSame([TextEntity::class.'::title' => 1], $decoder->decode(true));
    self::assertSame('L&#039;été &amp; <strong>co</strong>', $this->titles($doctrine)[0], 'The dry run writes nothing.');

    self::assertSame([TextEntity::class.'::title' => 1], $decoder->decode());
    self::assertSame(['L\'été & co', 'Typed: a < b', null], $this->titles($doctrine));
    self::assertSame('<p>L&#039;été</p>', $doctrine->getConnection()->fetchOne('SELECT body FROM TextEntity WHERE id = 1'), 'HTML is kept.');
    self::assertSame([], $decoder->decode());
  }

  /**
   * @return list<mixed>
   */
  private function titles(EntityManager $doctrine): array
  {
    return $doctrine->getConnection()->fetchFirstColumn('SELECT title FROM TextEntity ORDER BY id');
  }
}
