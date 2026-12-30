# Middleware

Middleware is code that runs before a controller (to inspect the request, or to answer it directly) and after it (to adjust the response). It is applied with the `#[Middleware]` attribute, on a single action or on a whole controller class:

```php
use tthe\Bagatelle\Middleware\Attribute\Middleware;

#[Get('/admin', 'admin')]
#[Middleware(BasicAuth::class, ['realm' => 'Admin area'])]
public function admin(): Response
{
    // ...
}
```

The second argument holds options for that middleware.

## CORS

`\tthe\Bagatelle\Http\CORS` handles [cross-origin requests](https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS): it answers preflight (`OPTIONS`) requests and adds the CORS headers to responses.

Defaults are set in `config/container.php` under `bagatelle.http.middleware.cors`:

| Option              | Description                                    |
|---------------------|------------------------------------------------|
| `allow_origin`      | `'*'` or a list of allowed origins.            |
| `allow_headers`     | `'*'` or a list of allowed request headers.    |
| `expose_headers`    | List of response headers the browser may read. |
| `allow_credentials` | Whether to allow credentials. Default `false`. |
| `max_age`           | Seconds a preflight response may be cached.    |

Allowed methods follow what the route accepts, unless you pass `allow_methods`. Any option can be overridden for a single route:

```php
#[Get('/api/things', 'things')]
#[Middleware(CORS::class, ['allow_origin' => ['https://app.example.com']])]
```

## Basic Auth

`\tthe\Bagatelle\Http\BasicAuth` protects a route with [HTTP Basic authentication](https://developer.mozilla.org/en-US/docs/Web/HTTP/Authentication). The only option is `realm`. Failed attempts get a `401` response.

Credentials are checked by an `AuthenticatorInterface`. The default implementation reads one user from environment variables, using a password hash from PHP's `password_hash()`:

```shell
BASIC_AUTH_USER=demo
BASIC_AUTH_PASSWORD='<output of password_hash()>'
```

(Single quotes keep the `$` characters in the hash intact.) To check users against a database or something else, implement `\tthe\Bagatelle\Auth\AuthenticatorInterface` and bind it in the container:

```php
\tthe\Bagatelle\Auth\AuthenticatorInterface::class => autowire(App\DatabaseAuthenticator::class),
```

After a successful login, the authenticated user's details are available in the request attributes as `auth.user`.

## Writing your own

Implement `\tthe\Bagatelle\Middleware\MiddlewareInterface`:

```php
namespace App\Middleware;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use tthe\Bagatelle\Middleware\MiddlewareInterface;

class ApiKey implements MiddlewareInterface
{
    public function inbound(Request $request, array $options): ?Response
    {
        if ($request->headers->get('X-Api-Key') !== $_ENV['API_KEY']) {
            return new Response('Forbidden', 403); // the controller is skipped
        }

        return null; // carry on to the controller
    }

    public function outbound(Request $request, Response $response, array $options): void
    {
        // Adjust the response here, e.g. $response->headers->set(...)
    }
}
```

Apply it with `#[Middleware(App\Middleware\ApiKey::class)]`. Middleware is created by the container, so constructor dependencies are injected like anywhere else.
