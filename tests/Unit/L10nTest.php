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
        \Flavor\I18n\L10n::getInstance()->setLanguage($language);
    }

    public function testAcceptsLocaleCodes(): void
    {
        \Flavor\I18n\L10n::getInstance()->setLanguage('es_AR');
        self::assertSame('Hola', \Flavor\I18n\L10n::getInstance()->__('Hola'));
    }

    public function testReadsTheLanguagesMessagesFile(): void
    {
        $dir = \Flavor\I18n\L10n::directory() . '/qa';
        @mkdir(dirname($dir));
        mkdir($dir);
        file_put_contents($dir . '/messages.mo', MoFileTest::mo([
            '' => "Plural-Forms: nplurals=2; plural=(n != 1);\n",
            'Hello' => 'Hola',
            "%d post\0%d posts" => "%d entrada\0%d entradas",
        ]));
        try {
            $l10n = new \Flavor\I18n\L10n();
            $l10n->setLanguage('qa');

            self::assertSame('Hola', $l10n->__('Hello'));
            self::assertSame('%d entradas', $l10n->T_ngettext('%d post', '%d posts', 3));
            self::assertArrayHasKey('qa', $l10n->getLocalization());
        } finally {
            unlink($dir . '/messages.mo');
            rmdir($dir);
            @rmdir(dirname($dir));
        }
    }
}
