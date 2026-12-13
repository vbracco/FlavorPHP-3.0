<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HtmlHelperTest extends TestCase
{
    private const XSS = '"\'><script>alert(1)</script>';

    private \html $html;

    protected function setUp(): void
    {
        $this->html = \html::getInstance();
    }

    public function testFormFieldsEscapeNamesAndValues(): void
    {
        foreach ([
            $this->html->textInput('q', self::XSS),
            $this->html->hiddenField('q', self::XSS),
            $this->html->textArea('q', self::XSS),
            $this->html->radioButton('q', self::XSS),
            $this->html->checkBox(self::XSS),
            $this->html->passwordField(self::XSS),
            $this->html->select(self::XSS, [self::XSS => self::XSS], '', true),
        ] as $output) {
            self::assertStringNotContainsString('<script>', $output);
            self::assertStringNotContainsString('"\'>', $output);
            self::assertStringContainsString('&lt;script&gt;', $output);
        }
    }

    public function testTextInputKeepsTheValueReadable(): void
    {
        self::assertSame(
            "<input type='text' value='O&apos;Brien &amp; Co' name='name' id='name'  />",
            $this->html->textInput('name', 'O\'Brien & Co')
        );
    }

    public function testSelectMarksTheSelectedOption(): void
    {
        $output = $this->html->select('n', ['1' => 'Uno', '2' => 'Dos'], '2', true);

        self::assertStringContainsString('<option  value="2" selected="selected">Dos</option>', $output);
        self::assertStringContainsString('<option  value="1">Uno</option>', $output);
    }

    public function testUrlsAreEscapedButLinkTextIsHtml(): void
    {
        $output = $this->html->linkTo('<b>Ver</b>', 'buscar?q="><script>');

        self::assertStringContainsString('href="/buscar?q=&quot;&gt;&lt;script&gt;/"', $output);
        self::assertStringContainsString('><b>Ver</b></a>', $output);
    }

    public function testImageAltIsEscaped(): void
    {
        $output = $this->html->image('a.png', self::XSS);

        self::assertStringNotContainsString('<script>', $output);
    }

    public function testPostFormsCarryTheCsrfToken(): void
    {
        $field = '<input type="hidden" name="_csrf_token" value="' . \session::getInstance()->csrfToken() . '" />';

        self::assertStringEndsWith($field, $this->html->form('posts/save'));
        self::assertStringEndsWith($field, $this->html->formFiles('posts/upload'));
        self::assertStringNotContainsString('_csrf_token', $this->html->form('search', 'GET'));
    }

    public function testTagBuildsAnEmptyElement(): void
    {
        self::assertSame('<div class="clear"></div>', $this->html->tag('div', 'class="clear"'));
        self::assertSame('<span></span>', $this->html->tag('span'));
    }

    public function testValidateErrorShowsTheMessageOnce(): void
    {
        $registry = \registry::getInstance();
        $errors = [['title' => ['message' => 'Required']], ['body' => ['message' => 'Too short']]];
        if (isset($registry['validateErrors'])) {
            $registry->modify('validateErrors', $errors);
        } else {
            $registry->validateErrors = $errors;
        }

        self::assertSame('<div class="error">Required</div>', $this->html->validateError('title'));
        self::assertSame('', $this->html->validateError('title'));
        self::assertSame([['body' => ['message' => 'Too short']]], $registry->validateErrors);
    }
}
