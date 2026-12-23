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

namespace Austral\EntityBundle\Services;

use Austral\EntityBundle\Sanitizer\AustralTextSanitizer;
use Austral\EntityBundle\Sanitizer\PlainTextSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;

/**
 * Austral Text Decoder.
 *
 * Converts the values of the properties with the rule "text" saved as HTML by the rules "default" and "html"
 * ("L&#039;été" becomes "L'été"). The rows are updated without the events of Doctrine: no date nor URL is changed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class TextDecoder
{
  /**
   * TextDecoder constructor
   *
   * @param EntityManagerInterface $doctrineEntityManager
   * @param Sanitizer              $sanitizer
   */
  public function __construct(
    private readonly EntityManagerInterface $doctrineEntityManager,
    private readonly Sanitizer $sanitizer,
  ) {
  }

  /**
   * decode
   *
   * @param bool $dryRun nothing is written
   *
   * @return array<string, int> number of values converted, by "<class>::<property>"
   */
  public function decode(bool $dryRun = false): array
  {
    $counts = [];
    $this->doctrineEntityManager->wrapInTransaction(function () use ($dryRun, &$counts): void {
      foreach ($this->doctrineEntityManager->getMetadataFactory()->getAllMetadata() as $metadata)
      {
        if ($metadata->isMappedSuperclass || $metadata->isEmbeddedClass)
        {
          continue;
        }
        foreach ($this->sanitizer->propertiesOf($metadata->getName(), AustralTextSanitizer::NAME) as $property)
        {
          if (!$metadata->hasField($property) || $metadata->isInheritedField($property))
          {
            continue;
          }
          $count = $this->decodeProperty($metadata, $property, $dryRun);
          if ($count > 0)
          {
            $counts["{$metadata->getName()}::{$property}"] = $count;
          }
        }
      }
    });

    return $counts;
  }

  /**
   * decodeProperty
   *
   * @param ClassMetadata<object> $metadata
   * @param string                $property
   * @param bool                  $dryRun
   *
   * @return int
   */
  private function decodeProperty(ClassMetadata $metadata, string $property, bool $dryRun): int
  {
    $identifier = $metadata->getSingleIdentifierFieldName();
    $rows = $this->doctrineEntityManager->createQuery(
      "SELECT e.{$identifier} AS id, e.{$property} AS value FROM {$metadata->getName()} e WHERE e.{$property} LIKE '%&%' OR e.{$property} LIKE '%<%'"
    )->getArrayResult();
    $plainText = new PlainTextSanitizer();
    $count = 0;
    foreach ($rows as $row)
    {
      // The tags first: a "&lt;b&gt;" was typed as a text, it stays one
      $value = html_entity_decode($plainText->sanitize((string) $row['value']), \ENT_QUOTES | \ENT_HTML5);
      if ($value === $row['value'])
      {
        continue;
      }
      ++$count;
      if (!$dryRun)
      {
        $this->doctrineEntityManager->createQuery("UPDATE {$metadata->getName()} e SET e.{$property} = :value WHERE e.{$identifier} = :id")
          ->execute(['value' => $value, 'id' => $row['id']]);
      }
    }

    return $count;
  }
}
