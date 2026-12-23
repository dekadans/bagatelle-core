<?php

declare(strict_types=1);

namespace tthe\Bagatelle\Routing;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Resolver that creates a new PSR-7 HTTP Response with an empty stream, using PSR-17 factory interfaces.
 * Used when type hinting ResponseInterface in controller actions.
 * (So that you don't have to rely on factories or implementations in your controllers.)
 */
readonly class PsrResponseResolver implements ValueResolverInterface
{
    public function __construct(
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory
    ) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() == ResponseInterface::class) {
            yield $this->responseFactory
                ->createResponse()
                ->withBody($this->streamFactory->createStream());
        }
    }
}
