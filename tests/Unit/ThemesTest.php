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
        $themes = new \themes();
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

        self::assertSame('<p>' . $payload . '</p>', $output);
    }

    public function testValuesInsideIfConditionsAreNeverRunAsPhp(): void
    {
        $output = $this->render('{if {name} == "x"}yes{else}no{/if}', [
            'name' => '"x" || system("id") || "',
        ]);

        self::assertSame('no', $output);
    }
}
