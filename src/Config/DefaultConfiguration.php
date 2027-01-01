<?php

declare(strict_types=1);

namespace tthe\Bagatelle\Config;

use Monolog\Handler\StreamHandler;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface as PsrEventDispatcherInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Monolog\Handler\ConsoleHandler;
use Symfony\Bridge\PsrHttpMessage\ArgumentValueResolver\PsrServerRequestResolver;
use Symfony\Bridge\PsrHttpMessage\EventListener\PsrResponseListener;
use Symfony\Bridge\PsrHttpMessage\Factory\HttpFoundationFactory;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\Config\FileLocatorInterface;
use Symfony\Component\Console\ArgumentResolver\ArgumentResolver as ConsoleArgumentResolver;
use Symfony\Component\Console\ArgumentResolver\ArgumentResolverInterface as ConsoleArgumentResolverInterface;
use Symfony\Component\Console\ArgumentResolver\ValueResolver\ServiceValueResolver;
use Symfony\Component\Console\CommandLoader\CommandLoaderInterface;
use Symfony\Component\Console\CommandLoader\ContainerCommandLoader;
use Symfony\Component\Console\EventListener\ErrorListener as ConsoleErrorListener;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver\BackedEnumValueResolver;
use Symfony\Component\HttpKernel\Controller\ArgumentResolverInterface;
use Symfony\Component\HttpKernel\EventListener\ErrorListener as HttpErrorListener;
use Symfony\Component\HttpKernel\EventListener\RouterListener;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Loader\AttributeDirectoryLoader;
use Symfony\Component\Routing\Router;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as ContractsEventDispatcherInterface;
use tthe\Bagatelle\Auth\AuthenticatorInterface;
use tthe\Bagatelle\Console\ClearCacheCommand;
use tthe\Bagatelle\Console\CommandDefinitionLoaderInterface;
use tthe\Bagatelle\Console\ContainerCommandDefinitionLoader;
use tthe\Bagatelle\Console\RoutesCommand;
use tthe\Bagatelle\Http\BasicAuth;
use tthe\Bagatelle\Http\CORS;
use tthe\Bagatelle\Middleware\MiddlewareHandler;
use tthe\Bagatelle\Routing\DecoratedControllerLoader;
use tthe\Bagatelle\Routing\PsrResponseResolver;
use tthe\Bagatelle\Templates\BagatelleTwigExtension;
use Twig\Extension\AttributeExtension;
use Twig\Loader\FilesystemLoader as TwigFilesystemLoader;
use Twig\Loader\LoaderInterface;
use Twig\RuntimeLoader\ContainerRuntimeLoader;
use function DI\create;
use function DI\get;

class DefaultConfiguration
{
    public static function all(): array
    {
        // Sets all the services and configurations bundled in the base Bagatelle installation.
        return array_merge(
            self::eventDispatcher(),
            self::logging(),
            self::psr7Support(),
            self::templating(),
            self::routing(),
            self::http(),
            self::console(),
            self::middleware()
        );
    }

    public static function eventDispatcher(): array
    {
        return [
            EventDispatcherInterface::class => create(EventDispatcher::class),
            ContractsEventDispatcherInterface::class => get(EventDispatcherInterface::class),
            PsrEventDispatcherInterface::class => get(EventDispatcherInterface::class),
        ];
    }

    public static function logging(): array
    {
        return [
            'bagatelle.http.logger.exceptions' => function (ContainerInterface $c) {
                $exceptions = [
                    \Symfony\Component\HttpKernel\Exception\BadRequestHttpException::class, // 400
                    \Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException::class, // 401
                    \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException::class, // 403
                    \Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class, // 404
                    \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException::class, // 405
                    \Symfony\Component\HttpKernel\Exception\NotAcceptableHttpException::class, // 406
                    \Symfony\Component\HttpKernel\Exception\ConflictHttpException::class, // 409
                    \Symfony\Component\HttpKernel\Exception\GoneHttpException::class, // 410
                    \Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException::class, // 415
                    \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException::class, // 422
                ];

                return array_fill_keys($exceptions, [
                    'log_level' => $c->get('app.http.logger.client-errors'),
                    'status_code' => null,
                    'log_channel' => null,
                ]);
            },
            StreamHandler::class => function (ContainerInterface $c) {
                $streamUri = !empty($_ENV['LOG_STREAM']) ? $_ENV['LOG_STREAM'] : 'php://stderr';
                if (!str_contains($streamUri, '://')) {
                    if ($streamUri[0] !== '/') {
                        $streamUri = $c->get('app.root') . '/' . $streamUri;
                    }
                    $streamUri = 'file://' . $streamUri;
                }
                $logLevel = !empty($_ENV['LOG_LEVEL']) ? $_ENV['LOG_LEVEL'] : 'info';

                return new StreamHandler($streamUri, $logLevel);
            },
            ConsoleHandler::class => create(ConsoleHandler::class),
            LoggerInterface::class => function (ContainerInterface $c) {
                $loggerImplementation = PHP_SAPI === 'cli' ? 'app.console.logger' : 'app.http.logger';
                return $c->get($loggerImplementation);
            },
        ];
    }

    public static function psr7Support(): array
    {
        return [
            RequestFactoryInterface::class => create(Psr17Factory::class),
            ServerRequestFactoryInterface::class => create(Psr17Factory::class),
            StreamFactoryInterface::class => create(Psr17Factory::class),
            UploadedFileFactoryInterface::class => create(Psr17Factory::class),
            ResponseFactoryInterface::class => create(Psr17Factory::class),
            UriFactoryInterface::class => create(Psr17Factory::class),
            HttpMessageFactoryInterface::class => create(PsrHttpFactory::class)
                ->constructor(
                    get(ServerRequestFactoryInterface::class),
                    get(StreamFactoryInterface::class),
                    get(UploadedFileFactoryInterface::class),
                    get(ResponseFactoryInterface::class)
                ),
            HttpFoundationFactoryInterface::class => create(HttpFoundationFactory::class),
        ];
    }

    public static function templating(): array
    {
        return [
            'app.templates' => null,
            LoaderInterface::class => function (ContainerInterface $c) {
                $path = $c->get('app.templates') ?? $_ENV['PATH_TEMPLATES'];
                $templateDir = $c->get('app.root') . '/' . $path;
                $loader = new TwigFilesystemLoader($templateDir);
                $loader->addPath(dirname(__DIR__) . '/Templates', 'bagatelle');
                return $loader;
            },
            \Twig\Environment::class => function (ContainerInterface $c) {
                $loader = $c->get(LoaderInterface::class);
                if (!empty($_ENV['CACHE_TEMPLATES'])) {
                    $cacheDir = $c->get('app.root') . '/' . $_ENV['CACHE_TEMPLATES'];
                }
                $options = ['cache' => $cacheDir ?? false];
                $twig = new \Twig\Environment($loader, $options);

                $twig->addExtension(new AttributeExtension(BagatelleTwigExtension::class));
                $twig->addRuntimeLoader(new ContainerRuntimeLoader($c));

                return $twig;
            },
        ];
    }

    public static function routing(): array
    {
        return [
            'app.controllers' => null,
            FileLocatorInterface::class => function (ContainerInterface $c) {
                return new FileLocator($c->get('app.root'));
            },
            RouterInterface::class => function (FileLocatorInterface $fileLocator, ContainerInterface $c) {
                $env = $_ENV['APP_ENV'] ?? 'prod';
                $loader = new AttributeDirectoryLoader($fileLocator, new DecoratedControllerLoader($env));
                if (!empty($_ENV['CACHE_CONTROLLERS'])) {
                    $cacheDirectory = $c->get('app.root') . '/' . $_ENV['CACHE_CONTROLLERS'];
                }
                $path = $c->get('app.controllers') ?? $_ENV['PATH_CONTROLLERS'];
                $options = ['cache_dir' => $cacheDirectory ?? null];
                return new Router($loader, $path, $options);
            },
            UrlGeneratorInterface::class => get(RouterInterface::class),
        ];
    }

    public static function http(): array
    {
        return [
            'bagatelle.http.subscribers' => [
                create(RouterListener::class)
                    ->constructor(
                        get(RouterInterface::class),
                        create(RequestStack::class)
                    ),
                create(HttpErrorListener::class)
                    ->constructor(
                        get('app.http.error-handler'),
                        get(LoggerInterface::class),
                        false,
                        get('bagatelle.http.logger.exceptions')
                    ),
                create(PsrResponseListener::class)
                    ->constructor(
                        get(HttpFoundationFactoryInterface::class)
                    ),
                create(MiddlewareHandler::class)
                    ->constructor(
                        get(ContainerInterface::class)
                    ),
            ],
            ArgumentResolverInterface::class => function (ContainerInterface $c) {
                $enumResolver = $c->get(BackedEnumValueResolver::class);
                $psrRequestResolver = $c->get(PsrServerRequestResolver::class);
                $psrResponseResolver = $c->get(PsrResponseResolver::class);
                $resolvers = array_merge(
                    [$enumResolver, $psrRequestResolver, $psrResponseResolver],
                    ArgumentResolver::getDefaultArgumentValueResolvers()
                );
                return new ArgumentResolver(argumentValueResolvers: $resolvers);
            },
        ];
    }

    public static function console(): array
    {
        return [
            'app.commands' => null,
            ConsoleArgumentResolverInterface::class => function (ContainerInterface $c) {
                $serviceValueResolver = new ServiceValueResolver($c);
                $valueResolvers = array_merge(
                    [$serviceValueResolver],
                    ConsoleArgumentResolver::getDefaultArgumentValueResolvers()
                );
                return new ConsoleArgumentResolver($valueResolvers, $c);
            },
            CommandDefinitionLoaderInterface::class => function (FileLocatorInterface $locator, ContainerInterface $c) {
                if (!empty($_ENV['CACHE_COMMANDS'])) {
                    $cachePath = $c->get('app.root') . '/' . $_ENV['CACHE_COMMANDS'];
                }
                $path = $c->get('app.commands') ?? $_ENV['PATH_COMMANDS'];
                return new ContainerCommandDefinitionLoader($locator, $path, [
                    'extra' => [RoutesCommand::class, ClearCacheCommand::class],
                    'cache' => $cachePath ?? null,
                ]);
            },
            CommandLoaderInterface::class => function (ContainerInterface $c) {
                /** @var CommandDefinitionLoaderInterface $definitionLoader */
                $definitionLoader = $c->get(CommandDefinitionLoaderInterface::class);
                $definitions = $definitionLoader->load();
                return new ContainerCommandLoader($c, $definitions);
            },
            'bagatelle.console.subscribers' => [
                create(ConsoleErrorListener::class)
                    ->constructor(get(LoggerInterface::class)),
                get(ConsoleHandler::class),
            ],
        ];
    }

    public static function middleware(): array
    {
        return [
            // CORS middleware
            'bagatelle.http.middleware.cors' => [],
            CORS::class => create()->constructor(get('bagatelle.http.middleware.cors')),

            // Basic Auth middleware
            BasicAuth::class => create()->constructor(
                get(AuthenticatorInterface::class)
            ),
        ];
    }
}
