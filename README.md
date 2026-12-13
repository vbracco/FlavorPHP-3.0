# FlavorPHP 4.0

FlavorPHP 4.0 is the next version of FlavorPHP 3.0, for PHP 8.1 and later. It is based on the HMVC architectural pattern with native support for API development, and needs no Composer packages to run.

FlavorPHP aims to empower its users to rapidly develop web applications in an easy to use way.

FlavorPHP 4.0 is in development and changes the framework's API. See [Upgrading from 3.0](#upgrading-from-30).

## Layout

```
public/       the web server's document root: index.php, js/, css/, images/
app/          your application: controllers, models, views, routes.php
src/          the framework, namespace Flavor\ (one class per file, PSR-4)
config.php    copy config-sample.php
cache/, languages/
```

Point the document root at `public/`. Then only `index.php` and the assets in `public/` can be requested, and the framework, application, configuration and cache are out of reach. On hosting where the document root cannot be changed, the `.htaccess` in the project folder sends every request to `public/`.

Assets live in `public/`: `includeJs('app')` points to `public/js/app.js`, `includeCss('site')` to `public/css/site.css`, `image()` and `includeFavicon()` to `public/images/`, and `includeCssAbsolute()` to `public/libs/`. After `useTheme('dark')` they point to `public/themes/dark/css/`, `js/` and `images/`.

## Upgrading from 3.0

The framework's classes now live in namespaces under `src/`, loaded by FlavorPHP's own autoloader (`Flavor\Autoloader`), without Composer:

| 3.0 | 4.0 |
| --- | --- |
| `controller`, `restful` | `Flavor\Controller\Controller`, `Flavor\Controller\RestController` |
| `models`, `activeRecord` | `Flavor\Database\Model`, `Flavor\Database\ActiveRecord` |
| `dbFactory`, `mysqli_db`, `data` | `Flavor\Database\Database`, `Flavor\Database\MysqliDriver`, `Flavor\Database\DriverInterface` |
| `views`, `themes` | `Flavor\View\View`, `Flavor\View\Theme` |
| `session`, `cookie` | `Flavor\Http\Session`, `Flavor\Http\Cookie` |
| `router` | `Flavor\Routing\Router` |
| `Cache`, `cacheFile` | `Flavor\Cache\Cache`, `Flavor\Cache\FileCache` |
| `registry`, `singleton`, `inflector` | `Flavor\Support\Registry`, `Flavor\Support\Singleton`, `Flavor\Support\Inflector` |
| `l10n`, `pluralExpression` | `Flavor\I18n\L10n`, `Flavor\I18n\PluralExpression` |
| `html`, `ajax`, `pagination`, `security`, `antispam` | `Flavor\Helper\Html`, `Ajax`, `Pagination`, `Security`, `Antispam` |
| `debug`, `errorHandler` | `Flavor\Debug`, `Flavor\ErrorHandler` |

The 3.0 names still work as aliases, so `class post extends models` keeps running while you update the application. They are deprecated and will be removed in 5.0.

To move a 3.0 application:

1. Copy `app/`, `config.php` and `languages/` into the 4.0 project.
2. Move the assets: `app/libs/js/` to `public/js/`, `app/views/css/` to `public/css/`, `app/views/images/` to `public/images/`, `app/libs/*.css` to `public/libs/`, and `app/themes/<name>/css|js|images` to `public/themes/<name>/`.
3. Point the document root at `public/`.
4. Change `extends controller` to `extends \Flavor\Controller\Controller` (or add `use` statements) as you go.

### Services instead of singletons

`getInstance()` and the `registry` singleton are replaced by a service container, `Flavor\Container\Container`, with the same `get()` and `has()` methods as PSR-11. `Flavor\Application` registers the framework's services: `path`, `db`, `views`, `themes`, `session`, `cookie`, `router`, `debug`, `html`, `ajax`, `l10n`, `pagination` and `registry`, also available by class name. Each one is built the first time it is used and then shared.

Framework classes receive what they need in their constructor, and the container fills it in from the parameter types (autowiring). Controllers are built the same way, so a controller can ask for its own services:

```php
class posts_controller extends appcontroller {
    public function __construct(\Flavor\Container\Container $container, private Mailer $mailer) {
        parent::__construct($container);
    }
}
```

To add or replace services, extend the application and point `public/index.php` at it:

```php
class MyApplication extends Flavor\Application {
    protected function services(Flavor\Container\Container $container): void {
        parent::services($container);
        $container->share(Mailer::class, fn ($c) => new Mailer($c->get('path')));
    }
}
```

`X::getInstance()` still works and returns the same object the framework injects, but it is deprecated. Models created with `new post()` and controllers or `appviews` that call `parent::__construct()` without arguments take their services from the default container. `$this->registry` keeps the values of the request (`validateErrors`, `action`) and still returns services by name (`$this->registry->db`).

### Requests, responses and routes

Each request is a `Flavor\Http\Request` and each answer a `Flavor\Http\Response`. Both are immutable and use PSR-7's method names (`getMethod()`, `getHeaderLine()`, `getParsedBody()`, `withHeader()`...). They are the framework's own classes, since FlavorPHP has no dependencies. In a controller, the request is `$this->request`.

An action can still `echo`, call `render()` or `redirect()`. It can also return a string or a `Response`:

```php
public function show($id = null) {
    return Response::json($this->post->find($id));
}
```

`render()`, `renderTheme()`, `redirect()` and the REST `response()` no longer call `exit()`. They end the action by throwing a `Flavor\Http\ResponseException` that the router catches, so the code after them still does not run. Do not catch `Throwable` around them in your actions. Errors work the same way: `throw new Flavor\Http\HttpException(404)` shows `app/views/errors/404.php` (or a plain page) with that status, and a missing CSRF token is a 403.

`app/routes.php` can declare routes before the conventional `controller/action/param` URLs:

```php
$this->get('posts/{id:\d+}', 'posts@show');            // posts_controller::show($id)
$this->post('posts', 'posts@create');
$this->any('ping', fn (Flavor\Http\Request $request) => 'pong');
```

`{name}` matches one segment and `{name:regex}` what the regex matches. The values are passed to the action in order and are also request attributes. A path that matches with another method answers 405. `add()` rewrites keep working.

Middleware wraps every request, with PSR-15's `process(Request, RequestHandlerInterface)` method. The defaults add the security headers and turn exceptions into error pages. Add your own by overriding `Flavor\Application::middleware()`. `$app->handle(new Request('GET', 'posts'))` returns the response without sending it, which helps in tests.

The `multiapp/` example was removed: with the document root in `public/`, each application is its own project folder.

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

## Templates

Theme templates (`.htm`) escape `{name}`, `{array.key}` and `{$name}` by default. Add `|raw` to print trusted HTML as it is: `{content|raw}`, `{post.body|raw}`, `{$content|raw}`.

A view, element or layout can also be a template: write `app/views/posts/show.htm` instead of `show.php`, and the values you set on `$this->view` are escaped unless you add `|raw`. Layouts usually print `{content_for_layout|raw}`.

```
<h1>{title}</h1>
{if $comments}
  {block $comments as $comment}<p>{$comment.author}: {$comment.text}</p>{/block}
{else}
  <p>{__("No comments yet")}</p>
{/if}
{helper::html->linkTo("Back", "posts")}
```

Templates are compiled once to PHP in `cache/templates/` (or `Cache_Dir/templates`) and compiled again only when the file changes, so no request parses a template or runs `eval()`. The compiled code reads the values at run time, so a value can never become code. `{name}` with no printable value of that name stays as text, which leaves CSS and JavaScript braces alone. The web server must be able to write to the cache folder.

To show HTML written by users (comments, posts), clean it with `security::getInstance()->clean($html)`. It keeps a short list of formatting tags and safe links, and removes scripts, event handlers and `javascript:` URLs.

## Translations

Put each language's catalog in `languages/<code>/messages.mo` (for example `languages/es/messages.mo`, compiled from a `.po` file with `msgfmt`). Then:

```php
$this->l10n->setLanguage('es');
echo $this->l10n->__('Hello');                                  // Hola
printf($this->l10n->T_ngettext('%d comment', '%d comments', $n), $n);
```

Templates use `{__("Hello")}`. FlavorPHP reads `.mo` files with its own MIT-licensed reader, `Flavor\I18n\MoFile`. It replaces the GPL php-gettext library that 3.0 bundled. Plural rules come from the catalog's `Plural-Forms` header and are evaluated without `eval()`. A missing or damaged catalog shows every text untranslated.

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

## Errors and deployment

`config.php` has `define('Debug_Mode', false);`. With it off, an uncaught exception shows a generic error page (or `app/views/errors/500.php` if you create one) with status 500, and its details go to the PHP error log. Turn it on only on your own machine: it shows the message and the trace. Database errors are exceptions too; they are no longer printed with the SQL.

Every response carries `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN` and `Referrer-Policy: strict-origin-when-cross-origin`.

Point the document root at `public/` (see [Layout](#layout)). `public/.htaccess` turns off directory listings, never serves dotfiles and sends every other request that is not a file to `index.php`. On nginx:

```nginx
root /path/to/project/public;
location / { try_files $uri $uri/ @flavor; }
location @flavor { rewrite ^/(.*)$ /index.php?url=$1 last; }
```

The file cache lives in `cache/` (it used to be `/tmp/flavor`, shared with every user of the server). Set `define('Cache_Dir', '/some/private/path');` to move it. It only stores arrays and scalar values: an object comes back as `__PHP_Incomplete_Class`.

`restful` controllers send no CORS headers by default. To let other sites call an API, list their origins:

```php
class api_controller extends restful {
    protected $corsOrigins = ['https://app.example.com'];
}
```

The bundled jQuery (`public/js/jquery-3.7.1.min.js`) is 3.7.1. jQuery 3 removed some old APIs, such as `.size()`, `.load(fn)`, `.error()` and `$.browser`, so check your own scripts and plugins, or add [jQuery Migrate](https://github.com/jquery/jquery-migrate) while you update them.

## Development

FlavorPHP needs no Composer at runtime. [Composer](https://getcomposer.org/) only installs the development tools:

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
