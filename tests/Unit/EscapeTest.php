<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EscapeTest extends TestCase
{
    public function testEscapesHtmlAndBothQuotes(): void
    {
        self::assertSame('&lt;a href=&quot;x&quot; title=&apos;y&apos;&gt;&amp;&lt;/a&gt;', e('<a href="x" title=\'y\'>&</a>'));
    }

    public function testKeepsUtf8AndReplacesInvalidBytes(): void
    {
        self::assertSame('ñandú €', e('ñandú €'));
        self::assertSame("a\u{FFFD}b", e("a\xC3b"));
    }

    public function testScalarsAndNull(): void
    {
        self::assertSame('', e(null));
        self::assertSame('5', e(5));
        self::assertSame('1', e(true));
        self::assertSame('', e(false));
    }
}
