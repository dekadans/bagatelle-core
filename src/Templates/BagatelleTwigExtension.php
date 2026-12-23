<?php

declare(strict_types=1);

namespace tthe\Bagatelle\Templates;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Attribute\AsTwigFunction;

class BagatelleTwigExtension
{
    public function __construct(private UrlGeneratorInterface $urlGenerator) {}

    #[AsTwigFunction('path')]
    public function path(string $name, array $parameters = []): string
    {
        return $this->urlGenerator->generate($name, $parameters);
    }

    #[AsTwigFunction('url')]
    public function url(string $name, array $parameters = []): string
    {
        return $this->urlGenerator->generate($name, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
