<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InflectorTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function words(): iterable
    {
        yield 'regular' => ['post', 'posts'];
        yield 'ending in y' => ['category', 'categories'];
        yield 'ending in x' => ['tax', 'taxes'];
        yield 'irregular' => ['child', 'children'];
        yield 'person' => ['person', 'people'];
        yield 'uncountable' => ['news', 'news'];
        yield 'model name with underscore' => ['blog_post', 'blog_posts'];
    }

    #[DataProvider('words')]
    public function testPluralizesTableNames(string $singular, string $plural): void
    {
        self::assertSame($plural, \inflector::pluralize($singular));
    }
}
