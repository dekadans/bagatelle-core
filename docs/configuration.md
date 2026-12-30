# Configuration

Bagatelle is configured in two places:

- `.env` for values that differ between environments (paths, log level, credentials).
- `config/container.php` for everything else. It is plain PHP and defines the [PHP-DI](https://php-di.org/doc/) container, including application settings.

## Environment variables

The `.env` file is the default way to configure the environment.

| Variable                                 | Description                                                                                          |
|------------------------------------------|------------------------------------------------------------------------------------------------------|
| `APP_ENV`                                | `dev` shows error details and stack traces. Anything else is treated as production.                  |
| `PATH_CONTAINER`                         | Container configuration file. Default `config/container.php`.                                        |
| `PATH_CONTROLLERS`                       | Where controllers are discovered. Default `src/Controllers`.                                         |
| `PATH_COMMANDS`                          | Where console commands are discovered. Default `src/Commands`.                                       |
| `PATH_TEMPLATES`                         | Twig templates. Default `src/Templates`.                                                             |
| `LOG_LEVEL`                              | Minimum level to log for HTTP requests. Default `info`.                                              |
| `LOG_STREAM`                             | Where to log: `php://stderr` (default), another stream, or a file path relative to the project root. |
| `CACHE_*`                                | Optional cache directories, see [Caching](#caching).                                                 |
| `BASIC_AUTH_USER`, `BASIC_AUTH_PASSWORD` | Credentials for the [Basic Auth](middleware.md#basic-auth) middleware.                               |

The four `PATH_*` variables must be set. Add your own variables freely and document them in `.env.example`.

## Container settings

These keys in `config/container.php` control the application:

| Key                             | Description                                               |
|---------------------------------|-----------------------------------------------------------|
| `app.timezone`                  | Default timezone, e.g. `UTC` or `Europe/Stockholm`.       |
| `app.http.subscribers`          | Event subscribers for web requests.                       |
| `app.console.subscribers`       | Event subscribers for console commands.                   |
| `app.http.logger`               | Factory returning the PSR-3 logger used for web requests. |
| `app.console.logger`            | Factory returning the PSR-3 logger used for commands.     |
| `app.http.logger.client-errors` | Log level for 4xx exceptions. Default `notice`.           |
| `app.http.error-handler`        | Controller that renders uncaught exceptions.              |
| `app.console.name`              | Name of the console application.                          |

Settings of your own are just more container keys.

## Services

Concrete classes are autowired without any configuration. Add a definition when you depend on an interface or need to pass configuration:

```php
use function DI\autowire;

$containerBuilder->addDefinitions([
    App\Mailer::class => autowire(App\SmtpMailer::class)
        ->constructorParameter('dsn', $_ENV['MAIL_DSN']),
]);
```

Attribute-based injection (`#[Inject]`) is not enabled by default; see documentation at [PHP-DI](https://php-di.org/doc/) on how to enable it.

## Logging

Inject `Psr\Log\LoggerInterface` wherever you need it. Web requests log as JSON to `LOG_STREAM`; commands print to the console according to its verbosity (`-v`, `-vv`). To change handlers or formatting, edit the `app.http.logger` and `app.console.logger` factories.

Exceptions that map to a 4xx response (like `NotFoundHttpException`) are logged at `notice` level, so they don't pollute your error log.

## Error pages

Uncaught exceptions are rendered by `src/Controllers/ErrorController.php`, which is part of your application and free to change. It responds with an HTML page, or with [RFC 9457 problem details](https://www.rfc-editor.org/rfc/rfc9457) when the client asks for JSON.

## Events

Symfony event subscribers are registered in the container and are then subscribed automatically:

```php
'app.http.subscribers' => [
    autowire(App\Events\SecurityHeaders::class),
],
```

A subscriber is a class implementing `EventSubscriberInterface`. Listeners declared with `#[AsEventListener]` are not discovered. HTTP and console subscribers are registered separately, so list a subscriber in both if it should run in both. See the [Symfony documentation](https://symfony.com/doc/current/event_dispatcher.html).

## Caching

Some work is repeated on every request unless it is cached. Enable caching by setting the directories in `.env`:

```shell
CACHE_CONTAINER=var/cache/container
CACHE_CONTROLLERS=var/cache/controllers
CACHE_COMMANDS=var/cache/commands
CACHE_TEMPLATES=var/cache/templates
```

With caching on, changes to routes, commands, templates or the container may not show up until you clear it:

```shell
php bin/console.php bagatelle:clear
```

Leave caching off while developing.

## Production

- Set `APP_ENV=prod` (or anything other than `dev`) and enable the caches.
- Pick a deliberate `LOG_LEVEL`.