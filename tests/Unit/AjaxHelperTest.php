<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AjaxHelperTest extends TestCase
{
    public function testBuildsUrlsFromTheConfiguredBasePath(): void
    {
        self::assertSame('/posts/list', (new \Flavor\Helper\Ajax())->getPath('posts/list'));
    }
}
