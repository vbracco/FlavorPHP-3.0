<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class L10nTest extends TestCase
{
    /** @return array<string, array{mixed}> */
    public static function invalidLanguages(): array
    {
        return [
            'path traversal' => ['../../etc'],
            'null byte' => ["es\0"],
            'slash' => ['es/x'],
            'empty' => [''],
            'not a string' => [['es']],
        ];
    }

    #[DataProvider('invalidLanguages')]
    public function testRejectsLanguagesThatAreNotLocaleCodes(mixed $language): void
    {
        $this->expectException(\InvalidArgumentException::class);
        \l10n::getInstance()->setLanguage($language);
    }

    public function testAcceptsLocaleCodes(): void
    {
        \l10n::getInstance()->setLanguage('es_AR');
        self::assertSame('Hola', \l10n::getInstance()->__('Hola'));
    }
}
