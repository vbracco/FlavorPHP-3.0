<?php

declare(strict_types=1);

namespace Flavor\Tests\Integration;

final class ActiveRecordTest extends DatabaseTestCase
{
    public function testSaveInsertsOnlyAssignedColumnsUnderStrictSqlMode(): void
    {
        $post = new \post();
        $post->title = 'Hola';

        $id = $post->save();

        self::assertSame(1, $id); // lastId() returns an integer, as before
        $row = $this->rows('SELECT * FROM posts')[0];
        self::assertSame('Hola', $row['title']);
        self::assertNull($row['views']);
        self::assertSame('0', $row['is_admin']);
        self::assertNotNull($row['created']);
        self::assertNotNull($row['modified']);
    }

    public function testEmptyFormValueForANullableNumberIsStoredAsNull(): void
    {
        $post = new \post();
        $post->prepareFromArray(['title' => 'Hola', 'views' => '', 'published_at' => '', 'body' => '']);
        $post->save();

        $row = $this->rows('SELECT * FROM posts')[0];
        self::assertNull($row['views']);
        self::assertNull($row['published_at']);
        self::assertSame('', $row['body']);
    }

    public function testSaveWithStringPrimaryKeyKeepsTheKey(): void
    {
        $setting = new \setting();
        $setting->name = 'site';
        $setting->value = 'FlavorPHP';

        self::assertSame('site', $setting->save());
        self::assertSame([['name' => 'site', 'value' => 'FlavorPHP']], $this->rows('SELECT * FROM settings'));
    }

    public function testPrepareFromArrayCannotRewriteTheQuery(): void
    {
        $this->sql("INSERT INTO posts (title) VALUES ('uno'), ('dos'), ('tres')");

        $post = new \post();
        $post->find(2);
        $post->prepareFromArray([
            'title' => 'editado',
            'id' => 3,
            'keyField' => '1=1 OR id',
            'table' => 'posts; DROP TABLE posts',
            'isNew' => true,
            'db' => 'x',
        ]);
        $post->save();

        self::assertSame(
            [['id' => '1', 'title' => 'uno'], ['id' => '2', 'title' => 'editado'], ['id' => '3', 'title' => 'tres']],
            $this->rows('SELECT id, title FROM posts ORDER BY id')
        );
        self::assertInstanceOf(\Flavor\Database\Database::class, $post->db);
    }

    public function testFillableLimitsWhatAFormCanAssign(): void
    {
        $post = new \guardedPost();
        $post->prepareFromArray(['title' => 'Hola', 'is_admin' => 1]);
        $post->save();

        self::assertSame([['title' => 'Hola', 'is_admin' => '0']], $this->rows('SELECT title, is_admin FROM posts'));
    }

    public function testValuesAreBoundNotConcatenated(): void
    {
        $this->sql("INSERT INTO posts (title) VALUES ('uno')");
        $post = new \post();

        $rows = $post->findAllBy('title', "x' OR '1'='1");

        self::assertSame([], $rows);
        self::assertCount(1, $this->rows('SELECT * FROM posts'));
    }

    public function testValuesWithQuotesAndBackslashesRoundTrip(): void
    {
        $title = "O'Brien \\ \"quoted\" \u{00F1}";
        $post = new \post();
        $post->title = $title;
        $id = $post->save();

        $found = new \post();
        $found->find($id);

        self::assertSame($title, $found->title);
    }

    public function testUnknownColumnsAreRejected(): void
    {
        $post = new \post();

        $this->expectException(\InvalidArgumentException::class);
        $post->findBy('title = title OR 1', 'x');
    }

    public function testMagicFinderMatchesColumnsWithoutRegardToCase(): void
    {
        $this->sql("INSERT INTO posts (title) VALUES ('uno'), ('dos')");
        $post = new \post();

        $post->findByTitle('dos');

        self::assertSame('2', $post->id);
    }

    public function testFindByWithSeveralColumns(): void
    {
        $this->sql("INSERT INTO posts (title, views) VALUES ('uno', 1), ('uno', 2)");
        $post = new \post();

        $post->findBy(['title', 'views'], ['uno', 2]);

        self::assertSame('2', $post->id);
    }

    public function testFindAllValidatesFieldsOrderAndLimit(): void
    {
        $this->sql("INSERT INTO posts (title, views) VALUES ('a', 3), ('b', 1), ('c', 2)");
        $post = new \post();

        $rows = $post->findAll('id, title', 'views DESC, id', '1, 2');

        self::assertSame([['id' => '3', 'title' => 'c'], ['id' => '2', 'title' => 'b']], $rows);
    }

    /** @return iterable<string, array{string|null, string|null, string|null}> */
    public static function unsafeFindAllArguments(): iterable
    {
        yield 'subquery in fields' => ['(SELECT 1)', null, null];
        yield 'expression in order' => [null, 'IF(1,id,title)', null];
        yield 'statement in order' => [null, 'id; DROP TABLE posts', null];
        yield 'union in limit' => [null, null, '1 UNION SELECT 1'];
    }

    /** @dataProvider unsafeFindAllArguments */
    public function testFindAllRejectsSqlInFieldsOrderAndLimit(?string $fields, ?string $order, ?string $limit): void
    {
        $post = new \post();

        $this->expectException(\InvalidArgumentException::class);
        $post->findAll($fields, $order, $limit);
    }

    public function testFindAllExtraTakesParameters(): void
    {
        $this->sql("INSERT INTO posts (title, views) VALUES ('a', 3), ('b', 1), ('c', 2)");
        $post = new \post();

        $rows = $post->findAll('title', 'title', null, 'WHERE views >= ?', [2]);

        self::assertSame([['title' => 'a'], ['title' => 'c']], $rows);
    }

    public function testUpdateWritesOnlyChangedColumns(): void
    {
        $this->sql("INSERT INTO posts (title, views) VALUES ('uno', 5)");
        $post = new \post();
        $post->find(1);

        $this->sql('UPDATE posts SET views = 6 WHERE id = 1');
        $post->title = 'editado';
        $post->save();

        self::assertSame([['title' => 'editado', 'views' => '6']], $this->rows('SELECT title, views FROM posts'));
    }

    public function testDeleteOneAndSeveralRows(): void
    {
        $this->sql("INSERT INTO posts (title) VALUES ('a'), ('b'), ('c'), ('b')");

        $one = new \post();
        $one->find(1);
        self::assertTrue($one->delete());

        $several = new \post();
        $several->findAllBy('title', 'b');
        self::assertTrue($several->delete());

        self::assertSame([['title' => 'c']], $this->rows('SELECT title FROM posts'));
    }

    public function testAffectedRowsCanBeZero(): void
    {
        $db = \Flavor\Support\Registry::getInstance()->db;
        $db->execute('UPDATE posts SET views = ? WHERE id = ?', [1, 999]);

        self::assertSame(0, $db->affectedRows());
    }

    public function testDriverQuotesIdentifiers(): void
    {
        self::assertSame('`a``b`', \Flavor\Support\Registry::getInstance()->db->quoteIdentifier('a`b'));
    }

    public function testValidatesCanRunMoreThanOnce(): void
    {
        $post = new \validatedPost();

        self::assertFalse($post->validates(['title' => '']));
        self::assertTrue($post->validates(['title' => 'Hola']));
    }

    public function testUsesTheConfiguredDriver(): void
    {
        $expected = getenv('FLAVOR_DB_ENGINE') === 'pdo' ? \Flavor\Database\PdoDriver::class : \Flavor\Database\MysqliDriver::class;
        $db = \Flavor\Support\Registry::getInstance()->db;

        self::assertInstanceOf($expected, $db->driver());
        $db->execute('SELECT ? AS a, ? AS b, ? AS c', [1, null, 'x']);
        self::assertSame(['a' => '1', 'b' => null, 'c' => 'x'], $db->fetchRow());
        self::assertNull($db->fetchRow());
        self::assertSame(1, $db->numRows());
        $db->rowSeek(0);
        self::assertSame('1', $db->fetchRow()['a']);
    }

    public function testSqlErrorsAreExceptions(): void
    {
        try {
            \Flavor\Support\Registry::getInstance()->db->query('SELECT * FROM missing_table');
            self::fail('No exception');
        } catch (\Exception $e) {
            self::assertStringContainsString('SQL error 1146', $e->getMessage());
            self::assertStringContainsString('SELECT * FROM missing_table', $e->getMessage());
        }
    }
}
