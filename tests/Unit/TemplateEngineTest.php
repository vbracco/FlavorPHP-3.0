<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\Container\Container;
use Flavor\View\Template\Compiler;
use Flavor\View\Template\Engine;
use Flavor\View\Template\TemplateException;
use PHPUnit\Framework\TestCase;

final class TemplateEngineTest extends TestCase
{
    private string $dir;
    private Engine $engine;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/flavor-templates-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
        $this->engine = Container::getDefault()->make(Engine::class, ['cacheDir' => $this->dir . '/compiled']);
    }

    protected function tearDown(): void
    {
        foreach (array_merge(glob($this->dir . '/compiled/*') ?: [], glob($this->dir . '/*') ?: []) as $file) {
            is_dir($file) ? rmdir($file) : unlink($file);
        }
        rmdir($this->dir);
    }

    private function template(string $source): string
    {
        $file = $this->dir . '/page.htm';
        file_put_contents($file, $source);
        return $file;
    }

    public function testCompilesOnceAndReusesTheCompiledFile(): void
    {
        $file = $this->template('<p>{name}</p>');

        self::assertSame('<p>Ana</p>', $this->engine->render($file, ['name' => 'Ana']));
        $compiled = $this->engine->compiled($file);
        self::assertSame(0600, fileperms($compiled) & 0777);
        self::assertStringNotContainsString('Ana', (string) file_get_contents($compiled));

        self::assertSame('<p>Luis</p>', $this->engine->render($file, ['name' => 'Luis']));
        self::assertSame($compiled, $this->engine->compiled($file));
    }

    public function testRecompilesWhenTheTemplateChanges(): void
    {
        $file = $this->template('a');
        $this->engine->render($file, []);
        file_put_contents($file, 'b');
        touch($file, time() + 5);

        self::assertSame('b', $this->engine->render($file, []));
    }

    public function testUnknownTagsAndCssStayAsText(): void
    {
        $file = $this->template('<style>p{color:red} .a{margin:0}</style>{missing}{list.missing}');

        self::assertSame('<style>p{color:red} .a{margin:0}</style>{missing}{list.missing}', $this->engine->render($file, ['list' => []]));
    }

    public function testTemplateTextCannotRunPhp(): void
    {
        $file = $this->template('<?php echo "pwned"; ?>{name}');

        self::assertSame('<?php echo "pwned"; ?>x', $this->engine->render($file, ['name' => 'x']));
    }

    public function testBlocksWithKeysElseifAndHelpers(): void
    {
        $file = $this->template(
            '{block $items as $k=>$item}{$k}={$item.name};{/block}'
            . '{if $n > 5}big{elseif $n > 1}mid{else}small{/if}'
            . '{helper::html->charsetTag("utf-8")}{helper::session->destroy()}'
        );

        $output = $this->engine->render($file, ['items' => ['a' => ['name' => '<b>'], 'b' => ['name' => 'c']], 'n' => 3]);

        self::assertSame('a=&lt;b&gt;;b=c;mid<meta charset="utf-8">', $output);
    }

    public function testUnclosedBlocksAreReported(): void
    {
        $this->expectException(TemplateException::class);
        (new Compiler())->compile('{if $a}x');
    }

    public function testViewsCanBeTemplates(): void
    {
        $views = Absolute_Path . 'app/views/enginetest';
        @mkdir($views);
        file_put_contents($views . '/show.htm', '<h1>{title}</h1>{body|raw}');
        try {
            $view = Container::getDefault()->make(\Flavor\View\View::class);
            $view->title = '<i>Hola</i>';
            $view->body = '<p>ok</p>';

            self::assertSame('<h1>&lt;i&gt;Hola&lt;/i&gt;</h1><p>ok</p>', $view->fetch('enginetest.show'));
        } finally {
            unlink($views . '/show.htm');
            rmdir($views);
        }
    }
}
