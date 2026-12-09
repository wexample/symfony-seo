<?php

namespace Wexample\SymfonySeo\Routing;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\Routing\RouteCollection;
use Wexample\SymfonySeo\Service\RobotsDirectiveService;

/**
 * Gives each route asking the search engines something (its option `robots`)
 * the same as a default, as the routes are loaded: the router's cache keeps it,
 * and every request to the route carries it as an attribute, which
 * RobotsDirectiveService reads — the route table is never read at a request.
 */
#[AsDecorator('routing.loader')]
class RobotsRouteLoader implements LoaderInterface
{
    public function __construct(
        #[AutowireDecorated]
        private readonly LoaderInterface $inner,
    ) {
    }

    public function load(
        mixed $resource,
        ?string $type = null
    ): mixed {
        $loaded = $this->inner->load($resource, $type);

        if ($loaded instanceof RouteCollection) {
            foreach ($loaded->all() as $route) {
                $directive = $route->getOption(RobotsDirectiveService::OPTION);

                if (is_string($directive) && '' !== $directive) {
                    $route->setDefault(RobotsDirectiveService::ATTRIBUTE, $directive);
                }
            }
        }

        return $loaded;
    }

    public function supports(
        mixed $resource,
        ?string $type = null
    ): bool {
        return $this->inner->supports($resource, $type);
    }

    public function getResolver(): LoaderResolverInterface
    {
        return $this->inner->getResolver();
    }

    public function setResolver(LoaderResolverInterface $resolver): void
    {
        $this->inner->setResolver($resolver);
    }
}
