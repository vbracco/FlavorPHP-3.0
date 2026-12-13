<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecurityHelperTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function cleaned(): iterable
    {
        yield 'event handler' => ['<img src=x onerror=alert(1)>hola', '<img src="x">hola'];
        yield 'script and allowed tags' => ['<p onclick="x()">Hola <b>mundo</b> ñ</p><script>alert(1)</script>', '<p>Hola <b>mundo</b> ñ</p>'];
        yield 'javascript url' => ['<a href="javascript:alert(1)">x</a>', '<a>x</a>'];
        yield 'url with tab in the scheme' => ['<a href="java&#x09;script:alert(1)">x</a>', '<a>x</a>'];
        yield 'data url in an image' => ['<img src="data:image/svg+xml;base64,AAA">', '<img>'];
        yield 'safe links get rel' => ['<a href="https://e.com" target="_blank">w</a>', '<a href="https://e.com" rel="nofollow noopener">w</a>'];
        yield 'relative link' => ['<a href="/posts/1">z</a>', '<a href="/posts/1" rel="nofollow noopener">z</a>'];
        yield 'svg, style and comments' => ['<svg><script>alert(1)</script></svg><style>b{}</style><!-- c --><u>u</u>', 'u'];
        yield 'plain text is escaped' => ['a & <3', 'a &amp; &lt;3'];
        yield 'style attribute' => ['<span style="background:url(javascript:x)">s</span>', '<span>s</span>'];
    }

    #[DataProvider('cleaned')]
    public function testCleansHtml(string $input, string $expected): void
    {
        self::assertSame($expected, \Flavor\Helper\Security::getInstance()->clean($input));
    }

    public function testStrictModeAllowsFewerTags(): void
    {
        self::assertSame('Hola <b>mundo</b>', \Flavor\Helper\Security::getInstance()->clean('<p>Hola <b>mundo</b></p>', true));
    }

    public function testCleansStringValuesOfAnArray(): void
    {
        self::assertSame(
            ['a' => '<b>x</b>', 'n' => 5],
            \Flavor\Helper\Security::getInstance()->clean(['a' => '<b onclick="y">x</b>', 'n' => 5])
        );
    }
}
