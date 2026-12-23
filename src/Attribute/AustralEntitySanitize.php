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

namespace Austral\EntityBundle\Attribute;

/**
 * Sanitizes the (string) value of the property before it is saved to the database,
 * with the named sanitizer configuration:
 * - "text": a plain text, its tags are removed, the other characters are kept as typed (the template escapes it);
 * - "html", "default": HTML, printed with |raw by the template.
 *
 * Example: #[AustralEntitySanitize('text')]
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 *
 * @final
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class AustralEntitySanitize extends AustralEntityAttribute
{
  /**
   * @param string $config name of the sanitizer configuration
   */
  public function __construct(public string $config = 'default')
  {
  }
}
