<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ViewsTest extends TestCase
{
    private const DIR = 'flavor_tests';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = Absolute_Path . APPDIR . DIRSEP . 'views' . DIRSEP . self::DIR;
        @mkdir($this->directory);
        file_put_contents($this->directory . DIRSEP . 'show.php', '<h1><?php echo e($title); ?></h1><?php echo $this->escape($path); ?>');
    }

    protected function tearDown(): void
    {
        @unlink($this->directory . DIRSEP . 'show.php');
        @rmdir($this->directory);
    }

    public function testAViewVariableCannotChangeTheIncludedFile(): void
    {
        $views = \Flavor\Container\Container::getDefault()->make(\Flavor\View\View::class);
        $views->__set('title', '<Hola>');
        $views->__set('path', '/etc/passwd'); // views has a protected $path: this is a view variable

        self::assertSame('<h1>&lt;Hola&gt;</h1>/etc/passwd', $views->fetch(self::DIR . '.show'));
    }
}
