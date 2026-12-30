# Bagatelle

> - A trifle; an insubstantial thing.
> - (literature, music) A short piece of literature or of instrumental music, typically light or playful in character.

_― [bagatelle - Wiktionary, the free dictionary](https://en.wiktionary.org/wiki/bagatelle)_

Bagatelle is a small PHP framework for simple websites and APIs. It is a thin bundle of [Symfony](https://symfony.com/) components and a few well-known libraries, wired together so you can start writing controllers right away, with very little else in the way.

## What's included

- **Routing and controllers**: Symfony's HttpKernel, Routing and HttpFoundation. Routes are PHP attributes, and you can use Symfony's request/response objects or [PSR-7](https://www.php-fig.org/psr/psr-7/) ones, whichever you prefer.
- **Console commands**: Symfony Console.
- **Dependency injection**: [PHP-DI](https://php-di.org/) with autowiring.
- **Templates**: [Twig](https://twig.symfony.com/).
- **Logging**: [Monolog](https://seldaek.github.io/monolog/) (PSR-3).
- **Events**: Symfony's EventDispatcher.
- **Configuration**: environment variables from a `.env` file ([phpdotenv](https://github.com/vlucas/phpdotenv)).
- **Middleware**: a simple before/after layer for controllers, with ready-made CORS and HTTP Basic Auth.
- **Docker**: a development setup based on [FrankenPHP](https://frankenphp.dev/).

## What's not included

Bagatelle has no opinion about databases, sessions, validation, forms, user accounts or mail. Add what you need with Composer and register it in the container.

It also uses Symfony *components*, not the Symfony *Framework*. There are no bundles, no `services.yaml` and no Symfony Flex recipes, so a Symfony tutorial's configuration won't carry over. Configuration is plain PHP in `config/container.php`.

## Getting started

You need PHP 8.4 or later and [Composer](https://getcomposer.org/). Docker is optional.

```shell
composer create-project tthe/bagatelle my-project
cd my-project
cp .env.example .env
```

Start the application with PHP's built-in server:

```shell
php -S localhost:8080 -t public
```

or with Docker:

```shell
docker compose up -d
```

Either way it is now running at <http://localhost:8080>.

Commands are run with:

```shell
php bin/console.php
```

## A quick tour

Everything you write goes in `src/` (namespace `App\`). Controllers and commands are discovered automatically, so there is nothing to register.

The default project structure is defined in the [template project](https://github.com/dekadans/bagatelle).

### Controllers

```php
namespace App\Controllers;

use Symfony\Component\HttpFoundation\Response;
use tthe\Bagatelle\Http\Attribute\Get;
use Twig\Environment;

readonly class HelloController
{
    public function __construct(private Environment $twig) {}

    #[Get('/hello/{name}', 'hello')]
    public function hello(string $name): Response
    {
        return new Response($this->twig->render('hello.html.twig', ['name' => $name]));
    }
}
```

Routes use Symfony's `#[Route]` attribute, or the shorthands `#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]` and `#[Delete]`. The second argument is the route name. An action must return a response object (Symfony's `Response`, `JsonResponse`, ..., or a PSR-7 `ResponseInterface`). See the [Symfony routing documentation](https://symfony.com/doc/current/routing.html) for path parameters, requirements and so on. Features that need extra Symfony packages, such as `condition` expressions, are not available unless you install them.

To return an error, throw one of Symfony's HTTP exceptions, for example `NotFoundHttpException`.

### Templates

Twig templates go in `src/Templates`. Only core Twig is installed, so Symfony-specific functions are not available, although `path()` and `url()` have equivalents installed.

### Commands

```php
namespace App\Commands;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('greet', 'Prints a friendly greeting.')]
class GreetCommand extends Command
{
    public function __invoke(SymfonyStyle $io, #[Argument] string $name = 'world'): int
    {
        $io->text("Hello, $name!");
        return Command::SUCCESS;
    }
}
```

Run it with `php bin/console.php greet Ada`. See the [Symfony console documentation](https://symfony.com/doc/current/console.html).

### Services

Classes are autowired: type-hint what you need in a constructor (or in a command's `__invoke()`), and PHP-DI provides it. When you depend on an interface, or a service needs configuring, say so in `config/container.php`:

```php
use function DI\autowire;

$containerBuilder->addDefinitions([
    App\Mailer::class => autowire(App\SmtpMailer::class),
]);
```

These services are available out of the box:

| Type                                                         | Description                                |
|--------------------------------------------------------------|--------------------------------------------|
| `\Psr\Container\ContainerInterface`                          | The container itself.                      |
| `\Psr\Log\LoggerInterface`                                   | Monolog logger.                            |
| `\Psr\EventDispatcher\EventDispatcherInterface`              | Dispatches events to subscribers.          |
| `\Symfony\Component\Routing\Generator\UrlGeneratorInterface` | Generates URLs to routes.                  |
| `\Twig\Environment`                                          | Renders templates.                         |

### Middleware

Middleware runs before and after a controller and is added with an attribute. Bagatelle includes CORS and HTTP Basic Auth, and it is easy to write your own. See [Middleware](docs/middleware.md).

## Project layout

```
.env.example         Settings (copy to .env)
bin/console.php      Command line entry point
config/container.php Container and application configuration
public/index.php     Web entry point
src/Commands/        Console commands
src/Controllers/     Controllers (including ErrorController, which renders error pages)
src/Templates/       Twig templates
```

The `welcome.html.twig` template, `IndexController` and `ExampleCommand` are samples, so delete them when you no longer need them.

## Documentation

- [Configuration](configuration.md): environment variables, container settings, logging, events and caching.
- [Middleware](middleware.md): using and writing middleware, CORS and Basic Auth.

Two handy commands:

```shell
php bin/console.php bagatelle:routes   # list all routes
php bin/console.php bagatelle:clear    # clear caches
```
