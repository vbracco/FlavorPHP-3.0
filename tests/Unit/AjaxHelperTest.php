<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AjaxHelperTest extends TestCase
{
    public function testBuildsUrlsFromTheConfiguredBasePath(): void
    {
        self::assertSame('/posts/list', (\Flavor\Container\Container::getDefault()->make(\Flavor\Helper\Ajax::class))->getPath('posts/list'));
    }
}
