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

namespace Austral\EntityBundle\Tests\Sanitizer;

use Austral\EntityBundle\Sanitizer\AustralDefaultSanitizer;
use Austral\EntityBundle\Sanitizer\AustralHtmlSanitizer;
use Austral\EntityBundle\Sanitizer\AustralSanitizerInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rules "html" and "default": the content of the site is kept whole, the dangerous code is removed.
 */
#[CoversClass(AustralDefaultSanitizer::class)]
#[CoversClass(AustralHtmlSanitizer::class)]
final class HtmlSanitizersTest extends TestCase
{
  /**
   * @return iterable<string, array{AustralSanitizerInterface}>
   */
  public static function sanitizers(): iterable
  {
    yield 'html' => [new AustralHtmlSanitizer()];
    yield 'default' => [new AustralDefaultSanitizer()];
  }

  #[DataProvider('sanitizers')]
  public function testALongTextIsNotCut(AustralSanitizerInterface $sanitizer): void
  {
    $html = str_repeat('<p>Lorem ipsum dolor sit amet</p>', 1000).'<p>The end</p>';
    self::assertGreaterThan(20000, \strlen($html));

    self::assertSame($html, $sanitizer->getSanitizer()->sanitize($html));
  }

  #[DataProvider('sanitizers')]
  public function testTheRelativeUrlsAreKept(AustralSanitizerInterface $sanitizer): void
  {
    $saved = $sanitizer->getSanitizer()->sanitize('<a href="/contact">Contact</a><img src="/uploads/photo.jpg" alt="Photo">');

    self::assertStringContainsString('<a href="/contact">Contact</a>', $saved);
    self::assertStringContainsString('src="/uploads/photo.jpg"', $saved);
  }

  /**
   * @return iterable<string, array{AustralSanitizerInterface, string, string}>
   */
  public static function dangerousCodes(): iterable
  {
    foreach (self::sanitizers() as $name => [$sanitizer])
    {
      yield "{$name}: script" => [$sanitizer, '<p>Text</p><script>alert(1)</script>', 'alert'];
      yield "{$name}: onerror" => [$sanitizer, '<p>Text</p><img src="/x.jpg" onerror="alert(1)">', 'onerror'];
      yield "{$name}: javascript link" => [$sanitizer, '<p>Text</p><a href="javascript:alert(1)">Link</a>', 'javascript'];
      yield "{$name}: data link" => [$sanitizer, '<p>Text</p><a href="data:text/html,alert(1)">Link</a>', 'data:'];
    }
  }

  #[DataProvider('dangerousCodes')]
  public function testTheDangerousCodeIsRemoved(AustralSanitizerInterface $sanitizer, string $html, string $removed): void
  {
    $saved = $sanitizer->getSanitizer()->sanitize($html);

    self::assertStringNotContainsString($removed, $saved);
    self::assertStringContainsString('<p>Text</p>', $saved);
  }
}
