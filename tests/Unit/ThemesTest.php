<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ThemesTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'flavor-theme-');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    /** @param array<string, mixed> $vars */
    private function render(string $template, array $vars): string
    {
        file_put_contents($this->file, $template);
        $themes = \Flavor\Container\Container::getDefault()->make(\Flavor\View\Theme::class);
        foreach ($vars as $name => $value) {
            $themes->$name = $value;
        }

        return $themes->fetch($this->file);
    }

    public function testReplacesVariablesAndArrayKeys(): void
    {
        $output = $this->render('<h1>{title}</h1><p>{user.name}</p>', [
            'title' => 'Hola',
            'user' => ['name' => 'Ana'],
        ]);

        self::assertSame('<h1>Hola</h1><p>Ana</p>', $output);
    }

    public function testIfAndElse(): void
    {
        $template = '{if $logged}in{else}out{/if}';

        self::assertSame('in', $this->render($template, ['logged' => true]));
        self::assertSame('out', $this->render($template, ['logged' => false]));
    }

    public function testBlockLoopsOverAnArray(): void
    {
        $output = $this->render('{block $items as $item}[{$item}]{/block}', [
            'items' => ['a', 'b', 'c'],
        ]);

        self::assertSame('[a][b][c]', $output);
    }

    public function testValuesAreNeverRunAsPhp(): void
    {
        $payload = '{${phpinfo()}}$_SERVER";system("id");"';
        $output = $this->render('<p>{comment}</p>', ['comment' => $payload]);

        self::assertSame('<p>' . e($payload) . '</p>', $output);
    }

    public function testValuesAreEscapedByDefault(): void
    {
        $output = $this->render('<p title="{title}">{title}</p><p>{user.name}</p>', [
            'title' => '"><script>alert(1)</script>',
            'user' => ['name' => '<b>Ana</b>'],
        ]);

        self::assertSame(
            '<p title="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;">&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;</p><p>&lt;b&gt;Ana&lt;/b&gt;</p>',
            $output
        );
    }

    public function testRawSuffixPrintsTrustedHtml(): void
    {
        $output = $this->render('{content|raw}|{user.bio|raw}|{content}', [
            'content' => '<b>Hola</b>',
            'user' => ['bio' => '<i>Bio</i>'],
        ]);

        self::assertSame('<b>Hola</b>|<i>Bio</i>|&lt;b&gt;Hola&lt;/b&gt;', $output);
    }

    public function testDollarVariablesAreEscapedUnlessRaw(): void
    {
        $output = $this->render('{block $items as $item}[{$item}]{/block}{$user.name}|{$html|raw}', [
            'items' => ['<a>', 'b&c'],
            'user' => ['name' => '"Ana"'],
            'html' => '<br>',
        ]);

        self::assertSame('[&lt;a&gt;][b&amp;c]&quot;Ana&quot;|<br>', $output);
    }

    public function testValuesInsideIfConditionsAreNeverRunAsPhp(): void
    {
        $output = $this->render('{if {name} == "x"}yes{else}no{/if}', [
            'name' => '"x" || system("id") || "',
        ]);

        self::assertSame('no', $output);
    }
}
