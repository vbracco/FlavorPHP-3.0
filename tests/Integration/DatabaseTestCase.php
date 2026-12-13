<?php

declare(strict_types=1);

namespace Flavor\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * Runs against a real MySQL or MariaDB database, configured with DB_HOST, DB_PORT, DB_NAME,
 * DB_USER and DB_PASSWORD (see tests/bootstrap.php). The tests are skipped when the database
 * cannot be reached, unless FLAVOR_REQUIRE_DB is set, as it is in CI.
 */
abstract class DatabaseTestCase extends TestCase
{
    private static ?\mysqli $connection = null;

    public static function setUpBeforeClass(): void
    {
        if (self::$connection === null) {
            mysqli_report(MYSQLI_REPORT_OFF);
            $connection = @mysqli_connect(DB_Server, DB_User, DB_Password, DB_name, DB_Port ? (int) DB_Port : null);
            if (!$connection) {
                $message = 'MySQL is not reachable: ' . mysqli_connect_error();
                if (getenv('FLAVOR_REQUIRE_DB')) {
                    self::fail($message);
                }
                self::markTestSkipped($message);
            }
            self::$connection = $connection;
        }

        $registry = \Flavor\Support\Registry::getInstance();
        if (!isset($registry['db'])) {
            $registry['db'] = new \Flavor\Database\Database(getenv('FLAVOR_DB_ENGINE') ?: 'mysqli');
        }
    }

    protected function setUp(): void
    {
        $this->sql('SET SESSION sql_mode = "STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO"');
        $this->sql('DROP TABLE IF EXISTS posts');
        $this->sql('CREATE TABLE posts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            body TEXT NULL,
            views INT NULL,
            is_admin TINYINT(1) NOT NULL DEFAULT 0,
            published_at DATETIME NULL,
            created DATETIME NULL,
            modified DATETIME NULL
        )');
        $this->sql('DROP TABLE IF EXISTS settings');
        $this->sql('CREATE TABLE settings (name VARCHAR(50) NOT NULL PRIMARY KEY, value VARCHAR(200) NULL)');
        \Flavor\Database\ActiveRecord::clearSchemaCache();
    }

    /** Runs SQL on a separate connection, to set up and check the tables. */
    protected function sql(string $sql): \mysqli_result|bool
    {
        $result = self::$connection->query($sql);
        if ($result === false) {
            self::fail(self::$connection->error . ' in ' . $sql);
        }
        return $result;
    }

    /** @return list<array<string, string|null>> */
    protected function rows(string $sql): array
    {
        $result = $this->sql($sql);
        return $result instanceof \mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }
}
