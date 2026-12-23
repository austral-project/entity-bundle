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
 * Austral Plain Text Sanitizer.
 *
 * Removes the HTML tags of a text and keeps every other character as typed ("L'été & co", "a < b"): the text is not HTML,
 * the template that prints it escapes it. The sanitizers of Symfony return HTML ("L&#039;été &amp; co"), which would be
 * escaped a second time.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class PlainTextSanitizer implements HtmlSanitizerInterface
{
  /**
   * Script and style with their content, comments, then tags: "<" followed by a letter, "/" or "!".
   */
  private const array PATTERNS = ['~<(script|style)\b[^>]*>.*?</\1\s*>~is', '~<!--.*?-->~s', '~<[/!]?[a-z][^<>]*>~i'];

  /**
   * {@inheritDoc}
   */
  public function sanitize(string $input): string
  {
    // Until nothing changes: a tag removed can make another one ("<scr<b>ipt>")
    do
    {
      $previous = $input;
      $input = preg_replace(self::PATTERNS, '', $input) ?? '';
    }
    while ($input !== $previous);

    return $input;
  }

  /**
   * {@inheritDoc}
   */
  public function sanitizeFor(string $element, string $input): string
  {
    return $this->sanitize($input);
  }
}
