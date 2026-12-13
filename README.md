# FlavorPHP 2.0

FlavorPHP 2.0 is the evolution of the great FlavorPHP framework. It is based on the HMVC architectural pattern with native support for API development.

FlavorPHP 2.0 aims to empower its users to rapidly develop web applications in an easy to use way.

⛔️ DEPRECATED

Thanks so much for being interested in this project!

The project’s code is provided as-is, and is not actively maintained.

![No Maintenance Intended](http://unmaintained.tech/badge.svg)

## Database drivers

The legacy `mysql` driver (`mysql_db.class.php`, built on the `ext/mysql` functions removed in PHP 7.0) has been removed. `mysqli` is now the default database engine.

Set it in `config.php`:

```php
define('DB_Engine', 'mysqli');
```

If `DB_Engine` is missing or empty, `mysqli` is used. Existing configs that still say `'mysql'` keep working: they are served by the `mysqli` driver.

## Development

Install the development tools with [Composer](https://getcomposer.org/):

```sh
composer install
```

Then run the same checks as CI:

```sh
composer lint      # php -l on every PHP file
composer test      # PHPUnit
composer analyse   # PHPStan (level 5, existing issues listed in phpstan-baseline.neon)
```

GitHub Actions runs the lint and the tests on PHP 8.1, 8.2, 8.3 and 8.4, and PHPStan on PHP 8.3. When you fix an issue listed in `phpstan-baseline.neon`, remove its entry, or regenerate the file with `vendor/bin/phpstan analyse --generate-baseline`.
