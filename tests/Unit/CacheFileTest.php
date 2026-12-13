<?php

declare(strict_types=1);

namespace Flavor\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class CacheFileTest extends TestCase
{
    public function testStoresReadsAndDeletesEntries(): void
    {
        $cache = new \Flavor\Cache\FileCache();
        $cache->set('posts/list', ['a' => 1]);

        self::assertSame(['a' => 1], $cache->get('posts/list'));
        self::assertTrue(isset($cache['posts/list']));

        unset($cache['posts/list']);
        self::assertFalse($cache->get('posts/list'));
        $cache->delete('posts/list');
    }

    public function testNamesFilesByTheHashOfTheKey(): void
    {
        $key = '../../etc/passwd';
        (new \Flavor\Cache\FileCache())->set($key, 'x');

        $hash = hash('sha256', $key);
        $file = \Flavor\Cache\Cache::root() . DIRECTORY_SEPARATOR . substr($hash, 0, 2) . DIRECTORY_SEPARATOR . $hash;
        self::assertFileExists($file);
        self::assertSame(0600, fileperms($file) & 0777);
        (new \Flavor\Cache\FileCache())->delete($key);
    }

    public function testExpiredEntriesAreMisses(): void
    {
        $cache = new \Flavor\Cache\FileCache();
        $cache->set('old', 'value');
        $hash = hash('sha256', 'old');
        touch(\Flavor\Cache\Cache::root() . DIRECTORY_SEPARATOR . substr($hash, 0, 2) . DIRECTORY_SEPARATOR . $hash, time() - 120);

        self::assertFalse($cache->get('old', 60));
        self::assertSame('value', $cache->get('old', 600));
        $cache->delete('old');
    }

    public function testDoesNotRebuildObjects(): void
    {
        $cache = new \Flavor\Cache\FileCache();
        $cache->set('object', new \ArrayObject([1]));

        self::assertInstanceOf(\__PHP_Incomplete_Class::class, $cache->get('object'));
        $cache->delete('object');
    }
}
