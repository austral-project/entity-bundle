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

namespace Austral\EntityBundle\Listener;

use Austral\EntityBundle\Services\Sanitizer;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;

/**
 * Sanitizes the #[AustralEntitySanitize] properties before insert and update.
 * Declared in Resources/config/services.yaml (prePersist, preUpdate and onFlush events).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @final
 */
class DoctrineListener
{
  /**
   * @param Sanitizer $sanitizer
   */
  public function __construct(protected Sanitizer $sanitizer)
  {
  }

  /**
   * @param PrePersistEventArgs $args
   *
   * @return void
   */
  public function prePersist(PrePersistEventArgs $args): void
  {
    $this->sanitizer->sanitize($args->getObject());
  }

  /**
   * In preUpdate, Doctrine has already computed the changes: updating the entity is not enough,
   * the sanitized value must be set in the changeset.
   *
   * @param PreUpdateEventArgs $args
   *
   * @return void
   */
  public function preUpdate(PreUpdateEventArgs $args): void
  {
    foreach ($this->sanitizer->sanitize($args->getObject()) as $fieldname => $value)
    {
      if ($args->hasChangedField($fieldname))
      {
        $args->setNewValue($fieldname, $value);
      }
    }
  }

  /**
   * A new entity can be modified between persist() and flush(), after prePersist: it is sanitized again,
   * and its changeset, already computed by Doctrine, is recomputed.
   *
   * @param OnFlushEventArgs $args
   *
   * @return void
   */
  public function onFlush(OnFlushEventArgs $args): void
  {
    $entityManager = $args->getObjectManager();
    $unitOfWork = $entityManager->getUnitOfWork();
    foreach ($unitOfWork->getScheduledEntityInsertions() as $entity)
    {
      if ([] !== $this->sanitizer->sanitize($entity))
      {
        $unitOfWork->recomputeSingleEntityChangeSet($entityManager->getClassMetadata($entity::class), $entity);
      }
    }
  }
}
