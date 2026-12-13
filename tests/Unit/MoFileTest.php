<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use Flavor\I18n\MoFile;
use PHPUnit\Framework\TestCase;

final class MoFileTest extends TestCase
{
    /**
     * Builds a .mo file, as msgfmt would, with its strings sorted.
     *
     * @param array<string, string> $messages
     */
    public static function mo(array $messages, string $format = 'V'): string
    {
        ksort($messages, SORT_STRING);
        $count = count($messages);
        $originalsAt = 28;
        $translationsAt = $originalsAt + 8 * $count;
        $stringsAt = $translationsAt + 8 * $count;
        $originals = $translations = $strings = '';
        foreach ([array_keys($messages), array_values($messages)] as $which => $list) {
            foreach ($list as $string) {
                $entry = pack($format . $format, strlen((string) $string), $stringsAt + strlen($strings));
                $strings .= $string . "\0";
                $which === 0 ? $originals .= $entry : $translations .= $entry;
            }
        }
        return pack($format . '7', 0x950412de, 0, $count, $originalsAt, $translationsAt, 0, $stringsAt) . $originals . $translations . $strings;
    }

    /** @param array<string, string> $messages */
    public static function catalog(array $messages): MoFile
    {
        return MoFile::fromString(self::mo($messages));
    }

    private const SPANISH = [
        '' => "Content-Type: text/plain; charset=UTF-8\nPlural-Forms: nplurals=2; plural=(n != 1);\n",
        'Hello' => 'Hola',
        "%d comment\0%d comments" => "%d comentario\0%d comentarios",
        "menu\4Open" => 'Abrir',
        'Untranslated' => '',
    ];

    public function testTranslatesStringsPluralsAndContexts(): void
    {
        foreach (['V', 'N'] as $format) {
            $catalog = MoFile::fromString(self::mo(self::SPANISH, $format));

            self::assertSame('Hola', $catalog->translate('Hello'), $format);
            self::assertSame('Bye', $catalog->translate('Bye'));
            self::assertSame('Untranslated', $catalog->translate('Untranslated'));
            self::assertSame('%d comentario', $catalog->ngettext('%d comment', '%d comments', 1));
            self::assertSame('%d comentarios', $catalog->ngettext('%d comment', '%d comments', 0));
            self::assertSame('%d files', $catalog->ngettext('%d file', '%d files', 2));
            self::assertSame('Abrir', $catalog->translateInContext('menu', 'Open'));
            self::assertSame('Open', $catalog->translate('Open'));
            self::assertSame(4, $catalog->count());
        }
    }

    public function testBrokenFilesGiveAnEmptyCatalog(): void
    {
        $valid = self::mo(self::SPANISH);
        $truncated = substr($valid, 0, 60);
        $badOffset = substr_replace($valid, pack('V', 999999), 28 + 4, 4);

        foreach (['', 'not a mo file at all, not at all', $truncated, $badOffset] as $data) {
            $catalog = MoFile::fromString($data);
            self::assertSame(0, $catalog->count());
            self::assertSame('Hello', $catalog->translate('Hello'));
            self::assertSame('2 files', $catalog->ngettext('1 file', '2 files', 2));
        }
    }

    public function testReadsFilesAndIgnoresMissingOnes(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'flavor-mo-');
        file_put_contents($file, self::mo(self::SPANISH));
        try {
            self::assertSame('Hola', (new MoFile($file))->translate('Hello'));
            self::assertSame('Hello', (new MoFile($file . '.missing'))->translate('Hello'));
        } finally {
            unlink($file);
        }
    }
}
