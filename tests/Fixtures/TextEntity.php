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

use Austral\EntityBundle\Attribute\AustralEntitySanitize;
use Doctrine\ORM\Mapping as ORM;

/**
 * An entity with a plain text and a HTML text.
 */
#[ORM\Entity]
class TextEntity
{
  /**
   * TextEntity constructor
   */
  public function __construct(
    #[ORM\Id] #[ORM\Column(type: 'string', length: 40)] public string $id,
    #[AustralEntitySanitize('text')] #[ORM\Column(type: 'string', nullable: true)] public ?string $title = null,
    #[AustralEntitySanitize('html')] #[ORM\Column(type: 'text', nullable: true)] public ?string $body = null,
  ) {
  }
}
