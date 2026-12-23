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

namespace Austral\EntityBundle\Sanitizer;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

/**
 * Austral Text Sanitizer.
 *
 * Rule "text" of #[AustralEntitySanitize]: a plain text (name, title, summary, URL), whose HTML tags are removed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class AustralTextSanitizer implements AustralSanitizerInterface
{
  /**
   * Name of the rule.
   */
  public const string NAME = 'text';

  /**
   * {@inheritDoc}
   */
  public function getName(): string
  {
    return self::NAME;
  }

  /**
   * {@inheritDoc}
   */
  public function getSanitizer(): HtmlSanitizerInterface
  {
    return new PlainTextSanitizer();
  }
}
