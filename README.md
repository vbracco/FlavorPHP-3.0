# FlavorPHP 3.0

FlavorPHP 3.0 updates FlavorPHP 2.0, the evolution of the great FlavorPHP framework, for PHP 8.1 and later. It is based on the HMVC architectural pattern with native support for API development.

FlavorPHP 3.0 aims to empower its users to rapidly develop web applications in an easy to use way.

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

## Escaping output

Print every value that is not trusted HTML through `e()`, which escapes it for HTML text and quoted attributes:

```php
<h1><?php echo e($post['title']); ?></h1>
```

In views, `$this->escape($value)` does the same. The HTML helpers (`textInput`, `hiddenField`, `textArea`, `select`, `radioButton`, `image`, `form`, `linkTo`...) escape the names, values and URLs you pass. The link text of `linkTo()` and every `$html_attributes` argument are HTML, so escape any value you put in them.

Theme templates escape `{name}`, `{array.key}` and `{$name}` by default. Add `|raw` to print trusted HTML as it is: `{content|raw}`, `{post.body|raw}`, `{$content|raw}`.

To show HTML written by users (comments, posts), clean it with `security::getInstance()->clean($html)`. It keeps a short list of formatting tags and safe links, and removes scripts, event handlers and `javascript:` URLs.

## CSRF, sessions and cookies

Every controller rejects POST, PUT, PATCH and DELETE requests that do not carry the session's CSRF token, with a 403. Forms opened with `$this->html->form()`, `formAbsolute()` or `formFiles()` include the token already. For other forms add `<?php echo $this->html->csrfField(); ?>`. For JavaScript, print `$this->html->csrfMeta()` in the layout and send its content in the `X-CSRF-Token` header.

`restful` controllers only ask for the token when the request carries the session cookie, so API clients that do not use the session are not affected. A controller can turn the check off with `protected $csrfProtection = false;`, but only do it when its requests never rely on the session cookie.

Never change data on a GET request: links like `linkToConfirm()` cannot carry the token. Use a small POST form for delete buttons.

The session cookie is `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS, and sessions use strict mode. Call `$this->session->regenerate()` right after a user logs in or out. Cookies set with `$this->cookie` get the same flags. For values the application trusts, use `$this->cookie->setSigned('user', $id)` and `getSigned('user')`, which returns `null` if the value was changed. They need `define('Cookie_Secret', '...');` in `config.php`, with at least 32 random characters.

Only public methods declared in the application's controllers can be called from a URL. The framework's own methods (`render`, `redirect`, `renderTheme`...), static methods and names starting with `_` return a 404.

## Models and SQL

Models send every value as a bound parameter of a prepared statement, and check table and column names against the table before they reach the SQL. Methods that take a column name (`findBy()`, `findAllBy()`, the `$fields` and `$order` of `findAll()`) throw `InvalidArgumentException` when it is not a column of the table, and `$limit` must be a number or `offset, count`.

The `$extra` argument of `findAll()` and the SQL of `findBySql()` and `findAllBySql()` are raw SQL. Never build them from user input: write `?` placeholders and pass the values in the last argument.

```php
$posts = $post->findAll('id, title', 'created DESC', 10, 'WHERE author_id = ? AND status = ?', [$authorId, 'published']);
$post->findBySql('SELECT * FROM posts WHERE slug = ? LIMIT 1', [$slug]);
```

`prepareFromArray($this->data)` assigns only table columns and never the primary key. To limit a form to some columns, list them in the model:

```php
class post extends models {
    protected $fillable = ['title', 'body'];
}
```

A model can also name its table with `protected $table = 'blog_posts';`. `save()` inserts only the columns you assigned, so the others keep their database default, and an empty value for a nullable column that does not hold text (a number or a date) is stored as `NULL`. This makes models work with MySQL's strict SQL mode.

## Development

Install the development tools with [Composer](https://getcomposer.org/):

```sh
composer install
```

Then run the same checks as CI:

```sh
composer lint      # php -l on every PHP file
composer test      # PHPUnit (unit tests, and integration tests when MySQL is reachable)
composer analyse   # PHPStan (level 5, existing issues listed in phpstan-baseline.neon)
```

The integration tests in `tests/Integration` create and drop the tables `posts` and `settings`. By default they connect to `flavor_test` on `127.0.0.1` as user `flavor` with password `flavor`; set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` to use another database, never a production one. Without a reachable database they are skipped.

GitHub Actions runs the lint and the tests on PHP 8.1, 8.2, 8.3 and 8.4 against MySQL 8.4, and PHPStan on PHP 8.3. When you fix an issue listed in `phpstan-baseline.neon`, remove its entry, or regenerate the file with `vendor/bin/phpstan analyse --generate-baseline`.
