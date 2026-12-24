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

namespace Austral\EntityBundle\Tests\Fixtures;

use Austral\EntityBundle\Entity\Entity;
use Doctrine\ORM\Mapping as ORM;

/**
 * Austral entity saved in database, with its own repository.
 *
 * @extends Entity<object>
 */
#[ORM\Entity(repositoryClass: NoteRepository::class)]
class Note extends Entity
{
  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(type: 'string', length: 40)]
  protected string $id = 'create';

  /**
   * @var string
   */
  #[ORM\Column(type: 'string')]
  protected string $title;

  /**
   * Note constructor
   *
   * @param string $id
   * @param string $title
   */
  public function __construct(string $id, string $title)
  {
    parent::__construct();
    $this->id = $id;
    $this->title = $title;
  }

  /**
   * @return string
   */
  public function getTitle(): string
  {
    return $this->title;
  }
}
