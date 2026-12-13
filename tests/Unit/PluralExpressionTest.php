<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PluralExpressionTest extends TestCase
{
    private const RUSSIAN = '(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2)';

    /** @return array<int|string, array{int, int}> */
    public static function russianNumbers(): array
    {
        return [
            '1' => [1, 0], '2' => [2, 1], '5' => [5, 2], '11' => [11, 2],
            '21' => [21, 0], '22' => [22, 1], '25' => [25, 2], '111' => [111, 2],
        ];
    }

    #[DataProvider('russianNumbers')]
    public function testEvaluatesTheRussianRule(int $n, int $form): void
    {
        self::assertSame($form, (new \Flavor\I18n\PluralExpression(self::RUSSIAN))->evaluate($n));
    }

    public function testFollowsCPrecedence(): void
    {
        self::assertSame(7, (new \Flavor\I18n\PluralExpression('1 + 2 * 3'))->evaluate(0));
        self::assertSame(1, (new \Flavor\I18n\PluralExpression('n != 1'))->evaluate(0));
        self::assertSame(0, (new \Flavor\I18n\PluralExpression('n > 1'))->evaluate(1));
        self::assertSame(1, (new \Flavor\I18n\PluralExpression('!n'))->evaluate(0));
    }

    /** @return array<string, array{string}> */
    public static function invalidExpressions(): array
    {
        return [
            'php call' => ['system(1)'],
            'variable' => ['$n'],
            'unbalanced' => ['(n == 1'],
            'dangling operator' => ['n ==' ],
            'semicolon' => ['n; phpinfo()'],
        ];
    }

    #[DataProvider('invalidExpressions')]
    public function testRejectsAnythingButArithmetic(string $expression): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new \Flavor\I18n\PluralExpression($expression))->evaluate(1);
    }

    public function testCatalogsUseTheHeaderAndClampTheForm(): void
    {
        $catalog = MoFileTest::catalog(['' => "Plural-Forms: nplurals=3; plural=" . self::RUSSIAN . ";\n"]);
        self::assertSame(1, $catalog->pluralIndex(3));
        self::assertSame(2, $catalog->pluralIndex(5));

        $catalog = MoFileTest::catalog(['' => "Plural-Forms: nplurals=2; plural=n+5;\n"]);
        self::assertSame(1, $catalog->pluralIndex(1));

        $catalog = MoFileTest::catalog(['' => "Plural-Forms: nplurals=2; plural=system(1);\n"]);
        self::assertSame(0, $catalog->pluralIndex(1));
        self::assertSame(1, $catalog->pluralIndex(4));
    }
}
