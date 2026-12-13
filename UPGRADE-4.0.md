# Upgrading from FlavorPHP 3.0 to 4.0

FlavorPHP 4.0 keeps the 3.0 way of writing applications (controllers, models, views, themes) and still runs with no Composer packages. Most 3.0 code keeps working through compatibility aliases, but the framework's layout and a few behaviours change. This guide lists every change and what to do about it.

The last 3.0 release is the `v3.0.0` tag.

## Checklist

1. Copy `app/`, `config.php` and `languages/` into the 4.0 project.
2. Move the assets into `public/`: `app/libs/js/` to `public/js/`, `app/views/css/` to `public/css/`, `app/views/images/` to `public/images/`, `app/libs/*.css` to `public/libs/`, and `app/themes/<name>/css|js|images` to `public/themes/<name>/`.
3. Point the web server's document root at `public/` (or keep the project's `.htaccess`, which sends every request there).
4. Make `cache/` writable by the web server: compiled templates go to `cache/templates/`.
5. In `config.php`, add `define('Debug_Mode', false);` (true only while developing) and, if your database does not use `utf8mb4`, `define('DB_Charset', '...');`.
6. Search your code for the items under "Behaviour changes" below.
7. When everything works, replace the 3.0 class names with the 4.0 ones, and `getInstance()` calls with constructor arguments. The aliases are deprecated and will be removed in 5.0.

## Class names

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

## Services instead of singletons

`getInstance()` and the `registry` singleton are replaced by a service container (`Flavor\Container\Container`), and `Flavor\Application` wires the framework's services. `X::getInstance()` still works and returns the same object the framework injects, but it is deprecated. Models created with `new post()`, and controllers or `appviews` that call `parent::__construct()` without arguments, take their services from the default container. `$this->registry` still returns services by name. See "Services and the container" in the README.

## Requests, responses and routes

Controllers read `$this->request` (a `Flavor\Http\Request`) instead of the superglobals, and actions may return a `Response` or a string. `app/routes.php` can declare `get/post/put/patch/delete/any` routes, and `add()` rewrites keep working. Middleware wraps every request. See "Requests, responses and routes" in the README.

## Templates

Theme templates are compiled once to PHP in `cache/templates/` instead of being run with `eval()`. The syntax is the same. Views, elements and layouts can now be `.htm` templates too, escaped by default.

## Translations

The GPL php-gettext library (`gettext`, `streams`, `StreamReader`, `StringReader`, `CachedFileReader`) was replaced by `Flavor\I18n\MoFile`, under the MIT license. `__()` and `T_ngettext()` work as before. Code that used those classes directly should use `MoFile`.

## Database

`DB_Engine` accepts `'mysqli'` (default) and `'pdo'`. The connection uses `DB_Charset`, `utf8mb4` by default. `DriverInterface` no longer declares `getInstance()`, and `MysqliDriver` is a normal class shared by `Database`.

## Behaviour changes

- `render()`, `renderTheme()`, `redirect()` and the REST `response()` throw `Flavor\Http\ResponseException` instead of calling `exit()`. A `catch (Throwable)` or `catch (Exception)` around them must rethrow it.
- Uncaught exceptions show a generic 500 page unless `Debug_Mode` is true. The details go to the PHP error log.
- 404 and other errors use `app/views/errors/<status>.php` when it exists.
- Code that called `new Html()`, `new View()` or `new Router()` without arguments must get them from the container.
- `send_security_headers()` is deprecated: the `SecurityHeaders` middleware adds those headers.
- The `multiapp/` example was removed.
