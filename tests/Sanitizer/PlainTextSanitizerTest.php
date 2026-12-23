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

use Austral\EntityBundle\Sanitizer\AustralTextSanitizer;
use Austral\EntityBundle\Sanitizer\PlainTextSanitizer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule "text": the tags are removed, the text is kept as typed and never changes when it is saved again.
 */
#[CoversClass(AustralTextSanitizer::class)]
#[CoversClass(PlainTextSanitizer::class)]
final class PlainTextSanitizerTest extends TestCase
{
  /**
   * @return iterable<string, array{string, string}>
   */
  public static function texts(): iterable
  {
    yield 'accents, quotes and ampersand' => ['L\'été & "co"', 'L\'été & "co"'];
    yield 'less than' => ['a < b, I <3 you, 5<6', 'a < b, I <3 you, 5<6'];
    yield 'entity typed' => ['&lt;b&gt; &amp;', '&lt;b&gt; &amp;'];
    yield 'URL' => ['/list?a=1&b=2', '/list?a=1&b=2'];
    yield 'tags' => ["A <strong class=\"x\">title</strong><br/>\nnext", "A title\nnext"];
    yield 'script' => ['A<script>alert(1)</script><img src=x onerror=alert(1)>', 'A'];
    yield 'nested tags' => ['<scr<b>ipt>x', 'x'];
    yield 'comment' => ['A<!-- <b> -->B', 'AB'];
  }

  #[DataProvider('texts')]
  public function testTheText(string $typed, string $saved): void
  {
    $sanitizer = new AustralTextSanitizer()->getSanitizer();

    self::assertSame($saved, $sanitizer->sanitize($typed));
    self::assertSame($saved, $sanitizer->sanitize($saved), 'A second save changes nothing.');
  }
}
